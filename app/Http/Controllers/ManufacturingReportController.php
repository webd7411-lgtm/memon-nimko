<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ProductionBatch;
use App\Models\RawMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManufacturingReportController extends Controller
{
    public function index(Request $request)
    {
        $branchId = is_all_branches() ? null : active_branch_id();

        return view('admin_panel.manufacturing_reports.index', [
            'materialReport'   => $this->materialConsumptionBalance($request, $branchId),
            'wipReport'        => $this->wipByDepartment($request, $branchId),
            'batchSheet'       => $this->batchCostSheet($request, $branchId),
            'productCosts'     => $this->productActualCostVsSale($request, $branchId),
            'departmentCosts'  => $this->departmentCostSummary($request, $branchId),
            'departments'      => Department::query()
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->orderBy('name')
                ->get(),
            'batches'          => ProductionBatch::query()
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->orderBy('id', 'desc')
                ->take(100)
                ->get(['id', 'batch_no', 'product_id']),
        ]);
    }

    private function materialConsumptionBalance(Request $request, ?int $branchId): array
    {
        $departmentId = $request->filled('material_department_id') ? (int) $request->material_department_id : null;
        $materialId = $request->filled('material_id') ? (int) $request->material_id : null;

        $remainingRows = DB::table('department_raw_material_stocks as drs')
            ->leftJoin('departments as d', 'd.id', '=', 'drs.department_id')
            ->leftJoin('raw_materials as rm', 'rm.id', '=', 'drs.raw_material_id')
            ->when($branchId, fn ($q) => $q->where('drs.branch_id', $branchId))
            ->when($departmentId, fn ($q) => $q->where('drs.department_id', $departmentId))
            ->when($materialId, fn ($q) => $q->where('drs.raw_material_id', $materialId))
            ->select(
                'drs.department_id',
                'drs.raw_material_id',
                'd.id as check_department_id',
                'd.name as department_name',
                'rm.name as material_name',
                'rm.unit',
                'rm.consumption_unit',
                'rm.conversion_factor',
                'drs.qty as remaining_qty',
                'drs.avg_rate'
            )
            ->get();

        $issuedRows = DB::table('raw_material_issue_items as rii')
            ->join('raw_material_issues as ri', 'ri.id', '=', 'rii.issue_id')
            ->leftJoin('departments as d', 'd.id', '=', 'ri.department_id')
            ->leftJoin('raw_materials as rm', 'rm.id', '=', 'rii.raw_material_id')
            ->when($branchId, fn ($q) => $q->where('ri.branch_id', $branchId))
            ->when($departmentId, fn ($q) => $q->where('ri.department_id', $departmentId))
            ->when($materialId, fn ($q) => $q->where('rii.raw_material_id', $materialId))
            ->select(
                'ri.department_id',
                'rii.raw_material_id',
                'd.name as department_name',
                'rm.name as material_name',
                'rm.unit',
                'rm.consumption_unit',
                'rm.conversion_factor',
                DB::raw('SUM(rii.qty_stock) as issued_qty'),
                DB::raw('SUM(rii.value) as issued_value')
            )
            ->groupBy('ri.department_id', 'rii.raw_material_id', 'd.name', 'rm.name', 'rm.unit', 'rm.consumption_unit', 'rm.conversion_factor')
            ->get();

        $consumedRows = DB::table('production_raw_material_usage as pru')
            ->leftJoin('departments as d', 'd.id', '=', 'pru.department_id')
            ->leftJoin('raw_materials as rm', 'rm.id', '=', 'pru.raw_material_id')
            ->whereNotNull('pru.raw_material_id')
            ->when($branchId, fn ($q) => $q->where('pru.branch_id', $branchId))
            ->when($departmentId, fn ($q) => $q->where('pru.department_id', $departmentId))
            ->when($materialId, fn ($q) => $q->where('pru.raw_material_id', $materialId))
            ->select(
                'pru.department_id',
                'pru.raw_material_id',
                'd.name as department_name',
                'rm.name as material_name',
                'rm.unit',
                'rm.consumption_unit',
                'rm.conversion_factor',
                DB::raw('SUM(pru.qty_used) as consumed_qty'),
                DB::raw('SUM(pru.total_cost) as consumed_value')
            )
            ->groupBy('pru.department_id', 'pru.raw_material_id', 'd.name', 'rm.name', 'rm.unit', 'rm.consumption_unit', 'rm.conversion_factor')
            ->get();

        $rows = [];

        $ensure = function (int $deptId, int $materialId, array $meta = []) use (&$rows) {
            $key = $deptId . '_' . $materialId;
            if (!isset($rows[$key])) {
                $factor = (float)($meta['conversion_factor'] ?? 1);
                if ($factor <= 0) { $factor = 1; }
                $rows[$key] = [
                    'department_id'   => $deptId,
                    'raw_material_id' => $materialId,
                    'department'      => $meta['department_name'] ?? '',
                    'material'        => $meta['material_name'] ?? '',
                    'unit'            => $meta['unit'] ?? 'unit',
                    'consumption_unit'=> $meta['consumption_unit'] ?? ($meta['unit'] ?? 'unit'),
                    'factor'          => $factor,
                    'issued_qty'      => 0,
                    'consumed_qty'    => 0,
                    'remaining_qty'   => 0,
                    'issued_value'    => 0,
                    'consumed_value'  => 0,
                    'remaining_value' => 0,
                ];
            }
            return $key;
        };

        foreach ($remainingRows as $r) {
            $key = $ensure((int)$r->department_id, (int)$r->raw_material_id, (array)$r);
            $rows[$key]['department'] = $r->department_name ?: $rows[$key]['department'];
            $rows[$key]['material'] = $r->material_name ?: $rows[$key]['material'];
            $rows[$key]['remaining_qty'] += (float)$r->remaining_qty;
            $factor = (float)($r->conversion_factor ?: 1);
            if ($factor <= 0) { $factor = 1; }
            $rows[$key]['remaining_value'] += (((float)$r->remaining_qty / $factor) * (float)$r->avg_rate);
        }

        foreach ($issuedRows as $r) {
            $key = $ensure((int)$r->department_id, (int)$r->raw_material_id, (array)$r);
            $rows[$key]['issued_qty'] += (float)$r->issued_qty;
            $rows[$key]['issued_value'] += (float)$r->issued_value;
        }

        foreach ($consumedRows as $r) {
            $key = $ensure((int)$r->department_id, (int)$r->raw_material_id, (array)$r);
            $rows[$key]['consumed_qty'] += (float)$r->consumed_qty;
            $rows[$key]['consumed_value'] += (float)$r->consumed_value;
        }

        // Fill blank labels for rows created by issue/consumption maps.
        $deptNames = Department::pluck('name', 'id');
        $materials = RawMaterial::pluck('name', 'id');
        foreach ($rows as &$row) {
            $row['department'] = $row['department'] ?: (string)($deptNames[$row['department_id']] ?? '');
            $row['material'] = $row['material'] ?: (string)($materials[$row['raw_material_id']] ?? '');
        }
        unset($row);

        return array_values($rows);
    }

    private function wipByDepartment(Request $request, ?int $branchId): array
    {
        $query = ProductionBatch::with(['product', 'variant', 'currentDepartment'])
            ->where('status', 'in_progress')
            ->where('qty_wip', '>', 0)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->filled('wip_department_id'), fn ($q) => $q->where('current_department_id', $request->wip_department_id))
            ->orderBy('produced_date', 'asc');

        $batches = $query->get();

        return $batches->map(function ($batch) {
            $days = $batch->produced_date ? (int)$batch->produced_date->diffInDays(now()->startOfDay()) : 0;
            return [
                'batch_no'   => $batch->batch_no,
                'product'    => ($batch->product->item_name ?? 'Unknown') . ($batch->variant ? ' - ' . ($batch->variant->size_label ?: $batch->variant->variant_name) : ''),
                'department' => $batch->currentDepartment->name ?? $batch->stageLabel(),
                'qty_total'  => (float)$batch->qty_total,
                'qty_wip'    => (float)$batch->qty_wip,
                'qty_done'   => (float)$batch->qty_warehouse,
                'unit'       => $batch->unit ?: 'Unit',
                'total_cost' => (float)$batch->total_cost,
                'cost_per_unit' => (float)$batch->cost_per_unit,
                'days'       => $days,
                'produced_date' => $batch->produced_date ? $batch->produced_date->format('d M Y') : '',
            ];
        })->values()->all();
    }

    private function batchCostSheet(Request $request, ?int $branchId): array
    {
        $batchId = $request->filled('batch_id') ? (int)$request->batch_id : null;

        $result = [
            'selected_batch_id' => $batchId,
            'batch'   => null,
            'entries' => [],
            'totals'  => [],
        ];

        if (!$batchId) {
            return $result;
        }

        $batchQuery = ProductionBatch::with(['product', 'variant', 'currentDepartment', 'costEntries.department', 'creator']);
        if ($branchId) { $batchQuery->where('branch_id', $branchId); }
        $batch = $batchQuery->findOrFail($batchId);

        $entries = $batch->costEntries->map(function ($entry) {
            return [
                'department' => $entry->department->name ?? null,
                'cost_type'  => $entry->cost_type,
                'amount'     => (float)$entry->amount,
                'notes'      => $entry->notes,
                'source_type'=> $entry->source_type,
            ];
        })->values()->all();

        $result['batch'] = [
            'batch_no'    => $batch->batch_no,
            'product'     => ($batch->product->item_name ?? 'Unknown') . ($batch->variant ? ' - ' . ($batch->variant->size_label ?: $batch->variant->variant_name) : ''),
            'department'  => $batch->currentDepartment->name ?? $batch->stageLabel(),
            'produced_date' => $batch->produced_date ? $batch->produced_date->format('d M Y') : '',
            'qty_total'   => (float)$batch->qty_total,
            'unit'        => $batch->unit ?: 'Unit',
            'material_cost' => (float)$batch->material_cost,
            'labour_cost'   => (float)$batch->labour_cost,
            'extra_cost'    => (float)$batch->extra_cost,
            'department_costs' => (float)$batch->department_costs,
            'total_cost'    => (float)$batch->total_cost,
            'cost_per_unit' => (float)$batch->cost_per_unit,
            'total_routing_cost' => (float)$batch->total_routing_cost,
        ];
        $result['entries'] = $entries;
        $result['totals'] = [
            'amount' => array_sum(array_column($entries, 'amount')),
        ];

        return $result;
    }

    private function productActualCostVsSale(Request $request, ?int $branchId): array
    {
        $batches = ProductionBatch::with(['product', 'variant'])
            ->where('qty_total', '>', 0)
            ->where('total_cost', '>', 0)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();

        $groups = $batches->groupBy(function ($batch) {
            return $batch->product_id . '_' . ($batch->variant_id ?? 0);
        });

        $rows = [];
        foreach ($groups as $group) {
            /** @var ProductionBatch $first */
            $first = $group->first();
            $product = $first->product;
            $variant = $first->variant;

            $totalQty = (float)$group->sum('qty_total');
            $totalCost = (float)$group->sum('total_cost');
            $actualUnitCost = $totalQty > 0 ? $totalCost / $totalQty : 0;

            $salePrice = $variant && (float)($variant->price ?? 0) > 0
                ? (float)$variant->price
                : (float)($product->price ?? 0);

            $margin = $salePrice - $actualUnitCost;
            $marginPct = $salePrice > 0 ? ($margin / $salePrice) * 100 : 0;

            $rows[] = [
                'product'      => $product->item_name ?? 'Unknown',
                'variant'      => $variant ? ($variant->size_label ?: $variant->variant_name) : null,
                'produced_qty' => $totalQty,
                'total_cost'   => $totalCost,
                'actual_cost'  => $actualUnitCost,
                'sale_price'   => $salePrice,
                'margin'       => $margin,
                'margin_pct'   => $marginPct,
                'unit'         => $first->unit ?: 'Unit',
            ];
        }

        usort($rows, fn ($a, $b) => strcmp($a['product'], $b['product']));
        return $rows;
    }

    private function departmentCostSummary(Request $request, ?int $branchId): array
    {
        $query = DB::table('batch_cost_entries as bce')
            ->leftJoin('departments as d', 'd.id', '=', 'bce.department_id')
            ->leftJoin('production_batches as pb', 'pb.id', '=', 'bce.batch_id')
            ->when($branchId, fn ($q) => $q->where('pb.branch_id', $branchId))
            ->select(
                'bce.department_id',
                DB::raw("COALESCE(d.name, 'Unassigned') as department"),
                DB::raw("COALESCE(bce.cost_type, 'other') as cost_type"),
                DB::raw('SUM(bce.amount) as amount')
            )
            ->groupBy('bce.department_id', 'd.name', 'bce.cost_type')
            ->orderBy('department')
            ->orderBy('cost_type');

        $rows = $query->get();

        $summary = [];
        foreach ($rows as $row) {
            $key = (string)($row->department_id ?? 0);
            if (!isset($summary[$key])) {
                $summary[$key] = ['department' => $row->department, 'total' => 0];
            }
            $summary[$key][$row->cost_type] = (float)$row->amount;
            $summary[$key]['total'] += (float)$row->amount;
        }

        return array_values($summary);
    }
}
