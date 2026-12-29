<?php

namespace App\Http\Controllers;

use App\Models\BatchContainer;
use App\Models\BatchRoutingLog;
use App\Models\MachineRunningItem;
use App\Models\ProductVariant;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\ProductionMachine;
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
            'machine',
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

        if ($request->filled('machine_id')) {
            $query->where('machine_id', $request->machine_id);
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
                  ->orWhereHas('container', fn($cq) => $cq->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('machine', fn($mq) => $mq->where('name', 'like', "%{$s}%"));
            });
        }

        $batches = $query->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
            ->orderBy('produced_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $containers = BatchContainer::orderBy('name')->get();
        $activeContainers = BatchContainer::active()->orderBy('name')->get();
        $machineQuery = ProductionMachine::query();
        if (!is_all_branches()) {
            $machineQuery->where('branch_id', active_branch_id());
        }
        $machines = (clone $machineQuery)->orderBy('name')->get();
        $activeMachines = (clone $machineQuery)->active()->orderBy('name')->get();
        $warehouses = Warehouse::orderBy('warehouse_name')->get();
        $products = Product::orderBy('item_name')->get();

        $runningQuery = MachineRunningItem::with(['machine', 'product.unit', 'variant', 'starter'])->running();
        if (!is_all_branches()) {
            $runningQuery->where('branch_id', active_branch_id());
        }
        $runningItems = $runningQuery->orderBy('machine_id')->orderBy('started_at')->get();
        $wipStages = ProductionStage::wipStages();

        return view('admin_panel.production.batch_routing', compact(
            'runningItems',
            'wipStages',
            'batches',
            'kpis',
            'stageStats',
            'containers',
            'activeContainers',
            'machines',
            'activeMachines',
            'warehouses',
            'products'
        ));
    }

    public function transition(Request $request, $id)
    {
        $request->validate([
            'to_stage'                => ['required', 'string', Rule::in(ProductionStage::ordered(true)->pluck('code')->all())],
            'qty_moved'               => 'required|numeric|min:0.001',
            'container_id'            => 'nullable|exists:batch_containers,id',
            'container_qty'           => 'nullable|integer|min:1',
            'machine_id'              => 'nullable|string',
            'warehouse_id'            => 'nullable|exists:warehouses,id',
            'stage_cost'              => 'nullable|numeric|min:0',
            'cost_type'               => 'nullable|in:finishing,packing,other',
            'cost_notes'              => 'nullable|string|max:255',
            'remarks'                 => 'nullable|string|max:500',
            'packet_breakdown'        => 'nullable|array',
            'packet_breakdown.*.bags' => 'required_with:packet_breakdown|integer|min:1|max:200',
            'packet_breakdown.*.qty'  => 'required_with:packet_breakdown|numeric|min:0.001',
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

            $requestedMachine = $request->input('machine_id');
            if ($requestedMachine === 'none') {
                $machineId = null;
            } elseif ($request->filled('machine_id')) {
                $machineId = (int) $requestedMachine;
                if (!ProductionMachine::where('id', $machineId)->exists()) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Selected machine was not found.',
                    ], 422);
                }
            } else {
                // No machine chosen: once the batch leaves its current stage it is no longer
                // on the machine, so release it (machine shows Free/Idle on the Live Board).
                $machineId = ($request->to_stage !== $batch->current_stage) ? null : $batch->machine_id;
            }
            // Machine used for history/logs (where the product came from)
            $logMachineId = $machineId ?? $batch->machine_id;

            $targetWarehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : $batch->warehouse_id;
            $stageCost = round((float) ($request->input('stage_cost', 0) ?? 0), 2);
            $costType = $request->input('cost_type') ?: $this->inferCostType($fromStage, $toStage);
            $costNotes = $request->filled('cost_notes') ? trim($request->cost_notes) : null;

            $packetBreakdown = [];
            if (is_array($request->input('packet_breakdown'))) {
                foreach ($request->input('packet_breakdown') as $row) {
                    $bags = (int) ($row['bags'] ?? 0);
                    $pQty = round((float) ($row['qty'] ?? 0), 3);
                    if ($bags >= 1 && $pQty > 0) {
                        $packetBreakdown[] = [
                            'bags' => $bags,
                            'qty'  => $pQty,
                        ];
                    }
                }
            }

            if (!empty($packetBreakdown)) {
                $totalBags = array_sum(array_column($packetBreakdown, 'bags'));
                if ($totalBags > 200) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Maximum 200 packet stickers allowed per transfer.',
                    ], 422);
                }

                $breakdownTotal = 0.0;
                foreach ($packetBreakdown as $row) {
                    $breakdownTotal += $row['bags'] * $row['qty'];
                }
                $breakdownTotal = round($breakdownTotal, 3);

                if (abs($breakdownTotal - round($qtyMoved, 3)) > 0.01) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Packet breakdown total ({$breakdownTotal}) must equal quantity to move ({$qtyMoved}).",
                    ], 422);
                }

                if (empty($containerQty)) {
                    $containerQty = $totalBags;
                }
            }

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
                    $batch->machine_id = null;
                }

                $batch->save();

                $log = BatchRoutingLog::create([
                    'batch_id'         => $batch->id,
                    'from_stage'       => $fromStage,
                    'to_stage'         => $toStage,
                    'container_id'     => $containerId,
                    'container_qty'    => $containerQty,
                    'machine_id'       => $logMachineId,
                    'packet_breakdown' => !empty($packetBreakdown) ? $packetBreakdown : null,
                    'qty_moved'        => $qtyMoved,
                    'stock_qty_moved'  => $stockQtyToAdd,
                    'warehouse_id'     => $targetWarehouseId,
                    'cost_type'        => $stageCost > 0 ? $costType : null,
                    'stage_cost'       => $stageCost,
                    'cost_notes'       => $costNotes,
                    'remarks'          => $request->remarks ?: ($isFullMove ? 'Full batch moved to Warehouse' : 'Partial batch moved to Warehouse'),
                    'moved_by'         => Auth::id(),
                    'moved_at'         => now(),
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
                $batch->machine_id = $machineId;
                $batch->warehouse_id = $targetWarehouseId;
                if ($stageCost > 0) {
                    $this->applyStageCost($batch, $stageCost, $costType);
                    $this->syncRoutingCostToProduction($batch, $stageCost);
                }
                $batch->save();

                $log = BatchRoutingLog::create([
                    'batch_id'         => $batch->id,
                    'from_stage'       => $fromStage,
                    'to_stage'         => $toStage,
                    'container_id'     => $containerId,
                    'container_qty'    => $containerQty,
                    'machine_id'       => $logMachineId,
                    'packet_breakdown' => !empty($packetBreakdown) ? $packetBreakdown : null,
                    'qty_moved'        => $qtyMoved,
                    'stock_qty_moved'  => 0,
                    'warehouse_id'     => $targetWarehouseId,
                    'cost_type'        => $stageCost > 0 ? $costType : null,
                    'stage_cost'       => $stageCost,
                    'cost_notes'       => $costNotes,
                    'remarks'          => $request->remarks,
                    'moved_by'         => Auth::id(),
                    'moved_at'         => now(),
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
                'parent_batch_id'          => $batch->id,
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
                'machine_id'               => $machineId,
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
                'batch_id'         => $splitBatch->id,
                'from_stage'       => $fromStage,
                'to_stage'         => $toStage,
                'container_id'     => $containerId,
                'container_qty'    => $containerQty,
                'machine_id'       => $logMachineId,
                'packet_breakdown' => !empty($packetBreakdown) ? $packetBreakdown : null,
                'qty_moved'        => $qtyMoved,
                'stock_qty_moved'  => 0,
                'warehouse_id'     => $targetWarehouseId,
                'cost_type'        => $stageCost > 0 ? $costType : null,
                'stage_cost'       => $stageCost,
                'cost_notes'       => $costNotes,
                'remarks'          => 'Split from ' . $batch->batch_no . ($request->remarks ? ' — ' . $request->remarks : ''),
                'moved_by'         => Auth::id(),
                'moved_at'         => now(),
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
        $batch = ProductionBatch::findOrFail($id);

        return response()->json([
            'success' => true,
        ] + $this->buildBatchTracePayload($batch));
    }

    public function trace(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please enter or scan a Badge / Batch Number.',
            ], 422);
        }

        $batchQuery = ProductionBatch::query();
        if (!is_all_branches()) {
            $batchQuery->where('branch_id', active_branch_id());
        }

        // 1. Exact batch_no (case-insensitive)
        $batch = (clone $batchQuery)
            ->whereRaw('LOWER(batch_no) = ?', [strtolower($code)])
            ->first();

        // 2. Token number e.g. TKN-000042
        if (!$batch && preg_match('/^TKN-(\d+)$/i', $code, $m)) {
            $log = BatchRoutingLog::with('batch')->find((int) $m[1]);
            if ($log && $log->batch) {
                if (is_all_branches() || (int) $log->batch->branch_id === active_branch_id()) {
                    $batch = $log->batch;
                }
            }
        }

        // 3. Partial batch_no match (latest first)
        if (!$batch) {
            $batch = (clone $batchQuery)
                ->where('batch_no', 'like', '%' . $code . '%')
                ->orderByDesc('id')
                ->first();
        }

        if (!$batch) {
            return response()->json([
                'success' => false,
                'message' => 'No batch / badge number found matching "' . $code . '".',
            ], 404);
        }

        return response()->json([
            'success' => true,
        ] + $this->buildBatchTracePayload($batch));
    }

    private function buildBatchTracePayload(ProductionBatch $batch): array
    {
        $batch->load([
            'product.unit',
            'variant',
            'container',
            'machine',
            'warehouse',
            'productionEntry.creator',
            'productionEntry.warehouse',
            'creator',
            'logs.container',
            'logs.machine',
            'logs.warehouse',
            'logs.mover',
            'parentBatch',
            'childBatches',
        ]);

        $formatLogs = function ($logsCollection, ProductionBatch $ownerBatch) {
            return $logsCollection->map(function ($log) use ($ownerBatch) {
                $unitStr = (string) ($ownerBatch->unit ?? '');
                return [
                    'id'               => $log->id,
                    'batch_no'         => $ownerBatch->batch_no,
                    'from_stage'       => $log->from_stage ? $ownerBatch->stageLabel($log->from_stage) : 'Production Start',
                    'to_stage'         => $ownerBatch->stageLabel($log->to_stage),
                    'to_stage_key'     => $log->to_stage,
                    'container'        => $log->container ? $log->container->name : '—',
                    'container_qty'    => $log->container_qty,
                    'machine'          => $log->machine ? $log->machine->name : '—',
                    'qty_moved'        => $log->qty_moved,
                    'unit'             => $ownerBatch->unit,
                    'warehouse'        => $log->warehouse ? $log->warehouse->warehouse_name : '—',
                    'cost_type'        => $log->cost_type,
                    'stage_cost'       => (float) $log->stage_cost,
                    'cost_notes'       => $log->cost_notes,
                    'remarks'          => $log->remarks,
                    'moved_by'         => $log->mover ? $log->mover->name : 'System',
                    'moved_at'         => $log->moved_at ? $log->moved_at->format('d M Y, h:i A') : '',
                    'is_transfer'      => (float) $log->qty_moved > 0,
                    'packet_breakdown' => $log->packet_breakdown,
                    'packet_summary'   => $log->packetBreakdownSummary($unitStr),
                    'slip_url'         => route('production.batch-routing.slip', ['logId' => $log->id, 'autoprint' => 1]),
                ];
            })->values();
        };

        $logs = $formatLogs($batch->logs, $batch);

        // Walk ancestor chain (up to 10 hops; includes legacy "Split from BATCH-..." fallback)
        $parentLogs = [];
        $immediateParentNo = $batch->parentBatch ? $batch->parentBatch->batch_no : null;
        $visitedIds = [$batch->id => true];
        $current = $batch;
        for ($hop = 0; $hop < 10; $hop++) {
            $ancestor = $current->parentBatch;
            if (!$ancestor && !empty($current->notes) && preg_match('/Split from\s+(BATCH-[A-Z0-9-]+)/i', $current->notes, $m)) {
                $ancestor = ProductionBatch::where('batch_no', $m[1])->first();
                if ($hop === 0 && $ancestor) {
                    $immediateParentNo = $ancestor->batch_no;
                }
            }
            if (!$ancestor || isset($visitedIds[$ancestor->id])) {
                break;
            }
            $visitedIds[$ancestor->id] = true;
            $ancestor->load(['logs.container', 'logs.machine', 'logs.warehouse', 'logs.mover', 'parentBatch']);
            foreach ($formatLogs($ancestor->logs, $ancestor) as $entry) {
                $parentLogs[] = $entry;
            }
            $current = $ancestor;
        }

        $producedAt = null;
        if ($batch->productionEntry && $batch->productionEntry->created_at) {
            $producedAt = $batch->productionEntry->created_at->format('d M Y, h:i A');
        } elseif ($batch->created_at) {
            $producedAt = $batch->created_at->format('d M Y, h:i A');
        }

        $producedBy = $batch->productionEntry && $batch->productionEntry->creator
            ? $batch->productionEntry->creator->name
            : ($batch->creator ? $batch->creator->name : 'System');

        $latestTransfer = $batch->logs->first(fn ($l) => (float) $l->qty_moved > 0) ?: $batch->logs->first();
        $latestSlipUrl = $latestTransfer
            ? route('production.batch-routing.slip', ['logId' => $latestTransfer->id, 'autoprint' => 1])
            : route('production.batch-routing.batch-slip', ['id' => $batch->id, 'autoprint' => 1]);

        $varLabel = $batch->variant ? trim((string) ($batch->variant->size_label ?: $batch->variant->variant_name)) : '';
        $productLabel = ($batch->product->item_name ?? 'Unknown') . ($varLabel !== '' ? ' - ' . $varLabel : '');

        return [
            'batch' => [
                'id'                  => $batch->id,
                'batch_no'            => $batch->batch_no,
                'product'             => $productLabel,
                'produced_date'       => $batch->produced_date ? $batch->produced_date->format('d M Y') : '',
                'produced_at'         => $producedAt,
                'production_entry_no' => $batch->productionEntry ? $batch->productionEntry->entry_no : null,
                'produced_by'         => $producedBy,
                'qty_total'           => $batch->qty_total,
                'qty_wip'             => $batch->qty_wip,
                'qty_warehouse'       => $batch->qty_warehouse,
                'unit'                => $batch->unit,
                'current_stage'       => $batch->stageLabel(),
                'status'              => $batch->status,
                'container'           => $batch->container ? $batch->container->name : '—',
                'container_qty'       => $batch->container_qty,
                'machine'             => $batch->machine ? $batch->machine->name : '—',
                'warehouse'           => $batch->warehouse ? $batch->warehouse->warehouse_name : 'Branch / Default',
                'finishing_cost'      => (float) $batch->finishing_cost,
                'packing_cost'        => (float) $batch->packing_cost,
                'other_routing_cost'  => (float) $batch->other_routing_cost,
                'total_routing_cost'  => (float) $batch->total_routing_cost,
                'parent_batch_no'     => $immediateParentNo,
                'child_batches'       => $batch->childBatches->pluck('batch_no')->values()->all(),
                'latest_slip_url'     => $latestSlipUrl,
            ],
            'logs'        => $logs,
            'parent_logs' => $parentLogs,
        ];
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
        $expandedPackets = $log->expandedPackets();
        $hasPacketBreakdown = count($expandedPackets) > 0;
        $packetTotalBags = count($expandedPackets);

        $defaultMode = ($hasPacketBreakdown ? ($packetTotalBags > 1) : ($containerQty > 1))
            ? 'per_container'
            : 'single';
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
            $copies = max(1, min(200, (int) $request->query('copies')));
        } elseif ($mode === 'per_container') {
            $copies = $hasPacketBreakdown
                ? max(1, min(200, $packetTotalBags))
                : max(1, min(200, $containerQty ?: 1));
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
        $stickers = [];
        if ($hasPacketBreakdown && $mode === 'per_container' && !$request->filled('copies')) {
            foreach ($expandedPackets as $pkt) {
                $pQty = rtrim(rtrim(number_format((float) $pkt['qty'], 3, '.', ''), '0'), '.');
                $stickers[] = [
                    'index'           => $pkt['index'],
                    'total'           => $pkt['total'],
                    'qty_display'     => ($pQty === '' ? '0' : $pQty) . $unitStr,
                    'is_exact_bag'    => true,
                    'per_ctn_display' => null,
                ];
            }
            $copies = count($stickers);
        } elseif ($mode === 'per_container' && $copies > 1 && $qtyMovedFloat > 0) {
            $base = (int) floor($qtyMovedFloat / $copies);
            if ($base >= 1) {
                $lastFloat = round($qtyMovedFloat - ($base * ($copies - 1)), 3);
                $lastFormatted = rtrim(rtrim(number_format($lastFloat, 3, '.', ''), '0'), '.');
                for ($i = 1; $i <= $copies; $i++) {
                    $bagQtyText = ($i < $copies) ? (string) $base : ($lastFormatted === '' ? '0' : $lastFormatted);
                    $stickers[] = [
                        'index'           => $i,
                        'total'           => $copies,
                        'qty_display'     => $bagQtyText . $unitStr,
                        'is_exact_bag'    => true,
                        'per_ctn_display' => null,
                    ];
                }
            } else {
                for ($i = 1; $i <= $copies; $i++) {
                    $stickers[] = [
                        'index'           => $i,
                        'total'           => $copies,
                        'qty_display'     => $qtyDisplay,
                        'is_exact_bag'    => false,
                        'per_ctn_display' => null,
                    ];
                }
            }
        } else {
            for ($i = 1; $i <= $copies; $i++) {
                $stickers[] = [
                    'index'           => $i,
                    'total'           => $copies,
                    'qty_display'     => $qtyDisplay,
                    'is_exact_bag'    => false,
                    'per_ctn_display' => null,
                ];
            }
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
            'hasPacketBreakdown',
            'packetTotalBags',
            'stickers',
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

    // ══════════ PRODUCTION MACHINES & LIVE WIP BOARD ══════════

    public function machinesBoard(Request $request)
    {
        $machineQuery = ProductionMachine::with([
            'activeBatches' => function ($q) {
                $q->with(['product.unit', 'variant', 'container', 'warehouse', 'productionEntry']);
            },
            'runningItems.product.unit',
            'runningItems.variant',
            'runningItems.starter',
        ]);

        if (!is_all_branches()) {
            $machineQuery->where('branch_id', active_branch_id());
        }

        $machines = $machineQuery->orderBy('name')->get();

        $activeOnly = $machines->where('status', 'active');
        $busy = fn ($m) => ($m->activeBatches->count() + $m->runningItems->count()) > 0;
        $runningCount = $activeOnly->filter($busy)->count();
        $idleCount = $activeOnly->reject($busy)->count();
        $maintenanceCount = $machines->where('status', 'maintenance')->count();
        $activeBatchTotal = $machines->sum(fn ($m) => $m->activeBatches->count() + $m->runningItems->count());

        $kpis = [
            'total_machines'             => $machines->where('status', '!=', 'inactive')->count(),
            'running_machines'           => $runningCount,
            'idle_machines'              => $idleCount,
            'maintenance_machines'       => $maintenanceCount,
            'active_batches_on_machines' => $activeBatchTotal,
        ];

        $wipQuery = ProductionBatch::with(['product.unit', 'variant', 'machine', 'container'])
            ->where('status', 'in_progress')
            ->where('qty_wip', '>', 0);
        if (!is_all_branches()) {
            $wipQuery->where('branch_id', active_branch_id());
        }
        $wipBatches = $wipQuery->orderByDesc('produced_date')->orderByDesc('id')->get();

        $stageStats = ProductionStage::ordered(true)->map(function ($stage) {
            return [
                'code'   => $stage->code,
                'name'   => $stage->name,
                'colour' => $stage->colour ?: '#e2e8f0',
                'final'  => (bool) $stage->is_final,
            ];
        })->values();

        $wipStages = ProductionStage::wipStages();
        $activeContainers = BatchContainer::active()->orderBy('name')->get();
        $warehouses = Warehouse::orderBy('warehouse_name')->get();
        $activeMachines = $machines->where('status', 'active')->values();
        $products = Product::with(['variants'])->orderBy('item_name')->get();

        return view('admin_panel.production.machines_board', compact(
            'products',
            'machines',
            'activeMachines',
            'kpis',
            'wipBatches',
            'stageStats',
            'wipStages',
            'activeContainers',
            'warehouses'
        ));
    }

    public function machinesList()
    {
        $query = ProductionMachine::withCount('activeBatches');
        if (!is_all_branches()) {
            $query->where('branch_id', active_branch_id());
        }

        $machines = $query->orderBy('name')->get()->map(function ($m) {
            return [
                'id'                 => $m->id,
                'name'               => $m->name,
                'code'               => $m->code,
                'default_stage_code' => $m->default_stage_code,
                'default_stage_name' => $m->defaultStageName(),
                'capacity_note'      => $m->capacity_note,
                'status'             => $m->status,
                'notes'              => $m->notes,
                'active_batch_count' => (int) $m->active_batches_count,
            ];
        });

        return response()->json([
            'success'  => true,
            'machines' => $machines,
        ]);
    }

    public function storeMachine(Request $request)
    {
        $request->validate([
            'name'               => 'required|string|max:120',
            'code'               => 'nullable|string|max:40',
            'default_stage_code' => ['nullable', 'string', Rule::in(ProductionStage::ordered()->pluck('code')->all())],
            'capacity_note'      => 'nullable|string|max:120',
            'status'             => 'nullable|in:active,maintenance,inactive',
            'notes'              => 'nullable|string|max:500',
        ]);

        $name = trim($request->name);
        $existsQuery = ProductionMachine::whereRaw('LOWER(name) = ?', [strtolower($name)]);
        if (!is_all_branches()) {
            $existsQuery->where('branch_id', active_branch_id());
        }
        if ($existsQuery->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'A machine with this name already exists.',
            ], 422);
        }

        $machine = ProductionMachine::create([
            'branch_id'          => active_branch_id(),
            'name'               => $name,
            'code'               => $request->filled('code') ? strtoupper(trim($request->code)) : null,
            'default_stage_code' => $request->filled('default_stage_code') ? $request->default_stage_code : null,
            'capacity_note'      => $request->filled('capacity_note') ? trim($request->capacity_note) : null,
            'status'             => $request->input('status', 'active') ?: 'active',
            'notes'              => $request->filled('notes') ? trim($request->notes) : null,
            'created_by'         => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Machine "' . $machine->name . '" created successfully.',
            'machine' => $machine,
        ]);
    }

    public function updateMachine(Request $request, $id)
    {
        $machine = ProductionMachine::findOrFail($id);

        $request->validate([
            'name'               => 'required|string|max:120',
            'code'               => 'nullable|string|max:40',
            'default_stage_code' => ['nullable', 'string', Rule::in(ProductionStage::ordered()->pluck('code')->all())],
            'capacity_note'      => 'nullable|string|max:120',
            'status'             => 'nullable|in:active,maintenance,inactive',
            'notes'              => 'nullable|string|max:500',
        ]);

        $name = trim($request->name);
        $existsQuery = ProductionMachine::where('id', '!=', $id)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)]);
        if (!is_all_branches()) {
            $existsQuery->where('branch_id', $machine->branch_id ?? active_branch_id());
        }
        if ($existsQuery->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Another machine with this name already exists.',
            ], 422);
        }

        $machine->update([
            'name'               => $name,
            'code'               => $request->filled('code') ? strtoupper(trim($request->code)) : null,
            'default_stage_code' => $request->filled('default_stage_code') ? $request->default_stage_code : null,
            'capacity_note'      => $request->filled('capacity_note') ? trim($request->capacity_note) : null,
            'status'             => $request->filled('status') ? $request->status : $machine->status,
            'notes'              => $request->filled('notes') ? trim($request->notes) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Machine "' . $machine->name . '" updated successfully.',
            'machine' => $machine,
        ]);
    }

    public function destroyMachine($id)
    {
        $machine = ProductionMachine::findOrFail($id);
        $inUse = ProductionBatch::where('machine_id', $id)->exists()
            || BatchRoutingLog::where('machine_id', $id)->exists();

        if ($inUse) {
            $machine->update(['status' => 'inactive']);
            return response()->json([
                'success' => true,
                'message' => 'Machine is linked to existing production batches/history, so it has been marked Inactive instead of deleted.',
            ]);
        }

        $machine->delete();

        return response()->json([
            'success' => true,
            'message' => 'Machine deleted successfully.',
        ]);
    }

    public function assignBatchToMachine(Request $request, $id)
    {
        $machine = ProductionMachine::findOrFail($id);
        if ($machine->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot assign a batch because this machine is currently ' . ucfirst($machine->status) . '.',
            ], 422);
        }

        $wipStageCodes = ProductionStage::wipStages()->pluck('code')->all();
        $request->validate([
            'batch_id' => 'required|exists:production_batches,id',
            'to_stage' => ['nullable', 'string', Rule::in($wipStageCodes)],
            'remarks'  => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $batch = ProductionBatch::lockForUpdate()->findOrFail($request->batch_id);
            if ($batch->status !== 'in_progress' || $batch->qty_wip <= 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Only active Own Production WIP batches can be assigned to a machine.',
                ], 422);
            }

            $fromStage = $batch->current_stage;
            $toStage = $fromStage;
            if ($request->filled('to_stage') && in_array($request->to_stage, $wipStageCodes, true)) {
                $toStage = $request->to_stage;
            } elseif ($machine->default_stage_code && in_array($machine->default_stage_code, $wipStageCodes, true)) {
                $toStage = $machine->default_stage_code;
            }

            $batch->machine_id = $machine->id;
            $batch->current_stage = $toStage;
            $batch->save();

            BatchRoutingLog::create([
                'batch_id'        => $batch->id,
                'from_stage'      => $fromStage,
                'to_stage'        => $toStage,
                'container_id'    => $batch->container_id,
                'container_qty'   => $batch->container_qty,
                'machine_id'      => $machine->id,
                'qty_moved'       => $batch->qty_wip,
                'stock_qty_moved' => 0,
                'warehouse_id'    => $batch->warehouse_id,
                'remarks'         => $request->filled('remarks')
                    ? trim($request->remarks)
                    : ('Assigned to machine ' . $machine->name),
                'moved_by'        => Auth::id(),
                'moved_at'        => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Batch {$batch->batch_no} assigned to {$machine->name} ({$batch->stageLabel($toStage)}).",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error assigning batch: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Put one or more products on a machine. No batch and no quantity is needed
     * at this point - output is not pre-decided. Quantity is entered later in
     * Batch Routing (WIP) when the machine output is transferred.
     */
    public function assignProductsToMachine(Request $request, $id)
    {
        $machine = ProductionMachine::findOrFail($id);
        if ($machine->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot assign products because this machine is currently ' . ucfirst($machine->status) . '.',
            ], 422);
        }

        $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'remarks'            => 'nullable|string|max:500',
        ]);

        $added = [];
        DB::transaction(function () use ($request, $machine, &$added) {
            foreach ($request->input('items') as $row) {
                $productId = (int) $row['product_id'];
                $variantId = !empty($row['variant_id']) ? (int) $row['variant_id'] : null;

                $exists = MachineRunningItem::running()
                    ->where('machine_id', $machine->id)
                    ->where('product_id', $productId)
                    ->when($variantId, fn ($q) => $q->where('variant_id', $variantId), fn ($q) => $q->whereNull('variant_id'))
                    ->exists();
                if ($exists) {
                    continue;
                }

                $item = MachineRunningItem::create([
                    'branch_id'  => $machine->branch_id ?? active_branch_id(),
                    'machine_id' => $machine->id,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'stage_code' => $machine->default_stage_code,
                    'status'     => 'running',
                    'remarks'    => $request->filled('remarks') ? trim($request->remarks) : null,
                    'started_at' => now(),
                    'started_by' => Auth::id(),
                ]);
                $added[] = $item->load(['product', 'variant'])->productLabel();
            }
        });

        if (empty($added)) {
            return response()->json([
                'success' => false,
                'message' => 'Selected product(s) are already running on this machine.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => implode(', ', $added) . ' now running on ' . $machine->name . '.',
        ]);
    }

    /**
     * Machine work on a batch is done, but the batch stays in the same stage.
     * Releases the machine (shows Idle) without moving the stage.
     */
    public function finishBatchOnMachine(Request $request, $id)
    {
        $request->validate(['remarks' => 'nullable|string|max:500']);

        try {
            DB::beginTransaction();
            $batch = ProductionBatch::lockForUpdate()->findOrFail($id);
            if (!$batch->machine_id) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'This batch is not running on any machine.'], 422);
            }
            $machine = ProductionMachine::find($batch->machine_id);
            $machineName = $machine->name ?? 'Machine';

            BatchRoutingLog::create([
                'batch_id'        => $batch->id,
                'from_stage'      => $batch->current_stage,
                'to_stage'        => $batch->current_stage,
                'container_id'    => $batch->container_id,
                'container_qty'   => $batch->container_qty,
                'machine_id'      => $batch->machine_id,
                'qty_moved'       => 0,
                'stock_qty_moved' => 0,
                'warehouse_id'    => $batch->warehouse_id,
                'remarks'         => 'Machine work finished on ' . $machineName . ' (stage unchanged: ' . $batch->stageLabel() . ')'
                    . ($request->filled('remarks') ? ' — ' . trim($request->remarks) : ''),
                'moved_by'        => Auth::id(),
                'moved_at'        => now(),
            ]);

            $batch->machine_id = null;
            $batch->save();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Batch {$batch->batch_no} finished on {$machineName}. It stays in {$batch->stageLabel()}.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /** Stop a running product on a machine without recording any output. */
    public function removeRunningItem($itemId)
    {
        $item = MachineRunningItem::running()->findOrFail($itemId);
        $item->update([
            'status'   => 'removed',
            'ended_at' => now(),
            'ended_by' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Product removed from machine.',
        ]);
    }

    /**
     * Transfer machine output into Batch Routing (WIP). User enters the actual
     * quantity manufactured; a WIP batch is created at the chosen stage and the
     * product is released from the machine (unless "keep running" is ticked).
     */
    public function transferRunningItem(Request $request, $itemId)
    {
        $wipStageCodes = ProductionStage::wipStages()->pluck('code')->all();
        $request->validate([
            'qty'           => 'required|numeric|min:0.001',
            'to_stage'      => ['required', 'string', Rule::in($wipStageCodes)],
            'container_id'  => 'nullable|exists:batch_containers,id',
            'container_qty' => 'nullable|integer|min:1',
            'warehouse_id'  => 'nullable|exists:warehouses,id',
            'keep_running'  => 'nullable|boolean',
            'remarks'       => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $item = MachineRunningItem::with(['machine', 'product.unit', 'variant'])
                ->lockForUpdate()
                ->findOrFail($itemId);

            if ($item->status !== 'running') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'This machine item has already been transferred.',
                ], 422);
            }

            $product = $item->product;
            $qty = round((float) $request->qty, 3);
            $unit = $product->unit->name ?? ($product->unit_type ? strtoupper($product->unit_type) : 'Pc');

            // Same stock-qty conversion as Own Production (loose gram/kg products are stocked in grams)
            $unitName = strtolower($product->unit->name ?? '');
            $prodName = strtolower($product->item_name);
            $isGram = str_contains($unitName, 'gram') || str_contains($unitName, 'gm') ||
                      str_contains($prodName, 'gram') || str_contains($prodName, ' gm') ||
                      $product->unit_type === 'kg';
            $stockQty = (!$item->variant_id && $isGram) ? $qty * 1000 : $qty;

            $toStage = $request->to_stage;
            $containerId = $request->filled('container_id') ? (int) $request->container_id : null;
            $containerQty = $request->filled('container_qty') ? (int) $request->container_qty : null;
            $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
            $remarks = $request->filled('remarks') ? trim($request->remarks) : null;
            $machineName = $item->machine->name ?? 'Machine';

            $batch = ProductionBatch::create([
                'branch_id'           => $item->branch_id ?? active_branch_id(),
                'batch_no'            => ProductionBatch::generateBatchNo(),
                'product_id'          => $item->product_id,
                'variant_id'          => $item->variant_id,
                'warehouse_id'        => $warehouseId,
                'produced_date'       => now()->toDateString(),
                'unit'                => $unit,
                'qty_total'           => $qty,
                'qty_stock_total'     => $stockQty,
                'qty_wip'             => $qty,
                'qty_warehouse'       => 0,
                'qty_stock_warehouse' => 0,
                'current_stage'       => $toStage,
                'container_id'        => $containerId,
                'container_qty'       => $containerQty,
                'machine_id'          => null, // moved off the machine into WIP
                'status'              => 'in_progress',
                'notes'               => 'Machine output from ' . $machineName . ($remarks ? ' — ' . $remarks : ''),
                'created_by'          => Auth::id(),
            ]);

            $log = BatchRoutingLog::create([
                'batch_id'        => $batch->id,
                'from_stage'      => null,
                'to_stage'        => $toStage,
                'container_id'    => $containerId,
                'container_qty'   => $containerQty,
                'machine_id'      => $item->machine_id,
                'qty_moved'       => $qty,
                'stock_qty_moved' => 0,
                'warehouse_id'    => $warehouseId,
                'remarks'         => 'Produced on ' . $machineName . ' & moved to WIP (' . $batch->stageLabel($toStage) . ')' . ($remarks ? ' — ' . $remarks : ''),
                'moved_by'        => Auth::id(),
                'moved_at'        => now(),
            ]);

            $item->update([
                'status'       => 'transferred',
                'qty_produced' => $qty,
                'batch_id'     => $batch->id,
                'ended_at'     => now(),
                'ended_by'     => Auth::id(),
            ]);

            if ($request->boolean('keep_running')) {
                MachineRunningItem::create([
                    'branch_id'  => $item->branch_id,
                    'machine_id' => $item->machine_id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'stage_code' => $item->stage_code,
                    'status'     => 'running',
                    'started_at' => now(),
                    'started_by' => Auth::id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success'  => true,
                'message'  => "{$qty} {$unit} of {$item->productLabel()} moved from {$machineName} to WIP as batch {$batch->batch_no}.",
                'slip_url' => route('production.batch-routing.slip', ['logId' => $log->id, 'autoprint' => 1]),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error transferring machine output: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function machineHistory(Request $request, $id)
    {
        $machine = ProductionMachine::findOrFail($id);
        $filters = $this->machineHistoryFilters($request);
        $data = $this->buildMachineHistoryData($machine, $filters);

        return response()->json([
            'success' => true,
        ] + $data);
    }

    public function machineHistoryPrint(Request $request, $id)
    {
        $machine = ProductionMachine::with(['branch'])->findOrFail($id);
        $filters = $this->machineHistoryFilters($request);
        $data = $this->buildMachineHistoryData($machine, $filters);

        $filterLabels = [];
        if ($filters['date_from'] || $filters['date_to']) {
            $filterLabels['Date'] = ($filters['date_from'] ?: 'Start') . ' to ' . ($filters['date_to'] ?: 'Today');
        }
        if ($filters['product_id']) {
            $product = $data['products']->firstWhere('id', (int) $filters['product_id']);
            $filterLabels['Product'] = $product['name'] ?? ('#' . $filters['product_id']);
        }
        if ($filters['status']) {
            $filterLabels['Status'] = ucfirst($filters['status']);
        }

        return view('admin_panel.production.machine_history_print', [
            'machine'       => $machine,
            'filters'       => $filters,
            'rows'          => $data['rows'],
            'totals'        => $data['totals'],
            'filterLabels'  => $filterLabels,
            'printedBy'     => Auth::user()->name ?? 'System',
            'printedAt'     => now()->format('d M Y, h:i A'),
        ]);
    }

    private function machineHistoryFilters(Request $request): array
    {
        $status = $request->query('status');
        if (!in_array($status, ['running', 'transferred', 'removed'], true)) {
            $status = null;
        }

        return [
            'date_from'  => $request->filled('date_from') ? $request->query('date_from') : null,
            'date_to'    => $request->filled('date_to') ? $request->query('date_to') : null,
            'product_id' => $request->filled('product_id') ? (int) $request->query('product_id') : null,
            'status'     => $status,
        ];
    }

    private function formatMachineDuration(?int $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }
        $seconds = max(0, (int) $seconds);
        if ($seconds < 60) {
            return $seconds . 's';
        }
        if ($seconds < 3600) {
            return intdiv($seconds, 60) . 'm';
        }
        if ($seconds < 86400) {
            return intdiv($seconds, 3600) . 'h ' . intdiv($seconds % 3600, 60) . 'm';
        }
        return intdiv($seconds, 86400) . 'd ' . intdiv($seconds % 86400, 3600) . 'h ' . intdiv($seconds % 3600, 60) . 'm';
    }

    private function buildMachineHistoryData(ProductionMachine $machine, array $filters): array
    {
        $productLabel = function ($product, $variant) {
            $var = $variant ? trim((string) ($variant->size_label ?: $variant->variant_name)) : '';
            return ($product->item_name ?? 'Unknown Product') . ($var !== '' ? ' (' . $var . ')' : '');
        };

        // All products that ever ran on this machine (for the filter dropdown).
        $products = MachineRunningItem::with(['product', 'variant'])
            ->where('machine_id', $machine->id)
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($item) => [
                'id'   => (int) $item->product_id,
                'name' => $productLabel($item->product, $item->variant),
            ])
            ->unique('id')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        // Primary source: actual on-machine run records (with start / end time).
        $itemQuery = MachineRunningItem::with(['product.unit', 'variant', 'starter', 'ender', 'batch'])
            ->where('machine_id', $machine->id);

        if ($filters['date_from']) {
            $itemQuery->whereDate('started_at', '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $itemQuery->whereDate('started_at', '<=', $filters['date_to']);
        }
        if ($filters['product_id']) {
            $itemQuery->where('product_id', $filters['product_id']);
        }
        if ($filters['status']) {
            $itemQuery->where('status', $filters['status']);
        }

        $items = $itemQuery->orderByDesc('started_at')->orderByDesc('id')->get();

        $statusLabels = [
            'running'     => 'Running',
            'transferred' => 'Transferred',
            'removed'     => 'Removed',
        ];

        $rows = collect();
        $totalDuration = 0;
        $totalQty = 0.0;
        $ongoingCount = 0;

        foreach ($items as $item) {
            $durationSeconds = null;
            if ($item->started_at) {
                $end = $item->ended_at ?? now();
                $durationSeconds = max(0, $end->timestamp - $item->started_at->timestamp);
            }
            if ($item->status === 'running') {
                $ongoingCount++;
            }
            $totalDuration += (int) ($durationSeconds ?? 0);
            $totalQty += (float) ($item->qty_produced ?? 0);

            $unit = $item->product->unit->name ?? ($item->product->unit_type ? strtoupper($item->product->unit_type) : 'Pc');

            $rows->push([
                'id'               => 'run-' . $item->id,
                'source'           => 'run',
                'product'          => $productLabel($item->product, $item->variant),
                'batch_no'         => $item->batch->batch_no ?? '—',
                'started_at'       => $item->started_at ? $item->started_at->format('d M Y, h:i A') : '—',
                'ended_at'         => $item->ended_at ? $item->ended_at->format('d M Y, h:i A') : null,
                'duration_seconds' => $durationSeconds,
                'duration'         => $this->formatMachineDuration($durationSeconds),
                'is_live'          => $item->status === 'running',
                'qty_produced'     => round((float) ($item->qty_produced ?? 0), 3),
                'unit'             => $unit,
                'status'           => $item->status,
                'status_label'     => $statusLabels[$item->status] ?? ucfirst((string) $item->status),
                'started_by'       => $item->starter->name ?? 'System',
                'ended_by'         => $item->ender->name ?? null,
                'remarks'          => $item->remarks,
                'from_stage'       => null,
                'to_stage'         => null,
                'sort_ts'          => $item->started_at ? $item->started_at->timestamp : 0,
            ]);
        }

        // Legacy fallback: machine logs that are not linked to a run record
        // (e.g. batches assigned to the machine through the old flow).
        if (!$filters['status']) {
            $linkedBatchIds = MachineRunningItem::where('machine_id', $machine->id)
                ->whereNotNull('batch_id')
                ->pluck('batch_id')
                ->unique()
                ->all();

            $logQuery = BatchRoutingLog::with(['batch.product', 'batch.variant', 'batch.machine', 'container', 'warehouse', 'mover'])
                ->where('machine_id', $machine->id)
                ->where(function ($q) use ($linkedBatchIds) {
                    if (!empty($linkedBatchIds)) {
                        $q->whereNull('batch_id')->orWhereNotIn('batch_id', $linkedBatchIds);
                    }
                });

            if ($filters['date_from']) {
                $logQuery->whereDate('moved_at', '>=', $filters['date_from']);
            }
            if ($filters['date_to']) {
                $logQuery->whereDate('moved_at', '<=', $filters['date_to']);
            }
            if ($filters['product_id']) {
                $logQuery->whereHas('batch', fn ($q) => $q->where('product_id', $filters['product_id']));
            }

            $logs = $logQuery->orderByDesc('moved_at')->orderByDesc('id')->get();

            foreach ($logs as $log) {
                $batch = $log->batch;
                $product = $batch
                    ? $productLabel($batch->product, $batch->variant)
                    : '—';

                $batchStatus = '—';
                if ($batch) {
                    if ($batch->status === 'completed') {
                        $batchStatus = 'Completed (Warehouse)';
                    } elseif ((int) $batch->machine_id === (int) $machine->id) {
                        $batchStatus = 'On Machine';
                    } elseif ($batch->machine) {
                        $batchStatus = 'Moved to ' . $batch->machine->name;
                    } else {
                        $batchStatus = 'In WIP (No Machine)';
                    }
                }

                $rows->push([
                    'id'               => 'log-' . $log->id,
                    'source'           => 'legacy',
                    'product'          => $product,
                    'batch_no'         => $batch ? $batch->batch_no : '—',
                    'started_at'       => $log->moved_at ? $log->moved_at->format('d M Y, h:i A') : '—',
                    'ended_at'         => null,
                    'duration_seconds' => null,
                    'duration'         => null,
                    'is_live'          => false,
                    'qty_produced'     => round((float) $log->qty_moved, 3),
                    'unit'             => $batch ? $batch->unit : '',
                    'status'           => 'legacy',
                    'status_label'     => $batchStatus,
                    'started_by'       => $log->mover->name ?? 'System',
                    'ended_by'         => null,
                    'remarks'          => $log->remarks,
                    'from_stage'       => $log->from_stage ? ProductionStage::nameOf($log->from_stage) : 'Production Start',
                    'to_stage'         => ProductionStage::nameOf($log->to_stage),
                    'sort_ts'          => $log->moved_at ? $log->moved_at->timestamp : 0,
                ]);
            }
        }

        $rows = $rows->sortByDesc('sort_ts')->values()->map(function ($row) {
            unset($row['sort_ts']);
            return $row;
        });

        return [
            'machine' => [
                'id'            => $machine->id,
                'name'          => $machine->name,
                'code'          => $machine->code,
                'capacity_note' => $machine->capacity_note,
                'status'        => $machine->status,
                'default_stage' => $machine->defaultStageName(),
            ],
            'filters' => $filters,
            'products' => $products,
            'rows'    => $rows->values(),
            'totals'  => [
                'total_runs'             => $items->count(),
                'total_qty'              => round($totalQty, 3),
                'total_duration_seconds' => $totalDuration,
                'total_duration'         => $this->formatMachineDuration($totalDuration) ?? '0s',
                'ongoing_count'          => $ongoingCount,
                'legacy_entries'         => $rows->where('source', 'legacy')->count(),
            ],
        ];
    }
}
