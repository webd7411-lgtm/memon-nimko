<?php

namespace App\Http\Controllers;

use App\Models\BatchContainer;
use App\Models\BatchRoutingLog;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\ProductionStage;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Milon\Barcode\DNS1D;

class BatchRoutingController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = ProductionBatch::query();
        if (!is_all_branches()) {
            $baseQuery->where('branch_id', active_branch_id());
        }

        // KPI counts & costing summary
        $kpis = [
            'total_wip'          => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'aging_2plus'        => (clone $baseQuery)->where('status', 'in_progress')->whereDate('produced_date', '<=', now()->subDays(2)->toDateString())->count(),
            'finishing_cost'     => round((float) (clone $baseQuery)->sum('finishing_cost'), 2),
            'packing_cost'       => round((float) (clone $baseQuery)->sum('packing_cost'), 2),
            'total_routing_cost' => round((float) (clone $baseQuery)->sum('total_routing_cost'), 2),
        ];

        // One KPI card and one tab per active stage (stages are managed from the UI)
        $stageStats = ProductionStage::ordered(true)->map(function ($stage) use ($baseQuery) {
            $stageQuery = (clone $baseQuery)->where('current_stage', $stage->code);
            if (!$stage->is_final) {
                $stageQuery->where('status', 'in_progress');
            }

            return [
                'code'   => $stage->code,
                'name'   => $stage->name,
                'colour' => $stage->colour ?: '#e2e8f0',
                'final'  => (bool) $stage->is_final,
                'count'  => $stageQuery->count(),
            ];
        })->values();

        $query = ProductionBatch::with([
            'product.unit',
            'variant',
            'container',
            'warehouse',
            'productionEntry',
            'creator',
        ]);

        if (!is_all_branches()) {
            $query->where('branch_id', active_branch_id());
        }

        if ($request->filled('stage') && $request->stage !== 'all') {
            $query->where('current_stage', $request->stage);
        }

        if ($request->filled('container_id')) {
            $query->where('container_id', $request->container_id);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('produced_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('produced_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('batch_no', 'like', "%{$s}%")
                  ->orWhereHas('product', fn($pq) => $pq->where('item_name', 'like', "%{$s}%"))
                  ->orWhereHas('container', fn($cq) => $cq->where('name', 'like', "%{$s}%"));
            });
        }

        $batches = $query->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
            ->orderBy('produced_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $containers = BatchContainer::orderBy('name')->get();
        $activeContainers = BatchContainer::active()->orderBy('name')->get();
        $warehouses = Warehouse::orderBy('warehouse_name')->get();
        $products = Product::orderBy('item_name')->get();

        return view('admin_panel.production.batch_routing', compact(
            'batches',
            'kpis',
            'stageStats',
            'containers',
            'activeContainers',
            'warehouses',
            'products'
        ));
    }

    public function transition(Request $request, $id)
    {
        $request->validate([
            'to_stage'      => ['required', 'string', Rule::in(ProductionStage::ordered(true)->pluck('code')->all())],
            'qty_moved'     => 'required|numeric|min:0.001',
            'container_id'  => 'nullable|exists:batch_containers,id',
            'container_qty' => 'nullable|integer|min:1',
            'warehouse_id'  => 'nullable|exists:warehouses,id',
            'stage_cost'    => 'nullable|numeric|min:0',
            'cost_type'     => 'nullable|in:finishing,packing,other',
            'cost_notes'    => 'nullable|string|max:255',
            'remarks'       => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $batch = ProductionBatch::lockForUpdate()->findOrFail($id);

            if ($batch->status === 'completed' || $batch->qty_wip <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'This batch has already been fully moved to the warehouse.',
                ], 422);
            }

            $qtyMoved = (float) $request->qty_moved;
            if ($qtyMoved > $batch->qty_wip + 0.0001) {
                return response()->json([
                    'success' => false,
                    'message' => 'Quantity to move (' . $qtyMoved . ') cannot exceed remaining WIP quantity (' . $batch->qty_wip . ').',
                ], 422);
            }

            $qtyMoved = min($qtyMoved, $batch->qty_wip);
            $isFullMove = ($qtyMoved >= $batch->qty_wip - 0.0001);
            $fromStage = $batch->current_stage;
            $toStage = $request->to_stage;
            $containerId = $request->filled('container_id') ? (int) $request->container_id : $batch->container_id;
            $containerQty = $request->filled('container_qty') ? (int) $request->container_qty : $batch->container_qty;
            $targetWarehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : $batch->warehouse_id;
            $stageCost = round((float) ($request->input('stage_cost', 0) ?? 0), 2);
            $costType = $request->input('cost_type') ?: $this->inferCostType($fromStage, $toStage);
            $costNotes = $request->filled('cost_notes') ? trim($request->cost_notes) : null;

            if (ProductionStage::isFinalCode($toStage)) {
                if ($isFullMove) {
                    $stockQtyToAdd = max(0, round($batch->qty_stock_total - $batch->qty_stock_warehouse, 3));
                } else {
                    $ratio = $batch->qty_total > 0 ? ($qtyMoved / $batch->qty_total) : 0;
                    $stockQtyToAdd = round($ratio * $batch->qty_stock_total, 3);
                }

                // Add to Finished Goods Stock
                $stockQuery = Stock::where('product_id', $batch->product_id)
                    ->where('branch_id', $batch->branch_id)
                    ->where('warehouse_id', $targetWarehouseId);

                if ($batch->variant_id) {
                    $stockQuery->where('variant_id', $batch->variant_id);
                } else {
                    $stockQuery->whereNull('variant_id');
                }

                $stock = $stockQuery->first();
                if ($stock) {
                    $stock->qty += $stockQtyToAdd;
                    $stock->save();
                } else {
                    Stock::create([
                        'product_id'   => $batch->product_id,
                        'variant_id'   => $batch->variant_id,
                        'branch_id'    => $batch->branch_id,
                        'warehouse_id' => $targetWarehouseId,
                        'qty'          => $stockQtyToAdd,
                    ]);
                }

                $batch->qty_wip = $isFullMove ? 0 : max(0, round($batch->qty_wip - $qtyMoved, 3));
                $batch->qty_warehouse = round($batch->qty_warehouse + $qtyMoved, 3);
                $batch->qty_stock_warehouse = round($batch->qty_stock_warehouse + $stockQtyToAdd, 3);
                $batch->warehouse_id = $targetWarehouseId;

                if ($stageCost > 0) {
                    $this->applyStageCost($batch, $stageCost, $costType);
                    $this->syncRoutingCostToProduction($batch, $stageCost);
                }

                if ($batch->qty_wip <= 0.0001) {
                    $batch->qty_wip = 0;
                    $batch->current_stage = $toStage;
                    $batch->status = 'completed';
                }

                $batch->save();

                $log = BatchRoutingLog::create([
                    'batch_id'        => $batch->id,
                    'from_stage'      => $fromStage,
                    'to_stage'        => $toStage,
                    'container_id'    => $containerId,
                    'container_qty'   => $containerQty,
                    'qty_moved'       => $qtyMoved,
                    'stock_qty_moved' => $stockQtyToAdd,
                    'warehouse_id'    => $targetWarehouseId,
                    'cost_type'       => $stageCost > 0 ? $costType : null,
                    'stage_cost'      => $stageCost,
                    'cost_notes'      => $costNotes,
                    'remarks'         => $request->remarks ?: ($isFullMove ? 'Full batch moved to Warehouse' : 'Partial batch moved to Warehouse'),
                    'moved_by'        => Auth::id(),
                    'moved_at'        => now(),
                ]);

                DB::commit();

                return response()->json([
                    'success'  => true,
                    'message'  => $isFullMove
                        ? 'Batch moved to Warehouse and stock updated!'
                        : "Partial quantity ({$qtyMoved} {$batch->unit}) moved to Warehouse and stock updated!",
                    'log_id'   => $log->id,
                    'slip_url' => route('production.batch-routing.slip', ['logId' => $log->id, 'autoprint' => 1]),
                ]);
            }

            // Moving between WIP stages (floor_hold, finishing, packing)
            if ($isFullMove) {
                $batch->current_stage = $toStage;
                $batch->container_id = $containerId;
                $batch->container_qty = $containerQty;
                $batch->warehouse_id = $targetWarehouseId;
                if ($stageCost > 0) {
                    $this->applyStageCost($batch, $stageCost, $costType);
                    $this->syncRoutingCostToProduction($batch, $stageCost);
                }
                $batch->save();

                $log = BatchRoutingLog::create([
                    'batch_id'        => $batch->id,
                    'from_stage'      => $fromStage,
                    'to_stage'        => $toStage,
                    'container_id'    => $containerId,
                    'container_qty'   => $containerQty,
                    'qty_moved'       => $qtyMoved,
                    'stock_qty_moved' => 0,
                    'warehouse_id'    => $targetWarehouseId,
                    'cost_type'       => $stageCost > 0 ? $costType : null,
                    'stage_cost'      => $stageCost,
                    'cost_notes'      => $costNotes,
                    'remarks'         => $request->remarks,
                    'moved_by'        => Auth::id(),
                    'moved_at'        => now(),
                ]);

                DB::commit();

                return response()->json([
                    'success'  => true,
                    'message'  => 'Batch stage updated to ' . $batch->stageLabel($toStage) . '.',
                    'log_id'   => $log->id,
                    'slip_url' => route('production.batch-routing.slip', ['logId' => $log->id, 'autoprint' => 1]),
                ]);
            }

            // Partial WIP split: keep remaining qty on current batch, create split batch at target stage
            $ratio = $batch->qty_total > 0 ? ($qtyMoved / $batch->qty_total) : 0;
            $stockPortion = round($ratio * $batch->qty_stock_total, 3);
            $splitFinCost = round($ratio * (float)$batch->finishing_cost, 2);
            $splitPackCost = round($ratio * (float)$batch->packing_cost, 2);
            $splitOtherCost = round($ratio * (float)$batch->other_routing_cost, 2);

            $batch->qty_total = max(0, round($batch->qty_total - $qtyMoved, 3));
            $batch->qty_stock_total = max(0, round($batch->qty_stock_total - $stockPortion, 3));
            $batch->qty_wip = max(0, round($batch->qty_wip - $qtyMoved, 3));
            $batch->finishing_cost = max(0, round((float)$batch->finishing_cost - $splitFinCost, 2));
            $batch->packing_cost = max(0, round((float)$batch->packing_cost - $splitPackCost, 2));
            $batch->other_routing_cost = max(0, round((float)$batch->other_routing_cost - $splitOtherCost, 2));
            $batch->total_routing_cost = round($batch->finishing_cost + $batch->packing_cost + $batch->other_routing_cost, 2);
            $batch->save();

            $splitBatch = ProductionBatch::create([
                'branch_id'                => $batch->branch_id,
                'production_entry_id'      => $batch->production_entry_id,
                'production_entry_item_id' => $batch->production_entry_item_id,
                'batch_no'                 => ProductionBatch::generateBatchNo(),
                'product_id'               => $batch->product_id,
                'variant_id'               => $batch->variant_id,
                'warehouse_id'             => $targetWarehouseId,
                'produced_date'            => $batch->produced_date,
                'unit'                     => $batch->unit,
                'qty_total'                => $qtyMoved,
                'qty_stock_total'          => $stockPortion,
                'qty_wip'                  => $qtyMoved,
                'qty_warehouse'            => 0,
                'qty_stock_warehouse'      => 0,
                'finishing_cost'           => $splitFinCost,
                'packing_cost'             => $splitPackCost,
                'other_routing_cost'       => $splitOtherCost,
                'total_routing_cost'       => round($splitFinCost + $splitPackCost + $splitOtherCost, 2),
                'current_stage'            => $toStage,
                'container_id'             => $containerId,
                'container_qty'            => $containerQty,
                'status'                   => 'in_progress',
                'notes'                    => 'Split from ' . $batch->batch_no . ($request->remarks ? ' — ' . $request->remarks : ''),
                'created_by'               => Auth::id(),
            ]);

            if ($stageCost > 0) {
                $this->applyStageCost($splitBatch, $stageCost, $costType);
                $splitBatch->save();
                $this->syncRoutingCostToProduction($splitBatch, $stageCost);
            }

            BatchRoutingLog::create([
                'batch_id'        => $batch->id,
                'from_stage'      => $fromStage,
                'to_stage'        => $toStage,
                'container_id'    => $containerId,
                'container_qty'   => $containerQty,
                'qty_moved'       => $qtyMoved,
                'stock_qty_moved' => 0,
                'warehouse_id'    => $targetWarehouseId,
                'remarks'         => 'Split ' . $qtyMoved . ' ' . $batch->unit . ' into ' . $splitBatch->batch_no . ($request->remarks ? ' (' . $request->remarks . ')' : ''),
                'moved_by'        => Auth::id(),
                'moved_at'        => now(),
            ]);

            $splitLog = BatchRoutingLog::create([
                'batch_id'        => $splitBatch->id,
                'from_stage'      => $fromStage,
                'to_stage'        => $toStage,
                'container_id'    => $containerId,
                'container_qty'   => $containerQty,
                'qty_moved'       => $qtyMoved,
                'stock_qty_moved' => 0,
                'warehouse_id'    => $targetWarehouseId,
                'cost_type'       => $stageCost > 0 ? $costType : null,
                'stage_cost'      => $stageCost,
                'cost_notes'      => $costNotes,
                'remarks'         => 'Split from ' . $batch->batch_no . ($request->remarks ? ' — ' . $request->remarks : ''),
                'moved_by'        => Auth::id(),
                'moved_at'        => now(),
            ]);

            DB::commit();

            return response()->json([
                'success'  => true,
                'message'  => "Split {$qtyMoved} {$batch->unit} into new batch {$splitBatch->batch_no} at " . $splitBatch->stageLabel($toStage) . '.',
                'log_id'   => $splitLog->id,
                'slip_url' => route('production.batch-routing.slip', ['logId' => $splitLog->id, 'autoprint' => 1]),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating batch: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function addCost(Request $request, $id)
    {
        $request->validate([
            'cost_type'  => 'required|in:finishing,packing,other',
            'stage_cost' => 'required|numeric|min:0.01',
            'cost_notes' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            $batch = ProductionBatch::lockForUpdate()->findOrFail($id);
            $cost = round((float) $request->stage_cost, 2);
            $costType = $request->cost_type;
            $costNotes = $request->filled('cost_notes') ? trim($request->cost_notes) : null;

            $this->applyStageCost($batch, $cost, $costType);
            $batch->save();

            $this->syncRoutingCostToProduction($batch, $cost);

            BatchRoutingLog::create([
                'batch_id'        => $batch->id,
                'from_stage'      => $batch->current_stage,
                'to_stage'        => $batch->current_stage,
                'container_id'    => $batch->container_id,
                'container_qty'   => $batch->container_qty,
                'qty_moved'       => 0,
                'stock_qty_moved' => 0,
                'warehouse_id'    => $batch->warehouse_id,
                'cost_type'       => $costType,
                'stage_cost'      => $cost,
                'cost_notes'      => $costNotes,
                'remarks'         => ucfirst($costType) . ' cost added: Rs ' . number_format($cost, 2) . ($costNotes ? ' (' . $costNotes . ')' : ''),
                'moved_by'        => Auth::id(),
                'moved_at'        => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => ucfirst($costType) . ' cost of Rs ' . number_format($cost, 2) . ' added to batch ' . $batch->batch_no . '.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error adding cost: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function inferCostType(?string $fromStage, string $toStage): string
    {
        // Moving into the final (stock) stage: keep the cost bucket of the stage we leave.
        if (ProductionStage::isFinalCode($toStage)) {
            return ProductionStage::costTypeOf($fromStage) ?: 'packing';
        }

        return ProductionStage::costTypeOf($toStage) ?: 'other';
    }

    private function applyStageCost(ProductionBatch $batch, float $amount, string $costType): void
    {
        if ($amount <= 0) {
            return;
        }
        if ($costType === 'finishing') {
            $batch->finishing_cost = round((float)$batch->finishing_cost + $amount, 2);
        } elseif ($costType === 'packing') {
            $batch->packing_cost = round((float)$batch->packing_cost + $amount, 2);
        } else {
            $batch->other_routing_cost = round((float)$batch->other_routing_cost + $amount, 2);
        }
        $batch->total_routing_cost = round(
            (float)$batch->finishing_cost + (float)$batch->packing_cost + (float)$batch->other_routing_cost,
            2
        );
    }

    private function syncRoutingCostToProduction(ProductionBatch $batch, float $amount): void
    {
        if ($amount <= 0) {
            return;
        }

        if ($batch->production_entry_item_id) {
            $item = DB::table('production_entry_items')->where('id', $batch->production_entry_item_id)->first();
            if ($item) {
                DB::table('production_entry_items')->where('id', $item->id)->update([
                    'extra_cost' => round((float)($item->extra_cost ?? 0) + $amount, 2),
                    'total_cost' => round((float)($item->total_cost ?? 0) + $amount, 2),
                    'updated_at' => now(),
                ]);
            }
        }

        if ($batch->production_entry_id) {
            $entry = DB::table('production_entries')->where('id', $batch->production_entry_id)->first();
            if ($entry) {
                DB::table('production_entries')->where('id', $entry->id)->update([
                    'extra_cost'      => round((float)($entry->extra_cost ?? 0) + $amount, 2),
                    'production_cost' => round((float)($entry->production_cost ?? 0) + $amount, 2),
                    'updated_at'      => now(),
                ]);
            }
        }
    }

    public function history($id)
    {
        $batch = ProductionBatch::with([
            'product',
            'variant',
            'container',
            'warehouse',
            'logs.container',
            'logs.warehouse',
            'logs.mover',
        ])->findOrFail($id);

        $logs = $batch->logs->map(function ($log) use ($batch) {
            return [
                'id'            => $log->id,
                'from_stage'    => $log->from_stage ? $batch->stageLabel($log->from_stage) : 'Production Start',
                'to_stage'      => $batch->stageLabel($log->to_stage),
                'to_stage_key'  => $log->to_stage,
                'container'     => $log->container ? $log->container->name : '—',
                'container_qty' => $log->container_qty,
                'qty_moved'     => $log->qty_moved,
                'unit'          => $batch->unit,
                'warehouse'     => $log->warehouse ? $log->warehouse->warehouse_name : '—',
                'cost_type'     => $log->cost_type,
                'stage_cost'    => (float)$log->stage_cost,
                'cost_notes'    => $log->cost_notes,
                'remarks'       => $log->remarks,
                'moved_by'      => $log->mover ? $log->mover->name : 'System',
                'moved_at'      => $log->moved_at ? $log->moved_at->format('d M Y, h:i A') : '',
                'is_transfer'   => (float) $log->qty_moved > 0,
                'slip_url'      => route('production.batch-routing.slip', ['logId' => $log->id, 'autoprint' => 1]),
            ];
        });

        return response()->json([
            'success' => true,
            'batch'   => [
                'batch_no'      => $batch->batch_no,
                'product'       => ($batch->product->item_name ?? 'Unknown') . ($batch->variant ? ' - ' . ($batch->variant->size_label ?: $batch->variant->variant_name) : ''),
                'produced_date' => $batch->produced_date ? $batch->produced_date->format('d M Y') : '',
                'qty_total'     => $batch->qty_total,
                'qty_wip'       => $batch->qty_wip,
                'qty_warehouse' => $batch->qty_warehouse,
                'unit'          => $batch->unit,
                'current_stage' => $batch->stageLabel(),
                'container'          => $batch->container ? $batch->container->name : '—',
                'container_qty'      => $batch->container_qty,
                'finishing_cost'     => (float)$batch->finishing_cost,
                'packing_cost'       => (float)$batch->packing_cost,
                'other_routing_cost' => (float)$batch->other_routing_cost,
                'total_routing_cost' => (float)$batch->total_routing_cost,
            ],
            'logs' => $logs,
        ]);
    }

    public function transferSlip(Request $request, $logId)
    {
        $log = BatchRoutingLog::with([
            'batch.product.unit',
            'batch.variant',
            'batch.productionEntry',
            'batch.branch',
            'batch.warehouse',
            'container',
            'warehouse',
            'mover',
        ])->findOrFail($logId);

        return $this->renderTransferSlip($request, $log, false);
    }

    public function batchSlip(Request $request, $id)
    {
        $batch = ProductionBatch::with([
            'product.unit',
            'variant',
            'productionEntry',
            'branch',
            'warehouse',
            'container',
            'creator',
        ])->findOrFail($id);

        $log = BatchRoutingLog::where('batch_id', $batch->id)
            ->where('qty_moved', '>', 0)
            ->orderBy('moved_at', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if (!$log) {
            $log = BatchRoutingLog::where('batch_id', $batch->id)
                ->orderBy('moved_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();
        }

        if ($log) {
            return redirect()->route(
                'production.batch-routing.slip',
                array_merge(['logId' => $log->id], $request->only(['mode', 'copies', 'layout', 'autoprint']))
            );
        }

        $syntheticLog = new BatchRoutingLog([
            'batch_id'      => $batch->id,
            'from_stage'    => null,
            'to_stage'      => $batch->current_stage,
            'container_id'  => $batch->container_id,
            'container_qty' => $batch->container_qty,
            'qty_moved'     => $batch->qty_wip > 0 ? $batch->qty_wip : $batch->qty_total,
            'warehouse_id'  => $batch->warehouse_id,
            'remarks'       => $batch->notes,
            'moved_at'      => $batch->created_at ?? now(),
        ]);
        $syntheticLog->setRelation('batch', $batch);
        $syntheticLog->setRelation('container', $batch->container);
        $syntheticLog->setRelation('warehouse', $batch->warehouse);
        $syntheticLog->setRelation('mover', $batch->creator);

        return $this->renderTransferSlip($request, $syntheticLog, true);
    }

    private function renderTransferSlip(Request $request, BatchRoutingLog $log, bool $isFallbackTag = false)
    {
        $batch = $log->batch;
        $tokenNo = $isFallbackTag
            ? 'BATCH-TAG'
            : ('TKN-' . str_pad((string) $log->id, 6, '0', STR_PAD_LEFT));
        $fromStageName = $log->from_stage ? ProductionStage::nameOf($log->from_stage) : 'Production';
        $toStageName = ProductionStage::nameOf($log->to_stage);
        $containerQty = max(0, (int) ($log->container_qty ?? 0));

        $defaultMode = $containerQty > 1 ? 'per_container' : 'single';
        $mode = in_array($request->query('mode'), ['per_container', 'single'], true)
            ? $request->query('mode')
            : $defaultMode;
        $requestedLayout = $request->query('layout');
        if ($requestedLayout === 'thermal') {
            $requestedLayout = 'sticker';
        }
        $layout = in_array($requestedLayout, ['sticker', 'mini', 'a4'], true)
            ? $requestedLayout
            : 'sticker';

        if ($request->filled('copies')) {
            $copies = max(1, min(100, (int) $request->query('copies')));
        } elseif ($mode === 'per_container') {
            $copies = max(1, min(100, $containerQty ?: 1));
        } else {
            $copies = 1;
        }

        $autoprint = $request->boolean('autoprint');
        $branch = $batch->branch
            ?? ($batch->branch_id ? \App\Models\Branch::find($batch->branch_id) : null)
            ?? \App\Models\Branch::find(active_branch_id())
            ?? \App\Models\Branch::first();

        $barcodePng = null;
        try {
            if (!empty($batch->batch_no)) {
                $dns1d = new DNS1D();
                $barcodePng = 'data:image/png;base64,' . $dns1d->getBarcodePNG($batch->batch_no, 'C128', 1.3, 22);
            }
        } catch (\Throwable $e) {
            $barcodePng = null;
        }

        $unitStr = $batch->unit ? ' ' . $batch->unit : '';
        $qtyMovedFloat = (float) $log->qty_moved;
        $formattedQty = rtrim(rtrim(number_format($qtyMovedFloat, 3, '.', ''), '0'), '.');
        $qtyDisplay = ($formattedQty === '' ? '0' : $formattedQty) . $unitStr;

        $perContainerQtyDisplay = null;
        if ($copies > 1 && $mode === 'per_container' && $qtyMovedFloat > 0) {
            $perQty = rtrim(rtrim(number_format(round($qtyMovedFloat / $copies, 3), 3, '.', ''), '0'), '.');
            $perContainerQtyDisplay = '~' . ($perQty === '' ? '0' : $perQty) . $unitStr;
        }

        $slipUrlBase = $isFallbackTag
            ? route('production.batch-routing.batch-slip', ['id' => $batch->id])
            : route('production.batch-routing.slip', ['logId' => $log->id]);

        return view('admin_panel.production.batch_transfer_slip', compact(
            'log',
            'batch',
            'isFallbackTag',
            'tokenNo',
            'fromStageName',
            'toStageName',
            'containerQty',
            'mode',
            'layout',
            'copies',
            'autoprint',
            'branch',
            'barcodePng',
            'qtyDisplay',
            'perContainerQtyDisplay',
            'slipUrlBase'
        ));
    }

    // ══════════ CUSTOM CONTAINERS MODAL CRUD ══════════

    public function containersList()
    {
        $containers = BatchContainer::orderBy('name')->get();
        return response()->json([
            'success'    => true,
            'containers' => $containers,
        ]);
    }

    public function storeContainer(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:100',
            'code'          => 'nullable|string|max:30',
            'capacity_note' => 'nullable|string|max:120',
        ]);

        $exists = BatchContainer::whereRaw('LOWER(name) = ?', [strtolower(trim($request->name))])->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'A container with this name already exists.',
            ], 422);
        }

        $container = BatchContainer::create([
            'branch_id'     => active_branch_id(),
            'name'          => trim($request->name),
            'code'          => $request->filled('code') ? strtoupper(trim($request->code)) : null,
            'capacity_note' => $request->filled('capacity_note') ? trim($request->capacity_note) : null,
            'is_active'     => true,
            'created_by'    => Auth::id(),
        ]);

        return response()->json([
            'success'   => true,
            'message'   => 'Container "' . $container->name . '" created successfully.',
            'container' => $container,
        ]);
    }

    public function updateContainer(Request $request, $id)
    {
        $request->validate([
            'name'          => 'required|string|max:100',
            'code'          => 'nullable|string|max:30',
            'capacity_note' => 'nullable|string|max:120',
            'is_active'     => 'nullable|boolean',
        ]);

        $container = BatchContainer::findOrFail($id);

        $exists = BatchContainer::where('id', '!=', $id)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($request->name))])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Another container with this name already exists.',
            ], 422);
        }

        $container->update([
            'name'          => trim($request->name),
            'code'          => $request->filled('code') ? strtoupper(trim($request->code)) : null,
            'capacity_note' => $request->filled('capacity_note') ? trim($request->capacity_note) : null,
            'is_active'     => $request->has('is_active') ? (bool) $request->is_active : $container->is_active,
        ]);

        return response()->json([
            'success'   => true,
            'message'   => 'Container updated successfully.',
            'container' => $container,
        ]);
    }

    public function destroyContainer($id)
    {
        $container = BatchContainer::findOrFail($id);
        $inUse = ProductionBatch::where('container_id', $id)->exists();

        if ($inUse) {
            $container->update(['is_active' => false]);
            return response()->json([
                'success' => true,
                'message' => 'Container is linked to existing batches, so it has been deactivated instead of deleted.',
            ]);
        }

        $container->delete();

        return response()->json([
            'success' => true,
            'message' => 'Container deleted successfully.',
        ]);
    }

    // ══════════ PRODUCTION STAGES CRUD ══════════

    public function stagesList()
    {
        $stages = ProductionStage::ordered()->map(fn ($stage) => [
            'id'         => $stage->id,
            'name'       => $stage->name,
            'code'       => $stage->code,
            'colour'     => $stage->colour,
            'sort_order' => $stage->sort_order,
            'cost_type'  => $stage->cost_type,
            'is_final'   => (bool) $stage->is_final,
            'is_active'  => (bool) $stage->is_active,
            'in_use'     => ProductionBatch::where('current_stage', $stage->code)->exists(),
        ]);

        return response()->json([
            'success' => true,
            'stages'  => $stages,
        ]);
    }

    public function storeStage(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:100',
            'colour'     => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'cost_type'  => 'nullable|in:finishing,packing,other',
        ]);

        $name = trim($request->name);
        $exists = ProductionStage::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'A stage with this name already exists.',
            ], 422);
        }

        $stage = ProductionStage::create([
            'branch_id'  => active_branch_id(),
            'name'       => $name,
            'code'       => ProductionStage::makeCode($name),
            'colour'     => $request->filled('colour') ? $request->colour : '#e2e8f0',
            'sort_order' => $request->filled('sort_order')
                ? (int) $request->sort_order
                : ((int) ProductionStage::max('sort_order') + 1),
            'cost_type'  => $request->filled('cost_type') ? $request->cost_type : 'other',
            'is_final'   => false,
            'is_active'  => true,
            'created_by' => Auth::id(),
        ]);
        ProductionStage::flushCache();

        return response()->json([
            'success' => true,
            'message' => 'Stage "' . $stage->name . '" added.',
            'stage'   => $stage,
        ]);
    }

    public function updateStage(Request $request, $id)
    {
        $request->validate([
            'name'       => 'required|string|max:100',
            'colour'     => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'cost_type'  => 'nullable|in:finishing,packing,other',
            'is_active'  => 'nullable|boolean',
        ]);

        $stage = ProductionStage::findOrFail($id);
        $name = trim($request->name);

        $exists = ProductionStage::where('id', '!=', $id)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Another stage with this name already exists.',
            ], 422);
        }

        $isActive = $request->has('is_active') ? (bool) $request->is_active : $stage->is_active;
        if ($stage->is_final && !$isActive) {
            return response()->json([
                'success' => false,
                'message' => 'The final (stock) stage cannot be deactivated.',
            ], 422);
        }

        $stage->update([
            'name'       => $name,
            'colour'     => $request->filled('colour') ? $request->colour : $stage->colour,
            'sort_order' => $request->filled('sort_order') ? (int) $request->sort_order : $stage->sort_order,
            'cost_type'  => $request->filled('cost_type') ? $request->cost_type : $stage->cost_type,
            'is_active'  => $isActive,
        ]);
        ProductionStage::flushCache();

        return response()->json([
            'success' => true,
            'message' => 'Stage "' . $stage->name . '" updated.',
            'stage'   => $stage,
        ]);
    }

    public function destroyStage($id)
    {
        $stage = ProductionStage::findOrFail($id);

        if ($stage->is_final) {
            return response()->json([
                'success' => false,
                'message' => 'The final (stock) stage cannot be deleted.',
            ], 422);
        }

        $inUse = ProductionBatch::where('current_stage', $stage->code)->exists()
            || BatchRoutingLog::where('from_stage', $stage->code)->orWhere('to_stage', $stage->code)->exists();

        if ($inUse) {
            $stage->update(['is_active' => false]);
            ProductionStage::flushCache();

            return response()->json([
                'success' => true,
                'message' => 'Stage is used by batches, so it has been deactivated instead of deleted.',
            ]);
        }

        if ($stage->is_active && ProductionStage::wipStages()->count() <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'At least one active production stage must remain.',
            ], 422);
        }

        $stage->delete();
        ProductionStage::flushCache();

        return response()->json([
            'success' => true,
            'message' => 'Stage deleted.',
        ]);
    }
}
