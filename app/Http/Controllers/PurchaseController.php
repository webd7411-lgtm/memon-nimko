<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Models\PurchaseItem;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;
use App\Models\VendorLedger;
use App\Models\VendorPayment;
use App\Models\InwardGatepass;
use App\Models\PurchaseReturn;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\Auth;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $purchaseQuery = Purchase::with([
            'branch',
            'warehouse',
            'vendor',
            'items.product',
            'return',
            'checkedBy'
        ]);

        if (!is_all_branches()) {
            $purchaseQuery->where('branch_id', active_branch_id());
        }

        if ($request->start_date && $request->end_date) {
            $purchaseQuery->whereBetween('purchase_date', [
                $request->start_date,
                $request->end_date
            ]);
        }

        if ($request->check_status === 'checked') {
            $purchaseQuery->where('is_checked', true);
        } elseif ($request->check_status === 'unchecked') {
            $purchaseQuery->where(function ($q) {
                $q->where('is_checked', false)->orWhereNull('is_checked');
            });
        }

        $purchases = $purchaseQuery->get();
        $inwardQuery = InwardGatepass::with([
            'branch',
            'warehouse',
            'vendor',
            'items.product',
            'checkedBy'
        ])
            ->where('status', 'linked')
            ->where('bill_status', 'billed');

        if (!is_all_branches()) {
            $inwardQuery->where('branch_id', active_branch_id());
        }

        if ($request->start_date && $request->end_date) {
            $inwardQuery->whereBetween('gatepass_date', [
                $request->start_date,
                $request->end_date
            ]);
        }

        if ($request->check_status === 'checked') {
            $inwardQuery->where('is_checked', true);
        } elseif ($request->check_status === 'unchecked') {
            $inwardQuery->where(function ($q) {
                $q->where('is_checked', false)->orWhereNull('is_checked');
            });
        }

        $inwards = $inwardQuery->get();

        /* ================= MERGE ================= */
        $Purchase = $purchases->concat($inwards);

        $Purchase = $Purchase->sortByDesc(function ($row) {
            return \Carbon\Carbon::parse(
                $row instanceof \App\Models\Purchase
                    ? $row->purchase_date
                    : $row->gatepass_date
            )->timestamp . ($row->created_at->timestamp ?? 0);
        })->values(); // 👈 reset keys

        return view('admin_panel.purchase.index', compact('Purchase'))
            ->with([
                'start_date'   => $request->start_date,
                'end_date'     => $request->end_date,
                'check_status' => $request->check_status,
            ]);
    }


    public function addBill($gatepassId)
    {
        // Fetch the gatepass along with its related items and products
        $gatepass = InwardGatepass::with('items.product')->findOrFail($gatepassId);
        return view('admin_panel.inward.add_bill', compact('gatepass'));
    }

    public function editBill($gatepassId)
    {
        // Fetch the gatepass along with its related items and products for editing
        $gatepass = InwardGatepass::with('items.product', 'warehouse', 'vendor')->findOrFail($gatepassId);
        return view('admin_panel.inward.edit_bill', compact('gatepass'));
    }


    public function add_purchase()
    {
        // $userId = Auth::id();
        $Purchase = Purchase::get();
        $Vendor = Vendor::get();
        $Warehouse = Warehouse::get();
        return view('admin_panel.purchase.add_purchase', compact('Vendor', "Warehouse", 'Purchase'));
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'vendor_id'       => 'nullable|exists:vendors,id',
            'purchase_date'   => 'nullable|date',
            'purchase_to'     => 'required|in:shop,warehouse',
            'warehouse_id'    => 'nullable|required_if:purchase_to,warehouse|exists:warehouses,id',

            'note'            => 'nullable|string',
            'discount'        => 'nullable|numeric|min:0',
            'extra_cost'      => 'nullable|numeric|min:0',

            'product_id'      => 'array',
            'product_id.*'    => 'nullable|exists:products,id',

            'qty'             => 'array',
            'qty.*'           => 'nullable|numeric|min:0',

            'price'           => 'array',
            'price.*'         => 'nullable|numeric|min:0',

            'unit'            => 'nullable|array',
            'unit.*'          => 'nullable|string',

            'item_discount'   => 'nullable|array',
            'item_discount.*' => 'nullable|numeric|min:0',

            'item_disc'       => 'nullable|array',
            'item_disc.*'     => 'nullable|numeric|min:0',

            'item_note'   => 'nullable|array',
            'item_note.*' => 'nullable|string',

            'variant_id'      => 'nullable|array',
            'variant_id.*'    => 'nullable',
        ]);

        DB::transaction(function () use ($validated, $request) {

            /* ================= PURCHASE MASTER ================= */

            $invoiceNo = Purchase::generateInvoiceNo();

            $currentBranchId = active_branch_id();

            $purchase = Purchase::create([
                'branch_id'     => $currentBranchId,
                'vendor_id'     => $validated['vendor_id'] ?? null,
                'purchase_date' => $validated['purchase_date'] ?? now(),
                'invoice_no'    => $invoiceNo,

                'warehouse_id'  => $validated['purchase_to'] === 'warehouse'
                    ? $validated['warehouse_id']
                    : null,

                'note'          => $validated['note'] ?? null,

                'subtotal'      => 0,
                'discount'      => 0,
                'extra_cost'    => 0,
                'net_amount'    => 0,
                'paid_amount'   => 0,
                'due_amount'    => 0,
            ]);

            $subtotal = 0;

            // discount source (new or old)
            $itemDiscounts = $validated['item_discount'] ?? $request->input('item_disc', []);

            /* ================= ITEMS LOOP ================= */

            foreach (($validated['product_id'] ?? []) as $index => $productId) {

                $qty   = $validated['qty'][$index] ?? 0;
                $price = $validated['price'][$index] ?? 0;

                if (!$productId || !$qty || !is_numeric($price)) {
                    continue;
                }

                $discPerPiece = isset($itemDiscounts[$index])
                    ? floatval($itemDiscounts[$index])
                    : 0;

                $unitPriceAfterDisc = max(0, $price - $discPerPiece);
                $lineTotal = $unitPriceAfterDisc * $qty;

                $variantId = $validated['variant_id'][$index] ?? null;

                PurchaseItem::create([
                    'purchase_id'   => $purchase->id,
                    'product_id'    => $productId,
                    'variant_id'    => $variantId,
                    'unit'          => $validated['unit'][$index] ?? null,
                    'price'         => $price,
                    'item_discount' => $discPerPiece,
                    'qty'           => $qty,
                    'line_total'    => $lineTotal,
                ]);


                $subtotal += $lineTotal;

                /* ================= GRAM CONVERSION FOR STOCK ================= */
                $productRecord = Product::with('unit')->find($productId);
                $unitName = strtolower($productRecord->unit->name ?? '');
                $prodName = strtolower($productRecord->item_name);
                $isGram = str_contains($unitName, 'gram') || str_contains($unitName, 'gm') || 
                          str_contains($prodName, 'gram') || str_contains($prodName, ' gm') || 
                          $productRecord->unit_type === 'kg';
                
                $variantId = !empty($validated['variant_id'][$index]) ? $validated['variant_id'][$index] : null;
                if ($isGram) {
                    if (!empty($variantId)) {
                        if ($validated['purchase_to'] === 'shop') {
                            // Shop stock with variant is tracked in variant units (e.g. bags / packs)
                            $qtyStock = $qty;
                        } else {
                            // Warehouse stock stores grams for KG items
                            $gramPerUnit = 1000;
                            $variantRec = \App\Models\ProductVariant::find($variantId);
                            if ($variantRec && (float)$variantRec->size_value > 0) {
                                $gramPerUnit = ($variantRec->size_unit === 'kg')
                                    ? ((float)$variantRec->size_value * 1000)
                                    : (float)$variantRec->size_value;
                            }
                            $qtyStock = $qty * $gramPerUnit;
                        }
                    } else {
                        $qtyStock = $qty * 1000;
                        $variantId = null;
                    }
                } else {
                    $qtyStock = $qty;
                }

                /* ================= STOCK UPDATE ================= */

                if ($validated['purchase_to'] === 'shop') {

                    // ➕ SHOP STOCK
                    $stockQuery = Stock::where('branch_id', $currentBranchId)
                        ->where('product_id', $productId)
                        ->where(function ($q) {
                            $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                        });
                    if ($variantId) {
                        $stockQuery->where('variant_id', $variantId);
                    } else {
                        $stockQuery->where(function ($q) {
                            $q->whereNull('variant_id')->orWhere('variant_id', 0);
                        });
                    }
                    $stock = $stockQuery->first();

                    if ($stock) {
                        $stock->qty += $qtyStock;
                        $stock->save();
                    } else {
                        Stock::create([
                            'branch_id'    => $currentBranchId,
                            'warehouse_id' => null,
                            'product_id'   => $productId,
                            'variant_id'   => $variantId,
                            'qty'          => $qtyStock,
                        ]);
                    }
                } else {

                    // ➕ WAREHOUSE STOCK
                    $warehouseId = $validated['warehouse_id'];

                    $warehouseStock = WarehouseStock::where('branch_id', $currentBranchId)
                        ->where('warehouse_id', $warehouseId)
                        ->where('product_id', $productId)
                        ->when($variantId, fn($q) => $q->where('variant_id', $variantId), fn($q) => $q->whereNull('variant_id'))
                        ->first();

                    if ($warehouseStock) {
                        $warehouseStock->quantity += $qtyStock;
                        $warehouseStock->save();
                    } else {
                        WarehouseStock::create([
                            'branch_id'    => $currentBranchId,
                            'warehouse_id' => $warehouseId,
                            'product_id'   => $productId,
                            'variant_id'   => $variantId,
                            'quantity'     => $qtyStock,
                            'remarks'      => 'Purchase Entry',
                        ]);
                    }
                }
            }

            /* ================= TOTALS ================= */

            $discount   = floatval($request->discount ?? 0);
            $extraCost  = floatval($request->extra_cost ?? 0);
            $netAmount  = max(0, ($subtotal - $discount) + $extraCost);
            $paidAmount = floatval($request->paid_amount ?? 0);
            $dueAmount  = max(0, $netAmount - $paidAmount);

            if ($dueAmount > 0 && empty($validated['vendor_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'vendor_id' => ['Vendor is required for credit purchase (Due Balance > 0).'],
                ]);
            }

            $status     = ($paidAmount >= $netAmount && $netAmount > 0) ? 'paid' : (($paidAmount > 0) ? 'partial' : 'unpaid');

            $purchase->update([
                'subtotal'        => $subtotal,
                'discount'        => $discount,
                'extra_cost'      => $extraCost,
                'net_amount'      => $netAmount,
                'paid_amount'     => $paidAmount,
                'due_amount'      => $dueAmount,
                'status_purchase' => $status,
            ]);

            /* ================= VENDOR LEDGER & PAYMENT ================= */

            $vendorId = $validated['vendor_id'] ?? null;
            
            if ($vendorId) {
                $ledger = VendorLedger::firstOrNew(['vendor_id' => $vendorId]);
                
                // If new ledger (shouldn't happen if vendor created properly, but safety fallback)
                if (!$ledger->exists) {
                    $v = Vendor::find($vendorId);
                    $initialParams = $v ? $v->opening_balance : 0;
                    $ledger->opening_balance = $initialParams;
                    $ledger->closing_balance = $initialParams;
                    $ledger->previous_balance = 0;
                }

                // Update stats
                $ledger->admin_or_user_id = auth()->id();
                $ledger->previous_balance = $ledger->closing_balance;
                $ledger->closing_balance  += $netAmount; // Add purchase bill amount

                // If paid amount was entered directly at purchase creation
                if ($paidAmount > 0) {
                    $lastPayment = VendorPayment::latest('id')->first();
                    $nextNumber = 1;
                    if ($lastPayment && $lastPayment->payment_no) {
                        $lastNumber = (int) str_replace('PAY-', '', $lastPayment->payment_no);
                        $nextNumber = $lastNumber + 1;
                    }
                    $paymentNo = 'PAY-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

                    $paymentNote = $request->payment_note ?: ('Paid on Purchase (' . $purchase->invoice_no . ')');

                    VendorPayment::create([
                        'payment_no'       => $paymentNo,
                        'vendor_id'        => $vendorId,
                        'admin_or_user_id' => auth()->id(),
                        'branch_id'        => active_branch_id(),
                        'payment_date'     => $purchase->purchase_date,
                        'amount'           => $paidAmount,
                        'payment_method'   => $request->payment_method ?? 'Cash',
                        'note'             => $paymentNote,
                    ]);

                    // Deduct paid amount from vendor balance
                    $ledger->closing_balance -= $paidAmount;
                }

                $ledger->save();
            }
        });

        return redirect()
            ->route('Purchase.home')
            ->with('success', 'Purchase has been successfully added');
    }


    public function store_inwardbill(Request $request, $gatepassId)
    {
        $validated = $request->validate([
            'vendor_id'       => 'nullable|exists:vendors,id',
            'received_in'     => 'required|in:shop,warehouse',
            'warehouse_id'    => 'nullable|required_if:received_in,warehouse|exists:warehouses,id',
            'purchase_date'   => 'required|date',
            'company_invoice_no' => 'required|string|max:255',
            'discount'        => 'nullable|numeric|min:0',
            'extra_cost'      => 'nullable|numeric|min:0',
            'subtotal'        => 'nullable|numeric|min:0',
            'net_amount'      => 'nullable|numeric|min:0',

            'product_id'      => 'array',
            'product_id.*'    => 'nullable|exists:products,id',
            'qty'             => 'array',
            'qty.*'           => 'nullable|numeric|min:1',
            'price'           => 'array',
            'price.*'         => 'required|numeric|min:0',

            // ✅ ADD THESE
            'item_discount'           => 'nullable|array',
            'item_discount.*'         => 'nullable|numeric|min:0',
            'discount_type'           => 'nullable|array',
            'discount_type.*'         => 'nullable|in:pkr,percent',
        ]);


        DB::transaction(function () use ($validated, $gatepassId, $request) {

            // 🔹 Get existing gatepass
            $gatepass = InwardGatepass::findOrFail($gatepassId);

            // 🔹 Use the same invoice_no (no new number)
            $invoiceNo = $gatepass->invoice_no;

            // 🔹 Take totals directly from request
            $subtotal   = $request->subtotal ?? 0;
            $discount   = $request->discount ?? 0;
            $extraCost  = $request->extra_cost ?? 0;
            $netAmount  = $request->net_amount ?? 0;

            // 🔹 Update Gatepass record
            $gatepass->update([
                'receive_type'   => $validated['received_in'],
                'warehouse_id'  => $validated['received_in'] === 'warehouse'
                    ? $validated['warehouse_id']
                    : null,
                'company_invoice_no'  => $validated['company_invoice_no'], // ✅ NEW
                'subtotal'      => $subtotal,
                'discount'      => $discount,
                'extra_cost'    => $extraCost,
                'net_amount'    => $netAmount,
                'item_discount' => collect($request->item_discount)->sum() ?? 0,
                'paid_amount'   => 0,
                'due_amount'    => $netAmount,
                'bill_status'   => 'billed',
                'status'        => 'linked',
            ]);

            foreach ($gatepass->items as $item) {
                $discountValue = $request->item_discount[$item->id] ?? 0;
                $discountType  = $request->discount_type[$item->id] ?? 'pkr';
                $price         = $request->price[$item->id] ?? 0; // ✅ Catch price

                $item->price          = $price; // ✅ Save Price
                $item->discount_value = $discountValue;
                $item->discount_type  = $discountType;
                $item->save();
            }
            $ledger = VendorLedger::firstOrNew(['vendor_id' => $validated['vendor_id']]);

            if (!$ledger->exists) {
                // Initialize if new
                $v = Vendor::find($validated['vendor_id']);
                $initialParams = $v ? $v->opening_balance : 0;
                $ledger->opening_balance = $initialParams;
                $ledger->closing_balance = $initialParams;
                $ledger->previous_balance = 0;
            }

            $ledger->admin_or_user_id = auth()->id();
            $ledger->previous_balance = $ledger->closing_balance;
            $ledger->closing_balance  += (float)$netAmount;
            $ledger->save();
        });

        return redirect()->route('InwardGatepass.home')->with('success', 'Bill successfully added to the Inward Gatepass.');
    }

    public function update_inwardbill(Request $request, $gatepassId)
    {
        $validated = $request->validate([
            'vendor_id'       => 'nullable|exists:vendors,id',
            'received_in'     => 'required|in:shop,warehouse',
            'warehouse_id'    => 'nullable|required_if:received_in,warehouse|exists:warehouses,id',
            'purchase_date'   => 'required|date',
            'company_invoice_no' => 'required|string|max:255',
            'discount'        => 'nullable|numeric|min:0',
            'extra_cost'      => 'nullable|numeric|min:0',
            'subtotal'        => 'nullable|numeric|min:0',
            'net_amount'      => 'nullable|numeric|min:0',

            'product_id'      => 'array',
            'product_id.*'    => 'nullable|exists:products,id',
            'qty'             => 'array',
            'qty.*'           => 'nullable|numeric|min:1',
            'price'           => 'array',
            'price.*'         => 'required|numeric|min:0',

            // ✅ ADD THESE
            'item_discount'           => 'nullable|array',
            'item_discount.*'         => 'nullable|numeric|min:0',
            'discount_type'           => 'nullable|array',
            'discount_type.*'         => 'nullable|in:pkr,percent',
        ]);


        DB::transaction(function () use ($validated, $gatepassId, $request) {

            // 🔹 Get existing gatepass
            $gatepass = InwardGatepass::findOrFail($gatepassId);

            // 🔹 Store old net_amount for ledger adjustment
            $oldNetAmount = $gatepass->net_amount ?? 0;

            // 🔹 Take totals directly from request
            $subtotal   = $request->subtotal ?? 0;
            $discount   = $request->discount ?? 0;
            $extraCost  = $request->extra_cost ?? 0;
            $netAmount  = $request->net_amount ?? 0;

            // 🔹 Update Gatepass record
            $gatepass->update([
                'receive_type'   => $validated['received_in'],
                'warehouse_id'  => $validated['received_in'] === 'warehouse'
                    ? $validated['warehouse_id']
                    : null,
                'company_invoice_no'  => $validated['company_invoice_no'], // ✅ NEW
                'subtotal'      => $subtotal,
                'discount'      => $discount,
                'extra_cost'    => $extraCost,
                'net_amount'    => $netAmount,
                'item_discount' => collect($request->item_discount)->sum() ?? 0,
                'paid_amount'   => $gatepass->paid_amount ?? 0,  // Keep existing paid amount
                'due_amount'    => $netAmount - ($gatepass->paid_amount ?? 0),  // Recalculate due
                'bill_status'   => 'billed',
                'status'        => 'linked',
            ]);


            foreach ($gatepass->items as $item) {
                $discountValue = $request->item_discount[$item->id] ?? 0;
                $discountType  = $request->discount_type[$item->id] ?? 'pkr';
                $price         = $request->price[$item->id] ?? 0; // ✅ Catch price
                
                $item->price          = $price; // ✅ Save Price
                $item->discount_value = $discountValue;
                $item->discount_type  = $discountType;
                $item->save();
            }

            // 🔹 Adjust Vendor Ledger
            $ledger = VendorLedger::firstOrNew(['vendor_id' => $validated['vendor_id']]);
            
            if (!$ledger->exists) {
                // Initialize if new (Edge case)
                $v = Vendor::find($validated['vendor_id']);
                $initialParams = $v ? $v->opening_balance : 0;
                $ledger->opening_balance = $initialParams;
                $ledger->closing_balance = $initialParams;
                $ledger->previous_balance = 0;
                // If creating new, the "old net amount" didn't exist in this ledger, so we just add the NEW net amount?
                // Actually if ledger didn't exist, we assume closing balance starts at opening.
                // The difference logic relies on ledger having the OLD bill amount.
                // If ledger is NEW, it means it missed the old bill. So we should probably just add the NEW Net Amount effectively.
                // amountDifference = netAmount - oldNetAmount.
                // If ledger didn't exist, oldNetAmount wasn't in it. So we should add netAmount.
                // But let's stick to standard difference logic assuming consistency.
                // If ledger missing, we assume it's fresh.
                // effectively closing = opening + netAmount.
            }
            
            // If ledger existed, we apply difference. 
            // If it's new, we apply difference? 
            // oldNetAmount is from GATEPASS. Ledger is unrelated entity.
            // If ledger is new, closing = opening.
            // We want closing = opening + netAmount.
            // difference = netAmount - oldNetAmount.
            // If we do closing + difference => opening + netAmount - oldNetAmount.
            // This subtracts oldNetAmount which wasn't there!
            // So if ledger is NEW, we should NOT subtract oldNetAmount.
            
            if ($ledger->wasRecentlyCreated || !$ledger->exists) {
                // New ledger: Closing = Opening + New Bill Amount
                $ledger->closing_balance += $netAmount;
            } else {
                // Existing ledger: Apply difference
                $amountDifference = $netAmount - $oldNetAmount;
                $ledger->previous_balance = $ledger->closing_balance;
                $ledger->closing_balance += $amountDifference;
            }

            $ledger->admin_or_user_id = auth()->id();
            $ledger->save();
        });


        return redirect()->route('InwardGatepass.home')->with('success', 'Bill successfully updated.');
    }




    // public function store_inwardbill(Request $request, $gatepassId = null)
    // {
    //     dd($request);
    //     if ($gatepassId) {
    //         $gatepass = InwardGatepass::with('purchase')->findOrFail($gatepassId);
    //         if ($gatepass->purchase) {
    //             return back()->with('error', 'This gatepass already has an associated bill.');
    //         }
    //     } else {
    //         $gatepass = null;
    //     }
    //     $validated = $request->validate([
    //         'invoice_no'      => 'nullable|string',
    //         'vendor_id'       => 'nullable|exists:vendors,id',
    //         'purchase_date'   => 'nullable|date',
    //         'warehouse_id'    => 'nullable|exists:warehouses,id',
    //         'note'            => 'nullable|string',
    //         'discount'        => 'nullable|numeric|min:0',
    //         'extra_cost'      => 'nullable|numeric|min:0',
    //         'product_id'      => 'array',
    //         'product_id.*'    => 'nullable|exists:products,id',
    //         'qty'             => 'array',
    //         'qty.*'           => 'nullable|required_with:product_id.*|numeric|min:1',
    //         'price'           => 'array',
    //         'price.*'         => 'nullable|required_with:product_id.*|numeric|min:0',
    //         'unit'            => 'array',
    //         'unit.*'          => 'nullable|required_with:product_id.*|string',
    //         'item_discount'   => 'nullable|array',
    //         'item_discount.*' => 'nullable|numeric|min:0',
    //     ]);
    //     DB::transaction(function () use ($validated, $request, $gatepass) {
    //         $lastInvoice = Purchase::latest()->value('invoice_no');
    //         $nextInvoice = $lastInvoice
    //             ? 'INV-' . str_pad(((int) filter_var($lastInvoice, FILTER_SANITIZE_NUMBER_INT)) + 1, 5, '0', STR_PAD_LEFT)
    //             : 'INV-00001';
    //         $purchase = Purchase::create([
    //             'branch_id'       => auth()->user()->id,
    //             'warehouse_id'    => $validated['warehouse_id'],
    //             'vendor_id'       => $validated['vendor_id'],
    //             'purchase_date'   => $validated['purchase_date'] ?? now(),
    //             'invoice_no'      => $validated['invoice_no'] ?? $nextInvoice,
    //             'note'             => $validated['note'] ?? null,
    //             'subtotal'        => 0,
    //             'discount'        => 0,
    //             'extra_cost'      => 0,
    //             'net_amount'      => 0,
    //             'paid_amount'     => 0,
    //             'due_amount'      => 0,
    //         ]);
    //         $subtotal = 0;
    //         foreach ($validated['product_id'] as $index => $productId) {
    //             $qty = $validated['qty'][$index] ?? 0;
    //             $price = $validated['price'][$index] ?? 0;
    //             if (empty($productId) || empty($qty) || empty($price)) {
    //                 continue;
    //             }
    //             $disc = $validated['item_discount'][$index] ?? 0;
    //             $unit = $validated['unit'][$index] ?? null;
    //             $lineTotal = ($price * $qty) - $disc;
    //             PurchaseItem::create([
    //                 'purchase_id'     => $purchase->id,
    //                 'product_id'      => $productId,
    //                 'unit'            => $unit,
    //                 'price'           => $price,
    //                 'item_discount'   => $disc,
    //                 'qty'             => $qty,
    //                 'line_total'      => $lineTotal,
    //             ]);
    //             $subtotal += $lineTotal;
    //             $stock = Stock::where('branch_id', auth()->user()->id)
    //                 ->where('warehouse_id', $validated['warehouse_id'])
    //                 ->where('product_id', $productId)
    //                 ->first();
    //             if ($stock) {
    //                 $stock->qty += $qty;
    //                 $stock->save();
    //             } else {
    //                 Stock::create([
    //                     'branch_id'       => auth()->user()->id,
    //                     'warehouse_id'    => $validated['warehouse_id'],
    //                     'product_id'      => $productId,
    //                     'qty'             => $qty,
    //                 ]);
    //             }
    //         }
    //         $discount = $request->discount ?? 0;
    //         $extraCost = $request->extra_cost ?? 0;
    //         $netAmount = ($subtotal - $discount) + $extraCost;
    //         $purchase->update([
    //             'subtotal'    => $subtotal,
    //             'discount'    => $discount,
    //             'extra_cost'  => $extraCost,
    //             'net_amount'  => $netAmount,
    //             'due_amount'  => $netAmount,
    //         ]);
    //         $previousLedger = VendorLedger::where('vendor_id', $validated['vendor_id'])
    //             ->latest('id')
    //             ->first();

    //         $openingBalance = $previousLedger ? $previousLedger->closing_balance : 0;
    //         $newClosingBalance = $openingBalance + (float)$netAmount;

    //         VendorLedger::create([
    //             'vendor_id'         => $validated['vendor_id'],
    //             'admin_or_user_id'  => auth()->id(),
    //             'opening_balance'   => $openingBalance,
    //             'previous_balance'  => $netAmount,
    //             'closing_balance'   => $newClosingBalance,
    //         ]);
    //         if ($gatepass) {
    //             $gatepass->purchase_id = $purchase->id;
    //             $gatepass->status = 'linked';
    //             $gatepass->save();
    //         }
    //     });
    //     return redirect()->route('InwardGatepass.home')->with('success', 'Purchase has been successfully added');
    // }

    private function isSuperAdminUser(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        return $user->id === 1
            || $user->email === 'admin@admin.com'
            || (method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'super-admin', 'Admin']));
    }

    private function hasPurchaseEditUnlock($id): bool
    {
        $ts = session('purchase_edit_unlocked_' . $id);
        return $ts && (now()->timestamp - (int) $ts) <= 1800;
    }

    public function verifyEditPassword(Request $request, $id)
    {
        if (!$this->isSuperAdminUser()) {
            return response()->json(['success' => false, 'message' => 'Only Super Admin can edit purchases.'], 403);
        }

        $request->validate(['password' => 'required|string']);

        $expectedPassword = (string) env('PURCHASE_EDIT_PASSWORD', env('DISTRIBUTOR_SALE_EDIT_PASSWORD', 'faisal15'));
        if (!hash_equals($expectedPassword, (string) $request->password)) {
            return response()->json(['success' => false, 'message' => 'Incorrect password.'], 422);
        }

        session(['purchase_edit_unlocked_' . $id => now()->timestamp]);

        return response()->json([
            'success'  => true,
            'redirect' => route('purchase.edit', $id),
        ]);
    }

    public function edit($id)
    {
        if (!$this->isSuperAdminUser()) {
            abort(403, 'Only Super Admin can edit purchases.');
        }
        if (!$this->hasPurchaseEditUnlock($id)) {
            return redirect()->route('Purchase.home')->with('error', 'Please enter Super Admin password to edit this purchase.');
        }

        $purchase   = Purchase::with('items.product')->findOrFail($id);
        $Vendor     = Vendor::all();
        $Warehouse  = Warehouse::all();

        $productsCatalog = \App\Models\Product::whereNull('distributor_id')
            ->with('brand')
            ->orderBy('item_name')
            ->get()
            ->map(function ($p) {
                return [
                    'id'        => $p->id,
                    'item_name' => (string) ($p->item_name ?? ''),
                    'item_code' => (string) ($p->item_code ?? ''),
                    'barcode'   => (string) ($p->barcode_path ?? ''),
                    'brand'     => (string) ($p->brand->name ?? ''),
                    'unit'      => (string) ($p->unit_id ?? ''),
                    'price'     => (float) ($p->wholesale_price ?? $p->price ?? 0),
                ];
            })
            ->values();

        return view('admin_panel.purchase.edit', compact('purchase', 'Vendor', 'Warehouse', 'productsCatalog'));
    }


    public function update(Request $request, $id)
    {
        if (!$this->isSuperAdminUser()) {
            abort(403, 'Only Super Admin can edit purchases.');
        }
        if (!$this->hasPurchaseEditUnlock($id)) {
            return redirect()->route('Purchase.home')->with('error', 'Super Admin password verification expired or required.');
        }
        $validated = $request->validate([
            'invoice_no'      => 'nullable|string',
            'vendor_id'       => 'nullable|exists:vendors,id',
            'purchase_date'   => 'nullable|date',
            'warehouse_id'    => 'nullable|exists:warehouses,id',
            'note'            => 'nullable|string',
            'discount'        => 'nullable|numeric|min:0',
            'extra_cost'      => 'nullable|numeric|min:0',

            'product_id'      => 'array',
            'product_id.*'    => 'nullable|exists:products,id',

            'qty'             => 'array',
            'qty.*'           => 'nullable|numeric|min:0',

            'price'           => 'array',
            'price.*'         => 'nullable|numeric|min:0',

            'unit'            => 'nullable|array',
            'unit.*'          => 'nullable|string',

            'item_disc'       => 'nullable|array',
            'item_disc.*'     => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $request, $id) {
            $purchase = Purchase::with('items')->findOrFail($id);
            $oldVendorId = $purchase->vendor_id;
            $oldCustomerId = $purchase->customer_id;
            $oldNetAmount = (float) $purchase->net_amount;
            $paidAmount = (float) $purchase->paid_amount;
            $purchaseBranchId = $purchase->branch_id ?? active_branch_id();
            $oldWarehouseId = $purchase->warehouse_id;
            $newWarehouseId = $validated['warehouse_id'] ?? null;

            // 1. Reverse OLD stock before deleting old items
            foreach ($purchase->items as $oldItem) {
                $oldProd = Product::with('unit')->find($oldItem->product_id);
                $oldUnitName = strtolower($oldProd->unit->name ?? '');
                $oldProdName = strtolower($oldProd->item_name ?? '');
                $oldIsGram = $oldProd && (
                    str_contains($oldUnitName, 'gram') || str_contains($oldUnitName, 'gm') ||
                    str_contains($oldProdName, 'gram') || str_contains($oldProdName, ' gm') ||
                    $oldProd->unit_type === 'kg'
                );
                $oldVarId = $oldItem->variant_id ?: null;
                $oldQty = (float) $oldItem->qty;
                if ($oldIsGram) {
                    if ($oldVarId && empty($oldWarehouseId)) {
                        $oldStockQty = $oldQty;
                    } elseif ($oldVarId && !empty($oldWarehouseId)) {
                        $vRec = \App\Models\ProductVariant::find($oldVarId);
                        $gPerUnit = ($vRec && (float)$vRec->size_value > 0)
                            ? ($vRec->size_unit === 'kg' ? (float)$vRec->size_value * 1000 : (float)$vRec->size_value)
                            : 1000;
                        $oldStockQty = $oldQty * $gPerUnit;
                    } else {
                        $oldStockQty = $oldQty * 1000;
                    }
                } else {
                    $oldStockQty = $oldQty;
                }

                if (empty($oldWarehouseId)) {
                    $stQ = Stock::where('branch_id', $purchaseBranchId)
                        ->where('product_id', $oldItem->product_id)
                        ->where(function ($q) { $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0); });
                    if ($oldVarId) {
                        $stQ->where('variant_id', $oldVarId);
                    } else {
                        $stQ->where(function ($q) { $q->whereNull('variant_id')->orWhere('variant_id', 0); });
                    }
                    if ($st = $stQ->first()) {
                        $st->qty -= $oldStockQty;
                        $st->save();
                    }
                } else {
                    $ws = WarehouseStock::where('warehouse_id', $oldWarehouseId)
                        ->where('product_id', $oldItem->product_id)
                        ->where('branch_id', $purchaseBranchId)
                        ->when($oldVarId, fn($q) => $q->where('variant_id', $oldVarId), fn($q) => $q->whereNull('variant_id'))
                        ->first()
                        ?? WarehouseStock::where('warehouse_id', $oldWarehouseId)->where('product_id', $oldItem->product_id)->first();
                    if ($ws) {
                        $ws->quantity -= $oldStockQty;
                        $ws->save();
                    }
                }
            }

            // 2. Delete old items
            $purchase->items()->delete();

            $subtotal = 0;
            $reqVariantIds = $request->input('variant_id', []);

            // 3. Insert new items and ADD new stock
            foreach (($validated['product_id'] ?? []) as $index => $productId) {
                $qty   = (float) ($validated['qty'][$index] ?? 0);
                $price = (float) ($validated['price'][$index] ?? 0);

                if (empty($productId) || $qty <= 0) {
                    continue;
                }

                $disc = (float) ($validated['item_disc'][$index] ?? 0);
                $unit = $validated['unit'][$index] ?? null;
                $variantId = !empty($reqVariantIds[$index]) ? $reqVariantIds[$index] : null;
                $lineTotal = max(0, ($price - $disc)) * $qty;

                PurchaseItem::create([
                    'purchase_id'   => $purchase->id,
                    'product_id'    => $productId,
                    'variant_id'    => $variantId,
                    'unit'          => $unit,
                    'price'         => $price,
                    'item_discount' => $disc,
                    'qty'           => $qty,
                    'line_total'    => $lineTotal,
                ]);

                $subtotal += $lineTotal;

                $newProd = Product::with('unit')->find($productId);
                $newUnitName = strtolower($newProd->unit->name ?? '');
                $newProdName = strtolower($newProd->item_name ?? '');
                $newIsGram = $newProd && (
                    str_contains($newUnitName, 'gram') || str_contains($newUnitName, 'gm') ||
                    str_contains($newProdName, 'gram') || str_contains($newProdName, ' gm') ||
                    $newProd->unit_type === 'kg'
                );
                if ($newIsGram) {
                    if ($variantId && empty($newWarehouseId)) {
                        $newStockQty = $qty;
                    } elseif ($variantId && !empty($newWarehouseId)) {
                        $vRec = \App\Models\ProductVariant::find($variantId);
                        $gPerUnit = ($vRec && (float)$vRec->size_value > 0)
                            ? ($vRec->size_unit === 'kg' ? (float)$vRec->size_value * 1000 : (float)$vRec->size_value)
                            : 1000;
                        $newStockQty = $qty * $gPerUnit;
                    } else {
                        $newStockQty = $qty * 1000;
                    }
                } else {
                    $newStockQty = $qty;
                }

                if (empty($newWarehouseId)) {
                    $stQ = Stock::where('branch_id', $purchaseBranchId)
                        ->where('product_id', $productId)
                        ->where(function ($q) { $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0); });
                    if ($variantId) {
                        $stQ->where('variant_id', $variantId);
                    } else {
                        $stQ->where(function ($q) { $q->whereNull('variant_id')->orWhere('variant_id', 0); });
                    }
                    $st = $stQ->first();
                    if ($st) {
                        $st->qty += $newStockQty;
                        $st->save();
                    } else {
                        Stock::create([
                            'branch_id'    => $purchaseBranchId,
                            'warehouse_id' => null,
                            'product_id'   => $productId,
                            'variant_id'   => $variantId,
                            'qty'          => $newStockQty,
                        ]);
                    }
                } else {
                    $ws = WarehouseStock::where('branch_id', $purchaseBranchId)
                        ->where('warehouse_id', $newWarehouseId)
                        ->where('product_id', $productId)
                        ->when($variantId, fn($q) => $q->where('variant_id', $variantId), fn($q) => $q->whereNull('variant_id'))
                        ->first();
                    if ($ws) {
                        $ws->quantity += $newStockQty;
                        $ws->save();
                    } else {
                        WarehouseStock::create([
                            'branch_id'    => $purchaseBranchId,
                            'warehouse_id' => $newWarehouseId,
                            'product_id'   => $productId,
                            'variant_id'   => $variantId,
                            'quantity'     => $newStockQty,
                            'remarks'      => 'Purchase Entry (Updated)',
                        ]);
                    }
                }
            }

            // Final calculations
            $discount  = (float) ($request->discount ?? 0);
            $extraCost = (float) ($request->extra_cost ?? 0);

            $netAmount = ($subtotal - $discount) + $extraCost;

            // Purchase table update
            $purchase->update([
                'vendor_id'     => $validated['vendor_id'] ?? null,
                'warehouse_id'  => $validated['warehouse_id'] ?? null,
                'purchase_date' => $validated['purchase_date'] ?? now(),
                'invoice_no'    => $validated['invoice_no'] ?? null,
                'note'          => $validated['note'] ?? null,
                'subtotal'      => $subtotal,
                'discount'      => $discount,
                'extra_cost'    => $extraCost,
                'net_amount'    => $netAmount,
                'due_amount'    => $netAmount,
            ]);

            // Vendor Ledger Update
            $vendorId = $validated['vendor_id'] ?? null;
            if ($vendorId) {
            $previousLedger = VendorLedger::where('vendor_id', $vendorId)->first();
            $openingBalance = $previousLedger ? $previousLedger->closing_balance : 0;
            $newClosingBalance = $openingBalance + $netAmount;

            VendorLedger::updateOrCreate(
                ['vendor_id' => $vendorId],
                [
                    'vendor_id'         => $vendorId,
                    'admin_or_user_id'  => auth()->id(),
                    'previous_balance'  => $subtotal,
                    'closing_balance'   => $newClosingBalance,
                    'opening_balance'   => $openingBalance,
                ]
            );
            }
        });

        session()->forget('purchase_edit_unlocked_' . $id);

        return redirect()->route('Purchase.home')->with('success', 'Purchase updated successfully!');
    }

    private function adjustPurchasePartyLedger(?int $vendorId, ?int $customerId, float $purchaseBalanceChange): void
    {
        if ($vendorId) {
            $ledger = VendorLedger::firstOrNew(['vendor_id' => $vendorId]);
            if (!$ledger->exists) {
                $openingBalance = (float) (Vendor::find($vendorId)?->opening_balance ?? 0);
                $ledger->opening_balance = $openingBalance;
                $ledger->closing_balance = $openingBalance;
                $ledger->previous_balance = 0;
            }
        } elseif ($customerId) {
            $ledger = CustomerLedger::firstOrNew(['customer_id' => $customerId]);
            if (!$ledger->exists) {
                $openingBalance = (float) (Customer::find($customerId)?->opening_balance ?? 0);
                $ledger->opening_balance = $openingBalance;
                $ledger->closing_balance = $openingBalance;
                $ledger->previous_balance = 0;
            }
        } else {
            return;
        }

        $ledger->admin_or_user_id = auth()->id();
        $ledger->previous_balance = (float) $ledger->closing_balance;
        $ledger->closing_balance = (float) $ledger->closing_balance
            + ($customerId ? -$purchaseBalanceChange : $purchaseBalanceChange);
        $ledger->save();
    }

    public function Invoice($id)
    {
        $purchase = Purchase::with('items.product')->findOrFail($id);
        $Vendor = Vendor::all();
        $Warehouse = Warehouse::all();
        return view('admin_panel.purchase.Invoice', compact('purchase', 'Vendor', 'Warehouse'));
    }



    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $purchase = Purchase::with('items')->findOrFail($id);
            $branchId = $purchase->branch_id ?? active_branch_id();
            $warehouseId = $purchase->warehouse_id;

            foreach ($purchase->items as $item) {
                $prod = Product::with('unit')->find($item->product_id);
                $uName = strtolower($prod->unit->name ?? '');
                $pName = strtolower($prod->item_name ?? '');
                $isGram = $prod && (
                    str_contains($uName, 'gram') || str_contains($uName, 'gm') ||
                    str_contains($pName, 'gram') || str_contains($pName, ' gm') ||
                    $prod->unit_type === 'kg'
                );
                $varId = $item->variant_id ?: null;
                $qty = (float) $item->qty;

                if ($isGram) {
                    if ($varId && empty($warehouseId)) {
                        $revQty = $qty;
                    } elseif ($varId && !empty($warehouseId)) {
                        $vRec = \App\Models\ProductVariant::find($varId);
                        $gPerUnit = ($vRec && (float)$vRec->size_value > 0)
                            ? ($vRec->size_unit === 'kg' ? (float)$vRec->size_value * 1000 : (float)$vRec->size_value)
                            : 1000;
                        $revQty = $qty * $gPerUnit;
                    } else {
                        $revQty = $qty * 1000;
                    }
                } else {
                    $revQty = $qty;
                }

                if (empty($warehouseId)) {
                    $stQ = Stock::where('branch_id', $branchId)
                        ->where('product_id', $item->product_id)
                        ->where(function ($q) { $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0); });
                    if ($varId) {
                        $stQ->where('variant_id', $varId);
                    } else {
                        $stQ->where(function ($q) { $q->whereNull('variant_id')->orWhere('variant_id', 0); });
                    }
                    if ($st = $stQ->first()) {
                        $st->qty -= $revQty;
                        $st->save();
                    }
                } else {
                    $ws = WarehouseStock::where('warehouse_id', $warehouseId)
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $branchId)
                        ->when($varId, fn($q) => $q->where('variant_id', $varId), fn($q) => $q->whereNull('variant_id'))
                        ->first()
                        ?? WarehouseStock::where('warehouse_id', $warehouseId)->where('product_id', $item->product_id)->first();
                    if ($ws) {
                        $ws->quantity -= $revQty;
                        $ws->save();
                    }
                }
            }

            $unpaidChange = (float)$purchase->net_amount - (float)$purchase->paid_amount;
            if ($unpaidChange != 0) {
                $this->adjustPurchasePartyLedger($purchase->vendor_id, $purchase->customer_id, -$unpaidChange);
            }

            $purchase->delete();
        });

        return redirect()->back()->with('success', 'Purchase deleted successfully.');
    }



    // purchase_reutun



    public function showReturnForm($id)
    {
        $purchase = Purchase::with(['vendor', 'warehouse', 'items.product'])->findOrFail($id);

        if (!is_all_branches()) {
            $activeBranch = active_branch_id();
            if ($purchase->branch_id && $purchase->branch_id != $activeBranch) {
                abort(403, 'Unauthorized access to purchase from another branch.');
            }
        }
        $Vendor = \App\Models\Vendor::all();
        $Warehouse = \App\Models\Warehouse::all();

        // compute already returned qty per product (for this purchase)
        foreach ($purchase->items as $item) {
            $returnedQty = \App\Models\PurchaseReturnItem::whereHas('purchaseReturn', function ($q) use ($purchase) {
                $q->where('purchase_id', $purchase->id);
            })->where('product_id', $item->product_id)->sum('qty');

            $item->available_qty = max(0, $item->qty - $returnedQty);
        }

        return view('admin_panel.purchase.purchase_return.create', compact('purchase', 'Vendor', 'Warehouse'));
    }


    // store return
    public function storeReturn(Request $request)
    {
        $validated = $request->validate([
            'purchase_id'  => 'required|exists:purchases,id',
            'vendor_id'    => 'required|exists:vendors,id',
            'return_date'  => 'required|date',

            // 🔥 CONDITIONAL warehouse
            'warehouse_id' => 'nullable|required_if:purchase_to,warehouse|exists:warehouses,id',

            'product_id'   => 'required|array',
            'product_id.*' => 'required|exists:products,id',

            'qty'          => 'required|array',
            'qty.*'        => 'required|numeric|min:0.01',

            'price'        => 'required|array',
            'price.*'      => 'required|numeric|min:0',

            'unit'         => 'required|array',
            'unit.*'       => 'required|string',

            'item_disc'    => 'nullable|array',
            'item_disc.*'  => 'nullable|numeric|min:0',

            'item_note'    => 'nullable|array',
            'item_note.*'  => 'nullable|string',

            'discount'     => 'nullable|numeric|min:0',
            'extra_cost'   => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $request) {

            $last = \App\Models\PurchaseReturn::latest()->first();
            $invoice = 'RTN-' . str_pad(($last->id ?? 0) + 1, 5, '0', STR_PAD_LEFT);

            $purchase = \App\Models\Purchase::find($validated['purchase_id']);
            $return = \App\Models\PurchaseReturn::create([
                'purchase_id'    => $validated['purchase_id'],
                'branch_id'      => $purchase->branch_id ?? active_branch_id(),
                'vendor_id'      => $validated['vendor_id'],
                'warehouse_id'   => $validated['warehouse_id'] ?? $purchase->warehouse_id ?? null, // ✅ COPY FROM PURCHASE IF FORM EMPTY
                'return_invoice' => $invoice,
                'return_date'    => $validated['return_date'],
                'remarks'        => $request->remarks ?? null,
            ]);

            $subtotal           = 0;
            $totalItemDiscount  = 0;

            foreach ($validated['product_id'] as $i => $productId) {

                $qty        = $validated['qty'][$i];
                $price      = $validated['price'][$i];
                $discPerPc  = $validated['item_disc'][$i] ?? 0;
                $unit       = $validated['unit'][$i];

                // ✅ correct discount calculation
                $itemDiscTotal = $discPerPc * $qty;
                $lineTotal     = ($price * $qty) - $itemDiscTotal;

                \App\Models\PurchaseReturnItem::create([
                    'purchase_return_id' => $return->id,
                    'product_id'         => $productId,
                    'qty'                => $qty,
                    'price'              => $price,
                    'item_discount'      => $discPerPc,
                    'unit'               => $unit,
                    'note'               => $request->item_note[$i] ?? null, // ✅ NOTE
                    'line_total'         => $lineTotal,
                ]);


                $subtotal          += $lineTotal;
                $totalItemDiscount += $itemDiscTotal;

                // stock minus — check original purchase (not request input)
                $originalPurchase = \App\Models\Purchase::find($validated['purchase_id']);
                $isWarehousePurchase = $originalPurchase && $originalPurchase->warehouse_id;

                $productRecord = \App\Models\Product::with('unit')->find($productId);
                $unitName = strtolower($productRecord->unit->name ?? '');
                $prodName = strtolower($productRecord->item_name ?? '');
                $isGram   = str_contains($unitName, 'gram') || str_contains($unitName, 'gm') || 
                            str_contains($prodName, 'gram') || str_contains($prodName, ' gm') || 
                            ($productRecord->unit_type ?? '') === 'kg';

                $origItem = $originalPurchase->items()->where('product_id', $productId)->first();
                $retVariantId = $request->input("variant_id.$index") ?: ($origItem ? $origItem->variant_id : null);

                if ($isGram) {
                    if ($retVariantId && !$isWarehousePurchase) {
                        // Shop stock with variant is tracked in pack units
                        $qtyDeductStock = $qty;
                    } elseif ($retVariantId && $isWarehousePurchase) {
                        $vRec = \App\Models\ProductVariant::find($retVariantId);
                        $gPerUnit = ($vRec && (float)$vRec->size_value > 0)
                            ? ($vRec->size_unit === 'kg' ? (float)$vRec->size_value * 1000 : (float)$vRec->size_value)
                            : 1000;
                        $qtyDeductStock = $qty * $gPerUnit;
                    } else {
                        $qtyDeductStock = $qty * 1000;
                    }
                } else {
                    $qtyDeductStock = $qty;
                }

                if ($isWarehousePurchase) {
                    $stock = \App\Models\WarehouseStock::where('warehouse_id', $originalPurchase->warehouse_id)
                        ->where('product_id', $productId)
                        ->where('branch_id', $originalPurchase->branch_id)
                        ->when($retVariantId, fn($q) => $q->where('variant_id', $retVariantId), fn($q) => $q->whereNull('variant_id'))
                        ->first()
                        ?? \App\Models\WarehouseStock::where('warehouse_id', $originalPurchase->warehouse_id)
                            ->where('product_id', $productId)
                            ->first();
                } else {
                    // SHOP stock (variant-scoped)
                    $stQ = Stock::where(function ($q) { $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0); })
                        ->where('product_id', $productId)
                        ->where('branch_id', $originalPurchase->branch_id);
                    if ($retVariantId) {
                        $stQ->where('variant_id', $retVariantId);
                    } else {
                        $stQ->where(function ($q) { $q->whereNull('variant_id')->orWhere('variant_id', 0); });
                    }
                    $stock = $stQ->first();
                }


                if ($stock) {
                    if ($isWarehousePurchase) {
                        $stock->quantity -= $qtyDeductStock;
                    } else {
                        $stock->qty -= $qtyDeductStock;
                    }
                    $stock->save();
                }
            }

            $overallDiscount = $validated['discount'] ?? 0;
            $extraCost       = $validated['extra_cost'] ?? 0;

            // ✅ final net
            $netAmount = ($subtotal - $overallDiscount) + $extraCost;

            $return->update([
                'bill_amount'    => $subtotal,
                'item_discount'  => $totalItemDiscount,
                'extra_discount' => $overallDiscount,
                'net_amount'     => $netAmount,
                'balance'        => $netAmount,
            ]);

            // Vendor Ledger Update for Return
            $ledger = \App\Models\VendorLedger::firstOrNew(['vendor_id' => $validated['vendor_id'] ?? null]);
            
            if (!$ledger->exists) {
                $v = \App\Models\Vendor::find($validated['vendor_id'] ?? null);
                $initialParams = $v ? $v->opening_balance : 0;
                $ledger->opening_balance = $initialParams;
                $ledger->closing_balance = $initialParams;
                $ledger->previous_balance = 0;
            }

            $ledger->admin_or_user_id = auth()->id();
            $ledger->previous_balance = $ledger->closing_balance;
            $ledger->closing_balance  -= $netAmount; // Subtract return amount
            $ledger->save();
        });

        return redirect()
            ->route('purchase.return.index')
            ->with('success', 'Purchase return successfully created');
    }

    public function purchaseReturnIndex()
    {
        $query = \App\Models\PurchaseReturn::with(['vendor', 'warehouse', 'purchase.branch', 'branch', 'items.product']);

        if (!is_all_branches()) {
            $branchId = active_branch_id();
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                  ->orWhereHas('purchase', function ($pq) use ($branchId) {
                      $pq->where('branch_id', $branchId);
                  });
            });
        }

        $returns = $query->latest()->get();

        return view('admin_panel.purchase.purchase_return.index', compact('returns'));
    }


    public function ReturnInvoice($id)
    {
        $purchase_return = PurchaseReturn::with(['vendor', 'warehouse', 'purchase.branch', 'branch', 'items.product'])
            ->findOrFail($id);

        if (!is_all_branches()) {
            $activeBranch = active_branch_id();
            $returnBranch = $purchase_return->branch_id ?? ($purchase_return->purchase->branch_id ?? null);
            if ($returnBranch && $returnBranch != $activeBranch) {
                abort(403, 'Unauthorized access to purchase return from another branch.');
            }
        }

        return view('admin_panel.purchase.purchase_return.return_Invoice', compact('purchase_return'));
    }

    public function toggleCheck(Request $request)
    {
        $request->validate([
            'id'   => 'required|integer',
            'type' => 'required|in:purchase,inward',
        ]);

        $record = $request->type === 'inward'
            ? InwardGatepass::findOrFail($request->id)
            : Purchase::findOrFail($request->id);

        if (!is_all_branches() && $record->branch_id && $record->branch_id != active_branch_id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized branch access.'], 403);
        }

        $newState = $request->has('is_checked')
            ? filter_var($request->is_checked, FILTER_VALIDATE_BOOLEAN)
            : !$record->is_checked;

        $record->is_checked = $newState;
        $record->checked_by = $newState ? Auth::id() : null;
        $record->checked_at = $newState ? now() : null;
        $record->save();

        return response()->json([
            'success'         => true,
            'is_checked'      => (bool) $record->is_checked,
            'checked_by_name' => $newState ? (Auth::user()->name ?? '') : null,
            'checked_at'      => $record->checked_at ? $record->checked_at->format('d-m-Y h:i A') : null,
            'message'         => $newState ? 'Purchase marked as Checked.' : 'Purchase marked as Unchecked.',
        ]);
    }
}
