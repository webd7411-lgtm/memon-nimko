<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\DepartmentPackingMaterialStock;
use App\Models\DepartmentRawMaterialStock;
use App\Models\PackingMaterial;
use App\Models\PackingMaterialIssue;
use App\Models\PackingMaterialStock;
use App\Models\RawMaterial;
use App\Models\RawMaterialIssue;
use App\Models\RawMaterialStock;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialIssueController extends Controller
{
    public function index(Request $request)
    {
        $branchId = is_all_branches() ? null : active_branch_id();

        $dateFrom = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo   = $request->input('date_to', now()->toDateString());

        $query = RawMaterialIssue::with(['department', 'warehouse', 'creator'])
            ->withCount('items')
            ->whereBetween('issue_date', [$dateFrom, $dateTo]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('raw_material_id')) {
            $query->whereHas('items', function ($q) use ($request) {
                $q->where('raw_material_id', $request->raw_material_id);
            });
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('issue_no', 'like', "%{$s}%")
                  ->orWhere('notes', 'like', "%{$s}%")
                  ->orWhereHas('department', fn ($dq) => $dq->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('items.rawMaterial', fn ($mq) => $mq->where('name', 'like', "%{$s}%"));
            });
        }

        $stats = [
            'count'       => (clone $query)->count(),
            'value'       => (float) (clone $query)->sum('total_value'),
            'departments' => (clone $query)->distinct()->count('department_id'),
        ];

        $issues = $query->orderBy('issue_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(25)
            ->withQueryString();

        $departments = Department::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $materials = RawMaterial::orderBy('name')->get();

        return view('admin_panel.material_issues.index', compact(
            'issues',
            'departments',
            'materials',
            'stats',
            'dateFrom',
            'dateTo'
        ));
    }

    public function create()
    {
        $branchId = active_branch_id();

        $departments = Department::active()
            ->where('branch_id', $branchId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::where('branch_id', $branchId)
            ->orderBy('warehouse_name')
            ->get();

        $materials = RawMaterial::orderBy('name')->get();

        $packingMaterials = PackingMaterial::orderBy('name')->get();

        $rawMaterialOptions = $materials->map(function (RawMaterial $m) {
            return [
                'id'                => 'raw:' . $m->id,
                'type'              => 'raw',
                'name'              => $m->name,
                'unit'              => $m->unit ?: 'unit',
                'consumption_unit'  => $m->consumption_unit ?: ($m->unit ?: 'unit'),
                'factor'            => (float) ($m->conversion_factor ?: 1),
                'rate'              => (float) $m->lastPurchaseCost(),
            ];
        })->values();
        $packingMaterialOptions = $packingMaterials->map(function (PackingMaterial $m) {
            return [
                'id'               => 'packing:' . $m->id,
                'type'             => 'packing',
                'name'             => $m->name,
                'unit'             => $m->unit ?: 'unit',
                'consumption_unit' => $m->consumption_unit ?: ($m->unit ?: 'unit'),
                'factor'           => (float) ($m->conversion_factor ?: 1),
                'rate'             => (float) $m->lastPurchaseCost(),
            ];
        })->values();
        $materialOptions = $rawMaterialOptions->concat($packingMaterialOptions)->values();

        return view('admin_panel.material_issues.create', compact(
            'departments',
            'warehouses',
            'materials',
            'packingMaterials',
            'materialOptions'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'issue_date'               => 'required|date',
            'from_warehouse'           => 'required|string',
            'department_id'            => 'required|exists:departments,id',
            'notes'                    => 'nullable|string|max:1000',
            'items'                    => 'required|array|min:1',
            'items.*.raw_material_id'  => 'required|string',
            'items.*.qty'              => 'required|numeric|min:0.0001',
            'items.*.rate'             => 'required|numeric|min:0',
        ]);

        $department = Department::findOrFail($validated['department_id']);
        $branchId = (int) ($department->branch_id ?: active_branch_id());

        $warehouseId = null;
        if ($validated['from_warehouse'] !== 'main') {
            $warehouse = Warehouse::find($validated['from_warehouse']);
            if (!$warehouse) {
                throw ValidationException::withMessages([
                    'from_warehouse' => 'Selected warehouse was not found.',
                ]);
            }
            if ($warehouse->branch_id && (int) $warehouse->branch_id !== $branchId) {
                throw ValidationException::withMessages([
                    'from_warehouse' => 'Selected warehouse does not belong to the department branch.',
                ]);
            }
            $warehouseId = (int) $warehouse->id;
        }

        DB::beginTransaction();

        try {
            $prepared = [];
            $materialKeys = [];

            foreach ($validated['items'] as $line) {
                $reference = $this->resolveMaterialReference($line['raw_material_id']);
                $material = $reference['material'];
                $isPacking = $reference['type'] === 'packing';
                $materialKey = $reference['type'] . ':' . $reference['id'];
                if (isset($materialKeys[$materialKey])) {
                    throw ValidationException::withMessages([
                        'items' => 'Same material cannot be added twice in one issue. Please merge the quantities.',
                    ]);
                }
                $materialKeys[$materialKey] = true;

                $factor = (float) ($material->conversion_factor ?: 1);
                if ($factor <= 0) {
                    $factor = 1;
                }

                $qty = (float) $line['qty'];
                $rate = (float) $line['rate'];
                $qtyStock = round($qty * $factor, 4);

                $sourceQuery = ($isPacking
                    ? PackingMaterialStock::where('packing_material_id', $material->id)
                    : RawMaterialStock::where('raw_material_id', $material->id))
                    ->where('branch_id', $branchId);

                if ($warehouseId) {
                    $sourceQuery->where('warehouse_id', $warehouseId);
                } else {
                    $sourceQuery->where(function ($q) {
                        $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                    });
                }

                $source = $sourceQuery->lockForUpdate()->first();
                $availableStock = $source ? (float) $source->qty : 0;
                $availableQty = $factor > 0 ? round($availableStock / $factor, 4) : $availableStock;

                if ($availableStock + 0.0001 < $qtyStock) {
                    throw ValidationException::withMessages([
                        'items' => 'Insufficient stock for ' . $material->name . '. Available: '
                            . format_stock_qty($availableQty) . ' ' . ($material->unit ?: 'unit')
                            . ', required: ' . format_stock_qty($qty) . ' ' . ($material->unit ?: 'unit') . '.',
                    ]);
                }

                $prepared[] = [
                    'material'   => $material,
                    'is_packing' => $isPacking,
                    'source'     => $source,
                    'qty'        => $qty,
                    'qty_stock'  => $qtyStock,
                    'factor'     => $factor,
                    'rate'       => $rate,
                    'value'      => round($qty * $rate, 2),
                ];

            }

            $rawIssue = null;
            $packingIssue = null;
            $rawRows = collect($prepared)->where('is_packing', false);
            $packingRows = collect($prepared)->where('is_packing', true);

            if ($rawRows->isNotEmpty()) {
                $rawIssue = RawMaterialIssue::create([
                    'issue_no'          => RawMaterialIssue::generateIssueNo(),
                    'issue_date'        => $validated['issue_date'],
                    'branch_id'         => $branchId,
                    'from_warehouse_id' => $warehouseId,
                    'department_id'     => $department->id,
                    'total_qty'         => round($rawRows->sum('qty'), 4),
                    'total_value'       => round($rawRows->sum('value'), 2),
                    'notes'             => $validated['notes'] ?? null,
                    'created_by'        => Auth::id(),
                ]);
            }

            if ($packingRows->isNotEmpty()) {
                $packingIssue = PackingMaterialIssue::create([
                    'issue_no'          => PackingMaterialIssue::generateIssueNo(),
                    'issue_date'        => $validated['issue_date'],
                    'branch_id'         => $branchId,
                    'from_warehouse_id' => $warehouseId,
                    'department_id'     => $department->id,
                    'total_qty'         => round($packingRows->sum('qty'), 4),
                    'total_value'       => round($packingRows->sum('value'), 2),
                    'notes'             => $validated['notes'] ?? null,
                    'created_by'        => Auth::id(),
                ]);
            }

            foreach ($prepared as $row) {
                if ($row['is_packing']) {
                    $packingIssue->items()->create([
                        'issue_id'            => $packingIssue->id,
                        'packing_material_id' => $row['material']->id,
                        'unit'                => $row['material']->unit ?: 'unit',
                        'conversion_factor'   => $row['factor'],
                        'qty'                 => $row['qty'],
                        'qty_stock'           => $row['qty_stock'],
                        'rate'                => $row['rate'],
                        'value'               => $row['value'],
                        'notes'               => null,
                    ]);
                } else {
                    $rawIssue->items()->create([
                        'raw_material_id'   => $row['material']->id,
                        'unit'              => $row['material']->unit ?: 'unit',
                        'conversion_factor' => $row['factor'],
                        'qty'               => $row['qty'],
                        'qty_stock'         => $row['qty_stock'],
                        'rate'              => $row['rate'],
                        'value'             => $row['value'],
                    ]);
                }

                // Deduct from warehouse / main store
                if ($row['source']) {
                    $row['source']->qty = max(0, (float) $row['source']->qty - $row['qty_stock']);
                    $row['source']->save();
                }

                // Add to department stock
                if ($row['is_packing']) {
                    $deptStock = DepartmentPackingMaterialStock::where('branch_id', $branchId)
                        ->where('department_id', $department->id)
                        ->where('packing_material_id', $row['material']->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$deptStock) {
                        $deptStock = DepartmentPackingMaterialStock::create([
                            'branch_id'           => $branchId,
                            'department_id'       => $department->id,
                            'packing_material_id' => $row['material']->id,
                            'qty'                 => 0,
                            'avg_rate'            => 0,
                        ]);
                    }
                } else {
                    $deptStock = DepartmentRawMaterialStock::where('branch_id', $branchId)
                        ->where('department_id', $department->id)
                        ->where('raw_material_id', $row['material']->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$deptStock) {
                        $deptStock = DepartmentRawMaterialStock::create([
                            'branch_id'       => $branchId,
                            'department_id'   => $department->id,
                            'raw_material_id' => $row['material']->id,
                            'qty'             => 0,
                        ]);
                    }
                }

                $oldQtyStock = (float) $deptStock->qty;
                $oldQtyPurchase = $row['factor'] > 0 ? ($oldQtyStock / $row['factor']) : $oldQtyStock;
                $oldRate = (float) ($deptStock->avg_rate ?? 0);
                if ($oldRate <= 0 && $oldQtyPurchase > 0) {
                    $oldRate = (float) $row['rate'];
                }
                $oldValue = $oldQtyPurchase * $oldRate;
                $newValue = $oldValue + $row['value'];
                $newQtyStock = $oldQtyStock + $row['qty_stock'];
                $newQtyPurchase = $row['factor'] > 0 ? ($newQtyStock / $row['factor']) : $newQtyStock;

                $deptStock->qty = $newQtyStock;
                $deptStock->avg_rate = $newQtyPurchase > 0 ? round($newValue / $newQtyPurchase, 4) : 0;
                $deptStock->save();
            }

            DB::commit();

            $issue = $rawIssue ?: $packingIssue;

            return redirect()
                ->route('material-issues.index')
                ->with('success', 'Material issue ' . $issue->issue_no . ' saved successfully.');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Material issue failed: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $issue = RawMaterialIssue::with(['items.rawMaterial', 'department', 'warehouse', 'creator', 'branch'])
            ->findOrFail($id);

        if (!is_all_branches() && $issue->branch_id && (int) $issue->branch_id !== active_branch_id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access.'], 403);
        }

        return response()->json([
            'success' => true,
            'issue'   => [
                'id'            => $issue->id,
                'issue_no'      => $issue->issue_no,
                'issue_date'    => $issue->issue_date ? $issue->issue_date->format('d M Y') : '',
                'department'    => $issue->department->name ?? 'Deleted Department',
                'from_store'    => $issue->warehouse->warehouse_name ?? 'Main Store',
                'branch'        => $issue->branch->name ?? '',
                'total_qty'     => (float) $issue->total_qty,
                'total_value'   => (float) $issue->total_value,
                'notes'         => $issue->notes,
                'created_by'    => $issue->creator->name ?? 'System',
                'created_at'    => $issue->created_at ? $issue->created_at->format('d M Y, h:i A') : '',
            ],
            'items' => $issue->items->map(function ($item) {
                return [
                    'raw_material'      => $item->rawMaterial->name ?? 'Deleted Material',
                    'unit'              => $item->unit ?: ($item->rawMaterial->unit ?? 'unit'),
                    'qty'               => (float) $item->qty,
                    'rate'              => (float) $item->rate,
                    'value'             => (float) $item->value,
                    'conversion_factor' => (float) $item->conversion_factor,
                ];
            })->values(),
        ]);
    }

    public function destroy($id)
    {
        $issue = RawMaterialIssue::with('items')->findOrFail($id);

        if (!is_all_branches() && $issue->branch_id && (int) $issue->branch_id !== active_branch_id()) {
            abort(403, 'Unauthorized access.');
        }

        DB::beginTransaction();

        try {
            $departmentId = (int) $issue->department_id;
            $branchId = (int) ($issue->branch_id ?: active_branch_id());
            $warehouseId = $issue->from_warehouse_id ? (int) $issue->from_warehouse_id : null;

            foreach ($issue->items as $item) {
                $deptStock = DepartmentRawMaterialStock::where('branch_id', $branchId)
                    ->where('department_id', $departmentId)
                    ->where('raw_material_id', $item->raw_material_id)
                    ->lockForUpdate()
                    ->first();

                if (!$deptStock || (float) $deptStock->qty + 0.0001 < (float) $item->qty_stock) {
                    throw ValidationException::withMessages([
                        'items' => 'Cannot delete this issue because some quantity has already been consumed in the department. '
                            . 'Please adjust the department stock first.',
                    ]);
                }

                $itemFactor = (float) ($item->conversion_factor ?: 1);
                if ($itemFactor <= 0) { $itemFactor = 1; }

                $currentQtyStock = (float) $deptStock->qty;
                $currentQtyPurchase = $currentQtyStock / $itemFactor;
                $currentValue = $currentQtyPurchase * (float) ($deptStock->avg_rate ?? 0);
                $removeValue = (float) $item->value;

                $newQtyStock = max(0, $currentQtyStock - (float) $item->qty_stock);
                $newQtyPurchase = $newQtyStock / $itemFactor;
                $newValue = max(0, $currentValue - $removeValue);

                $deptStock->qty = $newQtyStock;
                $deptStock->avg_rate = $newQtyPurchase > 0 ? round($newValue / $newQtyPurchase, 4) : 0;
                $deptStock->save();

                $sourceQuery = RawMaterialStock::where('raw_material_id', $item->raw_material_id)
                    ->where('branch_id', $branchId);

                if ($warehouseId) {
                    $sourceQuery->where('warehouse_id', $warehouseId);
                } else {
                    $sourceQuery->where(function ($q) {
                        $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                    });
                }

                $source = $sourceQuery->lockForUpdate()->first();

                if ($source) {
                    $source->qty = (float) $source->qty + (float) $item->qty_stock;
                    $source->save();
                } else {
                    RawMaterialStock::create([
                        'raw_material_id' => $item->raw_material_id,
                        'branch_id'       => $branchId,
                        'warehouse_id'    => $warehouseId,
                        'qty'             => (float) $item->qty_stock,
                    ]);
                }
            }

            $issue->delete();
            DB::commit();

            return back()->with('success', 'Material issue deleted and stock reversed successfully.');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Delete failed: ' . $e->getMessage());
        }
    }

    public function availableStock(Request $request)
    {
        $validated = $request->validate([
            'raw_material_id' => 'required|string',
            'warehouse'       => 'required|string',
            'department_id'   => 'nullable|exists:departments,id',
        ]);

        $reference = $this->resolveMaterialReference($validated['raw_material_id']);
        $material = $reference['material'];
        $isPacking = $reference['type'] === 'packing';
        $branchId = $this->resolveBranchId($validated['department_id'] ?? null);

        $factor = (float) ($material->conversion_factor ?: 1);
        if ($factor <= 0) {
            $factor = 1;
        }

        $stockQty = 0.0;

        $stockQuery = $isPacking
            ? PackingMaterialStock::where('packing_material_id', $material->id)
            : RawMaterialStock::where('raw_material_id', $material->id);
        $stockQuery->where('branch_id', $branchId);
        if ($validated['warehouse'] === 'main') {
            $stockQty = (float) $stockQuery
                ->where(function ($q) {
                    $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                })
                ->sum('qty');
        } elseif ($validated['warehouse'] !== '') {
            $stockQty = (float) $stockQuery
                ->where('warehouse_id', (int) $validated['warehouse'])
                ->sum('qty');
        }

        return response()->json([
            'success'          => true,
            'material_id'      => $material->id,
            'material_type'    => $reference['type'],
            'unit'             => $material->unit ?: 'unit',
            'consumption_unit' => $material->consumption_unit ?: ($material->unit ?: 'unit'),
            'factor'           => $factor,
            'rate'             => (float) $material->lastPurchaseCost(),
            'available_stock'  => round($stockQty, 4),
            'available_qty'    => round($stockQty / $factor, 4),
        ]);
    }

    public function departmentStock(Request $request)
    {
        $branchId = is_all_branches() ? null : active_branch_id();

        $query = DepartmentRawMaterialStock::with(['department', 'rawMaterial'])
            ->where('qty', '>', 0.0001);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->whereHas('rawMaterial', function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%");
            });
        }

        $stocks = $query->orderBy('department_id')
            ->orderBy('raw_material_id')
            ->get();

        $deptIds = $stocks->pluck('department_id')->unique()->values();
        $materialIds = $stocks->pluck('raw_material_id')->unique()->values();

        $issuedMap = collect();
        if ($deptIds->isNotEmpty() && $materialIds->isNotEmpty()) {
            $rows = DB::table('raw_material_issue_items as rii')
                ->join('raw_material_issues as ri', 'ri.id', '=', 'rii.issue_id')
                ->whereIn('ri.department_id', $deptIds)
                ->whereIn('rii.raw_material_id', $materialIds)
                ->when($branchId, fn ($q) => $q->where('ri.branch_id', $branchId))
                ->select(
                    'ri.department_id',
                    'rii.raw_material_id',
                    DB::raw('SUM(rii.qty) as issued_qty'),
                    DB::raw('SUM(rii.value) as issued_value'),
                    DB::raw('MAX(ri.issue_date) as last_issue_date')
                )
                ->groupBy('ri.department_id', 'rii.raw_material_id')
                ->get();

            $issuedMap = $rows->keyBy(fn ($r) => $r->department_id . '_' . $r->raw_material_id);
        }

        $totalValue = 0.0;
        $materialCount = 0;
        $departmentCount = 0;

        foreach ($stocks as $stock) {
            $material = $stock->rawMaterial;
            $factor = $material ? (float) ($material->conversion_factor ?: 1) : 1;
            if ($factor <= 0) {
                $factor = 1;
            }

            $key = $stock->department_id . '_' . $stock->raw_material_id;
            $issued = $issuedMap->get($key);

            $stock->factor = $factor;
            $stock->qty_purchase = (float) $stock->qty / $factor;
            $stock->unit = $material->unit ?? 'unit';
            $stock->consumption_unit = $material->consumption_unit ?? ($material->unit ?? 'unit');
            $stock->issued_qty = $issued ? (float) $issued->issued_qty : 0;
            $stock->issued_value = $issued ? (float) $issued->issued_value : 0;
            $stock->last_issue_date = $issued ? $issued->last_issue_date : null;
            $stock->current_rate = ((float) ($stock->avg_rate ?? 0) > 0)
                ? (float) $stock->avg_rate
                : ($material ? (float) $material->lastPurchaseCost() : 0);
            $stock->remaining_value = round($stock->qty_purchase * $stock->current_rate, 2);

            $totalValue += $stock->remaining_value;
            $materialCount++;
        }

        $departmentCount = $stocks->pluck('department_id')->unique()->count();

        $stats = [
            'materials'   => $materialCount,
            'departments' => $departmentCount,
            'value'       => $totalValue,
        ];

        $departments = Department::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin_panel.material_issues.department_stock', compact(
            'stocks',
            'stats',
            'departments'
        ));
    }

    private function resolveMaterialReference($value): array
    {
        $value = trim((string) $value);
        if (preg_match('/^(raw|packing):(\d+)$/', $value, $matches)) {
            $type = $matches[1];
            $id = (int) $matches[2];
        } elseif (ctype_digit($value)) {
            $id = (int) $value;
            $type = RawMaterial::whereKey($id)->exists() ? 'raw' : 'packing';
        } else {
            throw ValidationException::withMessages([
                'items' => "Invalid material id: {$value}",
            ]);
        }

        $material = $type === 'raw'
            ? RawMaterial::find($id)
            : PackingMaterial::find($id);

        if (!$material) {
            throw ValidationException::withMessages([
                'items' => "Invalid material id: {$value}",
            ]);
        }

        return ['type' => $type, 'id' => $id, 'material' => $material];
    }

    private function resolveBranchId(?int $departmentId): int
    {
        if ($departmentId) {
            $department = Department::find($departmentId);
            if ($department && $department->branch_id) {
                return (int) $department->branch_id;
            }
        }

        return active_branch_id();
    }
}
