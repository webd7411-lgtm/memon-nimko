<?php

namespace App\Http\Controllers;

use App\Models\BatchContainer;
use App\Models\BatchRoutingLog;
use App\Models\DepartmentPackingMaterialStock;
use App\Models\PackingMaterial;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\ProductionPackingMaterialUsage;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
            'floor_hold'         => (clone $baseQuery)->where('status', 'in_progress')->where('current_stage', ProductionBatch::STAGE_FLOOR_HOLD)->count(),
            'finishing'          => (clone $baseQuery)->where('status', 'in_progress')->where('current_stage', ProductionBatch::STAGE_FINISHING)->count(),
            'packing'            => (clone $baseQuery)->where('status', 'in_progress')->where('current_stage', ProductionBatch::STAGE_PACKING)->count(),
            'warehouse'          => (clone $baseQuery)->where('current_stage', ProductionBatch::STAGE_WAREHOUSE)->count(),
            'aging_2plus'        => (clone $baseQuery)->where('status', 'in_progress')->whereDate('produced_date', '<=', now()->subDays(2)->toDateString())->count(),
            'finishing_cost'     => round((float) (clone $baseQuery)->sum('finishing_cost'), 2),
            'packing_cost'       => round((float) (clone $baseQuery)->sum('packing_cost'), 2),
            'total_routing_cost' => round((float) (clone $baseQuery)->sum('total_routing_cost'), 2),
        ];

        $query = ProductionBatch::with([
            'product.unit',
            'variant',
            'container',
            'warehouse',
            'productionEntry',
            'creator',
            'currentDepartment',
            'costEntries.department',
        ]);

        if (!is_all_branches()) {
            $query->where('branch_id', active_branch_id());
        }

        if ($request->filled('stage') && $request->stage !== 'all') {
            $query->where('current_stage', $request->stage);
        }

        if ($request->filled('department_id') && $request->department_id !== 'all') {
            if ($request->department_id === 'unassigned') {
                $query->whereNull('current_department_id');
            } else {
                $query->where('current_department_id', (int) $request->department_id);
            }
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
        $departments = \App\Models\Department::active()
            ->when(!is_all_branches(), fn ($q) => $q->where('branch_id', active_branch_id()))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $departmentCounts = (clone $baseQuery)
            ->where('status', 'in_progress')
            ->whereNotNull('current_department_id')
            ->selectRaw('current_department_id, COUNT(*) as total')
            ->groupBy('current_department_id')
            ->pluck('total', 'current_department_id');

        $kpis['unassigned'] = (clone $baseQuery)
            ->where('status', 'in_progress')
            ->whereNull('current_department_id')
            ->count();

        $brands = \App\Models\Brand::orderBy('name')->get();

        return view('admin_panel.production.batch_routing', compact(
            'batches',
            'kpis',
            'containers',
            'activeContainers',
            'warehouses',
            'products',
            'departments',
            'departmentCounts',
            'brands'
        ));
    }

    public function transition(Request $request, $id)
    {
        $request->validate([
            'to_stage'      => 'nullable|in:floor_hold,finishing,packing,warehouse,department,shop',
            'destination'   => 'nullable|in:department,warehouse,shop',
            'to_department_id' => 'nullable|integer',
            'qty_moved'     => 'required|numeric|min:0.001',
            'container_id'  => 'nullable|exists:batch_containers,id',
            'container_qty' => 'nullable|integer|min:1',
            'warehouse_id'  => 'nullable|exists:warehouses,id',
            'stage_cost'    => 'nullable|numeric|min:0',
            'cost_type'     => 'nullable|string|max:30',
            'department_id' => 'nullable|exists:departments,id',
            'cost_notes'    => 'nullable|string|max:255',
            'remarks'       => 'nullable|string|max:500',
        ]);

        if (!$request->filled('to_stage') && !$request->filled('destination') && !$request->filled('to_department_id')) {
            return response()->json([
                'success' => false,
                'message' => 'Please choose target department or output location.',
            ], 422);
        }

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
            $fromDepartmentId = $batch->current_department_id ? (int) $batch->current_department_id : null;

            $requestedDestination = $request->input('destination');
            if (!$requestedDestination) {
                $requestedDestination = match ($request->input('to_stage')) {
                    ProductionBatch::STAGE_WAREHOUSE => 'warehouse',
                    'shop' => 'shop',
                    'department' => 'department',
                    ProductionBatch::STAGE_FLOOR_HOLD,
                    ProductionBatch::STAGE_FINISHING,
                    ProductionBatch::STAGE_PACKING => 'department',
                    default => 'department',
                };
            }

            $toDepartment = null;
            if ($requestedDestination === 'department') {
                if ($request->filled('to_department_id')) {
                    $toDepartment = \App\Models\Department::find((int) $request->to_department_id);
                } elseif ($request->filled('to_stage')) {
                    // Backward-compatible mapping for legacy fixed stage requests.
                    $targetType = match ($request->input('to_stage')) {
                        ProductionBatch::STAGE_FINISHING => \App\Models\Department::TYPE_FINISHING,
                        ProductionBatch::STAGE_PACKING => \App\Models\Department::TYPE_PACKAGING,
                        default => \App\Models\Department::TYPE_PRODUCTION,
                    };

                    $deptQuery = \App\Models\Department::active()->where('type', $targetType);
                    if ($batch->branch_id) {
                        $deptQuery->where(function ($q) use ($batch) {
                            $q->where('branch_id', $batch->branch_id)->orWhereNull('branch_id');
                        });
                    }
                    $toDepartment = $deptQuery->orderBy('sort_order')->first();
                }

                if (!$toDepartment) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Please select a valid target department.',
                    ], 422);
                }

                if ($toDepartment->branch_id && $batch->branch_id && (int) $toDepartment->branch_id !== (int) $batch->branch_id) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Target department does not belong to this batch branch.',
                    ], 422);
                }
            }

            $isFinishedTransfer = in_array($requestedDestination, ['warehouse', 'shop'], true)
                || $request->input('to_stage') === ProductionBatch::STAGE_WAREHOUSE
                || $request->input('to_stage') === 'shop';

            if ($requestedDestination === 'department') {
                $toStage = match ($toDepartment?->type) {
                    \App\Models\Department::TYPE_FINISHING => ProductionBatch::STAGE_FINISHING,
                    \App\Models\Department::TYPE_PACKAGING => ProductionBatch::STAGE_PACKING,
                    \App\Models\Department::TYPE_PRODUCTION => ProductionBatch::STAGE_FLOOR_HOLD,
                    default => ProductionBatch::STAGE_FLOOR_HOLD,
                };
            } else {
                $toStage = $isFinishedTransfer ? ProductionBatch::STAGE_WAREHOUSE : ProductionBatch::STAGE_FLOOR_HOLD;
            }

            // Normalize legacy fixed-stage requests if no department was explicitly chosen.
            if ($requestedDestination === 'department' && $request->filled('to_stage') && !$request->filled('to_department_id')) {
                $toStage = in_array($request->input('to_stage'), [
                    ProductionBatch::STAGE_FLOOR_HOLD,
                    ProductionBatch::STAGE_FINISHING,
                    ProductionBatch::STAGE_PACKING,
                ], true) ? $request->input('to_stage') : $toStage;
            }

            $containerId = $request->filled('container_id') ? (int) $request->container_id : $batch->container_id;
            $containerQty = $request->filled('container_qty') ? (int) $request->container_qty : $batch->container_qty;
            $targetWarehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : $batch->warehouse_id;
            if ($requestedDestination === 'shop') {
                $targetWarehouseId = null;
            }

            $stageCost = round((float) ($request->input('stage_cost', 0) ?? 0), 2);
            $costType = $request->input('cost_type') ?: $this->inferCostType($fromStage, $toStage);
            $costNotes = $request->filled('cost_notes') ? trim($request->cost_notes) : null;
            $costDepartmentId = $request->filled('department_id')
                ? (int) $request->department_id
                : ($fromDepartmentId ?: ($toDepartment?->id ? (int) $toDepartment->id : null));

            if ($toStage === ProductionBatch::STAGE_WAREHOUSE) {
                if ($isFullMove) {
                    $stockQtyToAdd = max(0, round($batch->qty_stock_total - $batch->qty_stock_warehouse, 3));
                } else {
                    $ratio = $batch->qty_total > 0 ? ($qtyMoved / $batch->qty_total) : 0;
                    $stockQtyToAdd = round($ratio * $batch->qty_stock_total, 3);
                }

                // Add to Finished Goods Stock
                $stockQuery = Stock::where('product_id', $batch->product_id)
                    ->where('branch_id', $batch->branch_id);

                if ($targetWarehouseId) {
                    $stockQuery->where('warehouse_id', $targetWarehouseId);
                } else {
                    $stockQuery->whereNull('warehouse_id');
                }

                if ($batch->variant_id) {
                    $stockQuery->where('variant_id', $batch->variant_id);
                } else {
                    $stockQuery->whereNull('variant_id');
                }

                $stock = $stockQuery->first();

                $totalCostBeforeStage = (float) ($batch->total_cost ?? 0);
                $batchStockTotal = (float) ($batch->qty_stock_total ?? 0);
                if ($batchStockTotal <= 0) {
                    $batchStockTotal = (float) ($batch->qty_total ?? 0);
                }

                $incomingCostPerStockUnit = 0.0;
                if ($stockQtyToAdd > 0) {
                    $incomingCostPerStockUnit =
                        ($batchStockTotal > 0 ? $totalCostBeforeStage / $batchStockTotal : 0)
                        + ($stageCost > 0 ? $stageCost / $stockQtyToAdd : 0);
                }

                if ($stock) {
                    $oldQty = (float) $stock->qty;
                    $oldCost = (float) ($stock->cost_price ?? 0);
                    $newQty = $oldQty + $stockQtyToAdd;

                    $stock->qty = $newQty;
                    if ($newQty > 0) {
                        $stock->cost_price = round(
                            (($oldQty * $oldCost) + ($stockQtyToAdd * $incomingCostPerStockUnit)) / $newQty,
                            4
                        );
                    }
                    $stock->save();
                } else {
                    Stock::create([
                        'product_id'   => $batch->product_id,
                        'variant_id'   => $batch->variant_id,
                        'branch_id'    => $batch->branch_id,
                        'warehouse_id' => $targetWarehouseId,
                        'qty'          => $stockQtyToAdd,
                        'cost_price'   => round($incomingCostPerStockUnit, 4),
                    ]);
                }

                $batch->qty_wip = $isFullMove ? 0 : max(0, round($batch->qty_wip - $qtyMoved, 3));
                $batch->qty_warehouse = round($batch->qty_warehouse + $qtyMoved, 3);
                $batch->qty_stock_warehouse = round($batch->qty_stock_warehouse + $stockQtyToAdd, 3);
                $batch->warehouse_id = $targetWarehouseId;

                if ($stageCost > 0) {
                    $this->applyStageCost($batch, $stageCost, $costType);
                    $this->syncRoutingCostToProduction($batch, $stageCost);
                    $this->recordCostLedger($batch, $stageCost, $costType, $costDepartmentId, $costNotes, 'transition');
                }

                if ($batch->qty_wip <= 0.0001) {
                    $batch->qty_wip = 0;
                    $batch->current_stage = ProductionBatch::STAGE_WAREHOUSE;
                    $batch->status = 'completed';
                }

                $batch->save();

                BatchRoutingLog::create([
                    'batch_id'        => $batch->id,
                    'from_stage'      => $fromStage,
                    'to_stage'        => $toStage,
                    'from_department_id' => $fromDepartmentId,
                    'to_department_id'   => $toDepartment ? (int) $toDepartment->id : null,
                    'department_id'      => $costDepartmentId,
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
                    'success' => true,
                    'message' => $isFullMove
                        ? 'Batch moved to Warehouse and stock updated!'
                        : "Partial quantity ({$qtyMoved} {$batch->unit}) moved to Warehouse and stock updated!",
                ]);
            }

            // Moving between WIP stages (floor_hold, finishing, packing)
            if ($isFullMove) {
                $batch->current_stage = $toStage;
                $batch->current_department_id = $toDepartment ? (int) $toDepartment->id : null;
                $batch->container_id = $containerId;
                $batch->container_qty = $containerQty;
                $batch->warehouse_id = $targetWarehouseId;
                if ($stageCost > 0) {
                    $this->applyStageCost($batch, $stageCost, $costType);
                    $this->syncRoutingCostToProduction($batch, $stageCost);
                    $this->recordCostLedger($batch, $stageCost, $costType, $costDepartmentId, $costNotes, 'transition');
                }
                $batch->save();

                BatchRoutingLog::create([
                    'batch_id'        => $batch->id,
                    'from_stage'      => $fromStage,
                    'to_stage'        => $toStage,
                    'from_department_id' => $fromDepartmentId,
                    'to_department_id'   => $toDepartment ? (int) $toDepartment->id : null,
                    'department_id'      => $costDepartmentId,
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
                    'success' => true,
                    'message' => 'Batch stage updated to ' . $batch->stageLabel($toStage) . '.',
                ]);
            }

            // Partial WIP split: keep remaining qty on current batch, create split batch at target stage
            $ratio = $batch->qty_total > 0 ? ($qtyMoved / $batch->qty_total) : 0;
            $stockPortion = round($ratio * $batch->qty_stock_total, 3);
            $splitFinCost = round($ratio * (float)$batch->finishing_cost, 4);
            $splitPackCost = round($ratio * (float)$batch->packing_cost, 4);
            $splitOtherCost = round($ratio * (float)$batch->other_routing_cost, 4);
            $splitMaterialCost = round($ratio * (float)$batch->material_cost, 4);
            $splitLabourCost = round($ratio * (float)$batch->labour_cost, 4);
            $splitExtraCost = round($ratio * (float)$batch->extra_cost, 4);
            $splitTotalCost = round($ratio * (float)$batch->total_cost, 4);
            $splitRoutingCost = round($splitFinCost + $splitPackCost + $splitOtherCost, 4);
            $existingCostEntries = \App\Models\BatchCostEntry::where('batch_id', $batch->id)->get();

            $batch->qty_total = max(0, round($batch->qty_total - $qtyMoved, 3));
            $batch->qty_stock_total = max(0, round($batch->qty_stock_total - $stockPortion, 3));
            $batch->qty_wip = max(0, round($batch->qty_wip - $qtyMoved, 3));
            $batch->finishing_cost = max(0, round((float)$batch->finishing_cost - $splitFinCost, 4));
            $batch->packing_cost = max(0, round((float)$batch->packing_cost - $splitPackCost, 4));
            $batch->other_routing_cost = max(0, round((float)$batch->other_routing_cost - $splitOtherCost, 4));
            $batch->material_cost = max(0, round((float)$batch->material_cost - $splitMaterialCost, 4));
            $batch->labour_cost = max(0, round((float)$batch->labour_cost - $splitLabourCost, 4));
            $batch->extra_cost = max(0, round((float)$batch->extra_cost - $splitExtraCost, 4));
            $this->recalcBatchCost($batch);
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
                'total_routing_cost'       => $splitRoutingCost,
                'material_cost'            => $splitMaterialCost,
                'labour_cost'              => $splitLabourCost,
                'extra_cost'               => $splitExtraCost,
                'department_costs'         => $splitRoutingCost,
                'total_cost'               => $splitTotalCost,
                'cost_per_unit'            => $qtyMoved > 0 ? round($splitTotalCost / $qtyMoved, 4) : 0,
                'current_stage'            => $toStage,
                'current_department_id'    => $toDepartment ? (int) $toDepartment->id : null,
                'container_id'             => $containerId,
                'container_qty'            => $containerQty,
                'status'                   => 'in_progress',
                'notes'                    => 'Split from ' . $batch->batch_no . ($request->remarks ? ' — ' . $request->remarks : ''),
                'created_by'               => Auth::id(),
            ]);

            // Split already-added per-department cost ledger entries proportionally.
            foreach ($existingCostEntries as $entry) {
                $moveAmount = round((float) $entry->amount * $ratio, 4);
                if ($moveAmount <= 0) {
                    continue;
                }

                $originalAmount = (float) $entry->amount;
                $entry->amount = max(0, round($originalAmount - $moveAmount, 4));
                $entry->save();

                $copy = $entry->replicate();
                $copy->id = null;
                $copy->batch_id = $splitBatch->id;
                $copy->amount = $moveAmount;
                $copy->created_at = now();
                $copy->updated_at = now();
                $copy->save();
            }

            if ($stageCost > 0) {
                $this->applyStageCost($splitBatch, $stageCost, $costType);
                $splitBatch->save();
                $this->syncRoutingCostToProduction($splitBatch, $stageCost);
                $this->recordCostLedger($splitBatch, $stageCost, $costType, $costDepartmentId, $costNotes, 'transition');
            }

            BatchRoutingLog::create([
                'batch_id'        => $batch->id,
                'from_stage'      => $fromStage,
                'to_stage'        => $toStage,
                'from_department_id' => $fromDepartmentId,
                'to_department_id'   => $toDepartment ? (int) $toDepartment->id : null,
                'department_id'      => $costDepartmentId,
                'container_id'    => $containerId,
                'container_qty'   => $containerQty,
                'qty_moved'       => $qtyMoved,
                'stock_qty_moved' => 0,
                'warehouse_id'    => $targetWarehouseId,
                'remarks'         => 'Split ' . $qtyMoved . ' ' . $batch->unit . ' into ' . $splitBatch->batch_no . ($request->remarks ? ' (' . $request->remarks . ')' : ''),
                'moved_by'        => Auth::id(),
                'moved_at'        => now(),
            ]);

            BatchRoutingLog::create([
                'batch_id'        => $splitBatch->id,
                'from_stage'      => $fromStage,
                'to_stage'        => $toStage,
                'from_department_id' => $fromDepartmentId,
                'to_department_id'   => $toDepartment ? (int) $toDepartment->id : null,
                'department_id'      => $costDepartmentId,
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
                'success' => true,
                'message' => "Split {$qtyMoved} {$batch->unit} into new batch {$splitBatch->batch_no} at " . $splitBatch->stageLabel($toStage) . '.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating batch: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function consumeMaterials(Request $request, $id)
    {
        $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'raw_material_id' => 'required|array|min:1',
            'raw_material_id.*' => 'required|exists:raw_materials,id',
            'qty' => 'required|array',
            'qty.*' => 'required|numeric|min:0.0001',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $batch = ProductionBatch::lockForUpdate()->findOrFail($id);
            if ($batch->status === 'completed' || (float)$batch->qty_wip <= 0) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'This batch has no remaining WIP.'], 422);
            }

            $departmentId = $request->filled('department_id')
                ? (int) $request->department_id
                : ($batch->current_department_id ? (int) $batch->current_department_id : null);

            if (!$departmentId) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'No current/selected department found.'], 422);
            }

            $department = \App\Models\Department::findOrFail($departmentId);
            if ($department->branch_id && $batch->branch_id && (int) $department->branch_id !== (int) $batch->branch_id) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Department does not belong to this batch branch.'], 422);
            }

            $notes = $request->filled('notes') ? trim($request->notes) : null;
            $branchId = (int) ($batch->branch_id ?: active_branch_id());
            $addedCost = 0.0;

            foreach ($request->raw_material_id as $index => $rawMaterialId) {
                $qtyPurchase = (float) ($request->qty[$index] ?? 0);
                if ($qtyPurchase <= 0) {
                    continue;
                }

                $material = \App\Models\RawMaterial::findOrFail($rawMaterialId);
                $factor = (float) ($material->conversion_factor ?: 1);
                if ($factor <= 0) { $factor = 1; }

                $qtyStock = round($qtyPurchase * $factor, 4);
                $deptStock = \App\Models\DepartmentRawMaterialStock::where('raw_material_id', $material->id)
                    ->where('department_id', $departmentId)
                    ->where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->first();

                $available = $deptStock ? (float) $deptStock->qty : 0;
                if ($available + 0.0001 < $qtyStock) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient stock in ' . $department->name . ' for ' . $material->name
                            . '. Available: ' . number_format($available, 4) . ' ' . ($material->consumption_unit ?: $material->unit)
                            . ', required: ' . number_format($qtyStock, 4) . '.',
                    ], 422);
                }

                $ratePerPurchaseUnit = (float) ($deptStock->avg_rate ?? 0);
                if ($ratePerPurchaseUnit <= 0) {
                    $ratePerPurchaseUnit = (float) $material->lastPurchaseCost();
                }

                $value = round($qtyPurchase * $ratePerPurchaseUnit, 4);
                $addedCost += $value;

                $deptStock->qty = max(0, (float) $deptStock->qty - $qtyStock);
                $deptStock->save();

                if ($batch->production_entry_id) {
                    DB::table('production_raw_material_usage')->insert([
                        'production_entry_id' => $batch->production_entry_id,
                        'raw_material_id'     => $material->id,
                        'ingredient_product_id' => null,
                        'qty_used'            => $qtyStock,
                        'cost_per_unit'       => $ratePerPurchaseUnit,
                        'total_cost'          => $value,
                        'branch_id'           => $branchId,
                        'department_id'       => $departmentId,
                        'stock_source'        => 'department',
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]);
                }

                $this->recordCostLedger($batch, $value, 'material', $departmentId, $notes ?: ('Material used in ' . $department->name . ': ' . $material->name), 'department_material');
            }

            $batch->material_cost = round((float)$batch->material_cost + $addedCost, 4);
            $this->recalcBatchCost($batch);
            $batch->save();

            if ($addedCost > 0 && $batch->production_entry_id) {
                $item = DB::table('production_entry_items')->where('id', $batch->production_entry_item_id)->first()
                    ?: DB::table('production_entry_items')->where('production_entry_id', $batch->production_entry_id)->orderBy('id')->first();

                if ($item) {
                    DB::table('production_entry_items')->where('id', $item->id)->update([
                        'rm_cost'   => round((float)($item->rm_cost ?? 0) + $addedCost, 2),
                        'total_cost'=> round((float)($item->total_cost ?? 0) + $addedCost, 2),
                        'updated_at'=> now(),
                    ]);
                }

                $entry = DB::table('production_entries')->where('id', $batch->production_entry_id)->first();
                if ($entry) {
                    DB::table('production_entries')->where('id', $entry->id)->update([
                        'raw_material_cost' => round((float)($entry->raw_material_cost ?? 0) + $addedCost, 2),
                        'production_cost'   => round((float)($entry->production_cost ?? 0) + $addedCost, 2),
                        'updated_at'        => now(),
                    ]);
                }
            }

            BatchRoutingLog::create([
                'batch_id'        => $batch->id,
                'from_stage'      => $batch->current_stage,
                'to_stage'        => $batch->current_stage,
                'from_department_id' => $departmentId,
                'to_department_id'   => $departmentId,
                'department_id'      => $departmentId,
                'qty_moved'       => 0,
                'stock_qty_moved' => 0,
                'warehouse_id'    => $batch->warehouse_id,
                'cost_type'       => 'material',
                'stage_cost'      => round($addedCost, 2),
                'cost_notes'      => $notes,
                'remarks'         => 'Department raw materials consumed in ' . $department->name . ': Rs ' . number_format($addedCost, 2),
                'moved_by'        => Auth::id(),
                'moved_at'        => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Department materials consumed. Added cost: Rs ' . number_format($addedCost, 2) . '.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error consuming materials: ' . $e->getMessage()], 500);
        }
    }

    public function addCost(Request $request, $id)
    {
        $request->validate([
            'cost_type'  => 'required|string|max:30',
            'stage_cost' => 'required|numeric|min:0.01',
            'department_id' => 'nullable|exists:departments,id',
            'cost_notes' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            $batch = ProductionBatch::lockForUpdate()->findOrFail($id);
            $cost = round((float) $request->stage_cost, 2);
            $costType = $request->cost_type;
            $costNotes = $request->filled('cost_notes') ? trim($request->cost_notes) : null;
            $departmentId = $request->filled('department_id')
                ? (int) $request->department_id
                : ($batch->current_department_id ? (int) $batch->current_department_id : null);

            $this->applyStageCost($batch, $cost, $costType);
            $batch->save();

            $this->syncRoutingCostToProduction($batch, $cost);
            $this->recordCostLedger($batch, $cost, $costType, $departmentId, $costNotes, 'add_cost');

            BatchRoutingLog::create([
                'batch_id'        => $batch->id,
                'from_stage'      => $batch->current_stage,
                'to_stage'        => $batch->current_stage,
                'from_department_id' => $batch->current_department_id,
                'to_department_id'   => $batch->current_department_id,
                'department_id'      => $departmentId,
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

    public function packingMaterialOptions($id)
    {
        $batch = ProductionBatch::findOrFail($id);
        $departmentId = $batch->current_department_id ? (int) $batch->current_department_id : null;

        if (!$departmentId) {
            return response()->json([
                'items' => [],
                'message' => 'Is batch ka koi department set nahi hai. Pehle batch ko department me move karein.',
            ]);
        }

        $rows = DepartmentPackingMaterialStock::with('packingMaterial')
            ->where('branch_id', $batch->branch_id)
            ->where('department_id', $departmentId)
            ->where('qty', '>', 0)
            ->get();

        return response()->json([
            'items' => $rows->map(function ($row) {
                $factor = (float) ($row->packingMaterial->conversion_factor ?: 1);
                if ($factor <= 0) {
                    $factor = 1;
                }

                return [
                    'id'    => $row->packing_material_id,
                    'name'  => $row->packingMaterial->name ?? 'Packing Material',
                    'unit'  => $row->packingMaterial->unit ?? 'unit',
                    'qty'   => round((float) $row->qty / $factor, 4),
                    'rate'  => (float) ($row->avg_rate ?: ($row->packingMaterial->initial_price ?? 0)),
                    'stock' => (float) $row->qty,
                ];
            })->values(),
        ]);
    }

    public function consumePackingMaterials(Request $request, $id)
    {
        $request->validate([
            'department_id'          => 'nullable|exists:departments,id',
            'packing_material_id'    => 'required|array|min:1',
            'packing_material_id.*'  => 'required|exists:packing_materials,id',
            'qty'                    => 'required|array|min:1',
            'qty.*'                  => 'required|numeric|min:0.0001',
            'notes'                  => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $batch = ProductionBatch::lockForUpdate()->findOrFail($id);
            if ($batch->status === 'completed' || (float) $batch->qty_wip <= 0) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'This batch has no remaining WIP.'], 422);
            }

            $departmentId = $request->filled('department_id')
                ? (int) $request->department_id
                : ($batch->current_department_id ? (int) $batch->current_department_id : null);

            if (!$departmentId) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'No current/selected department found.'], 422);
            }

            $branchId = (int) ($batch->branch_id ?: active_branch_id());
            $notes = $request->filled('notes') ? trim($request->notes) : null;
            $totalCost = 0.0;

            foreach ($request->packing_material_id as $index => $materialId) {
                $qtyPurchase = (float) ($request->qty[$index] ?? 0);
                if ($qtyPurchase <= 0) {
                    continue;
                }

                $material = PackingMaterial::findOrFail($materialId);
                $factor = (float) ($material->conversion_factor ?: 1);
                if ($factor <= 0) {
                    $factor = 1;
                }
                $qtyStock = round($qtyPurchase * $factor, 4);

                $deptStock = DepartmentPackingMaterialStock::where('packing_material_id', $material->id)
                    ->where('department_id', $departmentId)
                    ->where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->first();

                $available = $deptStock ? (float) $deptStock->qty : 0;
                if ($available + 0.0001 < $qtyStock) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient packing material stock for ' . $material->name
                            . '. Available: ' . number_format($factor > 0 ? $available / $factor : $available, 4)
                            . ' ' . ($material->unit ?: 'unit') . ', required: ' . number_format($qtyPurchase, 4) . '.',
                    ], 422);
                }

                $rate = (float) ($deptStock->avg_rate ?? 0);
                if ($rate <= 0) {
                    $rate = (float) $material->lastPurchaseCost();
                }

                $value = round($qtyPurchase * $rate, 2);
                $totalCost += $value;

                $deptStock->qty = max(0, (float) $deptStock->qty - $qtyStock);
                $deptStock->save();

                ProductionPackingMaterialUsage::create([
                    'branch_id'           => $branchId,
                    'production_entry_id' => $batch->production_entry_id,
                    'batch_id'            => $batch->id,
                    'department_id'       => $departmentId,
                    'packing_material_id' => $material->id,
                    'qty_used'            => $qtyPurchase,
                    'cost_per_unit'       => $rate,
                    'total_cost'          => $value,
                    'notes'               => $notes,
                    'created_by'          => Auth::id(),
                ]);
            }

            if ($totalCost > 0) {
                $this->applyStageCost($batch, $totalCost, 'packing');
                $batch->save();
                $this->syncRoutingCostToProduction($batch, $totalCost);
                $this->recordCostLedger($batch, $totalCost, 'packing', $departmentId, $notes, 'packing_consumption');
            }

            BatchRoutingLog::create([
                'batch_id'           => $batch->id,
                'from_stage'         => $batch->current_stage,
                'to_stage'           => $batch->current_stage,
                'from_department_id' => $departmentId,
                'to_department_id'   => $departmentId,
                'department_id'      => $departmentId,
                'qty_moved'          => 0,
                'stock_qty_moved'    => 0,
                'remarks'            => 'Packing material consumed: Rs ' . number_format($totalCost, 2)
                    . ($notes ? ' (' . $notes . ')' : ''),
                'moved_by'           => Auth::id(),
                'moved_at'           => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Packing material consumed. Cost Rs ' . number_format($totalCost, 2) . ' added to batch.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Packing material consume failed: ' . $e->getMessage()], 500);
        }
    }

    private function inferCostType(?string $fromStage, string $toStage): string
    {
        if ($toStage === ProductionBatch::STAGE_PACKING || ($fromStage === ProductionBatch::STAGE_PACKING && $toStage === ProductionBatch::STAGE_WAREHOUSE)) {
            return 'packing';
        }
        if ($toStage === ProductionBatch::STAGE_FINISHING || $fromStage === ProductionBatch::STAGE_FINISHING) {
            return 'finishing';
        }
        return 'other';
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

        $this->recalcBatchCost($batch);
    }

    private function recalcBatchCost(ProductionBatch $batch): void
    {
        $routingTotal = round(
            (float)$batch->finishing_cost + (float)$batch->packing_cost + (float)$batch->other_routing_cost,
            2
        );

        $batch->total_routing_cost = $routingTotal;
        $batch->department_costs = $routingTotal;
        $batch->total_cost = round(
            (float)$batch->material_cost + (float)$batch->labour_cost + (float)$batch->extra_cost + $routingTotal,
            4
        );
        $batch->cost_per_unit = (float)$batch->qty_total > 0
            ? round((float)$batch->total_cost / (float)$batch->qty_total, 4)
            : 0;
    }

    private function recordCostLedger(
        ProductionBatch $batch,
        float $amount,
        string $costType,
        ?int $departmentId,
        ?string $notes = null,
        string $sourceType = 'routing',
        ?int $sourceId = null
    ): void {
        if ($amount <= 0) {
            return;
        }

        \App\Models\BatchCostEntry::create([
            'batch_id'    => $batch->id,
            'department_id' => $departmentId,
            'cost_type'   => $costType ?: 'other',
            'amount'      => round($amount, 4),
            'notes'       => $notes,
            'source_type' => $sourceType,
            'source_id'   => $sourceId,
            'created_by'  => Auth::id(),
        ]);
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
            'logs.fromDepartment',
            'logs.toDepartment',
            'logs.department',
            'costEntries.department',
        ])->findOrFail($id);

        $logs = $batch->logs->map(function ($log) use ($batch) {
            return [
                'id'            => $log->id,
                'from_stage'    => $log->from_stage ? $batch->stageLabel($log->from_stage) : 'Production Start',
                'to_stage'      => $batch->stageLabel($log->to_stage),
                'to_stage_key'  => $log->to_stage,
                'from_department' => $log->fromDepartment->name ?? null,
                'to_department'   => $log->toDepartment->name ?? null,
                'department'      => $log->department->name ?? null,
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
                'current_stage' => $batch->currentDepartment->name ?? $batch->stageLabel(),
                'current_department' => $batch->currentDepartment->name ?? null,
                'material_cost'     => (float)$batch->material_cost,
                'labour_cost'       => (float)$batch->labour_cost,
                'extra_cost'        => (float)$batch->extra_cost,
                'total_cost'        => (float)$batch->total_cost,
                'cost_per_unit'     => (float)$batch->cost_per_unit,
                'department_costs'  => (float)$batch->department_costs,
                'container'          => $batch->container ? $batch->container->name : '—',
                'container_qty'      => $batch->container_qty,
                'finishing_cost'     => (float)$batch->finishing_cost,
                'packing_cost'       => (float)$batch->packing_cost,
                'other_routing_cost' => (float)$batch->other_routing_cost,
                'total_routing_cost' => (float)$batch->total_routing_cost,
            ],
            'logs' => $logs,
            'cost_entries' => $batch->costEntries->map(function ($entry) {
                return [
                    'id'         => $entry->id,
                    'department' => $entry->department->name ?? null,
                    'cost_type'  => $entry->cost_type,
                    'amount'     => (float) $entry->amount,
                    'notes'      => $entry->notes,
                    'source_type'=> $entry->source_type,
                ];
            })->values(),
        ]);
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

    /**
     * Self Packing: Pack available WIP batch stock into bags for a selected Brand,
     * record Damage/Wastage (disposed), and move Remaining stock to Leftover Ledger or keep in WIP.
     */
    public function selfPacking(Request $request, $id)
    {
        $request->validate([
            'brand_id'         => 'required|exists:brands,id',
            'bag_weight_kg'    => 'required|numeric|min:0.001',
            'bags_count'       => 'required|integer|min:1',
            'damage_qty'       => 'nullable|numeric|min:0',
            'remaining_action' => 'nullable|in:leftover,keep',
            'notes'            => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $batch = ProductionBatch::lockForUpdate()->findOrFail($id);
            $availableQty = (float) $batch->qty_wip;

            if ($availableQty <= 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Is batch me koi remaining WIP stock available nahi hai.',
                ], 422);
            }

            $brand = \App\Models\Brand::findOrFail($request->brand_id);
            $bagWeight = (float) $request->bag_weight_kg;
            $bagsCount = (int) $request->bags_count;
            $packedQty = round($bagWeight * $bagsCount, 3);
            $damageQty = round((float) ($request->damage_qty ?? 0), 3);
            $remainingAction = $request->input('remaining_action', 'leftover');

            if (($packedQty + $damageQty) > ($availableQty + 0.0001)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Packed ({$packedQty}) + Damage ({$damageQty}) available stock ({$availableQty}) se zyada nahi ho sakta.",
                ], 422);
            }

            $remainingQty = max(0, round($availableQty - $packedQty - $damageQty, 3));
            $branchId = $batch->branch_id ?: active_branch_id();

            // Record Damage / Wastage in Leftover Ledger as disposed
            if ($damageQty > 0) {
                \App\Models\ProductionLeftover::create([
                    'leftover_no'         => \App\Models\ProductionLeftover::generateLeftoverNo(),
                    'branch_id'           => $branchId,
                    'batch_id'            => $batch->id,
                    'product_id'          => $batch->product_id,
                    'variant_id'          => $batch->variant_id,
                    'department_id'       => $batch->current_department_id,
                    'leftover_date'       => now()->toDateString(),
                    'unit'                => $batch->unit ?: 'KG',
                    'qty'                 => $damageQty,
                    'qty_stock'           => $damageQty,
                    'reason'              => 'wastage',
                    'status'              => \App\Models\ProductionLeftover::STATUS_DISPOSED,
                    'notes'               => "Self Packing Damage ({$brand->name}): " . ($request->notes ?? ''),
                    'created_by'          => Auth::id(),
                ]);
            }

            // Record Remaining stock in Leftover Ledger as available (if selected)
            $leftoverNo = null;
            if ($remainingQty > 0 && $remainingAction === 'leftover') {
                $lo = \App\Models\ProductionLeftover::create([
                    'leftover_no'         => \App\Models\ProductionLeftover::generateLeftoverNo(),
                    'branch_id'           => $branchId,
                    'batch_id'            => $batch->id,
                    'product_id'          => $batch->product_id,
                    'variant_id'          => $batch->variant_id,
                    'department_id'       => $batch->current_department_id,
                    'leftover_date'       => now()->toDateString(),
                    'unit'                => $batch->unit ?: 'KG',
                    'qty'                 => $remainingQty,
                    'qty_stock'           => $remainingQty,
                    'reason'              => 'packing_remaining',
                    'status'              => \App\Models\ProductionLeftover::STATUS_AVAILABLE,
                    'notes'               => "Self Packing Remaining ({$brand->name} - {$bagsCount} bags x {$bagWeight} KG). " . ($request->notes ?? ''),
                    'created_by'          => Auth::id(),
                ]);
                $leftoverNo = $lo->leftover_no;
            }

            // Update batch remaining WIP qty & status
            if ($remainingAction === 'leftover' || $remainingQty <= 0) {
                $batch->qty_wip = 0;
                $batch->status = 'completed';
            } else {
                $batch->qty_wip = $remainingQty;
            }
            $batch->save();

            // Log self packing action
            $summaryNote = "Self Packing — Brand: {$brand->name} | {$bagsCount} bags × {$bagWeight} KG = {$packedQty} KG";
            if ($damageQty > 0) $summaryNote .= " | Damage: {$damageQty} KG";
            if ($remainingQty > 0) {
                $summaryNote .= $leftoverNo
                    ? " | Leftover ({$leftoverNo}): {$remainingQty} KG"
                    : " | Remaining in WIP: {$remainingQty} KG";
            }
            if ($request->filled('notes')) $summaryNote .= " | " . trim($request->notes);

            BatchRoutingLog::create([
                'production_batch_id' => $batch->id,
                'branch_id'           => $branchId,
                'from_stage'          => $batch->current_stage,
                'to_stage'            => $batch->current_stage,
                'from_department_id'  => $batch->current_department_id,
                'to_department_id'    => $batch->current_department_id,
                'qty_moved'           => $packedQty,
                'notes'               => $summaryNote,
                'moved_by'            => Auth::id(),
                'moved_at'            => now(),
            ]);

            DB::commit();

            return response()->json([
                'success'       => true,
                'message'       => "Self Packing saved! {$bagsCount} bags × {$bagWeight} KG ({$packedQty} KG) packed for {$brand->name}."
                    . ($damageQty > 0 ? " Damage: {$damageQty} KG." : '')
                    . ($leftoverNo ? " Remaining {$remainingQty} KG moved to Leftover ({$leftoverNo})." : ''),
                'packed_qty'    => $packedQty,
                'damage_qty'    => $damageQty,
                'remaining_qty' => $remainingQty,
                'leftover_no'   => $leftoverNo,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Self Packing error: ' . $e->getMessage(),
            ], 500);
        }
    }
}
