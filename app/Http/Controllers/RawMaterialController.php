<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\PackingMaterial;
use App\Models\PackingMaterialPurchase;
use App\Models\PackingMaterialStock;
use App\Models\RawMaterial;
use App\Models\RawMaterialPurchase;
use App\Models\RawMaterialPurchaseItem;
use App\Models\RawMaterialPurchaseReturn;
use App\Models\RawMaterialPurchaseReturnItem;
use App\Models\RawMaterialStock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\Vendor;
use App\Models\VendorLedger;
use App\Models\VendorPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use function active_branch_id;
use function is_all_branches;

class RawMaterialController extends Controller
{
    // ==================== RAW MATERIALS CRUD ====================
    public function index(Request $request)
    {
        $branchId = is_all_branches() ? null : active_branch_id();

        // Date and Time filters (Default: Today from 00:00 to 23:59)
        $startDate = $request->input('start_date', date('Y-m-d'));
        $startTime = $request->input('start_time', '00:00');
        $endDate   = $request->input('end_date', date('Y-m-d'));
        $endTime   = $request->input('end_time', '23:59');

        $sTime = strlen($startTime) == 5 ? $startTime . ':00' : $startTime;
        $eTime = strlen($endTime) == 5 ? $endTime . ':59' : $endTime;
        $startDT = $startDate . ' ' . $sTime;
        $endDT   = $endDate . ' ' . $eTime;

        $materialsQuery = RawMaterial::with(['stocks' => function($q) use ($branchId) {
            if ($branchId) $q->where('branch_id', $branchId);
        }, 'stocks.warehouse']);

        $materials = $materialsQuery->orderBy('name')->get();
        $materialIds = $materials->pluck('id')->toArray();

        // 1. Current Live Branch Stock from DB (consumption units)
        $liveStockQuery = RawMaterialStock::whereIn('raw_material_id', $materialIds)
            ->where(function($q) {
                $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
            });
        if ($branchId) {
            $liveStockQuery->where('branch_id', $branchId);
        }
        $liveStocks = $liveStockQuery->select('raw_material_id', DB::raw('SUM(qty) as total_qty'))
            ->groupBy('raw_material_id')
            ->pluck('total_qty', 'raw_material_id')
            ->toArray();

        // 2. Purchases AFTER endDT (for backward balance calculation)
        $purchAfterQuery = DB::table('raw_material_purchase_items as rmpi')
            ->join('raw_material_purchases as rmp', 'rmp.id', '=', 'rmpi.purchase_id')
            ->whereIn('rmpi.raw_material_id', $materialIds)
            ->where(function($q) {
                $q->whereNull('rmp.warehouse_id')->orWhere('rmp.warehouse_id', 0);
            })
            ->where(DB::raw("COALESCE(rmp.created_at, CONCAT(rmp.date, ' 00:00:00'))"), '>', $endDT);
        if ($branchId) {
            $purchAfterQuery->where('rmp.branch_id', $branchId);
        }
        $purchAfter = $purchAfterQuery->select('rmpi.raw_material_id', DB::raw('SUM(rmpi.qty) as total_qty'))
            ->groupBy('rmpi.raw_material_id')
            ->pluck('total_qty', 'rmpi.raw_material_id')
            ->toArray();

        // 2b. Returns AFTER endDT (for backward balance calculation)
        $returnAfterQuery = DB::table('raw_material_purchase_return_items as rmri')
            ->join('raw_material_purchase_returns as rmr', 'rmr.id', '=', 'rmri.purchase_return_id')
            ->whereIn('rmri.raw_material_id', $materialIds)
            ->where(function($q) {
                $q->whereNull('rmr.warehouse_id')->orWhere('rmr.warehouse_id', 0);
            })
            ->where(DB::raw("COALESCE(rmr.created_at, CONCAT(rmr.return_date, ' 00:00:00'))"), '>', $endDT);
        if ($branchId) {
            $returnAfterQuery->where('rmr.branch_id', $branchId);
        }
        $returnAfter = $returnAfterQuery->select('rmri.raw_material_id', DB::raw('SUM(rmri.qty) as total_qty'))
            ->groupBy('rmri.raw_material_id')
            ->pluck('total_qty', 'rmri.raw_material_id')
            ->toArray();

        // 3. Usages AFTER endDT (for backward balance calculation)
        $usageAfterQuery = DB::table('production_raw_material_usage as prmu')
            ->join('production_entries as pe', 'pe.id', '=', 'prmu.production_entry_id')
            ->whereIn('prmu.raw_material_id', $materialIds)
            ->where(function($q) {
                $q->whereNull('pe.warehouse_id')->orWhere('pe.warehouse_id', 0);
            })
            ->where(DB::raw("COALESCE(prmu.created_at, CONCAT(pe.production_date, ' 00:00:00'))"), '>', $endDT);
        if ($branchId) {
            $usageAfterQuery->where(function($q) use ($branchId) {
                $q->where('prmu.branch_id', $branchId)->orWhere('pe.branch_id', $branchId);
            });
        }
        $usageAfter = $usageAfterQuery->select('prmu.raw_material_id', DB::raw('SUM(prmu.qty_used) as total_qty'))
            ->groupBy('prmu.raw_material_id')
            ->pluck('total_qty', 'prmu.raw_material_id')
            ->toArray();

        // 4. Purchases IN PERIOD [startDT, endDT]
        $purchPeriodQuery = DB::table('raw_material_purchase_items as rmpi')
            ->join('raw_material_purchases as rmp', 'rmp.id', '=', 'rmpi.purchase_id')
            ->whereIn('rmpi.raw_material_id', $materialIds)
            ->where(function($q) {
                $q->whereNull('rmp.warehouse_id')->orWhere('rmp.warehouse_id', 0);
            })
            ->whereBetween(DB::raw("COALESCE(rmp.created_at, CONCAT(rmp.date, ' 00:00:00'))"), [$startDT, $endDT]);
        if ($branchId) {
            $purchPeriodQuery->where('rmp.branch_id', $branchId);
        }
        $purchPeriod = $purchPeriodQuery->select('rmpi.raw_material_id', DB::raw('SUM(rmpi.qty) as total_qty'))
            ->groupBy('rmpi.raw_material_id')
            ->pluck('total_qty', 'rmpi.raw_material_id')
            ->toArray();

        // 4b. Returns IN PERIOD [startDT, endDT]
        $returnPeriodQuery = DB::table('raw_material_purchase_return_items as rmri')
            ->join('raw_material_purchase_returns as rmr', 'rmr.id', '=', 'rmri.purchase_return_id')
            ->whereIn('rmri.raw_material_id', $materialIds)
            ->where(function($q) {
                $q->whereNull('rmr.warehouse_id')->orWhere('rmr.warehouse_id', 0);
            })
            ->whereBetween(DB::raw("COALESCE(rmr.created_at, CONCAT(rmr.return_date, ' 00:00:00'))"), [$startDT, $endDT]);
        if ($branchId) {
            $returnPeriodQuery->where('rmr.branch_id', $branchId);
        }
        $returnPeriod = $returnPeriodQuery->select('rmri.raw_material_id', DB::raw('SUM(rmri.qty) as total_qty'))
            ->groupBy('rmri.raw_material_id')
            ->pluck('total_qty', 'rmri.raw_material_id')
            ->toArray();

        // 5. Usages IN PERIOD [startDT, endDT]
        $usagePeriodQuery = DB::table('production_raw_material_usage as prmu')
            ->join('production_entries as pe', 'pe.id', '=', 'prmu.production_entry_id')
            ->whereIn('prmu.raw_material_id', $materialIds)
            ->where(function($q) {
                $q->whereNull('pe.warehouse_id')->orWhere('pe.warehouse_id', 0);
            })
            ->whereBetween(DB::raw("COALESCE(prmu.created_at, CONCAT(pe.production_date, ' 00:00:00'))"), [$startDT, $endDT]);
        if ($branchId) {
            $usagePeriodQuery->where(function($q) use ($branchId) {
                $q->where('prmu.branch_id', $branchId)->orWhere('pe.branch_id', $branchId);
            });
        }
        $usagePeriod = $usagePeriodQuery->select('prmu.raw_material_id', DB::raw('SUM(prmu.qty_used) as total_qty'))
            ->groupBy('prmu.raw_material_id')
            ->pluck('total_qty', 'prmu.raw_material_id')
            ->toArray();

        // Attach calculated stock metrics to each material
        foreach ($materials as $m) {
            $factor = (float)($m->conversion_factor ?? 1);
            if ($factor <= 0) $factor = 1;

            $sNow = (float)($liveStocks[$m->id] ?? 0); // live stock in consumption unit
            $pAfterPur = (float)($purchAfter[$m->id] ?? 0); // purchase unit
            $pAfter = $pAfterPur * $factor; // consumption unit

            $rAfterPur = (float)($returnAfter[$m->id] ?? 0); // purchase unit
            $rAfter = $rAfterPur * $factor; // consumption unit

            $uAfter = (float)($usageAfter[$m->id] ?? 0); // consumption unit

            // Live stock minus net purchases after + usage after
            $sEnd = $sNow - $pAfter + $rAfter + $uAfter; // closing / current stock of the period

            $pPeriodPur = (float)($purchPeriod[$m->id] ?? 0); // purchase unit
            $pPeriod = $pPeriodPur * $factor; // consumption unit

            $rPeriodPur = (float)($returnPeriod[$m->id] ?? 0); // purchase unit
            $rPeriod = $rPeriodPur * $factor; // consumption unit

            $uPeriod = (float)($usagePeriod[$m->id] ?? 0); // consumption unit

            $netPPeriod = $pPeriod - $rPeriod;
            $sStart = $sEnd - $netPPeriod + $uPeriod; // opening stock of the period

            $m->calc_opening_stock_consumption = $sStart;
            $m->calc_opening_stock_purchase = $sStart / $factor;

            $m->calc_purchase_qty_consumption = $pPeriod;
            $m->calc_purchase_qty_purchase = $pPeriodPur;

            $m->calc_return_qty_consumption = $rPeriod;
            $m->calc_return_qty_purchase = $rPeriodPur;

            $m->calc_used_qty_consumption = $uPeriod;
            $m->calc_used_qty_purchase = $uPeriod / $factor;

            $m->calc_current_stock_consumption = $sEnd;
            $m->calc_current_stock_purchase = $sEnd / $factor;

            $alertInConsumption = (float)($m->alert_qty ?? 0) * $factor;
            $m->calc_status = $sEnd > $alertInConsumption ? 'In Stock' : ($sEnd > 0 ? 'Low Stock' : 'Out of Stock');
            $m->has_usage = ($uPeriod > 0);
        }

        $purchasesQuery = RawMaterialPurchase::with(['items.rawMaterial', 'creator', 'warehouse', 'branch', 'returns.items', 'vendor', 'paymentAccount'])
            ->where('invoice_no', 'not like', 'INIT-%')
            ->where(function($q) {
                $q->whereNull('vendor_name')->orWhere('vendor_name', '!=', 'Initial Cost Setup');
            });
        if (!is_all_branches()) {
            $purchasesQuery->where('branch_id', active_branch_id());
        }
        $purchases = $purchasesQuery->orderBy('date', 'desc')->orderBy('id', 'desc')->take(100)->get();

        // Calculate returned quantities for each purchase and item
        foreach ($purchases as $p) {
            $allReturnItems = $p->returns->flatMap->items;
            $totalRetAmount = (float)$p->returns->sum('total_cost');
            $p->total_returned_amount = $totalRetAmount;

            $allFullyReturned = true;
            $hasAnyReturn = $totalRetAmount > 0;

            foreach ($p->items as $item) {
                $retQty = (float)$allReturnItems->where('raw_material_id', $item->raw_material_id)->sum('qty');
                $item->returned_qty = $retQty;
                $item->available_qty = max(0, (float)$item->qty - $retQty);
                if ($item->available_qty > 0.0001) {
                    $allFullyReturned = false;
                }
            }
            $p->is_fully_returned = ($p->items->count() > 0 && $allFullyReturned);
            $p->is_partially_returned = ($hasAnyReturn && !$p->is_fully_returned);
        }

        // Query Raw Material Purchase Returns
        $returnsQuery = RawMaterialPurchaseReturn::with(['purchase', 'items.rawMaterial', 'creator', 'warehouse', 'branch', 'vendor']);
        if (!is_all_branches()) {
            $returnsQuery->where('branch_id', active_branch_id());
        }
        $purchaseReturns = $returnsQuery->orderBy('return_date', 'desc')->orderBy('id', 'desc')->take(100)->get();

        $vendors = \App\Models\Vendor::orderBy('name')->get(['id', 'name']);
        $warehouses = \App\Models\Warehouse::orderBy('warehouse_name')->get(['id', 'warehouse_name']);

        $productsWithBom = \App\Models\Product::has('bom')->with(['bom.rawMaterial'])->orderBy('item_name')->get();

        // Warehouse stocks for raw materials (strictly warehouse inventory)
        $warehouseStocks = RawMaterialStock::with(['rawMaterial', 'warehouse'])
            ->whereNotNull('warehouse_id')
            ->where('warehouse_id', '>', 0)
            ->orderBy('warehouse_id')
            ->get();

        $paymentAccounts = \App\Models\Account::whereNull('distributor_id')->where('status', 1)->with('head')->orderBy('title')->get();

        $packingMaterials = PackingMaterial::orderBy('name')->get();
        $this->attachPackingStockMetrics($packingMaterials, $branchId, $startDT, $endDT);

        $packingPurchasesByInvoice = PackingMaterialPurchase::with('items.packingMaterial')
            ->whereIn('invoice_no', $purchases->pluck('invoice_no'))
            ->get()
            ->keyBy('invoice_no');
        foreach ($purchases as $purchase) {
            $packingPurchase = $packingPurchasesByInvoice->get($purchase->invoice_no);
            $purchase->packingItems = $packingPurchase ? $packingPurchase->items : collect();
            $purchase->combined_purchase_cost = (float) $purchase->total_cost
                + (float) ($packingPurchase->total_cost ?? 0);
        }

        return view('admin_panel.raw_material.index', compact(
            'materials', 'purchases', 'purchaseReturns', 'vendors', 'warehouses', 'productsWithBom', 'warehouseStocks', 'packingMaterials',
            'startDate', 'startTime', 'endDate', 'endTime', 'paymentAccounts'
        ));
    }

    public function storeRawMaterial(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'urdu_name' => 'nullable|string|max:255',
            'unit' => 'required|string|max:50',
            'alert_qty' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        $isEdit = !empty($request->edit_id);
        if ($isEdit) {
            $material = RawMaterial::find($request->edit_id);
            if (!$material) {
                return response()->json(['error' => 'Raw Material not found!']);
            }
            $msg = ['success' => 'Raw Material Updated Successfully', 'reload' => true];
        } else {
            $material = new RawMaterial();
            $msg = ['success' => 'Raw Material Created Successfully', 'reload' => true];
        }

        $material->name = $request->name;
        $material->urdu_name = $request->urdu_name;
        $material->unit = strtolower(trim($request->unit));
        $material->consumption_unit = strtolower(trim($request->consumption_unit ?? $request->unit));
        $material->conversion_factor = (float)($request->conversion_factor ?? 1) > 0 ? (float)$request->conversion_factor : 1;
        $material->alert_qty = (float)($request->alert_qty ?? 0);
        $material->initial_price = (float)($request->initial_price ?? 0);
        $material->notes = $request->notes;
        $material->save();

        // Also update latest purchase item price if it exists, so purchase history / cost reflection stays updated
        if ($request->has('initial_price')) {
            $newPrice = (float)$request->initial_price;
            $latestPurchaseItem = RawMaterialPurchaseItem::where('raw_material_id', $material->id)
                ->whereHas('purchase', function($q) {
                    $q->where('invoice_no', 'not like', 'INIT-%')
                      ->where('vendor_name', '!=', 'Initial Cost Setup');
                })
                ->latest('id')
                ->first();
            if ($latestPurchaseItem) {
                $latestPurchaseItem->price_per_unit = $newPrice;
                $latestPurchaseItem->save();
            }
        }

        // Ensure stock record exists with opening stock (converted to consumption units)
        $branchId = is_all_branches() ? null : active_branch_id();
        $openingQty = (float)($request->opening_stock ?? 0);
        $factor = (float)($material->conversion_factor ?? 1);
        if ($factor <= 0) $factor = 1;
        $openingQtyInConsumptionUnit = $openingQty * $factor;

        $stockRecord = RawMaterialStock::where('raw_material_id', $material->id)
            ->where(function($q) use ($branchId) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                } else {
                    $q->whereNull('branch_id');
                }
            })
            ->where(function($q) {
                $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
            })
            ->first();

        $oldQtyInConsumptionUnit = $stockRecord ? (float)$stockRecord->qty : 0;
        $oldQtyInPurchaseUnit = $factor > 0 ? ($oldQtyInConsumptionUnit / $factor) : $oldQtyInConsumptionUnit;

        if (!$stockRecord) {
            $stockRecord = new RawMaterialStock();
            $stockRecord->raw_material_id = $material->id;
            $stockRecord->branch_id = $branchId;
            $stockRecord->warehouse_id = null;
            $stockRecord->qty = $openingQtyInConsumptionUnit;
            $stockRecord->save();
        } else {
            if ($request->has('opening_stock') && $request->opening_stock !== null && $request->opening_stock !== '') {
                $stockRecord->qty = $openingQtyInConsumptionUnit;
                $stockRecord->branch_id = $branchId;
                $stockRecord->save();
            }
        }

        // Auto create Stock Adjustment for the difference when editing
        if ($isEdit && $request->has('opening_stock') && $request->opening_stock !== null && $request->opening_stock !== '') {
            $diffPurchase = $openingQty - $oldQtyInPurchaseUnit;
            if (abs($diffPurchase) > 0.0001) {
                $adjType = $diffPurchase > 0 ? 'increase' : 'decrease';
                $adjQtyPurchase = abs($diffPurchase);
                $adjQtyConsumption = abs($openingQtyInConsumptionUnit - $oldQtyInConsumptionUnit);

                $refNo = 'ADJ-' . date('Ymd') . '-' . str_pad(
                    (StockAdjustment::whereDate('created_at', today())->count() + 1), 3, '0', STR_PAD_LEFT
                ) . '-' . strtoupper(Str::random(3));

                $unitName = strtoupper($material->unit);
                $oldDisp = number_format($oldQtyInPurchaseUnit, 2);
                $newDisp = number_format($openingQty, 2);

                $adjId = DB::table('stock_adjustments')->insertGetId([
                    'ref_no'          => $refNo,
                    'adjustment_date' => now()->toDateString(),
                    'type'            => $adjType,
                    'reason'          => 'Raw Material Stock Adjustment',
                    'notes'           => 'Updated Raw Material: ' . $material->name . ' (Old: ' . $oldDisp . ' ' . $unitName . ', New: ' . $newDisp . ' ' . $unitName . ')',
                    'created_by'      => Auth::id(),
                    'branch_id'       => active_branch_id(),
                    'warehouse_id'    => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                DB::table('stock_adjustment_items')->insert([
                    'adjustment_id'   => $adjId,
                    'product_id'      => null,
                    'raw_material_id' => $material->id,
                    'variant_id'      => null,
                    'unit'            => $material->unit ?? 'Unit',
                    'qty'             => $adjQtyPurchase,
                    'qty_stock'       => $adjQtyConsumption,
                    'notes'           => 'Raw material stock edit adjustment',
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        return response()->json($msg);
    }

    public function deleteRawMaterial($id)
    {
        try {
            $material = RawMaterial::find($id);
            if ($material) {
                // Delete associated stocks
                RawMaterialStock::where('raw_material_id', $id)->delete();
                // Delete associated purchase items
                RawMaterialPurchaseItem::where('raw_material_id', $id)->delete();
                // Delete product BOM entries using this material
                DB::table('product_raw_material_bom')->where('raw_material_id', $id)->delete();
                
                $material->delete();
                return response()->json(['success' => 'Raw Material Deleted Successfully', 'reload' => route('raw-materials.index')]);
            }
            return response()->json(['error' => 'Raw Material Not Found']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Delete failed: ' . $e->getMessage()]);
        }
    }

    // ==================== RAW MATERIAL PURCHASES ====================
    public function storePurchase(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'vendor_name' => 'required|string|max:255',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'raw_material_id' => 'required|array',
            'raw_material_id.*' => 'required',
            'qty' => 'required|array',
            'qty.*' => 'required|numeric|min:0.0001',
            'price_per_unit' => 'required|array',
            'price_per_unit.*' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:100',
            'cash_account_id' => 'nullable|exists:accounts,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        $itemsData = [];
        foreach ($request->raw_material_id as $i => $value) {
            $reference = $this->resolveMaterialReference($value);
            $qty = (float) ($request->qty[$i] ?? 0);
            $price = (float) ($request->price_per_unit[$i] ?? 0);
            $itemsData[] = [
                'type' => $reference['type'],
                'material_id' => $reference['id'],
                'qty' => $qty,
                'price_per_unit' => $price,
                'total' => round($qty * $price, 2),
            ];
        }

        try {
            $branchId = is_all_branches() ? null : active_branch_id();
            DB::beginTransaction();

            $totalCost = round(collect($itemsData)->sum('total'), 2);
            $rawTotal = round(collect($itemsData)->where('type', 'raw')->sum('total'), 2);
            $packingTotal = round(collect($itemsData)->where('type', 'packing')->sum('total'), 2);
            $paidAmount = max(0, round((float) ($request->paid_amount ?? 0), 2));
            $dueAmount = max(0, round($totalCost - $paidAmount, 2));
            $paymentMethod = $request->payment_method ?: ($paidAmount > 0 ? 'Cash' : null);
            $cashAccountId = $request->filled('cash_account_id') ? (int) $request->cash_account_id : null;

            // Find vendor
            $vendor = null;
            if ($request->filled('vendor_id')) {
                $vendor = Vendor::find($request->vendor_id);
            } elseif ($request->filled('vendor_name')) {
                $vendor = Vendor::where('name', $request->vendor_name)->first();
            }

            if ($request->filled('edit_id')) {
                $purchase = RawMaterialPurchase::with('items')->findOrFail($request->edit_id);
                $packingPurchase = PackingMaterialPurchase::with('items')
                    ->where('invoice_no', $purchase->invoice_no)
                    ->first();

                if (!is_all_branches() && $purchase->branch_id && $purchase->branch_id != active_branch_id()) {
                    return response()->json(['error' => 'Unauthorized!']);
                }

                if ($purchase->returns()->exists()) {
                    return response()->json(['error' => 'Cannot edit this purchase because return records exist for it. Please delete the return(s) first.']);
                }

                // Reverse old raw-material stock.
                foreach ($purchase->items as $item) {
                    $rawMat = RawMaterial::find($item->raw_material_id);
                    $factor = ($rawMat && (float) $rawMat->conversion_factor > 0) ? (float) $rawMat->conversion_factor : 1;
                    $stockQuery = RawMaterialStock::where('raw_material_id', $item->raw_material_id);
                    $stockQuery->where('branch_id', $purchase->branch_id);
                    if ($purchase->warehouse_id) {
                        $stockQuery->where('warehouse_id', $purchase->warehouse_id);
                    } else {
                        $stockQuery->where(function ($q) {
                            $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                        });
                    }
                    $stock = $stockQuery->first();
                    if ($stock) {
                        $stock->qty -= (float) $item->qty * $factor;
                        $stock->save();
                    }
                }

                // Reverse packing-material stock from its own purchase record.
                if ($packingPurchase) {
                    foreach ($packingPurchase->items as $item) {
                        $material = PackingMaterial::find($item->packing_material_id);
                        $factor = ($material && (float) $material->conversion_factor > 0) ? (float) $material->conversion_factor : 1;
                        $stockQuery = PackingMaterialStock::where('packing_material_id', $item->packing_material_id)
                            ->where('branch_id', $packingPurchase->branch_id);
                        if ($packingPurchase->warehouse_id) {
                            $stockQuery->where('warehouse_id', $packingPurchase->warehouse_id);
                        } else {
                            $stockQuery->where(function ($q) {
                                $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                            });
                        }
                        $stock = $stockQuery->first();
                        if ($stock) {
                            $stock->qty -= (float) $item->qty * $factor;
                            $stock->save();
                        }
                    }
                }

                // 2. Reverse old vendor ledger & payments
                $this->reversePurchasePayments($purchase);

                $oldVendorId = $purchase->vendor_id;
                if (!$oldVendorId && $purchase->vendor_name) {
                    $v = Vendor::where('name', $purchase->vendor_name)->first();
                    $oldVendorId = $v ? $v->id : null;
                }
                if ($oldVendorId) {
                    $ledger = VendorLedger::where('vendor_id', $oldVendorId)->first();
                    if ($ledger) {
                        $ledger->previous_balance = $ledger->closing_balance;
                        $ledger->closing_balance -= (float) $purchase->total_cost
                            + (float) ($packingPurchase->total_cost ?? 0);
                        $ledger->save();
                    }
                }

                // 3. Remove old items
                $purchase->items()->delete();
                if ($packingPurchase) {
                    $packingPurchase->delete();
                }
                $packingPurchase = null;

                // 4. Update purchase
                $purchase->date = $request->date;
                $purchase->vendor_id = $vendor ? $vendor->id : null;
                $purchase->vendor_name = $vendor ? $vendor->name : $request->vendor_name;
                $purchase->warehouse_id = $request->warehouse_id ?: null;
                $purchase->total_cost = $rawTotal;
                $purchase->paid_amount = $paidAmount;
                $purchase->due_amount = $dueAmount;
                $purchase->payment_method = $paymentMethod;
                $purchase->cash_account_id = $cashAccountId;
                $purchase->notes = $request->notes;
                $purchase->save();

                $successMsg = 'Raw Material Purchase Updated Successfully';
            } else {
                $purchase = RawMaterialPurchase::create([
                    'date' => $request->date,
                    'invoice_no' => 'RMP-' . date('Ymd-His'),
                    'vendor_id' => $vendor ? $vendor->id : null,
                    'vendor_name' => $vendor ? $vendor->name : $request->vendor_name,
                    'warehouse_id' => $request->warehouse_id ?: null,
                    'total_cost' => $rawTotal,
                    'paid_amount' => $paidAmount,
                    'due_amount' => $dueAmount,
                    'payment_method' => $paymentMethod,
                    'cash_account_id' => $cashAccountId,
                    'notes' => $request->notes,
                    'created_by' => Auth::id(),
                    'branch_id' => $branchId,
                ]);
                $successMsg = 'Raw Material Purchase Saved Successfully';
            }

            $packingPurchase = null;
            if (collect($itemsData)->contains('type', 'packing')) {
                $packingPurchase = PackingMaterialPurchase::create([
                    'date' => $purchase->date,
                    'invoice_no' => $purchase->invoice_no,
                    'vendor_id' => $purchase->vendor_id,
                    'vendor_name' => $purchase->vendor_name,
                    'warehouse_id' => $purchase->warehouse_id,
                    'total_cost' => $packingTotal,
                    'notes' => $purchase->notes,
                    'created_by' => $purchase->created_by,
                    'branch_id' => $purchase->branch_id,
                ]);
            }

            // 🔹 Update Vendor Ledger closing balance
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

            if ($paidAmount > 0) {
                $this->recordPurchasePayment($purchase, $paidAmount, $paymentMethod, $cashAccountId, $purchase->date);
            }

            foreach ($itemsData as $item) {
                if ($item['type'] === 'raw') {
                    $rawMat = RawMaterial::findOrFail($item['material_id']);
                    $factor = (float) $rawMat->conversion_factor > 0 ? (float) $rawMat->conversion_factor : 1;
                    RawMaterialPurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'raw_material_id' => $rawMat->id,
                        'qty' => $item['qty'],
                        'price_per_unit' => $item['price_per_unit'],
                        'total' => $item['total'],
                        'branch_id' => $branchId,
                    ]);

                    $stockQuery = RawMaterialStock::where('raw_material_id', $rawMat->id)
                        ->where('branch_id', $branchId);
                    if ($purchase->warehouse_id) {
                        $stockQuery->where('warehouse_id', $purchase->warehouse_id);
                    } else {
                        $stockQuery->where(function ($q) {
                            $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                        });
                    }
                    $stock = $stockQuery->first();
                    if (!$stock) {
                        $stock = RawMaterialStock::create([
                            'raw_material_id' => $rawMat->id,
                            'branch_id' => $branchId,
                            'warehouse_id' => $purchase->warehouse_id,
                            'qty' => 0,
                        ]);
                    }
                    $stock->qty += $item['qty'] * $factor;
                    $stock->save();
                    continue;
                }

                $packingMaterial = PackingMaterial::findOrFail($item['material_id']);
                $factor = (float) $packingMaterial->conversion_factor > 0 ? (float) $packingMaterial->conversion_factor : 1;
                $packingPurchase->items()->create([
                    'packing_material_id' => $packingMaterial->id,
                    'branch_id' => $branchId,
                    'qty' => $item['qty'],
                    'price_per_unit' => $item['price_per_unit'],
                    'total' => $item['total'],
                ]);

                $stockQuery = PackingMaterialStock::where('packing_material_id', $packingMaterial->id)
                    ->where('branch_id', $branchId);
                if ($purchase->warehouse_id) {
                    $stockQuery->where('warehouse_id', $purchase->warehouse_id);
                } else {
                    $stockQuery->where(function ($q) {
                        $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                    });
                }
                $stock = $stockQuery->first();
                if (!$stock) {
                    $stock = PackingMaterialStock::create([
                        'packing_material_id' => $packingMaterial->id,
                        'branch_id' => $branchId,
                        'warehouse_id' => $purchase->warehouse_id,
                        'qty' => 0,
                        'avg_rate' => 0,
                    ]);
                }
                $factor = $factor > 0 ? $factor : 1;
                $oldQtyPurchase = (float) $stock->qty / $factor;
                $oldValue = $oldQtyPurchase * (float) ($stock->avg_rate ?? 0);
                $stock->qty += $item['qty'] * $factor;
                $newQtyPurchase = (float) $stock->qty / $factor;
                $stock->avg_rate = $newQtyPurchase > 0
                    ? round(($oldValue + $item['total']) / $newQtyPurchase, 4)
                    : 0;
                $stock->save();
            }

            DB::commit();
            return response()->json(['success' => $successMsg, 'reload' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    public function deletePurchase($id)
    {
        try {
            DB::beginTransaction();
            $purchase = RawMaterialPurchase::with('items')->find($id);
            if (!$purchase) {
                return response()->json(['error' => 'Purchase not found!']);
            }

            if (!is_all_branches() && $purchase->branch_id && $purchase->branch_id != active_branch_id()) {
                return response()->json(['error' => 'Unauthorized!']);
            }

            if ($purchase->returns()->exists()) {
                return response()->json(['error' => 'Cannot delete this purchase because return records exist for it. Please delete the return(s) first.']);
            }

            foreach ($purchase->items as $item) {
                $material = RawMaterial::find($item->raw_material_id);
                $factor = ($material && (float) $material->conversion_factor > 0) ? (float) $material->conversion_factor : 1;
                $stockQuery = RawMaterialStock::where('raw_material_id', $item->raw_material_id)
                    ->where('branch_id', $purchase->branch_id);
                if ($purchase->warehouse_id) {
                    $stockQuery->where('warehouse_id', $purchase->warehouse_id);
                } else {
                    $stockQuery->where(function ($q) {
                        $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                    });
                }
                $stock = $stockQuery->first();
                if ($stock) {
                    $stock->qty -= (float) $item->qty * $factor;
                    $stock->save();
                }
            }

            $packingPurchase = PackingMaterialPurchase::with('items')
                ->where('invoice_no', $purchase->invoice_no)
                ->first();
            if ($packingPurchase) {
                foreach ($packingPurchase->items as $item) {
                    $material = PackingMaterial::find($item->packing_material_id);
                    $factor = ($material && (float) $material->conversion_factor > 0) ? (float) $material->conversion_factor : 1;
                    $stockQuery = PackingMaterialStock::where('packing_material_id', $item->packing_material_id)
                        ->where('branch_id', $packingPurchase->branch_id);
                    if ($packingPurchase->warehouse_id) {
                        $stockQuery->where('warehouse_id', $packingPurchase->warehouse_id);
                    } else {
                        $stockQuery->where(function ($q) {
                            $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                        });
                    }
                    $stock = $stockQuery->first();
                    if ($stock) {
                        $stock->qty -= (float) $item->qty * $factor;
                        $stock->save();
                    }
                }
                $packingPurchase->delete();
            }

            // Reverse any recorded payments & vendor ledger balance
            $this->reversePurchasePayments($purchase);

            $vendorId = $purchase->vendor_id;
            if (!$vendorId && $purchase->vendor_name) {
                $v = Vendor::where('name', $purchase->vendor_name)->first();
                $vendorId = $v ? $v->id : null;
            }
            if ($vendorId) {
                $ledger = VendorLedger::where('vendor_id', $vendorId)->first();
                if ($ledger) {
                    $ledger->previous_balance = $ledger->closing_balance;
                    $ledger->closing_balance -= (float) $purchase->total_cost
                        + (float) ($packingPurchase->total_cost ?? 0);
                    $ledger->save();
                }
            }

            $purchase->delete();
            DB::commit();
            return response()->json(['success' => 'Purchase Deleted Successfully & Stock Reversed', 'reload' => route('raw-materials.index')]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    public function payPurchase(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'nullable|string|max:100',
            'cash_account_id' => 'nullable|exists:accounts,id',
            'note' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        try {
            DB::beginTransaction();

            $purchase = RawMaterialPurchase::findOrFail($id);
            if (!is_all_branches() && $purchase->branch_id && $purchase->branch_id != active_branch_id()) {
                return response()->json(['error' => 'Unauthorized!'], 403);
            }

            $packingPurchase = PackingMaterialPurchase::where('invoice_no', $purchase->invoice_no)->first();
            $combinedTotal = round((float) $purchase->total_cost + (float) ($packingPurchase->total_cost ?? 0), 2);
            $payAmount = round((float) $request->amount, 2);
            $paymentMethod = $request->payment_method ?: 'Cash';
            $cashAccountId = $request->filled('cash_account_id') ? (int) $request->cash_account_id : null;

            $purchase->paid_amount = round((float) ($purchase->paid_amount ?? 0) + $payAmount, 2);
            $purchase->due_amount = max(0, round($combinedTotal - $purchase->paid_amount, 2));
            $purchase->payment_method = $paymentMethod;
            if ($cashAccountId) {
                $purchase->cash_account_id = $cashAccountId;
            }
            $purchase->save();

            $note = $request->filled('note')
                ? trim($request->note) . ' (' . $purchase->invoice_no . ')'
                : null;
            $this->recordPurchasePayment($purchase, $payAmount, $paymentMethod, $cashAccountId, $request->payment_date, $note);

            DB::commit();
            return response()->json(['success' => 'Payment Recorded Successfully', 'reload' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    private function recordPurchasePayment(RawMaterialPurchase $purchase, float $amount, ?string $paymentMethod, ?int $accountId, string $paymentDate, ?string $note = null): void
    {
        if ($amount <= 0) {
            return;
        }

        $paymentMethod = $paymentMethod ?: 'Cash';
        $paymentNote = $note ?: ('Paid on Raw Material Purchase (' . $purchase->invoice_no . ')');
        $vendorId = $purchase->vendor_id;

        if (!$vendorId && $purchase->vendor_name) {
            $v = Vendor::where('name', $purchase->vendor_name)->first();
            $vendorId = $v ? $v->id : null;
        }

        $lastPayment = VendorPayment::latest('id')->first();
        $nextNumber = 1;
        if ($lastPayment && $lastPayment->payment_no) {
            $lastNumber = (int) str_replace('PAY-', '', $lastPayment->payment_no);
            $nextNumber = $lastNumber + 1;
        }
        $paymentNo = 'PAY-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        if ($vendorId) {
            $payment = VendorPayment::create([
                'payment_no'       => $paymentNo,
                'vendor_id'        => $vendorId,
                'admin_or_user_id' => Auth::id(),
                'branch_id'        => $purchase->branch_id ?? active_branch_id(),
                'payment_date'     => $paymentDate,
                'amount'           => $amount,
                'cash'             => $accountId ? 0 : $amount,
                'card'             => $accountId ? $amount : 0,
                'card_account_id'  => $accountId,
                'payment_method'   => $paymentMethod,
                'note'             => $paymentNote,
            ]);

            $ledger = VendorLedger::where('vendor_id', $vendorId)->first();
            if ($ledger) {
                $ledger->previous_balance = $ledger->closing_balance;
                $ledger->closing_balance = (float) $ledger->closing_balance - $amount;
                $ledger->save();
            }
        }

        if ($accountId) {
            $acc = Account::find($accountId);
            if ($acc) {
                $acc->setLedgerMeta([
                    'branch_id'        => $purchase->branch_id ?? active_branch_id(),
                    'transaction_date' => $paymentDate,
                    'reference_type'   => 'Raw Material Purchase Payment',
                    'reference_no'     => $purchase->invoice_no,
                    'reference_id'     => $purchase->id,
                    'description'      => $paymentNote,
                ]);
                $acc->opening_balance = (float) $acc->opening_balance - $amount;
                $acc->save();
            }
        }
    }

    private function reversePurchasePayments(RawMaterialPurchase $purchase): void
    {
        if (empty($purchase->invoice_no)) {
            return;
        }

        $vendorId = $purchase->vendor_id;
        if (!$vendorId && $purchase->vendor_name) {
            $v = Vendor::where('name', $purchase->vendor_name)->first();
            $vendorId = $v ? $v->id : null;
        }

        $payments = VendorPayment::where('note', 'like', '%(' . $purchase->invoice_no . ')%')->get();
        foreach ($payments as $vp) {
            if ($vp->card_account_id && (float) $vp->card > 0) {
                $acc = Account::find($vp->card_account_id);
                if ($acc) {
                    $acc->setLedgerMeta([
                        'branch_id'        => $purchase->branch_id ?? active_branch_id(),
                        'transaction_date' => now()->toDateString(),
                        'reference_type'   => 'Raw Material Purchase Reversal',
                        'reference_no'     => $purchase->invoice_no,
                        'reference_id'     => $purchase->id,
                        'description'      => 'Reversed payment for ' . $purchase->invoice_no,
                    ]);
                    $acc->opening_balance = (float) $acc->opening_balance + (float) $vp->card;
                    $acc->save();
                }
            }

            if ($vendorId) {
                $ledger = VendorLedger::where('vendor_id', $vendorId)->first();
                if ($ledger) {
                    $ledger->previous_balance = $ledger->closing_balance;
                    $ledger->closing_balance = (float) $ledger->closing_balance + (float) $vp->amount;
                    $ledger->save();
                }
            }

            $vp->delete();
        }
    }

    public function printPurchase($id)
    {
        $purchase = RawMaterialPurchase::with(['items.rawMaterial', 'creator', 'warehouse', 'branch'])->findOrFail($id);
        $packingPurchase = PackingMaterialPurchase::with('items.packingMaterial')
            ->where('invoice_no', $purchase->invoice_no)
            ->first();
        $packingItems = $packingPurchase ? $packingPurchase->items : collect();
        $purchase->combined_purchase_cost = (float) $purchase->total_cost + (float) ($packingPurchase->total_cost ?? 0);
        return view('admin_panel.raw_material.purchase_print', compact('purchase', 'packingItems'));
    }

    public function getPurchaseReturnData($id)
    {
        $purchase = RawMaterialPurchase::with(['items.rawMaterial', 'warehouse', 'branch', 'returns.items'])
            ->findOrFail($id);

        if (!is_all_branches() && $purchase->branch_id && $purchase->branch_id != active_branch_id()) {
            return response()->json(['error' => 'Unauthorized access to purchase from another branch.'], 403);
        }

        $allReturnItems = $purchase->returns->flatMap->items;
        $itemsData = [];

        foreach ($purchase->items as $item) {
            $retQty = (float)$allReturnItems->where('raw_material_id', $item->raw_material_id)->sum('qty');
            $availQty = max(0, (float)$item->qty - $retQty);

            // Check current stock
            $rawMat = $item->rawMaterial;
            $factor = ($rawMat && (float)$rawMat->conversion_factor > 0) ? (float)$rawMat->conversion_factor : 1;

            if ($purchase->warehouse_id) {
                $stock = RawMaterialStock::where('raw_material_id', $item->raw_material_id)
                    ->where('warehouse_id', $purchase->warehouse_id)
                    ->first();
            } else {
                $stockQuery = RawMaterialStock::where('raw_material_id', $item->raw_material_id)->whereNull('warehouse_id');
                if ($purchase->branch_id) {
                    $stockQuery->where('branch_id', $purchase->branch_id);
                }
                $stock = $stockQuery->first();
            }

            $currentStockInConsumption = (float)($stock ? $stock->qty : 0);
            $currentStockInPurchaseUnit = $currentStockInConsumption / $factor;

            $itemsData[] = [
                'raw_material_id' => $item->raw_material_id,
                'name' => $rawMat->name ?? '-',
                'unit' => $rawMat->unit ?? 'unit',
                'purchased_qty' => (float)$item->qty,
                'returned_qty' => $retQty,
                'available_qty' => $availQty,
                'current_stock' => $currentStockInPurchaseUnit,
                'price_per_unit' => (float)$item->price_per_unit,
                'total' => (float)$item->total,
            ];
        }

        return response()->json([
            'success' => true,
            'purchase' => [
                'id' => $purchase->id,
                'invoice_no' => $purchase->invoice_no,
                'date' => $purchase->date,
                'vendor_id' => $purchase->vendor_id,
                'vendor_name' => $purchase->vendor_name,
                'warehouse_id' => $purchase->warehouse_id,
                'warehouse_name' => $purchase->warehouse->warehouse_name ?? $purchase->warehouse->name ?? 'Main Stock',
                'total_cost' => (float)$purchase->total_cost,
                'items' => $itemsData,
            ]
        ]);
    }

    public function storePurchaseReturn(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'purchase_id' => 'required|exists:raw_material_purchases,id',
            'return_date' => 'required|date',
            'raw_material_id' => 'required|array',
            'raw_material_id.*' => 'required|exists:raw_materials,id',
            'qty' => 'required|array',
            'qty.*' => 'required|numeric|min:0',
            'price_per_unit' => 'required|array',
            'price_per_unit.*' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        try {
            $purchase = RawMaterialPurchase::with(['items.rawMaterial', 'returns.items'])->findOrFail($request->purchase_id);

            if (!is_all_branches() && $purchase->branch_id && $purchase->branch_id != active_branch_id()) {
                return response()->json(['error' => 'Unauthorized access to purchase from another branch.'], 403);
            }

            // Check that at least one item has qty > 0
            $hasReturnItem = false;
            foreach ($request->qty as $q) {
                if ((float)$q > 0) {
                    $hasReturnItem = true;
                    break;
                }
            }

            if (!$hasReturnItem) {
                return response()->json(['error' => 'Please enter a return quantity greater than 0 for at least one item.']);
            }

            $allReturnItems = $purchase->returns->flatMap->items;
            $itemsToReturn = [];
            $totalReturnCost = 0;

            foreach ($request->raw_material_id as $index => $rmId) {
                $returnQty = (float)($request->qty[$index] ?? 0);
                if ($returnQty <= 0) continue;

                $purchaseItem = $purchase->items->where('raw_material_id', $rmId)->first();
                if (!$purchaseItem) {
                    return response()->json(['error' => "Material #{$rmId} does not belong to this purchase."]);
                }

                $alreadyReturned = (float)$allReturnItems->where('raw_material_id', $rmId)->sum('qty');
                $availableToReturn = max(0, (float)$purchaseItem->qty - $alreadyReturned);

                if ($returnQty > ($availableToReturn + 0.0001)) {
                    $rmName = $purchaseItem->rawMaterial->name ?? 'item';
                    return response()->json(['error' => "Return quantity ({$returnQty}) exceeds available quantity ({$availableToReturn}) for {$rmName}."]);
                }

                $price = (float)($request->price_per_unit[$index] ?? $purchaseItem->price_per_unit);
                $lineTotal = $returnQty * $price;
                $totalReturnCost += $lineTotal;

                $rawMat = $purchaseItem->rawMaterial;
                $factor = ($rawMat && (float)$rawMat->conversion_factor > 0) ? (float)$rawMat->conversion_factor : 1;
                $deductStockQty = $returnQty * $factor;

                // Check physical stock in storage
                if ($purchase->warehouse_id) {
                    $stock = RawMaterialStock::where('raw_material_id', $rmId)
                        ->where('warehouse_id', $purchase->warehouse_id)
                        ->first();
                } else {
                    $stockQuery = RawMaterialStock::where('raw_material_id', $rmId)->whereNull('warehouse_id');
                    if ($purchase->branch_id) {
                        $stockQuery->where('branch_id', $purchase->branch_id);
                    }
                    $stock = $stockQuery->first();
                }

                $currentStock = $stock ? (float)$stock->qty : 0;
                if ($currentStock < ($deductStockQty - 0.0001)) {
                    $rmName = $rawMat->name ?? 'item';
                    $availStockPur = number_format($currentStock / $factor, 2);
                    return response()->json(['error' => "Insufficient stock in storage for {$rmName}. Available in stock: {$availStockPur} {$rawMat->unit}, attempting to return: {$returnQty} {$rawMat->unit}."]);
                }

                $itemsToReturn[] = [
                    'raw_material_id' => $rmId,
                    'qty' => $returnQty,
                    'price_per_unit' => $price,
                    'total' => $lineTotal,
                    'deduct_stock_qty' => $deductStockQty,
                    'branch_id' => $purchase->branch_id,
                ];
            }

            DB::beginTransaction();

            $lastReturn = RawMaterialPurchaseReturn::latest('id')->first();
            $retInvoice = 'RMR-' . date('Ymd') . '-' . str_pad(($lastReturn->id ?? 0) + 1, 4, '0', STR_PAD_LEFT);

            $purchaseReturn = RawMaterialPurchaseReturn::create([
                'purchase_id' => $purchase->id,
                'return_invoice' => $retInvoice,
                'return_date' => $request->return_date,
                'vendor_id' => $purchase->vendor_id,
                'vendor_name' => $purchase->vendor_name,
                'warehouse_id' => $purchase->warehouse_id,
                'branch_id' => $purchase->branch_id ?? (is_all_branches() ? null : active_branch_id()),
                'total_cost' => $totalReturnCost,
                'remarks' => $request->notes ?? $request->remarks,
                'created_by' => Auth::id(),
            ]);

            foreach ($itemsToReturn as $itemData) {
                $rmId = $itemData['raw_material_id'];
                RawMaterialPurchaseReturnItem::create([
                    'purchase_return_id' => $purchaseReturn->id,
                    'raw_material_id' => $rmId,
                    'qty' => $itemData['qty'],
                    'price_per_unit' => $itemData['price_per_unit'],
                    'total' => $itemData['total'],
                    'branch_id' => $itemData['branch_id'],
                ]);

                // Deduct stock
                if ($purchase->warehouse_id) {
                    $stock = RawMaterialStock::where('raw_material_id', $rmId)
                        ->where('warehouse_id', $purchase->warehouse_id)
                        ->first();
                } else {
                    $stockQuery = RawMaterialStock::where('raw_material_id', $rmId)->whereNull('warehouse_id');
                    if ($purchase->branch_id) {
                        $stockQuery->where('branch_id', $purchase->branch_id);
                    }
                    $stock = $stockQuery->first();
                }

                if ($stock) {
                    $stock->qty = max(0, $stock->qty - $itemData['deduct_stock_qty']);
                    $stock->save();
                }
            }

            // Vendor Ledger update (subtract returned amount)
            $vendorId = $purchase->vendor_id;
            if (!$vendorId && $purchase->vendor_name) {
                $v = Vendor::where('name', $purchase->vendor_name)->first();
                $vendorId = $v ? $v->id : null;
            }
            if ($vendorId) {
                $ledger = VendorLedger::firstOrNew(['vendor_id' => $vendorId]);
                if (!$ledger->exists) {
                    $v = Vendor::find($vendorId);
                    $init = $v ? ($v->opening_balance ?? 0) : 0;
                    $ledger->opening_balance = $init;
                    $ledger->closing_balance = $init;
                    $ledger->previous_balance = 0;
                    $ledger->admin_or_user_id = Auth::id();
                }
                $ledger->previous_balance = $ledger->closing_balance;
                $ledger->closing_balance -= $totalReturnCost;
                $ledger->save();
            }

            DB::commit();

            return response()->json([
                'success' => "Purchase Return ({$retInvoice}) recorded successfully!",
                'return_id' => $purchaseReturn->id,
                'reload' => route('raw-materials.index', ['tab' => 'tab-returns']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Return failed: ' . $e->getMessage()]);
        }
    }

    public function deletePurchaseReturn($id)
    {
        try {
            DB::beginTransaction();
            $return = RawMaterialPurchaseReturn::with(['items.rawMaterial', 'purchase'])->find($id);
            if (!$return) {
                return response()->json(['error' => 'Purchase Return not found!']);
            }

            if (!is_all_branches() && $return->branch_id && $return->branch_id != active_branch_id()) {
                return response()->json(['error' => 'Unauthorized!'], 403);
            }

            // Reverse stock (add back returned qty)
            foreach ($return->items as $item) {
                $rawMat = $item->rawMaterial;
                $factor = ($rawMat && (float)$rawMat->conversion_factor > 0) ? (float)$rawMat->conversion_factor : 1;
                $restoreQty = $item->qty * $factor;

                if ($return->warehouse_id) {
                    $stock = RawMaterialStock::where('raw_material_id', $item->raw_material_id)
                        ->where('warehouse_id', $return->warehouse_id)
                        ->first();
                } else {
                    $stockQuery = RawMaterialStock::where('raw_material_id', $item->raw_material_id)->whereNull('warehouse_id');
                    if ($return->branch_id) {
                        $stockQuery->where('branch_id', $return->branch_id);
                    }
                    $stock = $stockQuery->first();
                }

                if ($stock) {
                    $stock->qty += $restoreQty;
                    $stock->save();
                }
            }

            // Reverse vendor ledger (add back returned cost)
            $vendorId = $return->vendor_id;
            if (!$vendorId && $return->vendor_name) {
                $v = Vendor::where('name', $return->vendor_name)->first();
                $vendorId = $v ? $v->id : null;
            }
            if ($vendorId) {
                $ledger = VendorLedger::where('vendor_id', $vendorId)->first();
                if ($ledger) {
                    $ledger->previous_balance = $ledger->closing_balance;
                    $ledger->closing_balance += (float)$return->total_cost;
                    $ledger->save();
                }
            }

            $return->delete();
            DB::commit();

            return response()->json([
                'success' => 'Purchase Return deleted successfully & stock/vendor balance restored.',
                'reload' => route('raw-materials.index', ['tab' => 'tab-returns']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Delete failed: ' . $e->getMessage()]);
        }
    }

    public function printPurchaseReturn($id)
    {
        $return = RawMaterialPurchaseReturn::with(['purchase', 'items.rawMaterial', 'creator', 'warehouse', 'branch', 'vendor'])->findOrFail($id);
        return view('admin_panel.raw_material.return_print', compact('return'));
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
                'raw_material_id' => "Invalid material id: {$value}",
            ]);
        }

        $material = $type === 'raw'
            ? RawMaterial::find($id)
            : PackingMaterial::find($id);

        if (!$material) {
            throw ValidationException::withMessages([
                'raw_material_id' => "Invalid material id: {$value}",
            ]);
        }

        return ['type' => $type, 'id' => $id, 'material' => $material];
    }

    private function attachPackingStockMetrics($materials, ?int $branchId, string $startDT, string $endDT): void
    {
        $materialIds = $materials->pluck('id')->all();
        if (!$materialIds) {
            return;
        }

        $applyBranch = function ($query, $column) use ($branchId) {
            if ($branchId) {
                $query->where($column, $branchId);
            }
            return $query;
        };
        $mainStore = function ($query, $column) {
            return $query->where(function ($q) use ($column) {
                $q->whereNull($column)->orWhere($column, 0);
            });
        };

        $currentStock = $applyBranch(
            $mainStore(
                DB::table('packing_material_stocks')->whereIn('packing_material_id', $materialIds),
                'warehouse_id'
            ),
            'branch_id'
        )->select('packing_material_id', DB::raw('SUM(qty) as qty'))
            ->groupBy('packing_material_id')
            ->pluck('qty', 'packing_material_id');

        $warehouseStock = $applyBranch(
            DB::table('packing_material_stocks')
                ->whereIn('packing_material_id', $materialIds)
                ->whereNotNull('warehouse_id')
                ->where('warehouse_id', '>', 0),
            'branch_id'
        )->select('packing_material_id', DB::raw('SUM(qty) as qty'))
            ->groupBy('packing_material_id')
            ->pluck('qty', 'packing_material_id');

        $purchaseQuery = function () use ($materialIds, $branchId, $mainStore) {
            $query = $mainStore(
                DB::table('packing_material_purchase_items as pmpi')
                    ->join('packing_material_purchases as pmp', 'pmp.id', '=', 'pmpi.purchase_id')
                    ->whereIn('pmpi.packing_material_id', $materialIds),
                'pmp.warehouse_id'
            );
            if ($branchId) {
                $query->where('pmp.branch_id', $branchId);
            }
            return $query;
        };
        $purchaseDate = DB::raw("COALESCE(pmp.created_at, CONCAT(pmp.date, ' 00:00:00'))");
        $purchasesAfter = $purchaseQuery()->where($purchaseDate, '>', $endDT)
            ->select('pmpi.packing_material_id', DB::raw('SUM(pmpi.qty) as qty'))
            ->groupBy('pmpi.packing_material_id')->pluck('qty', 'pmpi.packing_material_id');
        $purchasesPeriod = $purchaseQuery()->whereBetween($purchaseDate, [$startDT, $endDT])
            ->select('pmpi.packing_material_id', DB::raw('SUM(pmpi.qty) as qty'))
            ->groupBy('pmpi.packing_material_id')->pluck('qty', 'pmpi.packing_material_id');

        $issueQuery = function () use ($materialIds, $branchId, $mainStore) {
            $query = $mainStore(
                DB::table('packing_material_issue_items as pmii')
                    ->join('packing_material_issues as pmi', 'pmi.id', '=', 'pmii.issue_id')
                    ->whereIn('pmii.packing_material_id', $materialIds),
                'pmi.from_warehouse_id'
            );
            if ($branchId) {
                $query->where('pmi.branch_id', $branchId);
            }
            return $query;
        };
        $issueDate = DB::raw("COALESCE(pmi.created_at, CONCAT(pmi.issue_date, ' 00:00:00'))");
        $issuesAfter = $issueQuery()->where($issueDate, '>', $endDT)
            ->select(
                'pmii.packing_material_id',
                DB::raw('SUM(pmii.qty) as qty'),
                DB::raw('SUM(pmii.qty_stock) as qty_stock')
            )->groupBy('pmii.packing_material_id')->get()->keyBy('packing_material_id');
        $issuesPeriod = $issueQuery()->whereBetween($issueDate, [$startDT, $endDT])
            ->select(
                'pmii.packing_material_id',
                DB::raw('SUM(pmii.qty) as qty'),
                DB::raw('SUM(pmii.qty_stock) as qty_stock')
            )->groupBy('pmii.packing_material_id')->get()->keyBy('packing_material_id');

        foreach ($materials as $material) {
            $id = $material->id;
            $factor = (float) $material->conversion_factor;
            if ($factor <= 0) {
                $factor = 1;
            }

            $current = (float) ($currentStock[$id] ?? 0);
            $afterPurchase = (float) ($purchasesAfter[$id] ?? 0) * $factor;
            $afterIssues = (float) ($issuesAfter[$id]->qty_stock ?? 0);
            $periodPurchase = (float) ($purchasesPeriod[$id] ?? 0) * $factor;
            $periodIssues = (float) ($issuesPeriod[$id]->qty_stock ?? 0);
            $closing = $current - $afterPurchase + $afterIssues;
            $opening = $closing - $periodPurchase + $periodIssues;

            $material->calc_opening_stock_consumption = $opening;
            $material->calc_opening_stock_purchase = $opening / $factor;
            $material->calc_purchase_qty_consumption = $periodPurchase;
            $material->calc_purchase_qty_purchase = (float) ($purchasesPeriod[$id] ?? 0);
            $material->calc_used_qty_consumption = $periodIssues;
            $material->calc_used_qty_purchase = (float) ($issuesPeriod[$id]->qty ?? 0);
            $material->calc_current_stock_consumption = $current;
            $material->calc_current_stock_purchase = $current / $factor;
            $material->calc_warehouse_stock_consumption = (float) ($warehouseStock[$id] ?? 0);
            $material->calc_status = $current > ((float) $material->alert_qty * $factor)
                ? 'In Stock'
                : ($current > 0 ? 'Low Stock' : 'Out of Stock');
        }
    }

    // ==================== STOCK AJAX ====================
    // ==================== USAGE DETAIL AJAX ====================
    public function getUsageDetail($id, Request $request)
    {
        $material = RawMaterial::findOrFail($id);
        $branchId = is_all_branches() ? null : active_branch_id();

        $startDate = $request->input('start_date', date('Y-m-d'));
        $startTime = $request->input('start_time', '00:00');
        $endDate   = $request->input('end_date', date('Y-m-d'));
        $endTime   = $request->input('end_time', '23:59');

        $sTime = strlen($startTime) == 5 ? $startTime . ':00' : $startTime;
        $eTime = strlen($endTime) == 5 ? $endTime . ':59' : $endTime;
        $startDT = $startDate . ' ' . $sTime;
        $endDT   = $endDate . ' ' . $eTime;

        $factor = (float)($material->conversion_factor ?? 1);
        if ($factor <= 0) $factor = 1;

        // Fetch usage records for this raw material
        $usageQuery = DB::table('production_raw_material_usage as prmu')
            ->join('production_entries as pe', 'pe.id', '=', 'prmu.production_entry_id')
            ->leftJoin('users as u', 'u.id', '=', 'pe.created_by')
            ->where('prmu.raw_material_id', $id)
            ->where(function($q) {
                $q->whereNull('pe.warehouse_id')->orWhere('pe.warehouse_id', 0);
            })
            ->whereBetween(DB::raw("COALESCE(prmu.created_at, CONCAT(pe.production_date, ' 00:00:00'))"), [$startDT, $endDT]);

        if ($branchId) {
            $usageQuery->where(function($q) use ($branchId) {
                $q->where('prmu.branch_id', $branchId)->orWhere('pe.branch_id', $branchId);
            });
        }

        $usages = $usageQuery->select(
            'prmu.id as usage_id',
            'prmu.production_entry_id',
            'prmu.qty_used',
            'prmu.cost_per_unit',
            'prmu.total_cost',
            'prmu.created_at as usage_created_at',
            'pe.entry_no',
            'pe.production_date',
            'pe.notes as entry_notes',
            'u.name as creator_name'
        )->orderBy('prmu.created_at', 'desc')->get();

        $entryIds = $usages->pluck('production_entry_id')->unique()->toArray();

        // Fetch products produced in these entries
        $entryItemsGrouped = [];
        if (!empty($entryIds)) {
            $items = DB::table('production_entry_items as pei')
                ->join('products as p', 'p.id', '=', 'pei.product_id')
                ->leftJoin('product_variants as pv', 'pv.id', '=', 'pei.variant_id')
                ->whereIn('pei.production_entry_id', $entryIds)
                ->select(
                    'pei.id as item_id',
                    'pei.production_entry_id',
                    'pei.product_id',
                    'pei.variant_id',
                    'pei.unit',
                    'pei.qty_entered',
                    'pei.qty_stock',
                    'p.item_name',
                    'p.item_code',
                    'pv.variant_name',
                    'pv.size_label'
                )->get();

            $entryItemsGrouped = $items->groupBy('production_entry_id');
        }

        // Fetch BOM for this raw material
        $allProductIds = !empty($entryItemsGrouped) ? collect($entryItemsGrouped)->flatten(1)->pluck('product_id')->unique()->toArray() : [];
        $boms = DB::table('product_raw_material_bom')
            ->where('raw_material_id', $id)
            ->whereIn('product_id', $allProductIds)
            ->get();

        $bomLookup = [];
        foreach ($boms as $b) {
            $vKey = $b->variant_id ? ($b->product_id . '_' . $b->variant_id) : ($b->product_id . '_0');
            $bomLookup[$vKey] = (float)$b->qty_per_unit;
            if (!isset($bomLookup[$b->product_id . '_base'])) {
                $bomLookup[$b->product_id . '_base'] = (float)$b->qty_per_unit;
            }
        }

        $records = [];
        $totalUsedConsumption = 0;

        foreach ($usages as $u) {
            $qtyUsed = (float)$u->qty_used;
            $totalUsedConsumption += $qtyUsed;
            $prodItems = $entryItemsGrouped[$u->production_entry_id] ?? collect();

            $productsData = [];
            $totalWeightedExpected = 0;
            $itemsExpected = [];

            foreach ($prodItems as $pi) {
                $vKey = $pi->variant_id ? ($pi->product_id . '_' . $pi->variant_id) : ($pi->product_id . '_0');
                $bomQty = $bomLookup[$vKey] ?? ($bomLookup[$pi->product_id . '_base'] ?? 0);
                $expected = ((float)$pi->qty_entered) * ($bomQty > 0 ? $bomQty : 1);
                $itemsExpected[] = [
                    'item' => $pi,
                    'bom_qty' => $bomQty,
                    'expected' => $expected
                ];
                $totalWeightedExpected += $expected;
            }

            if (count($itemsExpected) === 1) {
                $pi = $itemsExpected[0]['item'];
                $varName = trim(($pi->size_label ? $pi->size_label : '') . ' ' . ($pi->variant_name ? $pi->variant_name : ''));
                $productsData[] = [
                    'product_name' => $pi->item_name . ($varName ? ' (' . $varName . ')' : ''),
                    'product_code' => $pi->item_code,
                    'produced_qty' => (float)$pi->qty_entered . ' ' . ($pi->unit ?? 'Pcs'),
                    'rm_qty_used' => format_stock_qty($qtyUsed) . ' ' . ($material->consumption_unit ?? $material->unit),
                    'rm_qty_used_purchase' => format_stock_qty($qtyUsed / $factor) . ' ' . $material->unit,
                    'recipe_per_unit' => $itemsExpected[0]['bom_qty'] > 0 ? (format_stock_qty($itemsExpected[0]['bom_qty']) . ' ' . ($material->consumption_unit ?? $material->unit)) : '-',
                ];
            } elseif (count($itemsExpected) > 1) {
                foreach ($itemsExpected as $ie) {
                    $pi = $ie['item'];
                    $share = $totalWeightedExpected > 0 ? ($ie['expected'] / $totalWeightedExpected) : (1 / count($itemsExpected));
                    $allocatedUsage = $qtyUsed * $share;
                    $varName = trim(($pi->size_label ? $pi->size_label : '') . ' ' . ($pi->variant_name ? $pi->variant_name : ''));

                    $productsData[] = [
                        'product_name' => $pi->item_name . ($varName ? ' (' . $varName . ')' : ''),
                        'product_code' => $pi->item_code,
                        'produced_qty' => (float)$pi->qty_entered . ' ' . ($pi->unit ?? 'Pcs'),
                        'rm_qty_used' => format_stock_qty($allocatedUsage) . ' ' . ($material->consumption_unit ?? $material->unit),
                        'rm_qty_used_purchase' => format_stock_qty($allocatedUsage / $factor) . ' ' . $material->unit,
                        'recipe_per_unit' => $ie['bom_qty'] > 0 ? (format_stock_qty($ie['bom_qty']) . ' ' . ($material->consumption_unit ?? $material->unit)) : '-',
                    ];
                }
            } else {
                $productsData[] = [
                    'product_name' => 'General Kitchen / Batch Usage',
                    'product_code' => '-',
                    'produced_qty' => '-',
                    'rm_qty_used' => format_stock_qty($qtyUsed) . ' ' . ($material->consumption_unit ?? $material->unit),
                    'rm_qty_used_purchase' => format_stock_qty($qtyUsed / $factor) . ' ' . $material->unit,
                    'recipe_per_unit' => '-',
                ];
            }

            $records[] = [
                'entry_id' => $u->production_entry_id,
                'entry_no' => $u->entry_no,
                'date' => $u->production_date ? date('d-M-Y', strtotime($u->production_date)) : '-',
                'datetime' => $u->usage_created_at ? date('d-M-Y h:i A', strtotime($u->usage_created_at)) : '-',
                'creator' => $u->creator_name ?? '-',
                'notes' => $u->entry_notes,
                'batch_rm_qty' => format_stock_qty($qtyUsed) . ' ' . ($material->consumption_unit ?? $material->unit),
                'batch_rm_qty_purchase' => format_stock_qty($qtyUsed / $factor) . ' ' . $material->unit,
                'products' => $productsData,
            ];
        }

        return response()->json([
            'success' => true,
            'material' => [
                'id' => $material->id,
                'name' => $material->name,
                'unit' => $material->unit,
                'consumption_unit' => $material->consumption_unit ?? $material->unit,
                'conversion_factor' => $factor,
            ],
            'filter' => [
                'start' => $startDT,
                'end' => $endDT,
                'formatted' => date('d-M-Y h:i A', strtotime($startDT)) . ' to ' . date('d-M-Y h:i A', strtotime($endDT)),
            ],
            'total_used' => $totalUsedConsumption,
            'total_used_consumption_formatted' => format_stock_qty($totalUsedConsumption) . ' ' . ($material->consumption_unit ?? $material->unit),
            'total_used_purchase_formatted' => format_stock_qty($totalUsedConsumption / $factor) . ' ' . $material->unit,
            'records' => $records,
        ]);
    }
}
