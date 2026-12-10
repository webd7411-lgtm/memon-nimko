<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\DepartmentPackingMaterialStock;
use App\Models\PackingMaterial;
use App\Models\PackingMaterialIssue;
use App\Models\PackingMaterialPurchase;
use App\Models\PackingMaterialStock;
use App\Models\ProductionPackingMaterialUsage;
use App\Models\Vendor;
use App\Models\VendorLedger;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackingMaterialController extends Controller
{
    public function index(Request $request)
    {
        $branchId = is_all_branches() ? null : active_branch_id();

        $materials = PackingMaterial::with(['stocks'])
            ->orderBy('name')
            ->get();

        $purchaseQuery = PackingMaterialPurchase::with(['items.packingMaterial', 'warehouse', 'vendor', 'creator']);
        $issueQuery = PackingMaterialIssue::with(['items.packingMaterial', 'department', 'warehouse', 'creator']);
        $deptStockQuery = DepartmentPackingMaterialStock::with(['department', 'packingMaterial'])->where('qty', '>', 0);
        $usageQuery = ProductionPackingMaterialUsage::with(['packingMaterial', 'department', 'batch'])->orderByDesc('id');

        if ($branchId) {
            $purchaseQuery->where('branch_id', $branchId);
            $issueQuery->where('branch_id', $branchId);
            $deptStockQuery->where('branch_id', $branchId);
            $usageQuery->where('branch_id', $branchId);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $purchaseQuery->where(function ($q) use ($s) {
                $q->where('invoice_no', 'like', "%{$s}%")
                    ->orWhere('vendor_name', 'like', "%{$s}%");
            });
            $issueQuery->where(function ($q) use ($s) {
                $q->where('issue_no', 'like', "%{$s}%")
                    ->orWhereHas('department', fn ($dq) => $dq->where('name', 'like', "%{$s}%"));
            });
        }

        $purchases = $purchaseQuery->orderByDesc('id')->limit(300)->get();
        $issues = $issueQuery->orderByDesc('id')->limit(300)->get();
        $deptStocks = $deptStockQuery->orderBy('department_id')->orderBy('packing_material_id')->get();
        $usage = $usageQuery->limit(100)->get();

        $departments = Department::active()
            ->when($branchId, fn ($q) => $q->where(function ($qq) use ($branchId) {
                $qq->where('branch_id', $branchId)->orWhereNull('branch_id');
            }))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('warehouse_name')
            ->get();

        $vendors = Vendor::orderBy('name')->get();

        $activeTab = $request->get('tab', 'materials');

        $summary = [
            'materials'      => $materials->count(),
            'stock_value'    => $materials->sum(fn ($m) => $m->currentStock(null, $branchId) * (float) ($m->initial_price ?? 0)),
            'issued_value'   => (float) PackingMaterialIssue::when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('total_value'),
            'dept_available' => (float) DepartmentPackingMaterialStock::when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('qty'),
        ];

        return view('admin_panel.packing_materials.index', compact(
            'materials',
            'purchases',
            'issues',
            'deptStocks',
            'usage',
            'departments',
            'warehouses',
            'vendors',
            'activeTab',
            'summary'
        ));
    }

    public function storeMaterial(Request $request)
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:255',
            'code'              => 'nullable|string|max:80|unique:packing_materials,code',
            'unit'              => 'required|string|max:50',
            'consumption_unit'  => 'nullable|string|max:50',
            'conversion_factor' => 'nullable|numeric|min:0.0001',
            'alert_qty'         => 'nullable|numeric|min:0',
            'initial_price'     => 'nullable|numeric|min:0',
            'notes'             => 'nullable|string|max:2000',
        ]);

        PackingMaterial::create([
            'name'              => $validated['name'],
            'code'              => $validated['code'] ?? null,
            'unit'              => $validated['unit'],
            'consumption_unit'  => $validated['consumption_unit'] ?? null,
            'conversion_factor' => $validated['conversion_factor'] ?? 1,
            'alert_qty'         => $validated['alert_qty'] ?? 0,
            'initial_price'     => $validated['initial_price'] ?? 0,
            'notes'             => $validated['notes'] ?? null,
        ]);

        return redirect()->route('packing-materials.index', ['tab' => 'materials'])
            ->with('success', 'Packing material added successfully.');
    }

    public function updateMaterial(Request $request, $id)
    {
        $material = PackingMaterial::findOrFail($id);

        $validated = $request->validate([
            'name'              => 'required|string|max:255',
            'code'              => 'nullable|string|max:80|unique:packing_materials,code,' . $material->id,
            'unit'              => 'required|string|max:50',
            'consumption_unit'  => 'nullable|string|max:50',
            'conversion_factor' => 'nullable|numeric|min:0.0001',
            'alert_qty'         => 'nullable|numeric|min:0',
            'initial_price'     => 'nullable|numeric|min:0',
            'notes'             => 'nullable|string|max:2000',
        ]);

        $material->update([
            'name'              => $validated['name'],
            'code'              => $validated['code'] ?? null,
            'unit'              => $validated['unit'],
            'consumption_unit'  => $validated['consumption_unit'] ?? null,
            'conversion_factor' => $validated['conversion_factor'] ?? 1,
            'alert_qty'         => $validated['alert_qty'] ?? 0,
            'initial_price'     => $validated['initial_price'] ?? 0,
            'notes'             => $validated['notes'] ?? null,
        ]);

        return redirect()->route('packing-materials.index', ['tab' => 'materials'])
            ->with('success', 'Packing material updated successfully.');
    }

    public function destroyMaterial($id)
    {
        $material = PackingMaterial::findOrFail($id);

        if ($material->issueItems()->exists()) {
            return back()->with('error', 'This packing material has issue history and cannot be deleted.');
        }

        if ($material->totalStock() > 0) {
            return back()->with('error', 'This packing material has stock available. Adjust stock before deleting.');
        }

        $material->delete();

        return back()->with('success', 'Packing material deleted.');
    }

    public function storePurchase(Request $request)
    {
        $validated = $request->validate([
            'date'                  => 'required|date',
            'vendor_name'           => 'required|string|max:255',
            'vendor_id'             => 'nullable|exists:vendors,id',
            'warehouse_id'          => 'nullable|exists:warehouses,id',
            'notes'                 => 'nullable|string|max:2000',
            'packing_material_id'   => 'required|array|min:1',
            'packing_material_id.*' => 'required|exists:packing_materials,id',
            'qty'                   => 'required|array|min:1',
            'qty.*'                 => 'required|numeric|min:0.0001',
            'price_per_unit'        => 'required|array|min:1',
            'price_per_unit.*'      => 'required|numeric|min:0',
        ]);

        $branchId = is_all_branches() ? null : active_branch_id();
        $materialIds = collect($validated['packing_material_id']);
        if ($materialIds->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'packing_material_id' => 'Same packing material cannot be added twice in one purchase.',
            ]);
        }

        DB::beginTransaction();

        try {
            $vendor = !empty($validated['vendor_id'])
                ? Vendor::find($validated['vendor_id'])
                : Vendor::where('name', $validated['vendor_name'])->first();

            $vendorName = $vendor?->name ?: $validated['vendor_name'];
            $warehouseId = $validated['warehouse_id'] ?? null;

            $items = [];
            $totalCost = 0.0;
            foreach ($validated['packing_material_id'] as $i => $materialId) {
                $qty = (float) $validated['qty'][$i];
                $price = (float) $validated['price_per_unit'][$i];
                $total = round($qty * $price, 2);
                $totalCost += $total;

                $items[] = [
                    'packing_material_id' => (int) $materialId,
                    'qty'                 => $qty,
                    'price_per_unit'      => $price,
                    'total'               => $total,
                ];
            }

            $purchase = PackingMaterialPurchase::create([
                'date'         => $validated['date'],
                'invoice_no'   => 'PMP-' . date('Ymd-His'),
                'vendor_id'    => $vendor?->id,
                'vendor_name'  => $vendorName,
                'warehouse_id' => $warehouseId,
                'total_cost'   => round($totalCost, 2),
                'notes'        => $validated['notes'] ?? null,
                'created_by'   => Auth::id(),
                'branch_id'    => $branchId,
            ]);

            if ($vendor) {
                $ledger = VendorLedger::firstOrNew(['vendor_id' => $vendor->id]);
                if (!$ledger->exists) {
                    $ledger->admin_or_user_id = Auth::id();
                    $ledger->opening_balance = $vendor->opening_balance ?? 0;
                    $ledger->closing_balance = $vendor->opening_balance ?? 0;
                    $ledger->previous_balance = 0;
                }
                $ledger->previous_balance = $ledger->closing_balance;
                $ledger->closing_balance += $totalCost;
                $ledger->save();
            }

            foreach ($items as $item) {
                $material = PackingMaterial::findOrFail($item['packing_material_id']);
                $factor = (float) ($material->conversion_factor ?: 1);
                if ($factor <= 0) {
                    $factor = 1;
                }
                $qtyStock = round($item['qty'] * $factor, 4);

                $purchase->items()->create([
                    'packing_material_id' => $material->id,
                    'branch_id'           => $branchId,
                    'qty'                 => $item['qty'],
                    'price_per_unit'      => $item['price_per_unit'],
                    'total'               => $item['total'],
                ]);

                $stockQuery = PackingMaterialStock::where('packing_material_id', $material->id)
                    ->where('branch_id', $branchId);

                if ($warehouseId) {
                    $stockQuery->where('warehouse_id', $warehouseId);
                } else {
                    $stockQuery->where(function ($q) {
                        $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                    });
                }

                $stock = $stockQuery->lockForUpdate()->first();
                if (!$stock) {
                    $stock = PackingMaterialStock::create([
                        'packing_material_id' => $material->id,
                        'branch_id'           => $branchId,
                        'warehouse_id'        => $warehouseId,
                        'qty'                 => 0,
                        'avg_rate'            => 0,
                    ]);
                }

                $oldQtyStock = (float) $stock->qty;
                $oldQtyPurchase = $factor > 0 ? ($oldQtyStock / $factor) : $oldQtyStock;
                $oldValue = $oldQtyPurchase * (float) ($stock->avg_rate ?? 0);
                $newQtyStock = $oldQtyStock + $qtyStock;
                $newQtyPurchase = $factor > 0 ? ($newQtyStock / $factor) : $newQtyStock;
                $newValue = $oldValue + $item['total'];

                $stock->qty = $newQtyStock;
                $stock->avg_rate = $newQtyPurchase > 0 ? round($newValue / $newQtyPurchase, 4) : 0;
                $stock->save();
            }

            DB::commit();

            return redirect()->route('packing-materials.index', ['tab' => 'purchase-history'])
                ->with('success', 'Packing material purchase ' . $purchase->invoice_no . ' saved.');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Purchase save failed: ' . $e->getMessage());
        }
    }

    public function destroyPurchase($id)
    {
        $purchase = PackingMaterialPurchase::with('items')->findOrFail($id);

        if (!is_all_branches() && $purchase->branch_id && (int) $purchase->branch_id !== active_branch_id()) {
            abort(403, 'Unauthorized access.');
        }

        DB::beginTransaction();

        try {
            foreach ($purchase->items as $item) {
                $material = PackingMaterial::find($item->packing_material_id);
                $factor = ($material && (float) $material->conversion_factor > 0)
                    ? (float) $material->conversion_factor
                    : 1;
                $deductQty = (float) $item->qty * $factor;

                $stockQuery = PackingMaterialStock::where('packing_material_id', $item->packing_material_id)
                    ->where('branch_id', $purchase->branch_id);

                if ($purchase->warehouse_id) {
                    $stockQuery->where('warehouse_id', $purchase->warehouse_id);
                } else {
                    $stockQuery->where(function ($q) {
                        $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                    });
                }

                $stock = $stockQuery->lockForUpdate()->first();
                if ($stock) {
                    $stock->qty = max(0, (float) $stock->qty - $deductQty);
                    $stock->save();
                }
            }

            $vendorId = $purchase->vendor_id;
            if (!$vendorId && $purchase->vendor_name) {
                $vendor = Vendor::where('name', $purchase->vendor_name)->first();
                $vendorId = $vendor?->id;
            }
            if ($vendorId) {
                $ledger = VendorLedger::where('vendor_id', $vendorId)->first();
                if ($ledger) {
                    $ledger->previous_balance = $ledger->closing_balance;
                    $ledger->closing_balance -= (float) $purchase->total_cost;
                    $ledger->save();
                }
            }

            $purchase->items()->delete();
            $purchase->delete();

            DB::commit();

            return back()->with('success', 'Packing material purchase deleted and stock reversed.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Delete failed: ' . $e->getMessage());
        }
    }

    public function storeIssue(Request $request)
    {
        $validated = $request->validate([
            'issue_date'                    => 'required|date',
            'from_warehouse'                => 'required|string',
            'department_id'                 => 'required|exists:departments,id',
            'notes'                         => 'nullable|string|max:1000',
            'items'                         => 'required|array|min:1',
            'items.*.packing_material_id'   => 'required|exists:packing_materials,id',
            'items.*.qty'                   => 'required|numeric|min:0.0001',
            'items.*.rate'                  => 'required|numeric|min:0',
        ]);

        $department = Department::findOrFail($validated['department_id']);
        $branchId = (int) ($department->branch_id ?: active_branch_id());

        $warehouseId = null;
        if ($validated['from_warehouse'] !== 'main') {
            $warehouse = Warehouse::find($validated['from_warehouse']);
            if (!$warehouse) {
                throw ValidationException::withMessages(['from_warehouse' => 'Selected warehouse was not found.']);
            }
            if ($warehouse->branch_id && (int) $warehouse->branch_id !== $branchId) {
                throw ValidationException::withMessages([
                    'from_warehouse' => 'Selected warehouse does not belong to the department branch.',
                ]);
            }
            $warehouseId = (int) $warehouse->id;
        }

        $materialIds = collect($validated['items'])->pluck('packing_material_id');
        if ($materialIds->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Same packing material cannot be added twice in one issue.',
            ]);
        }

        DB::beginTransaction();

        try {
            $prepared = [];
            $totalQty = 0.0;
            $totalValue = 0.0;

            foreach ($validated['items'] as $line) {
                $material = PackingMaterial::findOrFail($line['packing_material_id']);
                $factor = (float) ($material->conversion_factor ?: 1);
                if ($factor <= 0) {
                    $factor = 1;
                }

                $qty = (float) $line['qty'];
                $rate = (float) $line['rate'];
                $qtyStock = round($qty * $factor, 4);

                $sourceQuery = PackingMaterialStock::where('packing_material_id', $material->id)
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
                    'material'  => $material,
                    'source'    => $source,
                    'qty'       => $qty,
                    'qty_stock' => $qtyStock,
                    'factor'    => $factor,
                    'rate'      => $rate,
                    'value'     => round($qty * $rate, 2),
                ];

                $totalQty += $qty;
                $totalValue += $qty * $rate;
            }

            $issue = PackingMaterialIssue::create([
                'issue_no'          => PackingMaterialIssue::generateIssueNo(),
                'issue_date'        => $validated['issue_date'],
                'branch_id'         => $branchId,
                'from_warehouse_id' => $warehouseId,
                'department_id'     => $department->id,
                'total_qty'         => round($totalQty, 4),
                'total_value'       => round($totalValue, 2),
                'notes'             => $validated['notes'] ?? null,
                'created_by'        => Auth::id(),
            ]);

            foreach ($prepared as $row) {
                $issue->items()->create([
                    'packing_material_id' => $row['material']->id,
                    'unit'                => $row['material']->unit ?: 'unit',
                    'conversion_factor'   => $row['factor'],
                    'qty'                 => $row['qty'],
                    'qty_stock'           => $row['qty_stock'],
                    'rate'                => $row['rate'],
                    'value'               => $row['value'],
                ]);

                if ($row['source']) {
                    $row['source']->qty = max(0, (float) $row['source']->qty - $row['qty_stock']);
                    $row['source']->save();
                }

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

                $oldQtyStock = (float) $deptStock->qty;
                $oldQtyPurchase = $row['factor'] > 0 ? ($oldQtyStock / $row['factor']) : $oldQtyStock;
                $oldRate = (float) ($deptStock->avg_rate ?? 0);
                if ($oldRate <= 0 && $oldQtyPurchase > 0) {
                    $oldRate = $row['rate'];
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

            return redirect()->route('packing-materials.index', ['tab' => 'department-stock'])
                ->with('success', 'Packing material issue ' . $issue->issue_no . ' saved.');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Issue failed: ' . $e->getMessage());
        }
    }

    public function destroyIssue($id)
    {
        $issue = PackingMaterialIssue::with('items')->findOrFail($id);

        if (!is_all_branches() && $issue->branch_id && (int) $issue->branch_id !== active_branch_id()) {
            abort(403, 'Unauthorized access.');
        }

        DB::beginTransaction();

        try {
            $departmentId = (int) $issue->department_id;
            $branchId = (int) ($issue->branch_id ?: active_branch_id());
            $warehouseId = $issue->from_warehouse_id ? (int) $issue->from_warehouse_id : null;

            foreach ($issue->items as $item) {
                $deptStock = DepartmentPackingMaterialStock::where('branch_id', $branchId)
                    ->where('department_id', $departmentId)
                    ->where('packing_material_id', $item->packing_material_id)
                    ->lockForUpdate()
                    ->first();

                if (!$deptStock || (float) $deptStock->qty + 0.0001 < (float) $item->qty_stock) {
                    throw ValidationException::withMessages([
                        'items' => 'Cannot delete this issue because some quantity has already been consumed in the department.',
                    ]);
                }

                $factor = (float) ($item->conversion_factor ?: 1);
                if ($factor <= 0) {
                    $factor = 1;
                }

                $currentQtyStock = (float) $deptStock->qty;
                $currentQtyPurchase = $currentQtyStock / $factor;
                $currentValue = $currentQtyPurchase * (float) ($deptStock->avg_rate ?? 0);
                $removeValue = (float) $item->value;

                $newQtyStock = max(0, $currentQtyStock - (float) $item->qty_stock);
                $newQtyPurchase = $newQtyStock / $factor;
                $newValue = max(0, $currentValue - $removeValue);

                $deptStock->qty = $newQtyStock;
                $deptStock->avg_rate = $newQtyPurchase > 0 ? round($newValue / $newQtyPurchase, 4) : 0;
                $deptStock->save();

                $sourceQuery = PackingMaterialStock::where('packing_material_id', $item->packing_material_id)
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
                    PackingMaterialStock::create([
                        'packing_material_id' => $item->packing_material_id,
                        'branch_id'           => $branchId,
                        'warehouse_id'        => $warehouseId,
                        'qty'                 => (float) $item->qty_stock,
                        'avg_rate'            => (float) ($item->rate ?? 0),
                    ]);
                }
            }

            $issue->delete();
            DB::commit();

            return back()->with('success', 'Packing material issue deleted and stock reversed.');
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
        $warehouseId = $request->filled('warehouse_id') && $request->warehouse_id !== 'main'
            ? (int) $request->warehouse_id
            : null;
        $branchId = active_branch_id();

        $rows = PackingMaterialStock::with('packingMaterial')
            ->where('branch_id', $branchId)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId),
                fn ($q) => $q->where(function ($qq) {
                    $qq->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                }))
            ->where('qty', '>', 0)
            ->get();

        return response()->json([
            'items' => $rows->map(function ($row) {
                $factor = (float) ($row->packingMaterial->conversion_factor ?: 1);
                if ($factor <= 0) {
                    $factor = 1;
                }
                return [
                    'id'         => $row->packing_material_id,
                    'name'       => $row->packingMaterial->name ?? 'Material',
                    'unit'       => $row->packingMaterial->unit ?? 'unit',
                    'qty_stock'  => (float) $row->qty,
                    'qty'        => round((float) $row->qty / $factor, 4),
                    'rate'       => (float) ($row->avg_rate ?: ($row->packingMaterial->initial_price ?? 0)),
                ];
            })->values(),
        ]);
    }
}
