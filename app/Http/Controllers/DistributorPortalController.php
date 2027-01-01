<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Distributor;
use App\Models\DistributorOrder;
use App\Models\DistributorOrderItem;
use App\Models\DistributorStock;
use App\Models\DistributorCustomer;
use App\Models\DistributorCustomerTier;
use App\Models\DistributorCustomerLedger;
use App\Models\DistributorSale;
use App\Models\DistributorSaleItem;
use App\Models\DistributorLedger;
use App\Models\DistributorPayment;
use App\Models\Account;
use App\Models\AccountHead;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\DistributorShopBooking;
use App\Models\DistributorShopBookingItem;
use App\Models\User;
use App\Models\ProductVariant;
use App\Models\DistributorClaim;
use App\Models\DistributorClaimItem;
use App\Models\DistributorSalesReturn;
use App\Models\DistributorSalesReturnItem;
use App\Models\DistributorVendor;
use App\Models\DistributorPurchase;
use App\Models\DistributorPurchaseItem;
use App\Models\DistributorVendorLedger;
use App\Models\DistributorEmployee;
use App\Models\DistributorEmployeeSalary;
use App\Models\DistributorExpense;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Unit;
use Illuminate\Support\Facades\Hash;


class DistributorPortalController extends Controller
{
    /**
     * Helper to retrieve currently authenticated distributor profile.
     */
    protected function getDistributor()
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Unauthorized');
        }
        // Order Booker & Distributor Staff direct distributor lookup
        if (in_array($user->usertype, ['order_booker', 'distributor_staff'], true)) {
            if ($user->distributor_id) {
                $assignedDist = Distributor::find($user->distributor_id);
                if ($assignedDist) {
                    return $assignedDist;
                }
            }
            $label = $user->usertype === 'order_booker' ? 'Order Booker' : 'Distributor Staff';
            abort(403, "{$label} account is not linked to any active distributor.");
        }


        $isAdmin = false;
        try {
            $isAdmin = ($user->email === 'admin@admin.com') || ($user->usertype === 'admin') || (method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'super-admin']));
        } catch (\Throwable $e) {
            $isAdmin = ($user->email === 'admin@admin.com') || ($user->usertype === 'admin');
        }

        // Allow Admin to view any distributor via request parameter or session
        if ($isAdmin) {
            if (request()->has('distributor_id')) {
                $chosen = Distributor::find(request('distributor_id'));
                if ($chosen) {
                    session(['active_portal_distributor_id' => $chosen->id]);
                    return $chosen;
                }
            }

            if (session()->has('active_portal_distributor_id')) {
                $sessionDist = Distributor::find(session('active_portal_distributor_id'));
                if ($sessionDist) {
                    return $sessionDist;
                }
            }
        }

        // Check if distributor relation exists for current user
        $distributor = Distributor::where('user_id', $user->id)->first();

        // For Super Admin / Admin testing portal: if user's distributor is null or has zero records, fallback to active distributor
        if ($isAdmin) {
            if (!$distributor || $distributor->code === 'DIST-0001') {
                $activeDist = Distributor::where('id', '!=', 1)->first();
                if ($activeDist) {
                    return $activeDist;
                }
            }
        }

        if (!$distributor && ($user->email === 'admin@admin.com' || $isAdmin)) {
            $distributor = Distributor::first();
            if (!$distributor) {
                // Auto create demo distributor if none exists
                $distributor = Distributor::create([
                    'user_id'         => $user->id,
                    'name'            => 'Main Company Distributor',
                    'code'            => 'DIST-0001',
                    'phone'           => '0300-0000000',
                    'city'            => 'Karachi',
                    'area'            => 'Saddar',
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'status'          => 'active',
                ]);
            }
        }

        if (!$distributor) {
            abort(403, 'No active distributor profile linked to this user account.');
        }

        return $distributor;
    }

    /**
     * Enforce strict role boundary: Order Bookers can ONLY access booking pages.
     */
    protected function enforceBookerRestriction()
    {
        $user = Auth::user();
        if ($user && $user->usertype === 'order_booker') {
            $rName = request()->route() ? request()->route()->getName() : '';
            if (!str_starts_with($rName, 'distributor.booker.') && $rName !== 'logout') {
                throw new \Illuminate\Http\Exceptions\HttpResponseException(
                    redirect()->route('distributor.booker.create')
                );
            }
        }
    }

    /**
     * Get ONLY products belonging to this distributor (created by distributor or explicitly assigned by Admin).
     * Never leaks Head Office / Shop products unless explicitly assigned.
     */
    protected function getAssignedProducts(Distributor $distributor, array $with = ['unit', 'variants'])
    {
        $assignedIds = $distributor->assignedProducts()->pluck('products.id')->toArray();

        return Product::with($with)
            ->where(function ($q) use ($distributor, $assignedIds) {
                $q->where('distributor_id', $distributor->id);
                if (!empty($assignedIds)) {
                    $q->orWhereIn('id', $assignedIds);
                }
            })
            ->orderBy('item_name')
            ->get();
    }

    /**
     * Ensure all submitted product IDs belong to or are assigned to this distributor.
     */
    protected function assertAssignedProducts(Distributor $distributor, array $productIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (empty($ids)) {
            return;
        }
        $allowedIds = $this->getAssignedProducts($distributor, [])->pluck('id')->toArray();
        $unassigned = array_diff($ids, $allowedIds);
        if (!empty($unassigned)) {
            throw new \Exception('One or more selected products do not belong to or are not assigned to this distributor.');
        }
    }


    /**
     * Distributor Portal Dashboard.
     */
    public function dashboard(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $user = Auth::user();
        $isAdmin = false;
        try {
            $isAdmin = ($user->email === 'admin@admin.com') || ($user->usertype === 'admin') || (method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'super-admin']));
        } catch (\Throwable $e) {
            $isAdmin = ($user->email === 'admin@admin.com') || ($user->usertype === 'admin');
        }

        $allDistributors = $isAdmin ? Distributor::where('status', 'active')->orderBy('name')->get() : collect();

        // Date Filter (Matching Super Admin)
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        // 1. Company Ledger & Settlement (Head Office Account)
        $companyLedgerEntries = DistributorLedger::where('distributor_id', $distributor->id)->get();
        $totalGoodsFromCompany = (float) $companyLedgerEntries->sum('debit');
        $totalPaidToCompany = (float) $companyLedgerEntries->sum('credit');
        $payableBalanceToCompany = (float) $distributor->current_balance;

        // 2. Retail Market & Trade Receivables (Field Operations)
        $retailCustomers = DistributorCustomer::where('distributor_id', $distributor->id)->get();
        $totalCustomers = $retailCustomers->count();
        $totalMarketDue = (float) $retailCustomers->sum('current_balance');
        $customersWithDueCount = $retailCustomers->where('current_balance', '>', 0)->count();

        $totalCustomerRecovery = (float) DistributorCustomerLedger::where('distributor_id', $distributor->id)
            ->where('type', 'payment_received')
            ->sum('credit');

        // Van Custody Stock
        $stockItems = DistributorStock::with('product')
            ->where('distributor_id', $distributor->id)
            ->get();
        $totalStockUnits = (float) $stockItems->sum('qty');
        $stockValuation = (float) $stockItems->sum(function($s) {
            return (float)$s->qty * (float)($s->avg_price ?: 0);
        });

        // 3. Secondary Sales Metrics
        $todaySales = (float) DistributorSale::where('distributor_id', $distributor->id)
            ->whereDate('sale_date', now()->format('Y-m-d'))
            ->sum('grand_total');

        $monthSales = (float) DistributorSale::where('distributor_id', $distributor->id)
            ->whereBetween('sale_date', [now()->startOfMonth()->format('Y-m-d'), now()->endOfMonth()->format('Y-m-d')])
            ->sum('grand_total');

        $periodSales = (float) DistributorSale::where('distributor_id', $distributor->id)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->sum('grand_total');

        $periodSalesCount = DistributorSale::where('distributor_id', $distributor->id)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->count();

        $allSales = DistributorSale::where('distributor_id', $distributor->id)->get();
        $totalSalesCount = $allSales->count();
        $totalSalesSum = (float) $allSales->sum('grand_total');
        $averageSaleValue = $totalSalesCount > 0 ? ($totalSalesSum / $totalSalesCount) : 0;

        // Demand Orders
        $pendingDemandsCount = DistributorOrder::where('distributor_id', $distributor->id)
            ->where('status', 'pending')
            ->count();
        $approvedDemandsCount = DistributorOrder::where('distributor_id', $distributor->id)
            ->where('status', 'approved')
            ->count();
        $totalDemandsCount = DistributorOrder::where('distributor_id', $distributor->id)->count();

        // 4. Trend Charts (Last 14 Days)
        $salesTrendLabels = [];
        $salesTrendData = [];
        $recoveryTrendData = [];

        for ($i = 13; $i >= 0; $i--) {
            $dayDate = now()->subDays($i)->format('Y-m-d');
            $salesTrendLabels[] = now()->subDays($i)->format('d M');

            $daySaleVal = (float) DistributorSale::where('distributor_id', $distributor->id)
                ->whereDate('sale_date', $dayDate)
                ->sum('grand_total');

            $dayRecVal = (float) DistributorCustomerLedger::where('distributor_id', $distributor->id)
                ->where('type', 'payment_received')
                ->whereDate('date', $dayDate)
                ->sum('credit');

            $salesTrendData[] = $daySaleVal;
            $recoveryTrendData[] = $dayRecVal;
        }

        // 5. Stock Breakdown for Donut/Bar Chart
        $stockBreakdownLabels = [];
        $stockBreakdownData = [];
        foreach ($stockItems as $st) {
            $name = $st->product->item_name ?? ('Item #' . $st->product_id);
            $stockBreakdownLabels[] = $name;
            $stockBreakdownData[] = (float) $st->qty;
        }

        // 6. Action Lists
        $recentRecoveries = DistributorCustomerLedger::with('customer')
            ->where('distributor_id', $distributor->id)
            ->where('type', 'payment_received')
            ->latest('id')
            ->take(6)
            ->get();

        $recentSales = DistributorSale::with('customer')
            ->where('distributor_id', $distributor->id)
            ->latest('id')
            ->take(6)
            ->get();

        $recentOrders = DistributorOrder::where('distributor_id', $distributor->id)
            ->latest('id')
            ->take(5)
            ->get();

        $topRetailers = DistributorCustomer::where('distributor_id', $distributor->id)
            ->orderByDesc('current_balance')
            ->take(5)
            ->get();

        $topStockItems = DistributorStock::with('product')
            ->where('distributor_id', $distributor->id)
            ->orderByDesc('qty')
            ->take(5)
            ->get();

        return view('distributor_panel.dashboard', compact(
            'distributor',
            'isAdmin',
            'allDistributors',
            'startDate',
            'endDate',
            'periodSales',
            'periodSalesCount',
            'totalGoodsFromCompany',
            'totalPaidToCompany',
            'payableBalanceToCompany',
            'totalMarketDue',
            'customersWithDueCount',
            'totalCustomerRecovery',
            'totalStockUnits',
            'stockValuation',
            'todaySales',
            'monthSales',
            'totalSalesCount',
            'totalSalesSum',
            'averageSaleValue',
            'totalCustomers',
            'pendingDemandsCount',
            'approvedDemandsCount',
            'totalDemandsCount',
            'salesTrendLabels',
            'salesTrendData',
            'recoveryTrendData',
            'stockBreakdownLabels',
            'stockBreakdownData',
            'recentRecoveries',
            'recentSales',
            'recentOrders',
            'topRetailers',
            'topStockItems'
        ));
    }

    /**
     * View stock in distributor custody.
     */
    public function myStock(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorStock::with(['product.unit', 'variant'])
            ->where('distributor_id', $distributor->id);

        if ($request->search) {
            $search = $request->search;
            $query->whereHas('product', function($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%");
            });
        }

        $stocks = $query->orderBy('qty', 'desc')->paginate(20);
        $totalItems = $stocks->total();
        $totalQty = DistributorStock::where('distributor_id', $distributor->id)->sum('qty');

        $totalStockValue = (float) DistributorStock::where('distributor_id', $distributor->id)
            ->selectRaw('COALESCE(SUM(qty * COALESCE(avg_price, 0)), 0) as val')
            ->value('val');

        $products = $this->getAssignedProducts($distributor, ['unit', 'variants']);

        return view('distributor_panel.stock.index', compact('distributor', 'stocks', 'totalItems', 'totalQty', 'totalStockValue', 'products'));
    }

    /**
     * Add opening stock directly into distributor's physical inventory.
     */
    public function storeOpeningStock(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'variant_id' => 'nullable|exists:product_variants,id',
            'qty'        => 'required|numeric|min:0.01',
            'avg_price'  => 'nullable|numeric|min:0',
        ]);

        try {
            $this->assertAssignedProducts($distributor, [$validated['product_id']]);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        $qty = round((float) $validated['qty'], 2);
        $price = round((float) ($validated['avg_price'] ?? 0), 2);
        $variantId = !empty($validated['variant_id']) ? (int) $validated['variant_id'] : null;

        $distStock = DistributorStock::firstOrCreate(
            [
                'distributor_id' => $distributor->id,
                'product_id'     => (int) $validated['product_id'],
                'variant_id'     => $variantId,
            ],
            [
                'qty'       => 0,
                'avg_price' => $price,
            ]
        );

        $oldQty = (float) $distStock->qty;
        $oldAvg = (float) $distStock->avg_price;
        $newQty = round($oldQty + $qty, 2);

        if ($newQty > 0 && $price > 0) {
            $distStock->avg_price = round((($oldQty * $oldAvg) + ($qty * $price)) / $newQty, 2);
        }
        $distStock->qty = $newQty;
        $distStock->save();

        $product = Product::find($validated['product_id']);
        return back()->with('success', "Opening stock of {$qty} units for '" . ($product->item_name ?? 'Product') . "' added successfully!");
    }

    /**
     * List of purchase orders / demands placed to company.
     */
    public function myOrders(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorOrder::with(['items.product'])
            ->where('distributor_id', $distributor->id);

        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $orders = $query->latest('id')->paginate(15);

        return view('distributor_panel.orders.index', compact('distributor', 'orders'));
    }

    /**
     * Form to create a new purchase demand to Super Admin.
     */
    public function createOrder()
    {
        $distributor = $this->getDistributor();
        $products = $this->getAssignedProducts($distributor, ['unit', 'variants', 'defaultVariant']);

        return view('distributor_panel.orders.create', compact('distributor', 'products'));
    }

    /**
     * Store new purchase order / demand request.
     */
    public function storeOrder(Request $request)
    {
        $distributor = $this->getDistributor();

        $request->validate([
            'product_id'     => 'required|array|min:1',
            'product_id.*'   => 'required|exists:products,id',
            'requested_qty'  => 'required|array|min:1',
            'requested_qty.*'=> 'required|numeric|min:0.01',
            'notes'          => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $this->assertAssignedProducts($distributor, $request->product_id ?? []);
            $totalQty = 0;
            $totalAmount = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $productId) {
                $qty = (float) ($request->requested_qty[$index] ?? 0);
                if ($qty <= 0) continue;

                $variantId = $request->variant_id[$index] ?? null;
                $product = Product::find($productId);
                $unitPrice = (float) ($product->wholesale_price ?? $product->price ?? 0);
                $subtotal = $qty * $unitPrice;

                $totalQty += $qty;
                $totalAmount += $subtotal;

                $itemsData[] = [
                    'product_id'    => $productId,
                    'variant_id'    => $variantId,
                    'requested_qty' => $qty,
                    'approved_qty'  => 0,
                    'unit_price'    => $unitPrice,
                    'subtotal'      => $subtotal,
                ];
            }

            if (empty($itemsData)) {
                return back()->withInput()->with('error', 'Please enter at least one item quantity.');
            }

            $order = DistributorOrder::create([
                'order_no'       => DistributorOrder::generateOrderNo(),
                'distributor_id' => $distributor->id,
                'user_id'        => Auth::id(),
                'order_date'     => now()->format('Y-m-d'),
                'total_items'    => count($itemsData),
                'total_qty'      => $totalQty,
                'total_amount'   => $totalAmount,
                'status'         => 'pending',
                'notes'          => $request->notes,
            ]);

            foreach ($itemsData as $item) {
                $item['distributor_order_id'] = $order->id;
                DistributorOrderItem::create($item);
            }

            DB::commit();
            return redirect()->route('distributor.orders.index')->with('success', "Order #{$order->order_no} submitted successfully to Head Office!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error submitting demand: ' . $e->getMessage());
        }
    }

    /**
     * Show demand request details.
     */
    public function showOrder($id)
    {
        $distributor = $this->getDistributor();
        $order = DistributorOrder::with(['items.product.unit', 'items.variant'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        return view('distributor_panel.orders.show', compact('distributor', 'order'));
    }

    /**
     * Edit demand order (Allowed only if status is pending).
     */
    public function editOrder($id)
    {
        $distributor = $this->getDistributor();
        $order = DistributorOrder::with(['items.product.unit', 'items.variant'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        if ($order->status !== 'pending') {
            return redirect()->route('distributor.orders.show', $order->id)
                ->with('error', 'Only pending demand orders can be modified.');
        }

        $products = $this->getAssignedProducts($distributor, ['unit', 'variants', 'defaultVariant']);

        return view('distributor_panel.orders.edit', compact('distributor', 'order', 'products'));
    }

    /**
     * Update demand order (Allowed only if status is pending).
     */
    public function updateOrder(Request $request, $id)
    {
        $distributor = $this->getDistributor();
        $order = DistributorOrder::where('distributor_id', $distributor->id)->findOrFail($id);

        if ($order->status !== 'pending') {
            return redirect()->route('distributor.orders.show', $order->id)
                ->with('error', 'Only pending demand orders can be edited.');
        }

        $request->validate([
            'product_id'     => 'required|array|min:1',
            'product_id.*'   => 'required|exists:products,id',
            'requested_qty'  => 'required|array|min:1',
            'requested_qty.*'=> 'required|numeric|min:0.01',
            'notes'          => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $this->assertAssignedProducts($distributor, $request->product_id ?? []);
            $totalQty = 0;
            $totalAmount = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $productId) {
                $qty = (float) ($request->requested_qty[$index] ?? 0);
                if ($qty <= 0) continue;

                $variantId = $request->variant_id[$index] ?? null;
                $product = Product::find($productId);
                $unitPrice = (float) ($product->wholesale_price ?? $product->price ?? 0);
                $subtotal = $qty * $unitPrice;

                $totalQty += $qty;
                $totalAmount += $subtotal;

                $itemsData[] = [
                    'distributor_order_id' => $order->id,
                    'product_id'           => $productId,
                    'variant_id'           => $variantId,
                    'requested_qty'        => $qty,
                    'approved_qty'         => 0,
                    'unit_price'           => $unitPrice,
                    'subtotal'             => $subtotal,
                ];
            }

            if (empty($itemsData)) {
                return back()->withInput()->with('error', 'Please enter at least one item quantity.');
            }

            // Delete old items and insert updated ones
            $order->items()->delete();
            foreach ($itemsData as $item) {
                DistributorOrderItem::create($item);
            }

            $order->update([
                'total_items'  => count($itemsData),
                'total_qty'    => $totalQty,
                'total_amount' => $totalAmount,
                'notes'        => $request->notes,
            ]);

            DB::commit();
            return redirect()->route('distributor.orders.index')->with('success', "Order #{$order->order_no} updated successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error updating demand: ' . $e->getMessage());
        }
    }

    /**
     * Delete demand order (Allowed only if status is pending).
     */
    public function destroyOrder($id)
    {
        $distributor = $this->getDistributor();
        $order = DistributorOrder::where('distributor_id', $distributor->id)->findOrFail($id);

        if ($order->status !== 'pending') {
            return back()->with('error', 'Only pending demand orders can be deleted. This order is already ' . $order->status . '.');
        }

        DB::beginTransaction();
        try {
            $orderNo = $order->order_no;
            $order->items()->delete();
            $order->delete();

            DB::commit();
            return redirect()->route('distributor.orders.index')->with('success', "Demand order #{$orderNo} has been deleted successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error deleting demand order: ' . $e->getMessage());
        }
    }

    /**
     * List of retail customers / shops belonging to this distributor.
     */
    public function myCustomers(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorCustomer::with(['tier', 'booker'])->where('distributor_id', $distributor->id);

        // Filter by Order Booker
        if ($request->filled('booker_id')) {
            if ($request->booker_id === 'unassigned') {
                $query->whereNull('booker_user_id');
            } else {
                $query->where('booker_user_id', $request->booker_id);
            }
        }

        // Search by keyword
        if ($request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('shop_name', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('area', 'like', "%{$search}%");
            });
        }

        // Dynamic KPI metrics matching the active filter
        $totalCustomers = (clone $query)->count();
        $totalReceivable = (clone $query)->sum('current_balance');

        $customers = $query->latest('id')->paginate(15)->appends($request->query());
        $bookers = User::where('usertype', 'order_booker')
            ->where(function($q) use ($distributor) {
                $q->where('distributor_id', $distributor->id)
                  ->orWhereNull('distributor_id');
            })
            ->orderBy('name')
            ->get();

        return view('distributor_panel.customers.index', compact('distributor', 'customers', 'totalCustomers', 'totalReceivable', 'bookers'));
    }

    /**
     * Store new retail customer.
     */
    public function storeCustomer(Request $request)
    {
        $distributor = $this->getDistributor();

        $request->validate([
            'booker_user_id'    => 'nullable|exists:users,id',
            'shop_name'         => 'required|string|max:255',
            'owner_name'        => 'nullable|string|max:255',
            'phone'             => 'nullable|string|max:20',
            'area'              => 'nullable|string|max:100',
            'address'           => 'nullable|string',
            'opening_balance'   => 'nullable|numeric|min:0',
            'approved_discount' => 'nullable|numeric|min:0|max:100',
        ]);

        $openingBalance = (float) ($request->opening_balance ?? 0);
        $approvedDiscount = (float) ($request->approved_discount ?? 0);

        $bookerUserId = $request->booker_user_id ?: (Auth::user()->usertype === 'order_booker' ? Auth::id() : null);

        DB::beginTransaction();
        try {
            $customer = DistributorCustomer::create([
                'distributor_id'    => $distributor->id,
                'booker_user_id'    => $bookerUserId,
                'shop_name'         => $request->shop_name,
                'owner_name'        => $request->owner_name,
                'phone'             => $request->phone,
                'area'              => $request->area,
                'address'           => $request->address,
                'approved_discount' => 0.00, // Only Company Head Office can assign/approve shop discount
                'opening_balance'   => $openingBalance,
                'current_balance'   => $openingBalance,
                'status'            => 'active',
            ]);

            if ($openingBalance > 0) {
                DistributorCustomerLedger::create([
                    'distributor_customer_id' => $customer->id,
                    'distributor_id'          => $distributor->id,
                    'date'                    => now()->format('Y-m-d'),
                    'type'                    => 'opening',
                    'reference_no'            => 'OP-' . $customer->id,
                    'description'             => 'Opening Balance',
                    'debit'                   => $openingBalance,
                    'credit'                  => 0,
                    'balance'                 => $openingBalance,
                ]);
            }

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'customer' => $customer,
                    'message' => "Customer '{$customer->shop_name}' added successfully!"
                ]);
            }

            return back()->with('success', "Customer '{$customer->shop_name}' added successfully!");
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error adding customer: ' . $e->getMessage()
                ], 422);
            }

            return back()->withInput()->with('error', 'Error adding customer: ' . $e->getMessage());
        }
    }

    /**
     * Update retail customer details (including approved discount).
     */
    public function updateCustomer(Request $request, $id)
    {
        $distributor = $this->getDistributor();
        $customer = DistributorCustomer::where('distributor_id', $distributor->id)->findOrFail($id);

        $request->validate([
            'booker_user_id'    => 'required|exists:users,id',
            'shop_name'         => 'required|string|max:255',
            'owner_name'        => 'nullable|string|max:255',
            'phone'             => 'nullable|string|max:20',
            'area'              => 'nullable|string|max:100',
            'address'           => 'nullable|string',
            'opening_balance'   => 'nullable|numeric|min:0',
            'approved_discount' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $oldOpening = (float) ($customer->opening_balance ?? 0);
            $hasOpening = $request->has('opening_balance');
            $newOpening = $hasOpening ? (float) ($request->opening_balance ?? 0) : $oldOpening;
            $diff = $newOpening - $oldOpening;

            $updateData = [
                'booker_user_id' => $request->has('booker_user_id') ? ($request->booker_user_id ?: null) : $customer->booker_user_id,
                'shop_name'      => $request->shop_name,
                'owner_name'     => $request->owner_name,
                'phone'          => $request->phone,
                'area'           => $request->area,
                'address'        => $request->address,
            ];

            if ($request->has('approved_discount')) {
                $updateData['approved_discount'] = (float) ($request->approved_discount ?? 0);
            }

            if ($hasOpening) {
                $updateData['opening_balance'] = $newOpening;
            }

            $customer->update($updateData);

            // Sync Opening Balance ledger entry & recalculate running balances when changed
            if ($hasOpening && abs($diff) > 0.0001) {
                $openingLedger = DistributorCustomerLedger::where('distributor_customer_id', $customer->id)
                    ->where('type', 'opening')
                    ->first();

                if ($openingLedger) {
                    if ($newOpening > 0) {
                        $openingLedger->debit = $newOpening;
                        $openingLedger->credit = 0;
                        $openingLedger->balance = $newOpening;
                        $openingLedger->save();
                    } else {
                        $openingLedger->delete();
                    }
                } elseif ($newOpening > 0) {
                    DistributorCustomerLedger::create([
                        'distributor_customer_id' => $customer->id,
                        'distributor_id'          => $distributor->id,
                        'date'                    => $customer->created_at ? $customer->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                        'type'                    => 'opening',
                        'reference_no'            => 'OP-' . $customer->id,
                        'description'             => 'Opening Balance',
                        'debit'                   => $newOpening,
                        'credit'                  => 0,
                        'balance'                 => $newOpening,
                    ]);
                }

                // Recalculate running ledger balances in chronological order
                $entries = DistributorCustomerLedger::where('distributor_customer_id', $customer->id)
                    ->orderByRaw("CASE WHEN type = 'opening' THEN 0 ELSE 1 END")
                    ->orderBy('date')
                    ->orderBy('id')
                    ->get();

                $running = 0.0;
                foreach ($entries as $entry) {
                    $running += (float) $entry->debit - (float) $entry->credit;
                    if (abs((float) $entry->balance - $running) > 0.0001) {
                        $entry->balance = $running;
                        $entry->save();
                    }
                }

                $customer->current_balance = $entries->isNotEmpty()
                    ? $running
                    : max(0, (float) $customer->current_balance + $diff);
                $customer->save();
            }

            DB::commit();
            return back()->with('success', "Customer '{$customer->shop_name}' details updated successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error updating customer: ' . $e->getMessage());
        }
    }

    /**
     * Dedicated POS / Sale Screen for Distributor to sell to Retailers.
     */
    public function createSale()
    {
        $distributor = $this->getDistributor();

        // Get registered retail customers belonging to distributor
        $customers = DistributorCustomer::where('distributor_id', $distributor->id)
            ->where('status', 'active')
            ->orderBy('shop_name')
            ->get();

        // Get order bookers registered under this distributor
        $orderBookers = User::where('usertype', 'order_booker')
            ->where('distributor_id', $distributor->id)
            ->orderBy('name')
            ->get();

        // Get products available in distributor's inventory
        $stocks = DistributorStock::with(['product.unit', 'product.brand', 'product.category_relation', 'variant'])
            ->where('distributor_id', $distributor->id)
            ->where('qty', '>', 0)
            ->get();

        // Build in-memory products catalog identical to company sale screen
        $productsCatalog = [];
        foreach ($stocks as $stk) {
            $p = $stk->product;
            if (!$p) continue;

            $v = $stk->variant;
            $price = (float)($v && $v->price > 0 ? $v->price : ($p->price ?? 0));
            $sizeLabel = $v ? ($v->size_label ?: $v->variant_name ?: '-') : '-';
            $fullName = $p->item_name . ($sizeLabel !== '-' ? ' (' . $sizeLabel . ')' : '');

            $productsCatalog[] = [
                'id'             => $p->id,
                'product_id'     => $p->id,
                'variant_id'     => $v ? $v->id : null,
                'item_name'      => $fullName,
                'base_name'      => $p->item_name,
                'size'           => $sizeLabel,
                'color'          => $p->color ?: '-',
                'unit_type'      => $p->unit_type ?: 'piece',
                'item_code'      => $p->item_code,
                'barcode'        => ($v ? $v->barcode_path : null) ?: $p->barcode_path ?: $p->item_code,
                'brand'          => $p->brand?->name,
                'price'          => $price,
                'original_price' => $price,
                'stock'          => (float)$stk->qty,
                'category_id'    => $p->category_id,
            ];
        }

        // Extract categories for quick panel
        $categoryIds = $stocks->pluck('product.category_id')->filter()->unique();
        $categories = \App\Models\Category::whereIn('id', $categoryIds)->orderBy('name')->get();

        $invoiceNo = DistributorSale::generateInvoiceNo();
        
        // Ensure default digital wallet / bank payment options exist for this distributor
        $this->ensureDefaultPaymentAccounts($distributor);

        // ONLY load distributor's own active accounts (Super Admin accounts are NEVER loaded)
        $bankAccounts = \App\Models\Account::where('status', 1)
            ->where('distributor_id', $distributor->id)
            ->where(function($q) {
                $q->whereHas('head', function($h) {
                    $h->where(function($sub) {
                        $sub->where('type', 'Asset')
                            ->orWhere('name', 'like', '%Bank%')
                            ->orWhere('name', 'like', '%Cash%');
                    })->where('name', 'not like', '%Claim%')
                      ->where('name', 'not like', '%Expense%');
                })->orWhere('title', 'like', '%Cash%')
                  ->orWhere('title', 'like', '%Bank%')
                  ->orWhere('title', 'like', '%UBL%')
                  ->orWhere('title', 'like', '%Jazz%')
                  ->orWhere('title', 'like', '%Alfalah%')
                  ->orWhere('title', 'like', '%Meezan%')
                  ->orWhere('title', 'like', '%Habib%');
            })
            ->where('account_code', 'not like', '%CLAIM%')
            ->where('title', 'not like', '%Claim%')
            ->where('title', 'not like', '%Expense%')
            ->orderBy('title')
            ->get();
        $accountHeads = \App\Models\AccountHead::where('status', 1)->get();

        return view('distributor_panel.sales.create', compact(
            'distributor',
            'customers',
            'orderBookers',
            'stocks',
            'productsCatalog',
            'invoiceNo',
            'categories',
            'bankAccounts',
            'accountHeads'
        ));
    }

    /**
     * Ensure distributor has default payment options (JazzCash, Bank Alfalah, UBL, Meezan Bank, Bank AL Habib).
     */
    protected function ensureDefaultPaymentAccounts(Distributor $distributor): void
    {
        $defaults = [
            ['slug' => 'JAZZCASH', 'title' => 'JazzCash',      'bank_name' => 'JazzCash',      'match' => 'jazz'],
            ['slug' => 'ALFALAH',  'title' => 'Bank Alfalah',  'bank_name' => 'Bank Alfalah',  'match' => 'alfalah'],
            ['slug' => 'UBL',      'title' => 'UBL',           'bank_name' => 'UBL',           'match' => 'ubl'],
            ['slug' => 'MEEZAN',   'title' => 'Meezan Bank',   'bank_name' => 'Meezan Bank',   'match' => 'meezan'],
            ['slug' => 'ALHABIB',  'title' => 'Bank AL Habib', 'bank_name' => 'Bank AL Habib', 'match' => 'habib'],
        ];

        $existing = Account::where('distributor_id', $distributor->id)
            ->get(['id', 'title', 'bank_name', 'account_code', 'status']);

        $bankHead = \App\Models\AccountHead::where('name', 'like', '%Bank%')
            ->orWhere('type', 'Asset')
            ->first();
        $headId = $bankHead ? $bankHead->id : (\App\Models\AccountHead::first()->id ?? 1);

        foreach ($defaults as $def) {
            $code = 'D' . $distributor->id . '-' . $def['slug'];
            $found = $existing->first(function ($acc) use ($def, $code) {
                $haystack = strtolower(($acc->title ?? '') . ' ' . ($acc->bank_name ?? ''));
                return ($acc->account_code === $code) || str_contains($haystack, $def['match']);
            });

            if (!$found) {
                Account::create([
                    'distributor_id'  => $distributor->id,
                    'head_id'         => $headId,
                    'account_code'    => $code,
                    'title'           => $def['title'],
                    'bank_name'       => $def['bank_name'],
                    'type'            => 'Debit',
                    'opening_balance' => 0,
                    'status'          => 1,
                ]);
            } elseif ((int) $found->status !== 1) {
                $found->update(['status' => 1]);
            }
        }
    }

    /**
     * Store secondary sale to retailer.
     */
    public function storeSale(Request $request)
    {
        $distributor = $this->getDistributor();

        $request->validate([
            'distributor_customer_id' => 'required|exists:distributor_customers,id',
            'product_id'              => 'required|array|min:1',
            'product_id.*'            => 'nullable',
            'qty'                     => 'required|array|min:1',
            'qty.*'                   => 'nullable|numeric|min:0',
            'unit_price'              => 'nullable|array',
            'price'                   => 'nullable|array',
            'trade_offer'             => 'nullable|array',
            'trade_offer.*'           => 'nullable|numeric|min:0',
            'discount'                => 'nullable|numeric|min:0',
            'paid_amount'             => 'nullable|numeric|min:0',
            'payment_type'            => 'nullable|in:cash,credit,partial',
        ]);

        DB::beginTransaction();
        try {
            $customer = DistributorCustomer::where('distributor_id', $distributor->id)
                ->findOrFail($request->distributor_customer_id);

            $subtotal = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $productId) {
                if (empty($productId)) continue;
                $qty = (float) ($request->qty[$index] ?? 0);
                // Distributor can adjust trade offer freely (increase, decrease, set to 0, or accept scheme)
                $tradeOffer = max(0, (float) ($request->trade_offer[$index] ?? 0));
                $price = (float) ($request->unit_price[$index] ?? $request->price[$index] ?? 0);
                $variantId = $request->variant_id[$index] ?? null;

                if ($qty <= 0 && $tradeOffer <= 0) continue;

                $totalPhysicalQty = $qty + $tradeOffer;

                // Check distributor stock (strictly match variant_id or NULL for non-variant products)
                $distStock = DistributorStock::where('distributor_id', $distributor->id)
                    ->where('product_id', $productId)
                    ->when($variantId, fn($q) => $q->where('variant_id', $variantId), fn($q) => $q->whereNull('variant_id'))
                    ->first();

                if (!$distStock || (float)$distStock->qty < $totalPhysicalQty) {
                    $prodName = Product::find($productId)->item_name ?? 'Item';
                    $avail = $distStock ? (float)$distStock->qty : 0;
                    $reqMsg = $tradeOffer > 0 ? "{$qty} + {$tradeOffer} T.O = {$totalPhysicalQty}" : "{$qty}";
                    throw new \Exception("Insufficient van stock for '{$prodName}'. Available: {$avail}, Requested: {$reqMsg}");
                }

                $itemSubtotal = $qty * $price;
                $subtotal += $itemSubtotal;

                $itemDisc = max(0, (float) ($request->item_disc[$index] ?? 0));
                $discType = ($request->disc_type[$index] ?? 'percent') === 'pkr' ? 'pkr' : 'percent';
                $discVal = max(0, (float) ($request->disc_val[$index] ?? 0));

                if ($discVal > 0) {
                    if ($discType === 'percent') {
                        $itemDisc = round(($itemSubtotal * min(100, $discVal)) / 100, 2);
                    } else {
                        $itemDisc = round(min($itemSubtotal, $discVal), 2);
                    }
                } else {
                    $itemDisc = round(min($itemSubtotal, $itemDisc), 2);
                    if ($itemDisc > 0 && $discType === 'percent' && $itemSubtotal > 0) {
                        $discVal = round(($itemDisc / $itemSubtotal) * 100, 2);
                    } elseif ($itemDisc > 0 && $discType === 'pkr') {
                        $discVal = $itemDisc;
                    }
                }

                $itemsData[] = [
                    'product_id'         => $productId,
                    'variant_id'         => $variantId,
                    'qty'                => $qty,
                    'trade_offer'        => $tradeOffer,
                    'total_physical_qty' => $totalPhysicalQty,
                    'unit_price'         => $price,
                    'subtotal'           => $itemSubtotal,
                    'discount'           => $itemDisc,
                    'discount_type'      => $discType,
                    'discount_val'       => $discVal,
                    'dist_stock'         => $distStock,
                ];
            }

            if (empty($itemsData)) {
                throw new \Exception('No valid items in sale. Please add at least one product with quantity.');
            }

            // Calculate total line discount from items (supports editable % and PKR discounts)
            $totalLineDiscount = 0;
            foreach ($itemsData as $itemRow) {
                $totalLineDiscount += (float)($itemRow['discount'] ?? 0);
            }

            $discount = round(min($subtotal, max(0, $totalLineDiscount)), 2);
            $grandTotal = max(0, $subtotal - $discount);

            $inputPaid = 0;
            if ($request->filled('paid_amount')) {
                $inputPaid = (float) $request->paid_amount;
            } elseif ($request->filled('cash') || $request->filled('card')) {
                $inputPaid = (float)($request->cash ?? 0) + (float)($request->card ?? 0);
            } elseif (!empty($request->payment_amount) && is_array($request->payment_amount)) {
                $inputPaid = array_sum(array_map('floatval', $request->payment_amount));
            }
            $paidAmount = min($grandTotal, $inputPaid);
            $dueAmount = max(0, $grandTotal - $paidAmount);

            // Determine payment_type if not sent explicitly
            $paymentType = $request->payment_type;
            if (!$paymentType) {
                if ($paidAmount >= $grandTotal && $grandTotal > 0) {
                    $paymentType = 'cash';
                } elseif ($paidAmount > 0) {
                    $paymentType = 'partial';
                } else {
                    $paymentType = 'credit';
                }
            }

            // 1. Create Sale
            $accountId = null;
            $accountDesc = "Cash";
            if (!empty($request->payment_account) && is_array($request->payment_account)) {
                $firstAcc = $request->payment_account[0];
                if (is_numeric($firstAcc)) {
                    $distAcc = Account::where('id', (int)$firstAcc)->where('distributor_id', $distributor->id)->first();
                    if ($distAcc) {
                        $accountId = $distAcc->id;
                        $accountDesc = $distAcc->title;
                    }
                }
            }

            // 1. Create Sale
            $bookerUserId = Auth::user()->usertype === 'order_booker' ? Auth::id() : ($request->booker_user_id ?: null);
            $sale = DistributorSale::create([
                'invoice_no'              => DistributorSale::generateInvoiceNo(),
                'distributor_id'          => $distributor->id,
                'booker_user_id'          => $bookerUserId,
                'distributor_customer_id' => $customer->id,
                'sale_date'               => $request->sale_date ?: now()->format('Y-m-d'),
                'subtotal'                => $subtotal,
                'discount'                => $discount,
                'grand_total'             => $grandTotal,
                'paid_amount'             => $paidAmount,
                'due_amount'              => $dueAmount,
                'payment_type'            => $paymentType,
                'account_id'              => $accountId,
                'notes'                   => $request->notes,
            ]);

            // 2. Deduct distributor stock & save items
            foreach ($itemsData as $row) {
                DistributorSaleItem::create([
                    'distributor_sale_id' => $sale->id,
                    'product_id'          => $row['product_id'],
                    'variant_id'          => $row['variant_id'],
                    'qty'                 => $row['qty'],
                    'trade_offer'         => $row['trade_offer'] ?? 0.00,
                    'unit_price'          => $row['unit_price'],
                    'subtotal'            => $row['subtotal'],
                    'discount'            => $row['discount'] ?? 0.00,
                    'discount_type'       => $row['discount_type'] ?? 'percent',
                    'discount_val'        => $row['discount_val'] ?? 0.00,
                ]);

                $distStock = $row['dist_stock'];
                $deductQty = $row['total_physical_qty'] ?? ($row['qty'] + ($row['trade_offer'] ?? 0));
                $distStock->qty = max(0, (float)$distStock->qty - $deductQty);
                $distStock->save();
            }

            // 3. Update Retailer Ledger (Debit for sale total)
            $newCustBalance = (float) $customer->current_balance + $grandTotal;
            DistributorCustomerLedger::create([
                'distributor_customer_id' => $customer->id,
                'distributor_id'          => $distributor->id,
                'date'                    => now()->format('Y-m-d'),
                'type'                    => 'sale',
                'reference_no'            => $sale->invoice_no,
                'description'             => "Invoice #{$sale->invoice_no} (Items: " . count($itemsData) . ")",
                'debit'                   => $grandTotal,
                'credit'                  => 0,
                'balance'                 => $newCustBalance,
            ]);

            // 4. If Paid amount > 0, Credit entry in Retailer Ledger
            if ($paidAmount > 0) {
                $newCustBalance = $newCustBalance - $paidAmount;
                DistributorCustomerLedger::create([
                    'distributor_customer_id' => $customer->id,
                    'distributor_id'          => $distributor->id,
                    'date'                    => now()->format('Y-m-d'),
                    'type'                    => 'payment_received',
                    'reference_no'            => 'RCP-' . $sale->invoice_no,
                    'description'             => "Payment received via {$accountDesc} for Invoice #{$sale->invoice_no}",
                    'debit'                   => 0,
                    'credit'                  => $paidAmount,
                    'balance'                 => $newCustBalance,
                ]);
            }

            $customer->update(['current_balance' => $newCustBalance]);

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'     => true,
                    'message'     => "Sale invoice #{$sale->invoice_no} created successfully!",
                    'sale_id'     => $sale->id,
                    'invoice_no'  => $sale->invoice_no,
                    'receipt_url' => route('distributor.sales.receipt', $sale->id),
                    'invoice_url' => route('distributor.sales.receipt', $sale->id),
                    'invoice_a4_url' => route('distributor.sales.invoice_a4', $sale->id),
                    'invoice_a4_half_url' => route('distributor.sales.invoice_a4_half', $sale->id),
                ]);
            }

            return redirect()->route('distributor.sales.receipt', $sale->id)->with('success', "Sale invoice #{$sale->invoice_no} created successfully!");
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Configured admin password required to edit distributor sales.
     */
    protected function saleEditPassword(): string
    {
        return (string) env('DISTRIBUTOR_SALE_EDIT_PASSWORD', 'faisal15');
    }

    /**
     * Check if the given sale has been unlocked for editing in this session.
     */
    protected function isSaleEditUnlocked(int $saleId): bool
    {
        $expiresAt = (int) session("sale_edit_unlocked.{$saleId}", 0);
        return $expiresAt > now()->timestamp;
    }

    /**
     * Verify admin password before allowing access to edit a distributor sale.
     */
    public function verifySaleEditPassword(Request $request, $id)
    {
        $distributor = $this->getDistributor();
        $sale = DistributorSale::where('distributor_id', $distributor->id)->findOrFail($id);

        $password = (string) $request->input('password', '');
        if ($password === '' || !hash_equals($this->saleEditPassword(), $password)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect admin password! Edit access denied.',
            ], 422);
        }

        session(["sale_edit_unlocked.{$sale->id}" => now()->addMinutes(30)->timestamp]);

        return response()->json([
            'success'      => true,
            'redirect_url' => route('distributor.sales.edit', $sale->id),
        ]);
    }

    /**
     * Show Edit Sale screen (only accessible after admin password verification).
     */
    public function editSale($id)
    {
        $distributor = $this->getDistributor();
        $sale = DistributorSale::with(['customer', 'items.product.unit', 'items.product.brand', 'items.variant'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        if (!$this->isSaleEditUnlocked((int) $sale->id)) {
            return redirect()->route('distributor.sales.index')
                ->with('error', 'Admin password is required to edit this sale.');
        }

        $customers = DistributorCustomer::where('distributor_id', $distributor->id)
            ->where('status', 'active')
            ->orderBy('shop_name')
            ->get();

        $orderBookers = User::where('usertype', 'order_booker')
            ->where('distributor_id', $distributor->id)
            ->orderBy('name')
            ->get();

        $stocks = DistributorStock::with(['product.unit', 'product.brand', 'product.category_relation', 'variant'])
            ->where('distributor_id', $distributor->id)
            ->where('qty', '>', 0)
            ->get();

        $this->ensureDefaultPaymentAccounts($distributor);

        $bankAccounts = \App\Models\Account::where('status', 1)
            ->where('distributor_id', $distributor->id)
            ->where(function($q) {
                $q->whereHas('head', function($h) {
                    $h->where(function($sub) {
                        $sub->where('type', 'Asset')
                            ->orWhere('name', 'like', '%Bank%')
                            ->orWhere('name', 'like', '%Cash%');
                    })->where('name', 'not like', '%Claim%')
                      ->where('name', 'not like', '%Expense%');
                })->orWhere('title', 'like', '%Cash%')
                  ->orWhere('title', 'like', '%Bank%')
                  ->orWhere('title', 'like', '%UBL%')
                  ->orWhere('title', 'like', '%Jazz%')
                  ->orWhere('title', 'like', '%Alfalah%')
                  ->orWhere('title', 'like', '%Meezan%')
                  ->orWhere('title', 'like', '%Habib%');
            })
            ->where('account_code', 'not like', '%CLAIM%')
            ->where('title', 'not like', '%Claim%')
            ->where('title', 'not like', '%Expense%')
            ->orderBy('title')
            ->get();
        $accountHeads = \App\Models\AccountHead::where('status', 1)->get();

        // Map existing sale quantities so edit view shows available stock + current sale qty
        $existingQtyMap = [];
        foreach ($sale->items as $it) {
            $key = $it->product_id . '_' . ($it->variant_id ?? 0);
            $existingQtyMap[$key] = ($existingQtyMap[$key] ?? 0) + (float) $it->qty + (float) ($it->trade_offer ?? 0);
        }

        $productsCatalog = [];
        foreach ($stocks as $stk) {
            $p = $stk->product;
            if (!$p) continue;

            $v = $stk->variant;
            $price = (float)($v && $v->price > 0 ? $v->price : ($p->price ?? 0));
            $sizeLabel = $v ? ($v->size_label ?: $v->variant_name ?: '-') : '-';
            $fullName = $p->item_name . ($sizeLabel !== '-' ? ' (' . $sizeLabel . ')' : '');
            $key = $p->id . '_' . ($v ? $v->id : 0);

            $productsCatalog[] = [
                'id'             => $p->id,
                'product_id'     => $p->id,
                'variant_id'     => $v ? $v->id : null,
                'item_name'      => $fullName,
                'base_name'      => $p->item_name,
                'size'           => $sizeLabel,
                'color'          => $p->color ?: '-',
                'unit_type'      => $p->unit_type ?: 'piece',
                'item_code'      => $p->item_code,
                'barcode'        => ($v ? $v->barcode_path : null) ?: $p->barcode_path ?: $p->item_code,
                'brand'          => $p->brand?->name,
                'price'          => $price,
                'original_price' => $price,
                'stock'          => (float)$stk->qty + ($existingQtyMap[$key] ?? 0),
                'category_id'    => $p->category_id,
            ];
        }

        $items = [];
        foreach ($sale->items as $it) {
            $p = $it->product;
            $v = $it->variant;
            if (!$p) continue;

            $sizeLabel = $v ? ($v->size_label ?: $v->variant_name ?: '-') : '-';
            $fullName = $p->item_name . ($sizeLabel !== '-' ? ' (' . $sizeLabel . ')' : '');
            $key = $p->id . '_' . ($v ? $v->id : 0);
            $distStock = DistributorStock::where('distributor_id', $distributor->id)
                ->where('product_id', $p->id)
                ->when($v, fn($q) => $q->where('variant_id', $v->id))
                ->first();
            $availStock = ($distStock ? (float)$distStock->qty : 0) + ($existingQtyMap[$key] ?? 0);

            $discType = ($it->discount_type ?? 'percent') === 'pkr' ? 'pkr' : 'percent';
            $discVal = (float) ($it->discount_val ?? 0);
            if ($discVal <= 0 && (float) ($it->discount ?? 0) > 0) {
                $lineGross = (float) $it->qty * (float) $it->unit_price;
                $discVal = ($discType === 'percent' && $lineGross > 0)
                    ? round(((float) $it->discount / $lineGross) * 100, 2)
                    : (float) $it->discount;
            }

            $items[] = [
                'id'             => $p->id,
                'product_id'     => $p->id,
                'variant_id'     => $v ? $v->id : null,
                'item_name'      => $fullName,
                'base_name'      => $p->item_name,
                'code'           => $p->item_code,
                'size'           => $sizeLabel,
                'color'          => $p->color ?: '-',
                'pcs'            => $p->unit_type ?: 'piece',
                'price'          => (float) $it->unit_price,
                'original_price' => (float) $it->unit_price,
                'stock'          => $availStock,
                'qty'            => (float) $it->qty,
                'trade_offer'    => (float) ($it->trade_offer ?? 0),
                'disc_type'      => $discType,
                'disc_val'       => $discVal,
                'disc'           => (float) ($it->discount ?? 0),
            ];
        }

        $categoryIds = $stocks->pluck('product.category_id')->filter()->unique();
        $categories = \App\Models\Category::whereIn('id', $categoryIds)->orderBy('name')->get();
        $invoiceNo = $sale->invoice_no;

        return view('distributor_panel.sales.create', compact(
            'distributor',
            'customers',
            'orderBookers',
            'stocks',
            'productsCatalog',
            'invoiceNo',
            'categories',
            'bankAccounts',
            'accountHeads',
            'sale',
            'items'
        ));
    }

    /**
     * Update an existing distributor sale (only accessible after admin password verification).
     */
    public function updateSale(Request $request, $id)
    {
        $distributor = $this->getDistributor();
        $sale = DistributorSale::with(['items', 'customer'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        if (!$this->isSaleEditUnlocked((int) $sale->id)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin password verification expired. Please unlock the sale again.',
                ], 403);
            }
            return redirect()->route('distributor.sales.index')
                ->with('error', 'Admin password verification expired. Please unlock the sale again.');
        }

        $request->validate([
            'distributor_customer_id' => 'required|exists:distributor_customers,id',
            'product_id'              => 'required|array|min:1',
            'product_id.*'            => 'nullable',
            'qty'                     => 'required|array|min:1',
            'qty.*'                   => 'nullable|numeric|min:0',
            'unit_price'              => 'nullable|array',
            'price'                   => 'nullable|array',
            'trade_offer'             => 'nullable|array',
            'trade_offer.*'           => 'nullable|numeric|min:0',
            'discount'                => 'nullable|numeric|min:0',
            'paid_amount'             => 'nullable|numeric|min:0',
            'payment_type'            => 'nullable|in:cash,credit,partial',
        ]);

        DB::beginTransaction();
        try {
            $oldCustomer = $sale->customer;
            $customer = DistributorCustomer::where('distributor_id', $distributor->id)
                ->findOrFail($request->distributor_customer_id);

            // 1. Restore stock from old sale items
            foreach ($sale->items as $oldItem) {
                $restoreQty = (float) $oldItem->qty + (float) ($oldItem->trade_offer ?? 0);
                if ($restoreQty <= 0) continue;

                $oldStock = DistributorStock::firstOrCreate([
                    'distributor_id' => $distributor->id,
                    'product_id'     => $oldItem->product_id,
                    'variant_id'     => $oldItem->variant_id,
                ], ['qty' => 0]);
                $oldStock->qty = (float) $oldStock->qty + $restoreQty;
                $oldStock->save();
            }

            // 2. Reverse old customer ledger entries & balance impact
            $oldLedgers = DistributorCustomerLedger::where('distributor_id', $distributor->id)
                ->whereIn('reference_no', [$sale->invoice_no, 'RCP-' . $sale->invoice_no])
                ->get();
            if ($oldCustomer) {
                $oldDebit = (float) $oldLedgers->sum('debit');
                $oldCredit = (float) $oldLedgers->sum('credit');
                $oldNetEffect = $oldDebit - $oldCredit;
                $oldCustomer->current_balance = (float) $oldCustomer->current_balance - $oldNetEffect;
                $oldCustomer->save();
            }
            if ($oldLedgers->count() > 0) {
                DistributorCustomerLedger::whereIn('id', $oldLedgers->pluck('id'))->delete();
            }

            // 3. Delete old sale items
            $sale->items()->delete();

            // 4. Validate & prepare new items + deduct stock
            $subtotal = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $productId) {
                if (empty($productId)) continue;
                $qty = (float) ($request->qty[$index] ?? 0);
                $tradeOffer = max(0, (float) ($request->trade_offer[$index] ?? 0));
                $price = (float) ($request->unit_price[$index] ?? $request->price[$index] ?? 0);
                $variantId = $request->variant_id[$index] ?? null;

                if ($qty <= 0 && $tradeOffer <= 0) continue;

                $totalPhysicalQty = $qty + $tradeOffer;

                $distStock = DistributorStock::where('distributor_id', $distributor->id)
                    ->where('product_id', $productId)
                    ->when($variantId, fn($q) => $q->where('variant_id', $variantId))
                    ->first();

                if (!$distStock || (float)$distStock->qty < $totalPhysicalQty) {
                    $prodName = Product::find($productId)->item_name ?? 'Item';
                    $avail = $distStock ? (float)$distStock->qty : 0;
                    $reqMsg = $tradeOffer > 0 ? "{$qty} + {$tradeOffer} T.O = {$totalPhysicalQty}" : "{$qty}";
                    throw new \Exception("Insufficient van stock for '{$prodName}'. Available: {$avail}, Requested: {$reqMsg}");
                }

                $itemSubtotal = $qty * $price;
                $subtotal += $itemSubtotal;

                $itemDisc = max(0, (float) ($request->item_disc[$index] ?? 0));
                $discType = ($request->disc_type[$index] ?? 'percent') === 'pkr' ? 'pkr' : 'percent';
                $discVal = max(0, (float) ($request->disc_val[$index] ?? 0));

                if ($discVal > 0) {
                    if ($discType === 'percent') {
                        $itemDisc = round(($itemSubtotal * min(100, $discVal)) / 100, 2);
                    } else {
                        $itemDisc = round(min($itemSubtotal, $discVal), 2);
                    }
                } else {
                    $itemDisc = round(min($itemSubtotal, $itemDisc), 2);
                    if ($itemDisc > 0 && $discType === 'percent' && $itemSubtotal > 0) {
                        $discVal = round(($itemDisc / $itemSubtotal) * 100, 2);
                    } elseif ($itemDisc > 0 && $discType === 'pkr') {
                        $discVal = $itemDisc;
                    }
                }

                $itemsData[] = [
                    'product_id'         => $productId,
                    'variant_id'         => $variantId,
                    'qty'                => $qty,
                    'trade_offer'        => $tradeOffer,
                    'total_physical_qty' => $totalPhysicalQty,
                    'unit_price'         => $price,
                    'subtotal'           => $itemSubtotal,
                    'discount'           => $itemDisc,
                    'discount_type'      => $discType,
                    'discount_val'       => $discVal,
                    'dist_stock'         => $distStock,
                ];
            }

            if (empty($itemsData)) {
                throw new \Exception('No valid items in sale. Please add at least one product with quantity.');
            }

            $totalLineDiscount = 0;
            foreach ($itemsData as $itemRow) {
                $totalLineDiscount += (float)($itemRow['discount'] ?? 0);
            }
            $discount = round(min($subtotal, max(0, $totalLineDiscount)), 2);
            $grandTotal = max(0, $subtotal - $discount);

            $inputPaid = 0;
            if ($request->filled('paid_amount')) {
                $inputPaid = (float) $request->paid_amount;
            } elseif ($request->filled('cash') || $request->filled('card')) {
                $inputPaid = (float)($request->cash ?? 0) + (float)($request->card ?? 0);
            } elseif (!empty($request->payment_amount) && is_array($request->payment_amount)) {
                $inputPaid = array_sum(array_map('floatval', $request->payment_amount));
            }
            $paidAmount = min($grandTotal, max(0, $inputPaid));
            $dueAmount = max(0, $grandTotal - $paidAmount);

            $paymentType = $request->payment_type;
            if (!$paymentType) {
                if ($paidAmount >= $grandTotal && $grandTotal > 0) {
                    $paymentType = 'cash';
                } elseif ($paidAmount > 0) {
                    $paymentType = 'partial';
                } else {
                    $paymentType = 'credit';
                }
            }

            $accountId = $sale->account_id;
            $accountDesc = "Cash";
            if (!empty($request->payment_account) && is_array($request->payment_account)) {
                $firstAcc = $request->payment_account[0];
                if (is_numeric($firstAcc)) {
                    $distAcc = Account::where('id', (int)$firstAcc)->where('distributor_id', $distributor->id)->first();
                    if ($distAcc) {
                        $accountId = $distAcc->id;
                        $accountDesc = $distAcc->title;
                    }
                }
            }

            $sale->update([
                'distributor_customer_id' => $customer->id,
                'sale_date'               => $request->sale_date ?: $sale->sale_date,
                'subtotal'                => $subtotal,
                'discount'                => $discount,
                'grand_total'             => $grandTotal,
                'paid_amount'             => $paidAmount,
                'due_amount'              => $dueAmount,
                'payment_type'            => $paymentType,
                'account_id'              => $accountId,
                'notes'                   => $request->notes ?: ($request->reference ?? $sale->notes),
            ]);

            foreach ($itemsData as $row) {
                DistributorSaleItem::create([
                    'distributor_sale_id' => $sale->id,
                    'product_id'          => $row['product_id'],
                    'variant_id'          => $row['variant_id'],
                    'qty'                 => $row['qty'],
                    'trade_offer'         => $row['trade_offer'] ?? 0.00,
                    'unit_price'          => $row['unit_price'],
                    'subtotal'            => $row['subtotal'],
                    'discount'            => $row['discount'] ?? 0.00,
                    'discount_type'       => $row['discount_type'] ?? 'percent',
                    'discount_val'        => $row['discount_val'] ?? 0.00,
                ]);

                $distStock = $row['dist_stock'];
                $distStock->qty = max(0, (float)$distStock->qty - $row['total_physical_qty']);
                $distStock->save();
            }

            // Refresh customer balance (in case oldCustomer === customer)
            $customer->refresh();
            $newCustBalance = (float) $customer->current_balance + $grandTotal;
            DistributorCustomerLedger::create([
                'distributor_customer_id' => $customer->id,
                'distributor_id'          => $distributor->id,
                'date'                    => $sale->sale_date ?: now()->format('Y-m-d'),
                'type'                    => 'sale',
                'reference_no'            => $sale->invoice_no,
                'description'             => "Invoice #{$sale->invoice_no} (Updated, Items: " . count($itemsData) . ")",
                'debit'                   => $grandTotal,
                'credit'                  => 0,
                'balance'                 => $newCustBalance,
            ]);

            if ($paidAmount > 0) {
                $newCustBalance = $newCustBalance - $paidAmount;
                DistributorCustomerLedger::create([
                    'distributor_customer_id' => $customer->id,
                    'distributor_id'          => $distributor->id,
                    'date'                    => $sale->sale_date ?: now()->format('Y-m-d'),
                    'type'                    => 'payment_received',
                    'reference_no'            => 'RCP-' . $sale->invoice_no,
                    'description'             => "Payment received via {$accountDesc} for Invoice #{$sale->invoice_no} (Updated)",
                    'debit'                   => 0,
                    'credit'                  => $paidAmount,
                    'balance'                 => $newCustBalance,
                ]);
            }

            $customer->update(['current_balance' => $newCustBalance]);

            DB::commit();
            session()->forget("sale_edit_unlocked.{$sale->id}");

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'        => true,
                    'message'        => "Sale invoice #{$sale->invoice_no} updated successfully!",
                    'sale_id'        => $sale->id,
                    'invoice_no'     => $sale->invoice_no,
                    'receipt_url'    => route('distributor.sales.receipt', $sale->id),
                    'invoice_url'    => route('distributor.sales.receipt', $sale->id),
                    'invoice_a4_url' => route('distributor.sales.invoice_a4', $sale->id),
                    'invoice_a4_half_url' => route('distributor.sales.invoice_a4_half', $sale->id),
                ]);
            }

            return redirect()->route('distributor.sales.receipt', $sale->id)
                ->with('success', "Sale invoice #{$sale->invoice_no} updated successfully!");
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Printable invoice / receipt for the retailer.
     */
    public function saleReceipt($id)
    {
        $distributor = $this->getDistributor();
        $sale = DistributorSale::with(['customer', 'items.product.unit', 'items.variant', 'booker'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        return view('distributor_panel.sales.receipt', compact('distributor', 'sale'));
    }

    /**
     * Printable A4 invoice for distributor sale.
     */
    public function saleInvoiceA4($id)
    {
        $distributor = $this->getDistributor();
        $sale = DistributorSale::with(['customer', 'items.product.unit', 'items.variant', 'booker'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        return view('distributor_panel.sales.sale_invoice_a4', compact('distributor', 'sale'));
    }

    /**
     * Printable A4 Half Page invoice for distributor sale.
     */
    public function saleInvoiceA4Half($id)
    {
        $distributor = $this->getDistributor();
        $sale = DistributorSale::with(['customer', 'items.product.unit', 'items.variant', 'booker'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        return view('distributor_panel.sales.sale_invoice_a4_half', compact('distributor', 'sale'));
    }

    /**
     * History of sales made by distributor.
     */
    public function salesList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorSale::with(['customer', 'items', 'booker', 'claim'])
            ->where('distributor_id', $distributor->id);

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function($q) use ($s) {
                $q->where('invoice_no', 'like', "%{$s}%")
                  ->orWhereHas('customer', function($cq) use ($s) {
                      $cq->where('shop_name', 'like', "%{$s}%")
                         ->orWhere('owner_name', 'like', "%{$s}%")
                         ->orWhere('phone', 'like', "%{$s}%");
                  });
            });
        }

        if ($request->filled('customer_id')) {
            $query->where('distributor_customer_id', $request->customer_id);
        }

        if ($request->filled('payment_type') && $request->payment_type !== 'all') {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->filled('month')) {
            $carbonMonth = \Carbon\Carbon::parse($request->month . '-01');
            $query->whereBetween('sale_date', [
                $carbonMonth->copy()->startOfMonth()->format('Y-m-d'),
                $carbonMonth->copy()->endOfMonth()->format('Y-m-d')
            ]);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('sale_date', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('sale_date', '<=', $request->end_date);
        }

        $filteredSaleIds = (clone $query)->pluck('id');
        $totalTradeOfferPcs = (float) \App\Models\DistributorSaleItem::whereIn('distributor_sale_id', $filteredSaleIds)->sum('trade_offer');

        // Summary stats across the filtered scope
        $stats = [
            'total_sales'        => (float) (clone $query)->sum('grand_total'),
            'total_paid'         => (float) (clone $query)->sum('paid_amount'),
            'total_due'          => (float) (clone $query)->sum('due_amount'),
            'total_invoices'     => (int) (clone $query)->count(),
            'total_discount'     => (float) (clone $query)->sum('discount'),
            'unclaimed_discount' => (float) (clone $query)->whereNull('claim_id')->where('discount', '>', 0)->sum('discount'),
            'total_trade_offer'  => $totalTradeOfferPcs,
        ];

        $sales = $query->latest('sale_date')->latest('id')->paginate(15);

        // Self-heal any legacy records where discount was not subtracted from grand_total / due_amount
        foreach ($sales as $s) {
            if ($s->items && $s->items->count() > 0) {
                $computedGross = 0;
                $computedDisc = 0;
                foreach ($s->items as $it) {
                    $computedGross += ((float)$it->qty * (float)$it->unit_price);
                    $computedDisc += (float)($it->discount ?? 0);
                }
                $trueNet = max(0, $computedGross - $computedDisc);
                if ($computedDisc > 0 && abs((float)$s->grand_total - $computedGross) < 0.05) {
                    $s->grand_total = $trueNet;
                    $s->discount = $computedDisc;
                    $s->due_amount = max(0, $trueNet - (float)$s->paid_amount);

                    \DB::table('distributor_sales')->where('id', $s->id)->update([
                        'discount'    => $computedDisc,
                        'grand_total' => $trueNet,
                        'due_amount'  => $s->due_amount,
                    ]);

                    \DB::table('distributor_customer_ledgers')
                        ->where('reference_no', $s->invoice_no)
                        ->where('type', 'sale')
                        ->update(['debit' => $trueNet]);

                    $cBal = \DB::table('distributor_customer_ledgers')
                        ->where('distributor_customer_id', $s->distributor_customer_id)
                        ->selectRaw('COALESCE(SUM(debit), 0) - COALESCE(SUM(credit), 0) as bal')
                        ->value('bal');
                    if ($cBal !== null) {
                        \DB::table('distributor_customers')
                            ->where('id', $s->distributor_customer_id)
                            ->update(['current_balance' => (float)$cBal]);
                    }
                }
            }
        }

        $customers = DistributorCustomer::where('distributor_id', $distributor->id)->get();

        return view('distributor_panel.sales.index', compact('distributor', 'sales', 'customers', 'stats'));
    }

    /**
     * List of Customer Sales Returns handled by distributor.
     */
    public function salesReturnsList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorSalesReturn::with(['customer', 'items.product', 'sale'])
            ->where('distributor_id', $distributor->id);

        if ($request->customer_id) {
            $query->where('distributor_customer_id', $request->customer_id);
        }

        if ($request->start_date && $request->end_date) {
            $query->whereBetween('return_date', [$request->start_date, $request->end_date]);
        }

        $returns = $query->latest('return_date')->latest('id')->paginate(15);
        $customers = DistributorCustomer::where('distributor_id', $distributor->id)->get();

        return view('distributor_panel.returns.index', compact('distributor', 'returns', 'customers'));
    }

    /**
     * Screen to create a customer sale return.
     */
    public function createSaleReturn(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $customers = DistributorCustomer::where('distributor_id', $distributor->id)
            ->where('status', 'active')
            ->orderBy('shop_name')
            ->get();

        $saleId = $request->get('sale_id');
        $selectedSale = null;
        if ($saleId) {
            $selectedSale = DistributorSale::with(['customer', 'items.product.unit', 'items.variant'])
                ->where('distributor_id', $distributor->id)
                ->find($saleId);
        }

        // Available stock products in distributor custody
        $stocks = DistributorStock::with(['product.unit', 'variant'])
            ->where('distributor_id', $distributor->id)
            ->get();

        $returnNo = DistributorSalesReturn::generateReturnNo();
        $this->ensureDefaultPaymentAccounts($distributor);
        $accounts = Account::where('status', 1)
            ->where('distributor_id', $distributor->id)
            ->where(function($q) {
                $q->whereHas('head', function($h) {
                    $h->where(function($sub) {
                        $sub->where('type', 'Asset')
                            ->orWhere('name', 'like', '%Bank%')
                            ->orWhere('name', 'like', '%Cash%');
                    })->where('name', 'not like', '%Claim%')
                      ->where('name', 'not like', '%Expense%');
                })->orWhere('title', 'like', '%Cash%')
                  ->orWhere('title', 'like', '%Bank%')
                  ->orWhere('title', 'like', '%UBL%')
                  ->orWhere('title', 'like', '%Jazz%')
                  ->orWhere('title', 'like', '%Alfalah%')
                  ->orWhere('title', 'like', '%Meezan%')
                  ->orWhere('title', 'like', '%Habib%');
            })
            ->where('account_code', 'not like', '%CLAIM%')
            ->where('title', 'not like', '%Claim%')
            ->where('title', 'not like', '%Expense%')
            ->orderBy('head_id', 'desc')
            ->orderBy('title')
            ->get();
        if ($accounts->isEmpty()) {
            $defaultAcc = Account::firstOrCreate([
                'distributor_id' => $distributor->id,
                'title'          => 'Cash in Hand',
            ], [
                'head_id'        => 2,
                'account_code'   => 'D' . $distributor->id . '-CASH-101',
                'type'           => 'Debit',
                'status'         => 1,
                'opening_balance'=> 0,
            ]);
            $accounts = collect([$defaultAcc]);
        }

        return view('distributor_panel.returns.create', compact('distributor', 'customers', 'selectedSale', 'stocks', 'returnNo', 'accounts'));
    }

    /**
     * Process & Store Customer Sale Return.
     */
    public function storeSaleReturn(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $request->validate([
            'distributor_customer_id' => 'required|exists:distributor_customers,id',
            'return_date'             => 'required|date',
            'product_id'              => 'required|array|min:1',
            'product_id.*'            => 'nullable',
            'return_qty'              => 'required|array|min:1',
            'return_qty.*'            => 'nullable|numeric|min:0',
            'unit_price'              => 'required|array',
            'refund_mode'             => 'required|in:credit,cash',
            'account_id'              => 'nullable',
            'refund_amount'           => 'nullable|numeric|min:0',
            'reason'                  => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $customer = DistributorCustomer::where('distributor_id', $distributor->id)
                ->findOrFail($request->distributor_customer_id);

            $sale = null;
            if ($request->filled('distributor_sale_id')) {
                $sale = DistributorSale::where('distributor_id', $distributor->id)->find($request->distributor_sale_id);
            }

            $totalReturnAmount = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $productId) {
                if (empty($productId)) continue;
                $qty = (float) ($request->return_qty[$index] ?? 0);
                if ($qty <= 0) continue;

                $price = (float) ($request->unit_price[$index] ?? 0);
                $variantId = $request->variant_id[$index] ?? null;
                $condition = $request->item_condition[$index] ?? 'restockable';
                $saleItemId = $request->sale_item_id[$index] ?? null;

                $subtotal = $qty * $price;
                $totalReturnAmount += $subtotal;

                $itemsData[] = [
                    'product_id'             => $productId,
                    'variant_id'             => $variantId,
                    'distributor_sale_item_id'=> $saleItemId,
                    'qty'                    => $qty,
                    'unit_price'             => $price,
                    'subtotal'               => $subtotal,
                    'item_condition'         => $condition,
                ];
            }

            if (empty($itemsData)) {
                throw new \Exception('Please enter at least one item with valid return quantity.');
            }

            $refundMode = $request->refund_mode;
            $refundAmount = 0;
            $creditAdjusted = 0;

            if ($refundMode === 'cash') {
                $rawRefund = $request->filled('refund_amount') ? (float) $request->refund_amount : $totalReturnAmount;
                $refundAmount = min($totalReturnAmount, max(0, $rawRefund));
                $creditAdjusted = max(0, $totalReturnAmount - $refundAmount);
            } else {
                // credit adjustment directly reduces customer due
                $creditAdjusted = $totalReturnAmount;
                $refundAmount = 0;
            }

            $bookerUserId = $customer->booker_user_id ?: (Auth::user()->usertype === 'order_booker' ? Auth::id() : null);

            $salesReturn = DistributorSalesReturn::create([
                'return_no'               => DistributorSalesReturn::generateReturnNo(),
                'distributor_id'          => $distributor->id,
                'distributor_sale_id'     => $sale ? $sale->id : null,
                'distributor_customer_id' => $customer->id,
                'booker_user_id'          => $bookerUserId,
                'account_id'              => $request->account_id ?: null,
                'return_date'             => $request->return_date,
                'subtotal'                => $totalReturnAmount,
                'refund_amount'           => $refundAmount,
                'net_return_amount'       => $totalReturnAmount,
                'credit_adjusted'         => $creditAdjusted,
                'refund_mode'             => $refundMode,
                'reason'                  => $request->reason,
                'created_by'              => Auth::id(),
            ]);

            // Save items and increase distributor custody stock for restockable items
            foreach ($itemsData as $row) {
                $row['distributor_sales_return_id'] = $salesReturn->id;
                DistributorSalesReturnItem::create($row);

                if ($row['item_condition'] === 'restockable') {
                    $stock = DistributorStock::firstOrCreate([
                        'distributor_id' => $distributor->id,
                        'product_id'     => $row['product_id'],
                        'variant_id'     => $row['variant_id'],
                    ], [
                        'qty'       => 0,
                        'avg_price' => $row['unit_price'],
                    ]);

                    $stock->qty = (float)$stock->qty + $row['qty'];
                    $stock->save();
                }
            }

            // Customer Ledger Update:
            // Sale Return always CREDITS the customer's account (lowering their outstanding debt)
            $newCustBalance = (float)$customer->current_balance;
            if ($creditAdjusted > 0) {
                $newCustBalance = $newCustBalance - $creditAdjusted;

                DistributorCustomerLedger::create([
                    'distributor_customer_id' => $customer->id,
                    'distributor_id'          => $distributor->id,
                    'account_id'              => $request->account_id ?: null,
                    'date'                    => $request->return_date,
                    'type'                    => 'return',
                    'reference_no'            => $salesReturn->return_no,
                    'description'             => "Customer Return #{$salesReturn->return_no}" . ($sale ? " (Against Inv #{$sale->invoice_no})" : "") . " - Balance Deducted",
                    'debit'                   => 0,
                    'credit'                  => $creditAdjusted,
                    'balance'                 => $newCustBalance,
                ]);
            }

            // If cash refund was paid to customer directly:
            if ($refundAmount > 0) {
                // Deduct refund from distributor's selected account
                $accToDeduct = null;
                if (!empty($request->account_id)) {
                    $accToDeduct = Account::where('distributor_id', $distributor->id)->find($request->account_id);
                }
                if (!$accToDeduct) {
                    $accToDeduct = Account::where('distributor_id', $distributor->id)->first();
                }

                if ($accToDeduct) {
                    $accToDeduct->opening_balance = (float)$accToDeduct->opening_balance - $refundAmount;
                    $accToDeduct->save();
                    $salesReturn->account_id = $accToDeduct->id;
                    $salesReturn->save();
                }

                // If paid in cash, record refund voucher note
                DistributorCustomerLedger::create([
                    'distributor_customer_id' => $customer->id,
                    'distributor_id'          => $distributor->id,
                    'account_id'              => $accToDeduct ? $accToDeduct->id : null,
                    'date'                    => $request->return_date,
                    'type'                    => 'payment_refund',
                    'reference_no'            => 'REF-' . $salesReturn->return_no,
                    'description'             => "Cash Refund of Rs. " . number_format($refundAmount, 2) . " paid to customer for Return #{$salesReturn->return_no}" . ($accToDeduct ? " (Deducted from: {$accToDeduct->title})" : ""),
                    'debit'                   => 0,
                    'credit'                  => 0,
                    'balance'                 => $newCustBalance,
                ]);
            }

            $customer->update(['current_balance' => $newCustBalance]);

            DB::commit();
            return redirect()->route('distributor.sales.receipt_return', $salesReturn->id)
                ->with('success', "Sale return #{$salesReturn->return_no} processed successfully! Stock and customer ledger updated.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error processing customer return: ' . $e->getMessage());
        }
    }

    /**
     * Show Return Receipt.
     */
    public function returnReceipt($id)
    {
        $distributor = $this->getDistributor();
        $return = DistributorSalesReturn::with(['customer', 'sale', 'items.product.unit', 'items.variant', 'account'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        return view('distributor_panel.returns.receipt', compact('distributor', 'return'));
    }

    /**
     * Retailer customer ledger view & payment collection.
     */
    public function customerLedger($id, Request $request)
    {
        $distributor = $this->getDistributor();
        $customer = DistributorCustomer::where('distributor_id', $distributor->id)->findOrFail($id);

        $query = DistributorCustomerLedger::with('account')
            ->where('distributor_customer_id', $customer->id)
            ->where('distributor_id', $distributor->id);

        if ($request->start_date && $request->end_date) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $entries = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->get();

        $totalDebit = $entries->sum('debit');
        $totalCredit = $entries->sum('credit');

        // Accounts owned by this distributor
        $accounts = Account::where('status', 1)
            ->where('distributor_id', $distributor->id)
            ->with('head')
            ->orderBy('title')
            ->get();

        if ($accounts->isEmpty()) {
            $cashHead = AccountHead::where('name', 'like', '%Cash%')->first();
            $headId = $cashHead ? $cashHead->id : (AccountHead::first()->id ?? 1);
            $defaultAcc = Account::create([
                'distributor_id'  => $distributor->id,
                'head_id'         => $headId,
                'account_code'    => 'D' . $distributor->id . '-CASH-' . rand(100, 999),
                'title'           => 'Cash in Hand',
                'type'            => 'Debit',
                'opening_balance' => 0,
                'status'          => 1,
            ]);
            $accounts = collect([$defaultAcc]);
        }

        return view('distributor_panel.customers.ledger', compact('distributor', 'customer', 'entries', 'totalDebit', 'totalCredit', 'accounts'));
    }

    /**
     * Display date-wise customer payments / collection report & management.
     */
    public function customerPaymentsList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $startDate = $request->start_date ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?: now()->format('Y-m-d');

        $query = DistributorCustomerLedger::with(['customer.booker', 'account', 'creator'])
            ->where('distributor_id', $distributor->id)
            ->where('type', 'payment_received');

        if ($startDate && $endDate) {
            $query->whereBetween('date', [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->where('date', '>=', $startDate);
        } elseif ($endDate) {
            $query->where('date', '<=', $endDate);
        }

        if ($request->filled('customer_id')) {
            $query->where('distributor_customer_id', $request->customer_id);
        }

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('shop_name', 'like', "%{$search}%")
                         ->orWhere('owner_name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        // Summary metrics
        $filteredTotal = (float) (clone $query)->sum('credit');
        $filteredCount = (int) (clone $query)->count();

        $todayTotal = (float) DistributorCustomerLedger::where('distributor_id', $distributor->id)
            ->where('type', 'payment_received')
            ->whereDate('date', now()->format('Y-m-d'))
            ->sum('credit');

        $monthTotal = (float) DistributorCustomerLedger::where('distributor_id', $distributor->id)
            ->where('type', 'payment_received')
            ->whereBetween('date', [now()->startOfMonth()->format('Y-m-d'), now()->endOfMonth()->format('Y-m-d')])
            ->sum('credit');

        $allTimeTotal = (float) DistributorCustomerLedger::where('distributor_id', $distributor->id)
            ->where('type', 'payment_received')
            ->sum('credit');

        $payments = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(25)->appends($request->all());

        // Dropdown data
        $customers = DistributorCustomer::where('distributor_id', $distributor->id)->orderBy('shop_name')->get();
        $accounts = Account::where('status', 1)->where('distributor_id', $distributor->id)->orderBy('title')->get();

        return view('distributor_panel.customers.payments_list', compact(
            'distributor',
            'payments',
            'filteredTotal',
            'filteredCount',
            'todayTotal',
            'monthTotal',
            'allTimeTotal',
            'customers',
            'accounts',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Show/print receipt for a specific customer payment collection.
     */
    public function customerPaymentReceipt($id)
    {
        $distributor = $this->getDistributor();
        $payment = DistributorCustomerLedger::with(['customer.booker', 'account', 'creator'])
            ->where('distributor_id', $distributor->id)
            ->where('type', 'payment_received')
            ->findOrFail($id);

        return view('distributor_panel.customers.payment_receipt', compact('distributor', 'payment'));
    }

    /**
     * Delete/Reverse a customer payment entry.
     */
    public function destroyCustomerPayment($id)
    {
        $distributor = $this->getDistributor();
        $entry = DistributorCustomerLedger::where('distributor_id', $distributor->id)
            ->where('type', 'payment_received')
            ->findOrFail($id);

        DB::beginTransaction();
        try {
            $customer = DistributorCustomer::where('distributor_id', $distributor->id)->findOrFail($entry->distributor_customer_id);
            $amount = (float) $entry->credit;

            // Reverse customer balance (add back amount)
            $customer->current_balance = (float)$customer->current_balance + $amount;
            $customer->save();

            // Reverse account balance if associated
            if ($entry->account_id) {
                $account = Account::where('distributor_id', $distributor->id)->find($entry->account_id);
                if ($account) {
                    $account->opening_balance = (float)$account->opening_balance - $amount;
                    $account->save();
                }
            }

            $entry->delete();

            DB::commit();
            return back()->with('success', "Payment receipt #{$entry->reference_no} reversed successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error reversing payment: ' . $e->getMessage());
        }
    }

    /**
     * Record cash or cheque collected from retail customer.
     */
    public function storeCustomerPayment(Request $request, $id = null)
    {
        $distributor = $this->getDistributor();
        $customerId = $id ?: ($request->distributor_customer_id ?: $request->customer_id);

        if (!$customerId) {
            return back()->with('error', 'Please select a valid customer.');
        }

        $customer = DistributorCustomer::where('distributor_id', $distributor->id)->findOrFail($customerId);

        $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'date'           => 'required|date',
            'account_id'     => 'required|exists:accounts,id',
            'payment_method' => 'nullable|string|max:50',
            'cheque_no'      => 'nullable|string|max:100',
            'cheque_bank'    => 'nullable|string|max:100',
            'cheque_date'    => 'nullable|date',
            'notes'          => 'nullable|string|max:1000',
        ]);

        // Security check: ensure account belongs strictly to this distributor
        $account = Account::where('distributor_id', $distributor->id)
            ->where('id', $request->account_id)
            ->firstOrFail();

        $amount = (float) $request->amount;

        DB::beginTransaction();
        try {
            $newBalance = (float) $customer->current_balance - $amount;

            $method = $request->payment_method ?: 'cash';
            $methodLabel = ucfirst($method);
            if (strtolower($method) === 'cheque' && $request->filled('cheque_no')) {
                $methodLabel = "Cheque (#{$request->cheque_no}" . ($request->filled('cheque_bank') ? " - {$request->cheque_bank}" : "") . ($request->filled('cheque_date') ? " dt: {$request->cheque_date}" : "") . ")";
            }

            $desc = "Payment collection via {$methodLabel} (Account: {$account->title})";
            if ($request->filled('notes')) {
                $desc .= ". Notes: " . $request->notes;
            }

            $lastRec = DistributorCustomerLedger::where('type', 'payment_received')->latest('id')->first();
            $nextRecId = $lastRec ? ($lastRec->id + 1) : 1;
            $recNo = 'REC-' . str_pad($nextRecId, 4, '0', STR_PAD_LEFT);

            $ledger = DistributorCustomerLedger::create([
                'distributor_customer_id' => $customer->id,
                'distributor_id'          => $distributor->id,
                'account_id'              => $account->id,
                'created_by'              => Auth::id(),
                'date'                    => $request->date,
                'type'                    => 'payment_received',
                'reference_no'            => $recNo,
                'description'             => $desc,
                'debit'                   => 0,
                'credit'                  => $amount,
                'balance'                 => $newBalance,
            ]);

            $customer->update(['current_balance' => $newBalance]);

            // Update Distributor Account Balance
            $account->opening_balance = (float)$account->opening_balance + $amount;
            $account->save();

            DB::commit();

            if ($request->filled('redirect_to_receipt') && $request->boolean('redirect_to_receipt')) {
                return redirect()->route('distributor.customer_payments.receipt', $ledger->id)
                    ->with('success', "Payment of Rs. " . number_format($amount, 2) . " received successfully! Receipt #{$recNo}");
            }

            return back()->with('success', "Payment of Rs. " . number_format($amount, 2) . " received and deposited into '{$account->title}'! Receipt #{$recNo}");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error recording payment: ' . $e->getMessage());
        }
    }

    /**
     * Distributor's statement of account with Head Office / Company.
     */
    public function companyLedger(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorLedger::where('distributor_id', $distributor->id);

        if ($request->start_date && $request->end_date) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $entries = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->get();

        $totalGoodsReceived = $entries->sum('debit');
        $totalPaidToCompany = $entries->sum('credit');
        $currentBalance = (float) $distributor->current_balance;

        return view('distributor_panel.company_ledger.index', compact('distributor', 'entries', 'totalGoodsReceived', 'totalPaidToCompany', 'currentBalance'));
    }

    /**
     * Display payments made/submitted to Company / Head Office.
     */
    public function payments(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorPayment::where('distributor_id', $distributor->id)
            ->with(['approver', 'account.head'])
            ->orderBy('payment_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
        }

        $payments = $query->paginate(20)->withQueryString();

        $totalApproved = DistributorPayment::where('distributor_id', $distributor->id)->where('status', 'approved')->sum('amount');
        $totalPending = DistributorPayment::where('distributor_id', $distributor->id)->where('status', 'pending')->sum('amount');
        $pendingCount = DistributorPayment::where('distributor_id', $distributor->id)->where('status', 'pending')->count();
        $currentBalance = (float) $distributor->current_balance;

        // Auto fetch active company Cash & Bank accounts from Chart of Accounts
        $companyAccounts = Account::where('status', 1)
            ->whereNull('distributor_id')
            ->with('head')
            ->orderBy('head_id')
            ->orderBy('title')
            ->get();

        return view('distributor_panel.payments.index', compact(
            'distributor',
            'payments',
            'totalApproved',
            'totalPending',
            'pendingCount',
            'currentBalance',
            'companyAccounts'
        ));
    }

    /**
     * Submit a payment made to Company / Head Office.
     */
    public function storePayment(Request $request)
    {
        $distributor = $this->getDistributor();

        $request->validate([
            'amount'                => 'required|numeric|min:1',
            'payment_date'          => 'required|date',
            'account_id'            => 'nullable|exists:accounts,id',
            'payment_method'        => 'nullable|string|max:50',
            'bank_name'             => 'nullable|string|max:100',
            'account_number'        => 'nullable|string|max:100',
            'transaction_reference' => 'nullable|string|max:100',
            'slip_image'            => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'notes'                 => 'nullable|string|max:1000',
        ]);

        $accountId = $request->account_id ? (int)$request->account_id : null;
        $bankName = $request->bank_name;
        $accountNumber = $request->account_number;
        $paymentMethod = $request->payment_method ?: 'bank_transfer';

        // Auto populate bank & account details if selected from company accounts
        if ($accountId) {
            $selectedAccount = Account::with('head')->find($accountId);
            if ($selectedAccount) {
                $headName = strtolower($selectedAccount->head->name ?? '');
                $accTitle = strtolower($selectedAccount->title ?? '');
                if (!$request->filled('payment_method')) {
                    $paymentMethod = (str_contains($headName, 'cash') || str_contains($accTitle, 'cash')) ? 'cash' : 'bank_transfer';
                }
                if (empty($bankName)) {
                    $bankName = $selectedAccount->title;
                }
                if (empty($accountNumber)) {
                    $accountNumber = $selectedAccount->account_code;
                }
            }
        }

        $slipFileName = null;
        if ($request->hasFile('slip_image')) {
            $file = $request->file('slip_image');
            $slipFileName = 'slip_' . time() . '_' . rand(100, 999) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/distributor_payments'), $slipFileName);
        }

        $payment = DistributorPayment::create([
            'payment_no'            => DistributorPayment::generatePaymentNo(),
            'distributor_id'        => $distributor->id,
            'amount'                => (float) $request->amount,
            'payment_date'          => $request->payment_date,
            'payment_method'        => $paymentMethod,
            'account_id'            => $accountId,
            'bank_name'             => $bankName,
            'account_number'        => $accountNumber,
            'transaction_reference' => $request->transaction_reference,
            'slip_image'            => $slipFileName,
            'notes'                 => $request->notes,
            'status'                => 'pending',
            'created_by'            => Auth::id(),
        ]);

        return redirect()->route('distributor.payments.index')
            ->with('success', "Payment #{$payment->payment_no} of Rs. " . number_format($request->amount, 2) . " submitted successfully! It will be verified and approved by Head Office.");
    }

    /**
     * Update an unapproved payment submission.
     * Approved payments CANNOT be edited by distributors (only Super Admin).
     */
    public function updatePayment(Request $request, $id)
    {
        $distributor = $this->getDistributor();
        $payment = DistributorPayment::where('distributor_id', $distributor->id)->findOrFail($id);

        if ($payment->status === 'approved') {
            return back()->with('error', 'Approved payments cannot be edited by distributor. Only Super Admin has permission to modify approved payments.');
        }

        $request->validate([
            'amount'                => 'required|numeric|min:1',
            'payment_date'          => 'required|date',
            'account_id'            => 'nullable|exists:accounts,id',
            'payment_method'        => 'nullable|string|max:50',
            'bank_name'             => 'nullable|string|max:100',
            'account_number'        => 'nullable|string|max:100',
            'transaction_reference' => 'nullable|string|max:100',
            'slip_image'            => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:5120',
            'notes'                 => 'nullable|string|max:1000',
        ]);

        $accountId = $request->account_id ? (int)$request->account_id : null;
        $bankName = $request->bank_name;
        $accountNumber = $request->account_number;
        $paymentMethod = $request->payment_method ?: $payment->payment_method;

        if ($accountId) {
            $selectedAccount = Account::with('head')->find($accountId);
            if ($selectedAccount) {
                $headName = strtolower($selectedAccount->head->name ?? '');
                $accTitle = strtolower($selectedAccount->title ?? '');
                if (!$request->filled('payment_method')) {
                    $paymentMethod = (str_contains($headName, 'cash') || str_contains($accTitle, 'cash')) ? 'cash' : 'bank_transfer';
                }
                if (empty($bankName)) {
                    $bankName = $selectedAccount->title;
                }
                if (empty($accountNumber)) {
                    $accountNumber = $selectedAccount->account_code;
                }
            }
        }

        $slipFileName = $payment->slip_image;
        if ($request->hasFile('slip_image')) {
            if ($payment->slip_image && file_exists(public_path('uploads/distributor_payments/' . $payment->slip_image))) {
                @unlink(public_path('uploads/distributor_payments/' . $payment->slip_image));
            }
            $file = $request->file('slip_image');
            $slipFileName = 'slip_' . time() . '_' . rand(100, 999) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/distributor_payments'), $slipFileName);
        }

        $payment->update([
            'amount'                => (float) $request->amount,
            'payment_date'          => $request->payment_date,
            'payment_method'        => $paymentMethod,
            'account_id'            => $accountId,
            'bank_name'             => $bankName,
            'account_number'        => $accountNumber,
            'transaction_reference' => $request->transaction_reference,
            'slip_image'            => $slipFileName,
            'notes'                 => $request->notes,
            'status'                => 'pending',
            'rejection_reason'      => null,
        ]);

        return redirect()->route('distributor.payments.index')
            ->with('success', "Payment #{$payment->payment_no} updated successfully!");
    }

    /**
     * Delete an unapproved payment submission.
     * Approved payments CANNOT be deleted.
     */
    public function destroyPayment($id)
    {
        $distributor = $this->getDistributor();
        $payment = DistributorPayment::where('distributor_id', $distributor->id)->findOrFail($id);

        if ($payment->status === 'approved') {
            return back()->with('error', 'Approved payments cannot be deleted as they have already been credited to ledger.');
        }

        if ($payment->slip_image && file_exists(public_path('uploads/distributor_payments/' . $payment->slip_image))) {
            @unlink(public_path('uploads/distributor_payments/' . $payment->slip_image));
        }

        $paymentNo = $payment->payment_no;
        $payment->delete();

        return redirect()->route('distributor.payments.index')
            ->with('success', "Payment submission #{$paymentNo} has been deleted successfully.");
    }

    /**
     * Chart of Accounts for Distributor.
     */
    public function accountsList()
    {
        $distributor = $this->getDistributor();

        $accounts = Account::with('head')
            ->where('distributor_id', $distributor->id)
            ->latest('id')
            ->get();

        $heads = AccountHead::where('status', 1)->get();

        $stats = [
            'total_accounts'  => $accounts->count(),
            'bank_accounts'   => $accounts->filter(fn($a) => str_contains(strtolower($a->head->name ?? ''), 'bank'))->count(),
            'cash_accounts'   => $accounts->filter(fn($a) => !str_contains(strtolower($a->head->name ?? ''), 'bank'))->count(),
            'opening_balance' => $accounts->sum('opening_balance'),
        ];

        return view('distributor_panel.accounts.index', compact('distributor', 'accounts', 'heads', 'stats'));
    }

    /**
     * Detailed Transaction Ledger for a specific Distributor Account.
     */
    public function accountLedger(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $account = Account::with('head')
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        $allAccounts = Account::where('distributor_id', $distributor->id)
            ->orderBy('title')
            ->get();

        $query = \App\Models\AccountLedger::with('user')
            ->where('account_id', $account->id);

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }
        if ($request->filled('reference_type')) {
            $query->where('reference_type', $request->reference_type);
        }

        $totalCredit = (float) (clone $query)->sum('credit');
        $totalDebit  = (float) (clone $query)->sum('debit');
        $totalCount  = (clone $query)->count();

        $ledgers = $query->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $referenceTypes = \App\Models\AccountLedger::where('account_id', $account->id)
            ->whereNotNull('reference_type')
            ->distinct()
            ->pluck('reference_type')
            ->sort()
            ->values();

        return view('distributor_panel.accounts.ledger', compact(
            'distributor',
            'account',
            'allAccounts',
            'ledgers',
            'totalCredit',
            'totalDebit',
            'totalCount',
            'referenceTypes'
        ));
    }

    /**
     * Store new or update existing account for distributor.
     */
    public function storeAccount(Request $request)
    {
        $distributor = $this->getDistributor();

        $request->validate([
            'head_id'         => 'required|exists:account_heads,id',
            'title'           => 'required|string|max:150',
            'account_code'    => 'nullable|string|max:50',
            'account_number'  => 'nullable|string|max:100',
            'bank_name'       => 'nullable|string|max:100',
            'branch_name'     => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric',
        ]);

        $status = $request->has('status') ? 1 : 0;
        $accCode = $request->account_code ?: ('D' . $distributor->id . '-ACC-' . rand(1000, 9999));

        if ($request->account_id) {
            $account = Account::where('distributor_id', $distributor->id)->findOrFail($request->account_id);
            $account->update([
                'head_id'         => $request->head_id,
                'account_code'    => $request->account_code ?: $account->account_code,
                'title'           => $request->title,
                'account_number'  => $request->account_number,
                'bank_name'       => $request->bank_name,
                'branch_name'     => $request->branch_name,
                'opening_balance' => $request->opening_balance ?? 0,
                'status'          => $status,
            ]);

            return redirect()->route('distributor.accounts.index')->with('success', 'Account updated successfully.');
        }

        Account::create([
            'distributor_id'  => $distributor->id,
            'head_id'         => $request->head_id,
            'account_code'    => $accCode,
            'title'           => $request->title,
            'account_number'  => $request->account_number,
            'bank_name'       => $request->bank_name,
            'branch_name'     => $request->branch_name,
            'type'            => 'Debit',
            'opening_balance' => $request->opening_balance ?? 0,
            'status'          => 1,
        ]);

        return redirect()->route('distributor.accounts.index')->with('success', 'Account added successfully to your Chart of Accounts.');
    }

    /**
     * Quick store account via AJAX from the secondary POS sale screen.
     */
    public function storeQuickAccount(Request $request)
    {
        $distributor = $this->getDistributor();

        $request->validate([
            'title'           => 'required|string|max:150',
            'head_id'         => 'nullable|exists:account_heads,id',
            'account_number'  => 'nullable|string|max:100',
            'bank_name'       => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric',
        ]);

        $headId = $request->head_id;
        if (!$headId) {
            $bankHead = AccountHead::where('name', 'like', '%Bank%')->first();
            $headId = $bankHead ? $bankHead->id : (AccountHead::first()->id ?? 1);
        }

        $cleanSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $request->title), 0, 6));
        $accCode = 'D' . $distributor->id . '-' . ($cleanSlug ?: 'ACC') . '-' . rand(100, 999);

        $account = Account::create([
            'distributor_id'  => $distributor->id,
            'head_id'         => $headId,
            'account_code'    => $accCode,
            'title'           => $request->title,
            'account_number'  => $request->account_number,
            'bank_name'       => $request->bank_name ?? $request->title,
            'type'            => 'Debit',
            'opening_balance' => $request->opening_balance ?? 0,
            'status'          => 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully!',
            'account' => [
                'id'             => $account->id,
                'title'          => $account->title,
                'account_code'   => $account->account_code,
                'account_number' => $account->account_number,
            ],
        ]);
    }

    /**
     * Delete account owned by distributor.
     */
    public function destroyAccount($id)
    {
        $distributor = $this->getDistributor();
        $account = Account::where('distributor_id', $distributor->id)->findOrFail($id);

        $usedInSales = DistributorSale::where('account_id', $account->id)->exists();
        if ($usedInSales) {
            return back()->with('error', 'Cannot delete this account because secondary sales have been recorded against it.');
        }

        $account->delete();
        return redirect()->route('distributor.accounts.index')->with('success', 'Account deleted successfully.');
    }



    // ==========================================
    // ORDER BOOKER MANAGEMENT (Company-Only)
    // ==========================================
    protected function isCompanyAdminUser(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        try {
            return ($user->email === 'admin@admin.com')
                || ($user->usertype === 'admin')
                || (method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'super-admin', 'Admin']))
                || (method_exists($user, 'can') && $user->can('Distributor Staff Users'));
        } catch (\Throwable $e) {
            return ($user->email === 'admin@admin.com') || ($user->usertype === 'admin');
        }
    }

    public function bookersList(Request $request)
    {
        if ($this->isCompanyAdminUser()) {
            return redirect()->route('admin.distributors.staff_users', ['usertype' => 'order_booker']);
        }
        abort(403, 'Order Bookers are managed by Company Admin.');
    }

    public function storeBooker(Request $request)
    {
        if ($this->isCompanyAdminUser()) {
            return redirect()->route('admin.distributors.staff_users', ['usertype' => 'order_booker']);
        }
        abort(403, 'Order Bookers are managed by Company Admin.');
    }

    public function destroyBooker($id)
    {
        if ($this->isCompanyAdminUser()) {
            return redirect()->route('admin.distributors.staff_users', ['usertype' => 'order_booker']);
        }
        abort(403, 'Order Bookers are managed by Company Admin.');
    }

    // ==========================================
    // ORDER BOOKING INTERFACE (Booker takes order)
    // ==========================================
    public function createShopBooking(Request $request)
    {
        $distributor = $this->getDistributor();
        $user = Auth::user();

        // Retail shops assigned to this distributor
        $customers = DistributorCustomer::where('distributor_id', $distributor->id)
            ->where('status', 'active')
            ->orderBy('shop_name')
            ->get();

        // Products catalog (assigned to distributor only)
        $products = $this->getAssignedProducts($distributor, ['unit', 'variants', 'category_relation']);

        // Stock availability map for indicators
        $stockMap = DistributorStock::where('distributor_id', $distributor->id)
            ->get()
            ->keyBy(function($st) {
                return $st->product_id . '_' . ($st->variant_id ?? 0);
            });

        $bookingNo = DistributorShopBooking::generateBookingNo();
        $isBookerUser = ($user->usertype === 'order_booker');

        return view('distributor_panel.booker.create', compact('distributor', 'customers', 'products', 'stockMap', 'bookingNo', 'isBookerUser'));
    }

    public function getShopCreditInfo($id)
    {
        $distributor = $this->getDistributor();
        $customer = DistributorCustomer::where('distributor_id', $distributor->id)->findOrFail($id);

        $balance = (float) $customer->current_balance;

        return response()->json([
            'success'           => true,
            'id'                => $customer->id,
            'shop_name'         => $customer->shop_name,
            'owner_name'        => $customer->owner_name ?: 'N/A',
            'phone'             => $customer->phone ?: 'N/A',
            'area'              => $customer->area ?: 'N/A',
            'address'           => $customer->address ?: 'N/A',
            'current_balance'   => $balance,
            'approved_discount' => (float) ($customer->approved_discount ?? 0),
            'formatted_due'     => 'Rs ' . number_format(abs($balance), 2),
            'has_due'           => $balance > 0,
            'due_status'        => $balance > 0 ? 'Outstanding Balance Due' : ($balance < 0 ? 'Advance Balance Available' : 'Account Clear / Zero Balance'),
            'badge_class'       => $balance > 0 ? 'bg-danger' : ($balance < 0 ? 'bg-info' : 'bg-success'),
        ]);
    }

    public function storeShopBooking(Request $request)
    {
        $distributor = $this->getDistributor();

        $request->validate([
            'distributor_customer_id' => 'required|exists:distributor_customers,id',
            'payment_type'            => 'nullable|in:cash,credit',
            'product_id'              => 'required|array|min:1',
            'qty'                     => 'required|array|min:1',
            'unit_price'              => 'required|array|min:1',
        ]);

        DB::beginTransaction();
        try {
            $customer = DistributorCustomer::where('distributor_id', $distributor->id)
                ->findOrFail($request->distributor_customer_id);

            $subtotal = 0;
            $totalQty = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $pId) {
                if (empty($pId)) continue;
                $qty = (float) ($request->qty[$index] ?? 0);
                // Distributor can adjust trade offer freely for booking
                $tradeOffer = max(0, (float) ($request->trade_offer[$index] ?? 0));
                $price = (float) ($request->unit_price[$index] ?? 0);
                $variantId = $request->variant_id[$index] ?? null;

                if ($qty <= 0 && $tradeOffer <= 0) continue;

                $lineSubtotal = $qty * $price;
                $subtotal += $lineSubtotal;
                $totalQty += $qty;

                $itemsData[] = [
                    'product_id'  => $pId,
                    'variant_id'  => $variantId,
                    'qty'         => $qty,
                    'trade_offer' => $tradeOffer,
                    'unit_price'  => $price,
                    'subtotal'    => $lineSubtotal,
                ];
            }

            if (empty($itemsData)) {
                throw new \Exception('Please add at least one product with quantity to book order.');
            }

            $discount = (float) ($request->discount ?? 0);
            $approvedPct = (float) $customer->effective_discount;
            $exactDiscount = round(($subtotal * $approvedPct) / 100, 2);
            $discount = $exactDiscount; // Force exact company approved discount
            $maxAllowedDiscount = round(($subtotal * $approvedPct) / 100, 2);

            if ($discount > ($maxAllowedDiscount + 0.05)) {
                throw new \Exception("Discount exceeds the approved limit for this shop! This shop is approved for maximum {$approvedPct}% discount (Max: Rs. " . number_format($maxAllowedDiscount, 2) . "). You entered Rs. " . number_format($discount, 2) . ".");
            }

            $grandTotal = max(0, $subtotal - $discount);

            $booking = DistributorShopBooking::create([
                'booking_no'              => DistributorShopBooking::generateBookingNo(),
                'distributor_id'          => $distributor->id,
                'booker_user_id'          => Auth::id(),
                'distributor_customer_id' => $customer->id,
                'booking_date'            => $request->booking_date ?? now()->toDateString(),
                'payment_type'            => $request->payment_type ?? 'cash',
                'total_items'             => count($itemsData),
                'total_qty'               => $totalQty,
                'subtotal'                => $subtotal,
                'discount'                => $discount,
                'grand_total'             => $grandTotal,
                'status'                  => 'booked',
                'notes'                   => $request->notes,
            ]);

            foreach ($itemsData as $it) {
                DistributorShopBookingItem::create([
                    'booking_id'  => $booking->id,
                    'product_id'  => $it['product_id'],
                    'variant_id'  => $it['variant_id'],
                    'qty'         => $it['qty'],
                    'trade_offer' => $it['trade_offer'] ?? 0,
                    'unit_price'  => $it['unit_price'],
                    'subtotal'    => $it['subtotal'],
                ]);
            }

            // NOTE: Stock is NOT deducted!
            // Customer Ledger is NOT debited!
            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success'    => true,
                    'message'    => "Booking {$booking->booking_no} recorded successfully for {$customer->shop_name}!",
                    'booking_id' => $booking->id,
                    'booking_no' => $booking->booking_no,
                ]);
            }

            return redirect()->route('distributor.booker.my_bookings')->with('success', "Order #{$booking->booking_no} successfully booked for {$customer->shop_name}! It is now sent to Distributor for dispatch.");
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('error', 'Error recording booking: ' . $e->getMessage());
        }
    }

    public function myShopBookings(Request $request)
    {
        $distributor = $this->getDistributor();
        $user = Auth::user();

        $query = DistributorShopBooking::with(['customer', 'items.product', 'items.variant'])
            ->where('distributor_id', $distributor->id);

        if ($user->usertype === 'order_booker') {
            $query->where('booker_user_id', $user->id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->payment_type && $request->payment_type !== 'all') {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->date) {
            $query->whereDate('booking_date', $request->date);
        }

        $bookings = $query->latest('id')->paginate(15);
        $isBookerUser = ($user->usertype === 'order_booker');

        return view('distributor_panel.booker.my_bookings', compact('distributor', 'bookings', 'isBookerUser'));
    }

    public function showShopBookingReceipt($id)
    {
        $distributor = $this->getDistributor();
        $booking = DistributorShopBooking::with(['customer', 'booker', 'items.product.unit', 'items.variant'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        return view('distributor_panel.booker.receipt', compact('distributor', 'booking'));
    }

    // ==========================================
    // DISTRIBUTOR VIEW & EXECUTION OF BOOKINGS
    // ==========================================
    public function shopBookingsList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorShopBooking::with(['customer', 'booker', 'sale', 'items.product.unit', 'items.variant'])
            ->where('distributor_id', $distributor->id);

        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->booker_id) {
            $query->where('booker_user_id', $request->booker_id);
        }

        if ($request->customer_id) {
            $query->where('distributor_customer_id', $request->customer_id);
        }

        if ($request->payment_type && $request->payment_type !== 'all') {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->start_date && $request->end_date) {
            $query->whereBetween('booking_date', [$request->start_date, $request->end_date]);
        } elseif ($request->start_date) {
            $query->whereDate('booking_date', $request->start_date);
        }

        $bookings = $query->latest('id')->paginate(15);

        // Stats
        $pendingBookingsCount = DistributorShopBooking::where('distributor_id', $distributor->id)->where('status', 'booked')->count();
        $pendingBookingsAmount = (float) DistributorShopBooking::where('distributor_id', $distributor->id)->where('status', 'booked')->sum('grand_total');
        $deliveredTodayCount = DistributorShopBooking::where('distributor_id', $distributor->id)->where('status', 'delivered')->whereDate('converted_at', now()->format('Y-m-d'))->count();
        $deliveredTodayAmount = (float) DistributorShopBooking::where('distributor_id', $distributor->id)->where('status', 'delivered')->whereDate('converted_at', now()->format('Y-m-d'))->sum('grand_total');

        $bookers = User::where('distributor_id', $distributor->id)->where('usertype', 'order_booker')->get();
        $customers = DistributorCustomer::where('distributor_id', $distributor->id)->orderBy('shop_name')->get();

        return view('distributor_panel.shop_bookings.index', compact('distributor', 'bookings', 'bookers', 'customers', 'pendingBookingsCount', 'pendingBookingsAmount', 'deliveredTodayCount', 'deliveredTodayAmount'));
    }

    public function showShopBookingDetails($id)
    {
        $distributor = $this->getDistributor();
        $booking = DistributorShopBooking::with(['customer', 'booker', 'items.product.unit', 'items.variant', 'sale'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        // Check stock availability for each item (Purchased Qty + Free Trade Offer)
        $stockCheck = [];
        $canDeliver = true;
        foreach ($booking->items as $item) {
            $st = DistributorStock::where('distributor_id', $distributor->id)
                ->where('product_id', $item->product_id)
                ->when($item->variant_id, fn($q) => $q->where('variant_id', $item->variant_id))
                ->first();
            $avail = $st ? (float)$st->qty : 0;
            $neededQty = (float)$item->qty + (float)($item->trade_offer ?? 0);
            $stockCheck[$item->id] = [
                'available'   => $avail,
                'needed'      => $neededQty,
                'trade_offer' => (float)($item->trade_offer ?? 0),
                'is_ok'       => $avail >= $neededQty,
            ];
            if ($avail < $neededQty) {
                $canDeliver = false;
            }
        }

        return response()->json([
            'success'        => true,
            'booking'        => $booking,
            'formatted_date' => \Carbon\Carbon::parse($booking->booking_date)->format('d-M-Y'),
            'stock_check'    => $stockCheck,
            'can_deliver'    => $canDeliver,
        ]);
    }

    public function deliverShopBooking(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $booking = DistributorShopBooking::with(['items', 'customer'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        if ($booking->status === 'delivered') {
            return back()->with('error', 'This booking has already been delivered and converted to sale.');
        }

        if ($booking->status === 'cancelled') {
            return back()->with('error', 'Cannot deliver a cancelled booking.');
        }

        DB::beginTransaction();
        try {
            $customer = $booking->customer;

            // 1. Verify and deduct stock for all items (Qty + Free Trade Offer)
            foreach ($booking->items as $item) {
                $distStock = DistributorStock::where('distributor_id', $distributor->id)
                    ->where('product_id', $item->product_id)
                    ->when($item->variant_id, fn($q) => $q->where('variant_id', $item->variant_id))
                    ->first();

                $neededQty = (float)$item->qty + (float)($item->trade_offer ?? 0);

                if (!$distStock || (float)$distStock->qty < $neededQty) {
                    $prodName = Product::find($item->product_id)->item_name ?? 'Item';
                    $avail = $distStock ? (float)$distStock->qty : 0;
                    throw new \Exception("Insufficient stock in your custody for '{$prodName}'. Available: {$avail}, Required (Qty + Trade Offer): {$neededQty}. Please replenish stock first.");
                }

                $distStock->qty = (float)$distStock->qty - $neededQty;
                $distStock->save();
            }

            // 2. Create DistributorSale (Invoice)
            $paidAmount = (float) ($request->paid_amount ?? 0);
            $grandTotal = (float) $booking->grand_total;
            $dueAmount = max(0, $grandTotal - $paidAmount);
            $paymentType = $paidAmount >= $grandTotal ? 'cash' : ($paidAmount > 0 ? 'partial' : 'credit');

            $invoiceNo = DistributorSale::generateInvoiceNo();
            $bookerName = $booking->booker ? $booking->booker->name : 'Order Booker';

            $sale = DistributorSale::create([
                'invoice_no'              => $invoiceNo,
                'distributor_id'          => $distributor->id,
                'booker_user_id'          => $booking->booker_user_id,
                'distributor_customer_id' => $customer->id,
                'sale_date'               => now()->toDateString(),
                'subtotal'                => $booking->subtotal,
                'discount'                => $booking->discount,
                'grand_total'             => $grandTotal,
                'paid_amount'             => $paidAmount,
                'due_amount'              => $dueAmount,
                'payment_type'            => $paymentType,
                'notes'                   => "Delivered from Booking #{$booking->booking_no} (Booked by: {$bookerName})",
            ]);

            // 3. Create Sale Items
            foreach ($booking->items as $item) {
                DistributorSaleItem::create([
                    'distributor_sale_id' => $sale->id,
                    'product_id'          => $item->product_id,
                    'variant_id'          => $item->variant_id,
                    'qty'                 => $item->qty,
                    'trade_offer'         => $item->trade_offer ?? 0,
                    'unit_price'          => $item->unit_price,
                    'subtotal'            => $item->subtotal,
                    'discount'            => $item->discount ?? 0,
                    'discount_type'       => $item->discount_type ?? 'percent',
                    'discount_val'        => $item->discount_val ?? 0,
                ]);
            }

            // 4. Update Customer Balance & Post to Retailer Ledger
            $newBalance = (float)$customer->current_balance + $dueAmount;
            $customer->current_balance = $newBalance;
            $customer->save();

            // Ledger Entry: Sale (Debit)
            DistributorCustomerLedger::create([
                'distributor_customer_id' => $customer->id,
                'distributor_id'          => $distributor->id,
                'date'                    => now()->toDateString(),
                'type'                    => 'sale',
                'reference_no'            => $invoiceNo,
                'description'             => "Delivered goods (Booking #{$booking->booking_no})",
                'debit'                   => $grandTotal,
                'credit'                  => 0,
                'balance'                 => (float)$customer->current_balance - $dueAmount + $grandTotal,
            ]);

            // If cash paid on delivery, Ledger Entry: Payment Received (Credit)
            if ($paidAmount > 0) {
                DistributorCustomerLedger::create([
                    'distributor_customer_id' => $customer->id,
                    'distributor_id'          => $distributor->id,
                    'date'                    => now()->toDateString(),
                    'type'                    => 'payment_received',
                    'reference_no'            => 'REC-' . $invoiceNo,
                    'description'             => "Cash received on delivery ({$invoiceNo})",
                    'debit'                   => 0,
                    'credit'                  => $paidAmount,
                    'balance'                 => $newBalance,
                ]);
            }

            // 5. Update Booking status to delivered
            $booking->update([
                'status'            => 'delivered',
                'converted_sale_id' => $sale->id,
                'converted_at'      => now(),
                'converted_by'      => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('distributor.shop_bookings.index')->with('success', "Booking #{$booking->booking_no} successfully delivered! Invoice #{$invoiceNo} generated, stock deducted, and shop ledger updated.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Delivery failed: ' . $e->getMessage());
        }
    }

    public function cancelShopBooking(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $booking = DistributorShopBooking::where('distributor_id', $distributor->id)->findOrFail($id);

        if ($booking->status === 'delivered') {
            return back()->with('error', 'Cannot cancel a booking that has already been delivered.');
        }

        $booking->update([
            'status' => 'cancelled',
            'notes'  => $booking->notes . ' [Cancelled on ' . now()->toDateTimeString() . ']',
        ]);

        return back()->with('success', "Booking #{$booking->booking_no} has been cancelled.");
    }

    /**
     * Edit shop booking interface (for Distributor and Order Booker).
     */
    public function editShopBooking($id)
    {
        $distributor = $this->getDistributor();
        $user = Auth::user();

        $booking = DistributorShopBooking::with(['items.product.unit', 'items.variant', 'customer', 'booker'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        if ($user && $user->usertype === 'order_booker' && $booking->booker_user_id != $user->id) {
            return redirect()->route('distributor.booker.my_bookings')->with('error', 'You can only edit your own booked orders.');
        }

        if ($booking->status === 'delivered') {
            $dest = ($user && $user->usertype === 'order_booker') ? 'distributor.booker.my_bookings' : 'distributor.shop_bookings.index';
            return redirect()->route($dest)->with('error', 'Cannot edit a booking that has already been delivered and converted to a sale.');
        }

        if ($booking->status === 'cancelled') {
            $dest = ($user && $user->usertype === 'order_booker') ? 'distributor.booker.my_bookings' : 'distributor.shop_bookings.index';
            return redirect()->route($dest)->with('error', 'Cannot edit a cancelled booking.');
        }

        // Retail shops assigned to this distributor
        $customers = DistributorCustomer::where('distributor_id', $distributor->id)
            ->where('status', 'active')
            ->orderBy('shop_name')
            ->get();

        // Products catalog (assigned to distributor only)
        $products = $this->getAssignedProducts($distributor, ['unit', 'variants', 'category_relation']);

        // Stock availability map for indicators
        $stockMap = DistributorStock::where('distributor_id', $distributor->id)
            ->get()
            ->keyBy(function($st) {
                return $st->product_id . '_' . ($st->variant_id ?? 0);
            });

        $isBookerUser = ($user && $user->usertype === 'order_booker');

        return view('distributor_panel.shop_bookings.edit', compact('distributor', 'booking', 'customers', 'products', 'stockMap', 'isBookerUser'));
    }

    /**
     * Update shop booking details.
     */
    public function updateShopBooking(Request $request, $id)
    {
        $distributor = $this->getDistributor();
        $user = Auth::user();

        $booking = DistributorShopBooking::with('items')
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        $destRoute = ($user && $user->usertype === 'order_booker') ? 'distributor.booker.my_bookings' : 'distributor.shop_bookings.index';

        if ($user && $user->usertype === 'order_booker' && $booking->booker_user_id != $user->id) {
            return redirect()->route('distributor.booker.my_bookings')->with('error', 'You can only edit your own booked orders.');
        }

        if ($booking->status === 'delivered') {
            return redirect()->route($destRoute)->with('error', 'Cannot edit a booking that has already been delivered.');
        }

        if ($booking->status === 'cancelled') {
            return redirect()->route($destRoute)->with('error', 'Cannot edit a cancelled booking.');
        }

        $request->validate([
            'distributor_customer_id' => 'required|exists:distributor_customers,id',
            'payment_type'            => 'nullable|in:cash,credit',
            'product_id'              => 'required|array|min:1',
            'qty'                     => 'required|array|min:1',
            'unit_price'              => 'required|array|min:1',
        ]);

        DB::beginTransaction();
        try {
            $customer = DistributorCustomer::where('distributor_id', $distributor->id)
                ->findOrFail($request->distributor_customer_id);

            $subtotal = 0;
            $totalQty = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $pId) {
                if (empty($pId)) continue;
                $qty = (float) ($request->qty[$index] ?? 0);
                $tradeOffer = (float) ($request->trade_offer[$index] ?? 0);
                $price = (float) ($request->unit_price[$index] ?? 0);
                $variantId = $request->variant_id[$index] ?? null;

                if ($qty <= 0 && $tradeOffer <= 0) continue;

                $lineSubtotal = $qty * $price;
                $subtotal += $lineSubtotal;
                $totalQty += $qty;

                $itemsData[] = [
                    'product_id'  => $pId,
                    'variant_id'  => $variantId,
                    'qty'         => $qty,
                    'trade_offer' => $tradeOffer,
                    'unit_price'  => $price,
                    'subtotal'    => $lineSubtotal,
                ];
            }

            if (empty($itemsData)) {
                throw new \Exception('Please add at least one product with quantity to update the booking.');
            }

            $discount = (float) ($request->discount ?? 0);
            $approvedPct = (float) ($customer->approved_discount ?? 0);
            $maxAllowedDiscount = round(($subtotal * $approvedPct) / 100, 2);

            if ($discount > ($maxAllowedDiscount + 0.05)) {
                throw new \Exception("Discount exceeds the approved limit for this shop! This shop is approved for maximum {$approvedPct}% discount (Max: Rs. " . number_format($maxAllowedDiscount, 2) . "). You entered Rs. " . number_format($discount, 2) . ".");
            }

            $grandTotal = max(0, $subtotal - $discount);

            $booking->update([
                'distributor_customer_id' => $customer->id,
                'booking_date'            => $request->booking_date ?? $booking->booking_date,
                'payment_type'            => $request->payment_type ?? 'cash',
                'total_items'             => count($itemsData),
                'total_qty'               => $totalQty,
                'subtotal'                => $subtotal,
                'discount'                => $discount,
                'grand_total'             => $grandTotal,
                'notes'                   => $request->notes,
            ]);

            // Sync items: delete old items and recreate updated items
            $booking->items()->delete();

            foreach ($itemsData as $it) {
                DistributorShopBookingItem::create([
                    'booking_id'  => $booking->id,
                    'product_id'  => $it['product_id'],
                    'variant_id'  => $it['variant_id'],
                    'qty'         => $it['qty'],
                    'trade_offer' => $it['trade_offer'] ?? 0,
                    'unit_price'  => $it['unit_price'],
                    'subtotal'    => $it['subtotal'],
                ]);
            }

            DB::commit();

            return redirect()->route($destRoute)->with('success', "Booking #{$booking->booking_no} has been updated successfully!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to update booking: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // DISTRIBUTOR CLAIMS & REIMBURSEMENTS (Portal)
    // =========================================================================

    /**
     * Display distributor's submitted claims and their status.
     */
    public function claims(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        // Self-heal/sync discount on distributor_sales from items if needed
        $unhealedSales = DistributorSale::where('distributor_id', $distributor->id)
            ->where(function($q) {
                $q->whereNull('discount')->orWhere('discount', '<=', 0);
            })
            ->with('items')
            ->get();
        foreach ($unhealedSales as $us) {
            $sumDisc = (float) $us->items->sum('discount');
            if ($sumDisc > 0) {
                $us->update(['discount' => $sumDisc]);
            }
        }

        $query = DistributorClaim::where('distributor_id', $distributor->id)
            ->with(['sales.customer', 'approver'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('claim_date', [$request->start_date, $request->end_date]);
        }

        $claims = $query->paginate(20)->withQueryString();

        // Statistics
        $totalClaimsCount = DistributorClaim::where('distributor_id', $distributor->id)->count();
        $pendingCount = DistributorClaim::where('distributor_id', $distributor->id)->where('status', 'pending')->count();
        $pendingAmount = DistributorClaim::where('distributor_id', $distributor->id)->where('status', 'pending')->sum('total_amount');
        $approvedAmount = DistributorClaim::where('distributor_id', $distributor->id)->where('status', 'approved')->sum('approved_amount');

        // Discount tracking
        $totalDiscountGiven = (float) DistributorSale::where('distributor_id', $distributor->id)->sum('discount');
        $unclaimedDiscount = (float) DistributorSale::where('distributor_id', $distributor->id)->whereNull('claim_id')->where('discount', '>', 0)->sum('discount');

        return view('distributor_panel.claims.index', compact(
            'distributor', 'claims', 'totalClaimsCount', 'pendingCount', 'pendingAmount', 'approvedAmount',
            'totalDiscountGiven', 'unclaimedDiscount'
        ));
    }

    /**
     * AJAX endpoint: Calculate unclaimed retail discounts for a date range.
     */
    public function calculateDiscountForClaim(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $request->validate([
            'from_date' => 'required|date',
            'to_date'   => 'required|date',
        ]);

        $fromDate = $request->from_date;
        $toDate = $request->to_date;
        if ($fromDate > $toDate) {
            $tmp = $fromDate;
            $fromDate = $toDate;
            $toDate = $tmp;
        }

        // Self-heal/sync discount from items if any
        $unhealed = DistributorSale::where('distributor_id', $distributor->id)
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->where(function($q) {
                $q->whereNull('discount')->orWhere('discount', '<=', 0);
            })
            ->with('items')
            ->get();
        foreach ($unhealed as $uh) {
            $sd = (float) $uh->items->sum('discount');
            if ($sd > 0) {
                $uh->update(['discount' => $sd]);
            }
        }

        $sales = DistributorSale::where('distributor_id', $distributor->id)
            ->whereBetween('sale_date', [$fromDate, $toDate])
            ->where('discount', '>', 0)
            ->whereNull('claim_id')
            ->with('customer:id,shop_name,owner_name,phone,approved_discount')
            ->orderBy('sale_date', 'asc')
            ->get();

        $totalDiscount = (float) $sales->sum('discount');
        $totalSubtotal = (float) $sales->sum('subtotal');

        $salesList = $sales->map(function ($s) {
            return [
                'id'          => $s->id,
                'invoice_no'  => $s->invoice_no,
                'sale_date'   => $s->sale_date ? \Carbon\Carbon::parse($s->sale_date)->format('d M Y') : '-',
                'shop_name'   => $s->customer->shop_name ?? 'Retail Shop',
                'owner_name'  => $s->customer->owner_name ?? '',
                'phone'       => $s->customer->phone ?? '',
                'approved_pct'=> (float)($s->customer->approved_discount ?? 0),
                'subtotal'    => (float) $s->subtotal,
                'discount'    => (float) $s->discount,
                'grand_total' => (float) $s->grand_total,
            ];
        });

        return response()->json([
            'status'         => true,
            'count'          => $sales->count(),
            'total_discount' => $totalDiscount,
            'total_subtotal' => $totalSubtotal,
            'sales'          => $salesList,
        ]);
    }

    /**
     * Submit a new retail discount claim to Company / Head Office.
     */
    public function storeClaim(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $request->validate([
            'from_date'   => 'required|date',
            'to_date'     => 'required|date',
            'attachment'  => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'description' => 'nullable|string',
        ]);

        $fromDate = $request->from_date;
        $toDate = $request->to_date;
        if ($fromDate > $toDate) {
            $tmp = $fromDate;
            $fromDate = $toDate;
            $toDate = $tmp;
        }

        DB::beginTransaction();
        try {
            // Self-heal/sync discount from items if any
            $unhealed = DistributorSale::where('distributor_id', $distributor->id)
                ->whereBetween('sale_date', [$fromDate, $toDate])
                ->where(function($q) {
                    $q->whereNull('discount')->orWhere('discount', '<=', 0);
                })
                ->with('items')
                ->get();
            foreach ($unhealed as $uh) {
                $sd = (float) $uh->items->sum('discount');
                if ($sd > 0) {
                    $uh->update(['discount' => $sd]);
                }
            }

            $sales = DistributorSale::where('distributor_id', $distributor->id)
                ->whereBetween('sale_date', [$fromDate, $toDate])
                ->where('discount', '>', 0)
                ->whereNull('claim_id')
                ->get();

            if ($sales->isEmpty() || (float)$sales->sum('discount') <= 0) {
                return back()->with('error', "No unclaimed retail shop discounts found between {$fromDate} and {$toDate}.");
            }

            $totalDiscount = (float) $sales->sum('discount');

            $attachmentPath = null;
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $uploadDir = public_path('uploads/claims');
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = 'claim_' . time() . '_' . rand(100, 999) . '.' . $file->getClientOriginalExtension();
                $file->move($uploadDir, $fileName);
                $attachmentPath = 'uploads/claims/' . $fileName;
            }

            $claimNo = DistributorClaim::generateClaimNo();

            $claim = DistributorClaim::create([
                'claim_no'        => $claimNo,
                'distributor_id'  => $distributor->id,
                'claim_type'      => 'trade_discount',
                'claim_date'      => now()->toDateString(),
                'from_date'       => $fromDate,
                'to_date'         => $toDate,
                'total_amount'    => $totalDiscount,
                'approved_amount' => 0.00,
                'settlement_type' => 'credit_note',
                'status'          => 'pending',
                'attachment'      => $attachmentPath,
                'description'     => $request->description ?: "Retail discount claim for {$sales->count()} shop bills from {$fromDate} to {$toDate}.",
                'submitted_by'    => Auth::id(),
            ]);

            // Link sales to this claim
            DistributorSale::whereIn('id', $sales->pluck('id'))->update(['claim_id' => $claim->id]);

            DB::commit();
            return back()->with('success', "Claim #{$claimNo} of Rs. " . number_format($totalDiscount, 2) . " for {$sales->count()} shop bills submitted successfully to Head Office for verification!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error submitting claim: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // DISTRIBUTOR VENDORS & VENDOR PURCHASES
    // =========================================================================

    /**
     * List distributor's vendors with search and payable totals.
     */
    public function vendorsList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorVendor::where('distributor_id', $distributor->id);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('company_name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $vendors = $query->orderBy('name')->paginate(20)->withQueryString();
        $totalPayable = (float) DistributorVendor::where('distributor_id', $distributor->id)->sum('current_balance');
        $accounts = Account::where('distributor_id', $distributor->id)->whereIn('status', [1, '1', 'active'])->orderBy('title')->get();

        return view('distributor_panel.vendors.index', compact('distributor', 'vendors', 'totalPayable', 'accounts'));
    }

    /**
     * Store a new vendor for the distributor (supports standard form and AJAX quick-add).
     */
    public function storeVendor(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $validated = $request->validate([
            'name'            => 'required|string|max:191',
            'company_name'    => 'nullable|string|max:191',
            'phone'           => 'nullable|string|max:50',
            'email'           => 'nullable|email|max:191',
            'address'         => 'nullable|string|max:1000',
            'opening_balance' => 'nullable|numeric|min:0',
        ]);

        $opening = round((float) ($validated['opening_balance'] ?? 0), 2);

        DB::beginTransaction();
        try {
            $vendor = DistributorVendor::create([
                'distributor_id'  => $distributor->id,
                'name'            => $validated['name'],
                'company_name'    => $validated['company_name'] ?? null,
                'phone'           => $validated['phone'] ?? null,
                'email'           => $validated['email'] ?? null,
                'address'         => $validated['address'] ?? null,
                'opening_balance' => $opening,
                'current_balance' => $opening,
                'status'          => 'active',
            ]);

            if ($opening > 0) {
                DistributorVendorLedger::create([
                    'distributor_id'        => $distributor->id,
                    'distributor_vendor_id' => $vendor->id,
                    'date'                  => now()->toDateString(),
                    'type'                  => 'opening',
                    'reference_no'          => 'OPEN-' . $vendor->id,
                    'description'           => 'Opening payable balance',
                    'debit'                 => 0,
                    'credit'                => $opening,
                    'balance'               => $opening,
                    'created_by'            => Auth::id(),
                ]);
            }

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'vendor'  => $vendor,
                    'message' => "Vendor '{$vendor->name}' added successfully.",
                ]);
            }

            return back()->with('success', "Vendor '{$vendor->name}' added successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('error', 'Error adding vendor: ' . $e->getMessage());
        }
    }

    /**
     * Update an existing distributor vendor.
     */
    public function updateVendor(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $vendor = DistributorVendor::where('distributor_id', $distributor->id)->findOrFail($id);

        $validated = $request->validate([
            'name'            => 'required|string|max:191',
            'company_name'    => 'nullable|string|max:191',
            'phone'           => 'nullable|string|max:50',
            'email'           => 'nullable|email|max:191',
            'address'         => 'nullable|string|max:1000',
            'status'          => 'nullable|in:active,inactive',
            'opening_balance' => 'nullable|numeric|min:0',
        ]);

        $user = Auth::user();
        $isAdmin = false;
        try {
            $isAdmin = ($user->email === 'admin@admin.com') || ($user->usertype === 'admin') || (method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'super-admin']));
        } catch (\Throwable $e) {
            $isAdmin = ($user->email === 'admin@admin.com') || ($user->usertype === 'admin');
        }

        $hasOpeningInput = $isAdmin && $request->has('opening_balance');
        $oldOpening = round((float) $vendor->opening_balance, 2);
        $newOpening = $hasOpeningInput ? round((float) ($validated['opening_balance'] ?? 0), 2) : $oldOpening;
        $openingDelta = round($newOpening - $oldOpening, 2);

        DB::beginTransaction();
        try {
            $updateData = [
                'name'         => $validated['name'],
                'company_name' => $validated['company_name'] ?? null,
                'phone'        => $validated['phone'] ?? null,
                'email'        => $validated['email'] ?? null,
                'address'      => $validated['address'] ?? null,
                'status'       => $validated['status'] ?? $vendor->status,
            ];

            if ($hasOpeningInput) {
                $updateData['opening_balance'] = $newOpening;
                $updateData['current_balance'] = round((float) $vendor->current_balance + $openingDelta, 2);
            }

            $vendor->update($updateData);

            if ($hasOpeningInput && abs($openingDelta) > 0.001) {
                $openingLedger = DistributorVendorLedger::where('distributor_id', $distributor->id)
                    ->where('distributor_vendor_id', $vendor->id)
                    ->where('type', 'opening')
                    ->first();

                if ($openingLedger) {
                    if ($newOpening > 0) {
                        $openingLedger->update([
                            'credit'  => $newOpening,
                            'debit'   => 0,
                            'balance' => $newOpening,
                        ]);
                    } else {
                        $openingLedger->delete();
                    }
                } elseif ($newOpening > 0) {
                    $firstLedgerDate = DistributorVendorLedger::where('distributor_id', $distributor->id)
                        ->where('distributor_vendor_id', $vendor->id)
                        ->min('date');
                    DistributorVendorLedger::create([
                        'distributor_id'        => $distributor->id,
                        'distributor_vendor_id' => $vendor->id,
                        'date'                  => $firstLedgerDate ?: now()->toDateString(),
                        'type'                  => 'opening',
                        'reference_no'          => 'OPEN-' . $vendor->id,
                        'description'           => 'Opening payable balance',
                        'debit'                 => 0,
                        'credit'                => $newOpening,
                        'balance'               => $newOpening,
                        'created_by'            => Auth::id(),
                    ]);
                }

                // Recalculate running balances across vendor ledger entries
                $entries = DistributorVendorLedger::where('distributor_id', $distributor->id)
                    ->where('distributor_vendor_id', $vendor->id)
                    ->orderBy('date', 'asc')
                    ->orderByRaw("CASE WHEN type = 'opening' THEN 0 ELSE 1 END")
                    ->orderBy('id', 'asc')
                    ->get();

                $running = 0;
                foreach ($entries as $entry) {
                    $running = round($running + (float) $entry->credit - (float) $entry->debit, 2);
                    if (abs((float) $entry->balance - $running) > 0.001) {
                        $entry->update(['balance' => $running]);
                    }
                }
            }

            DB::commit();
            return back()->with('success', "Vendor '{$vendor->name}' updated successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error updating vendor: ' . $e->getMessage());
        }
    }

    /**
     * View vendor ledger statement.
     */
    public function vendorLedger($id, Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $vendor = DistributorVendor::where('distributor_id', $distributor->id)->findOrFail($id);

        $query = DistributorVendorLedger::with('account')
            ->where('distributor_id', $distributor->id)
            ->where('distributor_vendor_id', $vendor->id);

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        $ledgers = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->paginate(30)->withQueryString();
        $accounts = Account::where('distributor_id', $distributor->id)->whereIn('status', [1, '1', 'active'])->orderBy('title')->get();

        return view('distributor_panel.vendors.ledger', compact('distributor', 'vendor', 'ledgers', 'accounts'));
    }

    /**
     * Record a payment made to a distributor vendor.
     */
    public function storeVendorPayment(Request $request, $id = null)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $vendorId = $id ?: $request->distributor_vendor_id;
        if (!$vendorId) {
            return back()->with('error', 'Please select a valid vendor.');
        }

        $vendor = DistributorVendor::where('distributor_id', $distributor->id)->findOrFail($vendorId);

        $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'date'           => 'required|date',
            'account_id'     => 'required|exists:accounts,id',
            'payment_method' => 'nullable|string|max:50',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $account = Account::where('distributor_id', $distributor->id)
            ->where('id', $request->account_id)
            ->firstOrFail();

        $amount = round((float) $request->amount, 2);

        DB::beginTransaction();
        try {
            $newBalance = round((float) $vendor->current_balance - $amount, 2);
            $lastPay = DistributorVendorLedger::where('type', 'payment')->latest('id')->first();
            $nextNum = $lastPay ? ($lastPay->id + 1) : 1;
            $refNo = 'VPAY-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

            $methodLabel = ucwords(str_replace('_', ' ', $request->payment_method ?: 'cash'));
            $desc = "Payment to vendor via {$methodLabel} (Account: {$account->title})";
            if ($request->filled('notes')) {
                $desc .= ". Notes: " . $request->notes;
            }

            DistributorVendorLedger::create([
                'distributor_id'        => $distributor->id,
                'distributor_vendor_id' => $vendor->id,
                'date'                  => $request->date,
                'type'                  => 'payment',
                'reference_no'          => $refNo,
                'account_id'            => $account->id,
                'description'           => $desc,
                'debit'                 => $amount,
                'credit'                => 0,
                'balance'               => $newBalance,
                'created_by'            => Auth::id(),
            ]);

            $vendor->update(['current_balance' => $newBalance]);

            $account->adjustBalance(-$amount, [
                'reference_type' => 'Distributor Vendor Payment',
                'reference_no'   => $refNo,
                'reference_id'   => $vendor->id,
                'description'    => "Vendor payment to {$vendor->name} ({$refNo})",
            ]);

            DB::commit();
            return back()->with('success', "Payment of Rs. " . number_format($amount, 2) . " recorded for '{$vendor->name}' (#{$refNo}).");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error recording vendor payment: ' . $e->getMessage());
        }
    }

    /**
     * List distributor vendor purchases.
     */
    public function purchasesList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorPurchase::with(['vendor', 'items'])
            ->where('distributor_id', $distributor->id);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('invoice_no', 'like', "%{$s}%")
                  ->orWhereHas('vendor', fn($vq) => $vq->where('name', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('distributor_vendor_id')) {
            $query->where('distributor_vendor_id', $request->distributor_vendor_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('purchase_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('purchase_date', '<=', $request->to_date);
        }

        $purchases = $query->latest('purchase_date')->latest('id')->paginate(20)->withQueryString();
        $vendors = DistributorVendor::where('distributor_id', $distributor->id)->orderBy('name')->get();

        $totalPurchasesAmount = (float) DistributorPurchase::where('distributor_id', $distributor->id)->sum('grand_total');
        $totalPaidAmount = (float) DistributorPurchase::where('distributor_id', $distributor->id)->sum('paid_amount');
        $totalDueAmount = (float) DistributorPurchase::where('distributor_id', $distributor->id)->sum('due_amount');

        return view('distributor_panel.purchases.index', compact(
            'distributor',
            'purchases',
            'vendors',
            'totalPurchasesAmount',
            'totalPaidAmount',
            'totalDueAmount'
        ));
    }

    /**
     * Show form to create a new vendor purchase.
     */
    public function createPurchase()
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $vendors = DistributorVendor::where('distributor_id', $distributor->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $products = $this->getAssignedProducts($distributor, ['unit', 'variants', 'defaultVariant']);
        $accounts = Account::where('distributor_id', $distributor->id)
            ->whereIn('status', [1, '1', 'active'])
            ->orderBy('title')
            ->get();

        $nextInvoiceNo = DistributorPurchase::generateInvoiceNo();

        return view('distributor_panel.purchases.create', compact(
            'distributor',
            'vendors',
            'products',
            'accounts',
            'nextInvoiceNo'
        ));
    }

    /**
     * Store a new vendor purchase, add stock to DistributorStock, and update vendor ledger/account.
     */
    public function storePurchase(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $request->validate([
            'distributor_vendor_id' => 'required|exists:distributor_vendors,id',
            'purchase_date'         => 'required|date',
            'product_id'            => 'required|array|min:1',
            'product_id.*'          => 'nullable|exists:products,id',
            'qty'                   => 'required|array|min:1',
            'qty.*'                 => 'nullable|numeric|min:0',
            'trade_offer'           => 'nullable|array',
            'trade_offer.*'         => 'nullable|numeric|min:0',
            'unit_price'            => 'required|array|min:1',
            'unit_price.*'          => 'nullable|numeric|min:0',
            'item_discount'         => 'nullable|array',
            'item_discount.*'       => 'nullable|numeric|min:0',
            'item_discount_pct'     => 'nullable|array',
            'item_discount_pct.*'   => 'nullable|numeric|min:0|max:100',
            'variant_id'            => 'nullable|array',
            'discount'              => 'nullable|numeric|min:0',
            'extra_cost'            => 'nullable|numeric|min:0',
            'payment_type'          => 'required|in:cash,credit,partial',
            'paid_amount'           => 'nullable|numeric|min:0',
            'account_id'            => 'nullable|exists:accounts,id',
            'notes'                 => 'nullable|string|max:1000',
        ]);

        $vendor = DistributorVendor::where('distributor_id', $distributor->id)
            ->findOrFail($request->distributor_vendor_id);

        DB::beginTransaction();
        try {
            $this->assertAssignedProducts($distributor, $request->product_id ?? []);
            $subtotal = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $productId) {
                if (empty($productId)) {
                    continue;
                }
                $qty = (float) ($request->qty[$index] ?? 0);
                $tradeOffer = max(0, (float) ($request->trade_offer[$index] ?? 0));
                if ($qty <= 0 && $tradeOffer <= 0) {
                    continue;
                }

                $unitPrice = max(0, (float) ($request->unit_price[$index] ?? 0));
                $itemDiscPct = min(100, max(0, (float) ($request->item_discount_pct[$index] ?? 0)));
                $itemDisc = max(0, (float) ($request->item_discount[$index] ?? 0));
                if ($itemDisc <= 0 && $itemDiscPct > 0 && $unitPrice > 0) {
                    $itemDisc = round(($unitPrice * $itemDiscPct) / 100, 2);
                }
                $variantId = !empty($request->variant_id[$index]) ? (int) $request->variant_id[$index] : null;

                $effectiveUnitPrice = max(0, $unitPrice - $itemDisc);
                $lineSubtotal = round($effectiveUnitPrice * $qty, 2);
                $subtotal += $lineSubtotal;

                $itemsData[] = [
                    'product_id'           => (int) $productId,
                    'variant_id'           => $variantId,
                    'qty'                  => $qty,
                    'trade_offer'          => $tradeOffer,
                    'total_physical_qty'   => $qty + $tradeOffer,
                    'unit_price'           => $unitPrice,
                    'discount_percent'     => $itemDiscPct,
                    'discount'             => $itemDisc,
                    'effective_unit_price' => $effectiveUnitPrice,
                    'subtotal'             => $lineSubtotal,
                ];
            }

            if (empty($itemsData)) {
                throw new \Exception('Please add at least one product with quantity greater than zero.');
            }

            $billDiscount = round(max(0, (float) ($request->discount ?? 0)), 2);
            $extraCost = round(max(0, (float) ($request->extra_cost ?? 0)), 2);
            $grandTotal = round(max(0, $subtotal - $billDiscount + $extraCost), 2);

            $paymentType = $request->payment_type;
            if ($paymentType === 'cash') {
                $paidAmount = $grandTotal;
            } elseif ($paymentType === 'credit') {
                $paidAmount = 0.0;
            } else {
                $paidAmount = round(min($grandTotal, max(0, (float) ($request->paid_amount ?? 0))), 2);
            }
            $dueAmount = round(max(0, $grandTotal - $paidAmount), 2);

            $account = null;
            if ($paidAmount > 0) {
                if (!$request->filled('account_id')) {
                    throw new \Exception('Please select a payment account for the paid amount.');
                }
                $account = Account::where('distributor_id', $distributor->id)
                    ->where('id', $request->account_id)
                    ->firstOrFail();
            }

            $invoiceNo = DistributorPurchase::generateInvoiceNo();

            $purchase = DistributorPurchase::create([
                'invoice_no'            => $invoiceNo,
                'distributor_id'        => $distributor->id,
                'distributor_vendor_id' => $vendor->id,
                'purchase_date'         => $request->purchase_date,
                'subtotal'              => round($subtotal, 2),
                'discount'              => $billDiscount,
                'extra_cost'            => $extraCost,
                'grand_total'           => $grandTotal,
                'paid_amount'           => $paidAmount,
                'due_amount'            => $dueAmount,
                'payment_type'          => $paymentType,
                'account_id'            => $account?->id,
                'notes'                 => $request->notes,
                'created_by'            => Auth::id(),
            ]);

            foreach ($itemsData as $item) {
                DistributorPurchaseItem::create([
                    'distributor_purchase_id' => $purchase->id,
                    'product_id'              => $item['product_id'],
                    'variant_id'              => $item['variant_id'],
                    'qty'                     => $item['qty'],
                    'trade_offer'             => $item['trade_offer'],
                    'unit_price'              => $item['unit_price'],
                    'discount_percent'        => $item['discount_percent'],
                    'discount'                => $item['discount'],
                    'subtotal'                => $item['subtotal'],
                ]);

                // Add to DistributorStock with weighted average cost (including free scheme / T.O. qty)
                $distStock = DistributorStock::firstOrCreate(
                    [
                        'distributor_id' => $distributor->id,
                        'product_id'     => $item['product_id'],
                        'variant_id'     => $item['variant_id'],
                    ],
                    [
                        'qty'       => 0,
                        'avg_price' => $item['total_physical_qty'] > 0 ? round($item['subtotal'] / $item['total_physical_qty'], 2) : $item['effective_unit_price'],
                    ]
                );

                $oldQty = (float) $distStock->qty;
                $oldAvg = (float) $distStock->avg_price;
                $newQty = $oldQty + $item['total_physical_qty'];

                if ($newQty > 0) {
                    $distStock->avg_price = round((($oldQty * $oldAvg) + $item['subtotal']) / $newQty, 2);
                } else {
                    $distStock->avg_price = $item['effective_unit_price'];
                }
                $distStock->qty = $newQty;
                $distStock->save();
            }

            // Post purchase bill to Vendor Ledger
            $runningBalance = round((float) $vendor->current_balance + $grandTotal, 2);
            DistributorVendorLedger::create([
                'distributor_id'        => $distributor->id,
                'distributor_vendor_id' => $vendor->id,
                'date'                  => $request->purchase_date,
                'type'                  => 'purchase',
                'reference_no'          => $invoiceNo,
                'description'           => "Vendor purchase #{$invoiceNo} (" . count($itemsData) . " items)",
                'debit'                 => 0,
                'credit'                => $grandTotal,
                'balance'               => $runningBalance,
                'created_by'            => Auth::id(),
            ]);

            // If paid upfront, post payment entry and deduct from Distributor Account
            if ($paidAmount > 0 && $account) {
                $runningBalance = round($runningBalance - $paidAmount, 2);
                DistributorVendorLedger::create([
                    'distributor_id'        => $distributor->id,
                    'distributor_vendor_id' => $vendor->id,
                    'date'                  => $request->purchase_date,
                    'type'                  => 'payment',
                    'reference_no'          => $invoiceNo,
                    'account_id'            => $account->id,
                    'description'           => "Upfront payment for purchase #{$invoiceNo} via {$account->title}",
                    'debit'                 => $paidAmount,
                    'credit'                => 0,
                    'balance'               => $runningBalance,
                    'created_by'            => Auth::id(),
                ]);

                $account->adjustBalance(-$paidAmount, [
                    'reference_type' => 'Distributor Vendor Purchase',
                    'reference_no'   => $invoiceNo,
                    'reference_id'   => $purchase->id,
                    'description'    => "Purchase #{$invoiceNo} from {$vendor->name}",
                ]);
            }

            $vendor->update(['current_balance' => $runningBalance]);

            DB::commit();
            return redirect()->route('distributor.purchases.show', $purchase->id)
                ->with('success', "Vendor Purchase #{$invoiceNo} recorded and stock added successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error saving vendor purchase: ' . $e->getMessage());
        }
    }

    /**
     * Show purchase invoice / receipt details.
     */
    public function showPurchase($id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $purchase = DistributorPurchase::with(['vendor', 'items.product.unit', 'items.variant', 'account', 'creator'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        return view('distributor_panel.purchases.show', compact('distributor', 'purchase'));
    }

    /**
     * Show form to edit an existing vendor purchase.
     */
    public function editPurchase($id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $purchase = DistributorPurchase::with(['items.product.variants', 'vendor'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        $vendors = DistributorVendor::where('distributor_id', $distributor->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $products = $this->getAssignedProducts($distributor, ['unit', 'variants', 'defaultVariant']);
        $accounts = Account::where('distributor_id', $distributor->id)
            ->whereIn('status', [1, '1', 'active'])
            ->orderBy('title')
            ->get();

        return view('distributor_panel.purchases.edit', compact(
            'distributor',
            'purchase',
            'vendors',
            'products',
            'accounts'
        ));
    }

    /**
     * Update an existing vendor purchase, adjusting stock, vendor ledger, and account.
     */
    public function updatePurchase(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $purchase = DistributorPurchase::with(['items', 'vendor'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        $request->validate([
            'distributor_vendor_id' => 'required|exists:distributor_vendors,id',
            'purchase_date'         => 'required|date',
            'product_id'            => 'required|array|min:1',
            'product_id.*'          => 'nullable|exists:products,id',
            'qty'                   => 'required|array|min:1',
            'qty.*'                 => 'nullable|numeric|min:0',
            'trade_offer'           => 'nullable|array',
            'trade_offer.*'         => 'nullable|numeric|min:0',
            'unit_price'            => 'required|array|min:1',
            'unit_price.*'          => 'nullable|numeric|min:0',
            'item_discount'         => 'nullable|array',
            'item_discount.*'       => 'nullable|numeric|min:0',
            'item_discount_pct'     => 'nullable|array',
            'item_discount_pct.*'   => 'nullable|numeric|min:0|max:100',
            'variant_id'            => 'nullable|array',
            'discount'              => 'nullable|numeric|min:0',
            'extra_cost'            => 'nullable|numeric|min:0',
            'payment_type'          => 'required|in:cash,credit,partial',
            'paid_amount'           => 'nullable|numeric|min:0',
            'account_id'            => 'nullable|exists:accounts,id',
            'notes'                 => 'nullable|string|max:1000',
        ]);

        $newVendor = DistributorVendor::where('distributor_id', $distributor->id)
            ->findOrFail($request->distributor_vendor_id);

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $itemsData = [];

            foreach ($request->product_id as $index => $productId) {
                if (empty($productId)) {
                    continue;
                }
                $qty = (float) ($request->qty[$index] ?? 0);
                $tradeOffer = max(0, (float) ($request->trade_offer[$index] ?? 0));
                if ($qty <= 0 && $tradeOffer <= 0) {
                    continue;
                }

                $unitPrice = max(0, (float) ($request->unit_price[$index] ?? 0));
                $itemDiscPct = min(100, max(0, (float) ($request->item_discount_pct[$index] ?? 0)));
                $itemDisc = max(0, (float) ($request->item_discount[$index] ?? 0));
                if ($itemDisc <= 0 && $itemDiscPct > 0 && $unitPrice > 0) {
                    $itemDisc = round(($unitPrice * $itemDiscPct) / 100, 2);
                }
                $variantId = !empty($request->variant_id[$index]) ? (int) $request->variant_id[$index] : null;

                $effectiveUnitPrice = max(0, $unitPrice - $itemDisc);
                $lineSubtotal = round($effectiveUnitPrice * $qty, 2);
                $subtotal += $lineSubtotal;

                $itemsData[] = [
                    'product_id'           => (int) $productId,
                    'variant_id'           => $variantId,
                    'qty'                  => $qty,
                    'trade_offer'          => $tradeOffer,
                    'total_physical_qty'   => $qty + $tradeOffer,
                    'unit_price'           => $unitPrice,
                    'discount_percent'     => $itemDiscPct,
                    'discount'             => $itemDisc,
                    'effective_unit_price' => $effectiveUnitPrice,
                    'subtotal'             => $lineSubtotal,
                ];
            }

            if (empty($itemsData)) {
                throw new \Exception('Please add at least one product with quantity greater than zero.');
            }

            $billDiscount = round(max(0, (float) ($request->discount ?? 0)), 2);
            $extraCost = round(max(0, (float) ($request->extra_cost ?? 0)), 2);
            $grandTotal = round(max(0, $subtotal - $billDiscount + $extraCost), 2);

            $paymentType = $request->payment_type;
            if ($paymentType === 'cash') {
                $paidAmount = $grandTotal;
            } elseif ($paymentType === 'credit') {
                $paidAmount = 0.0;
            } else {
                $paidAmount = round(min($grandTotal, max(0, (float) ($request->paid_amount ?? 0))), 2);
            }
            $dueAmount = round(max(0, $grandTotal - $paidAmount), 2);

            $newAccount = null;
            if ($paidAmount > 0) {
                if (!$request->filled('account_id')) {
                    throw new \Exception('Please select a payment account for the paid amount.');
                }
                $newAccount = Account::where('distributor_id', $distributor->id)
                    ->where('id', $request->account_id)
                    ->firstOrFail();
            }

            // 1. Reverse old stock quantities (including free scheme / T.O.)
            foreach ($purchase->items as $oldItem) {
                $oldStock = DistributorStock::where('distributor_id', $distributor->id)
                    ->where('product_id', $oldItem->product_id)
                    ->where('variant_id', $oldItem->variant_id)
                    ->first();

                if ($oldStock) {
                    $oldTotalQty = (float) $oldItem->qty + (float) ($oldItem->trade_offer ?? 0);
                    $oldStock->qty = round((float) $oldStock->qty - $oldTotalQty, 2);
                    $oldStock->save();
                }
            }

            // 2. Apply new stock quantities & verify no stock went negative
            foreach ($itemsData as $item) {
                $distStock = DistributorStock::firstOrCreate(
                    [
                        'distributor_id' => $distributor->id,
                        'product_id'     => $item['product_id'],
                        'variant_id'     => $item['variant_id'],
                    ],
                    [
                        'qty'       => 0,
                        'avg_price' => $item['total_physical_qty'] > 0 ? round($item['subtotal'] / $item['total_physical_qty'], 2) : $item['effective_unit_price'],
                    ]
                );

                $oldQty = max(0.0, (float) $distStock->qty);
                $oldAvg = (float) $distStock->avg_price;
                $newQty = round((float) $distStock->qty + $item['total_physical_qty'], 2);

                if ($newQty < 0) {
                    $prodName = Product::find($item['product_id'])->item_name ?? ('Product #' . $item['product_id']);
                    throw new \Exception("Cannot reduce quantity for '{$prodName}' below already-sold stock.");
                }

                if ($newQty > 0 && ($oldQty + $item['total_physical_qty']) > 0) {
                    $distStock->avg_price = round((($oldQty * $oldAvg) + $item['subtotal']) / ($oldQty + $item['total_physical_qty']), 2);
                }
                $distStock->qty = $newQty;
                $distStock->save();
            }

            // Check any old items that were removed didn't leave negative stock
            foreach ($purchase->items as $oldItem) {
                $chkStock = DistributorStock::where('distributor_id', $distributor->id)
                    ->where('product_id', $oldItem->product_id)
                    ->where('variant_id', $oldItem->variant_id)
                    ->first();
                if ($chkStock && (float) $chkStock->qty < 0) {
                    $prodName = Product::find($oldItem->product_id)->item_name ?? ('Product #' . $oldItem->product_id);
                    throw new \Exception("Cannot remove '{$prodName}' because its stock has already been sold.");
                }
            }

            // 3. Reverse old vendor balance & old account payment
            $oldVendor = $purchase->vendor;
            if ($oldVendor) {
                $oldRevBal = round((float) $oldVendor->current_balance - (float) $purchase->grand_total, 2);
                DistributorVendorLedger::create([
                    'distributor_id'        => $distributor->id,
                    'distributor_vendor_id' => $oldVendor->id,
                    'date'                  => now()->toDateString(),
                    'type'                  => 'purchase_edit',
                    'reference_no'          => $purchase->invoice_no,
                    'description'           => "Edit reversal for purchase #{$purchase->invoice_no}",
                    'debit'                 => (float) $purchase->grand_total,
                    'credit'                => 0,
                    'balance'               => $oldRevBal,
                    'created_by'            => Auth::id(),
                ]);

                if ((float) $purchase->paid_amount > 0 && $purchase->account_id) {
                    $oldAccount = Account::where('distributor_id', $distributor->id)
                        ->where('id', $purchase->account_id)
                        ->first();

                    $oldRevBal = round($oldRevBal + (float) $purchase->paid_amount, 2);
                    DistributorVendorLedger::create([
                        'distributor_id'        => $distributor->id,
                        'distributor_vendor_id' => $oldVendor->id,
                        'date'                  => now()->toDateString(),
                        'type'                  => 'purchase_edit',
                        'reference_no'          => $purchase->invoice_no,
                        'account_id'            => $oldAccount?->id,
                        'description'           => "Payment reversal on edit of purchase #{$purchase->invoice_no}",
                        'debit'                 => 0,
                        'credit'                => (float) $purchase->paid_amount,
                        'balance'               => $oldRevBal,
                        'created_by'            => Auth::id(),
                    ]);

                    if ($oldAccount) {
                        $oldAccount->adjustBalance((float) $purchase->paid_amount, [
                            'reference_type' => 'Distributor Vendor Purchase Edit Reversal',
                            'reference_no'   => $purchase->invoice_no,
                            'reference_id'   => $purchase->id,
                            'description'    => "Edit refund for purchase #{$purchase->invoice_no}",
                        ]);
                    }
                }

                $oldVendor->update(['current_balance' => $oldRevBal]);
            }

            // Refresh $newVendor in case $oldVendor->id === $newVendor->id
            $newVendor->refresh();

            // 4. Update purchase & items
            $purchase->update([
                'distributor_vendor_id' => $newVendor->id,
                'purchase_date'         => $request->purchase_date,
                'subtotal'              => round($subtotal, 2),
                'discount'              => $billDiscount,
                'extra_cost'            => $extraCost,
                'grand_total'           => $grandTotal,
                'paid_amount'           => $paidAmount,
                'due_amount'            => $dueAmount,
                'payment_type'          => $paymentType,
                'account_id'            => $newAccount?->id,
                'notes'                 => $request->notes,
            ]);

            $purchase->items()->delete();
            foreach ($itemsData as $item) {
                DistributorPurchaseItem::create([
                    'distributor_purchase_id' => $purchase->id,
                    'product_id'              => $item['product_id'],
                    'variant_id'              => $item['variant_id'],
                    'qty'                     => $item['qty'],
                    'trade_offer'             => $item['trade_offer'],
                    'unit_price'              => $item['unit_price'],
                    'discount_percent'        => $item['discount_percent'],
                    'discount'                => $item['discount'],
                    'subtotal'                => $item['subtotal'],
                ]);
            }

            // 5. Post updated purchase & payment to vendor ledger
            $runningBalance = round((float) $newVendor->current_balance + $grandTotal, 2);
            DistributorVendorLedger::create([
                'distributor_id'        => $distributor->id,
                'distributor_vendor_id' => $newVendor->id,
                'date'                  => $request->purchase_date,
                'type'                  => 'purchase',
                'reference_no'          => $purchase->invoice_no,
                'description'           => "Updated vendor purchase #{$purchase->invoice_no} (" . count($itemsData) . " items)",
                'debit'                 => 0,
                'credit'                => $grandTotal,
                'balance'               => $runningBalance,
                'created_by'            => Auth::id(),
            ]);

            if ($paidAmount > 0 && $newAccount) {
                $newAccount->refresh();
                $runningBalance = round($runningBalance - $paidAmount, 2);
                DistributorVendorLedger::create([
                    'distributor_id'        => $distributor->id,
                    'distributor_vendor_id' => $newVendor->id,
                    'date'                  => $request->purchase_date,
                    'type'                  => 'payment',
                    'reference_no'          => $purchase->invoice_no,
                    'account_id'            => $newAccount->id,
                    'description'           => "Updated payment for purchase #{$purchase->invoice_no} via {$newAccount->title}",
                    'debit'                 => $paidAmount,
                    'credit'                => 0,
                    'balance'               => $runningBalance,
                    'created_by'            => Auth::id(),
                ]);

                $newAccount->adjustBalance(-$paidAmount, [
                    'reference_type' => 'Distributor Vendor Purchase',
                    'reference_no'   => $purchase->invoice_no,
                    'reference_id'   => $purchase->id,
                    'description'    => "Updated purchase #{$purchase->invoice_no} from {$newVendor->name}",
                ]);
            }

            $newVendor->update(['current_balance' => $runningBalance]);

            DB::commit();
            return redirect()->route('distributor.purchases.show', $purchase->id)
                ->with('success', "Vendor Purchase #{$purchase->invoice_no} updated successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error updating vendor purchase: ' . $e->getMessage());
        }
    }

    /**
     * Delete a vendor purchase and reverse its stock, vendor ledger, and account payment.
     */
    public function destroyPurchase($id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $purchase = DistributorPurchase::with(['items.product', 'vendor'])
            ->where('distributor_id', $distributor->id)
            ->findOrFail($id);

        DB::beginTransaction();
        try {
            // 1. Verify and reverse stock (including free scheme / T.O.)
            foreach ($purchase->items as $item) {
                $distStock = DistributorStock::where('distributor_id', $distributor->id)
                    ->where('product_id', $item->product_id)
                    ->where('variant_id', $item->variant_id)
                    ->first();

                $avail = $distStock ? (float) $distStock->qty : 0.0;
                $requiredQty = (float) $item->qty + (float) ($item->trade_offer ?? 0);
                if ($avail < $requiredQty) {
                    $prodName = $item->product->item_name ?? ('Product #' . $item->product_id);
                    throw new \Exception("Cannot delete purchase #{$purchase->invoice_no}: stock for '{$prodName}' has already been used (Available: {$avail}, Required: {$requiredQty}).");
                }

                $distStock->qty = round($avail - $requiredQty, 2);
                $distStock->save();
            }

            // 2. Reverse vendor ledger & balance
            $vendor = $purchase->vendor;
            if ($vendor) {
                $runningBalance = round((float) $vendor->current_balance - (float) $purchase->grand_total, 2);
                DistributorVendorLedger::create([
                    'distributor_id'        => $distributor->id,
                    'distributor_vendor_id' => $vendor->id,
                    'date'                  => now()->toDateString(),
                    'type'                  => 'purchase_delete',
                    'reference_no'          => $purchase->invoice_no,
                    'description'           => "Reversal of deleted purchase #{$purchase->invoice_no}",
                    'debit'                 => (float) $purchase->grand_total,
                    'credit'                => 0,
                    'balance'               => $runningBalance,
                    'created_by'            => Auth::id(),
                ]);

                if ((float) $purchase->paid_amount > 0 && $purchase->account_id) {
                    $account = Account::where('distributor_id', $distributor->id)
                        ->where('id', $purchase->account_id)
                        ->first();

                    $runningBalance = round($runningBalance + (float) $purchase->paid_amount, 2);
                    DistributorVendorLedger::create([
                        'distributor_id'        => $distributor->id,
                        'distributor_vendor_id' => $vendor->id,
                        'date'                  => now()->toDateString(),
                        'type'                  => 'purchase_delete',
                        'reference_no'          => $purchase->invoice_no,
                        'account_id'            => $account?->id,
                        'description'           => "Payment refund on deleted purchase #{$purchase->invoice_no}",
                        'debit'                 => 0,
                        'credit'                => (float) $purchase->paid_amount,
                        'balance'               => $runningBalance,
                        'created_by'            => Auth::id(),
                    ]);

                    if ($account) {
                        $account->adjustBalance((float) $purchase->paid_amount, [
                            'reference_type' => 'Distributor Vendor Purchase Reversal',
                            'reference_no'   => $purchase->invoice_no,
                            'reference_id'   => $purchase->id,
                            'description'    => "Refund from deleted purchase #{$purchase->invoice_no}",
                        ]);
                    }
                }

                $vendor->update(['current_balance' => $runningBalance]);
            }

            $invoiceNo = $purchase->invoice_no;
            $purchase->items()->delete();
            $purchase->delete();

            DB::commit();
            return redirect()->route('distributor.purchases.index')
                ->with('success', "Purchase #{$invoiceNo} deleted and stock/ledger reversed.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    // =========================================================================
    // DISTRIBUTOR EMPLOYEES (Managed by Distributor)
    // =========================================================================

    /**
     * List distributor employees with search and status filters.
     */
    public function employeesList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $query = DistributorEmployee::where('distributor_id', $distributor->id);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('employee_code', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('designation', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status') && in_array($request->status, ['active', 'inactive'])) {
            $query->where('status', $request->status);
        }

        $employees = $query->latest('id')->paginate(20)->withQueryString();
        $totalEmployees = DistributorEmployee::where('distributor_id', $distributor->id)->count();
        $activeEmployees = DistributorEmployee::where('distributor_id', $distributor->id)->where('status', 'active')->count();
        $totalMonthlySalary = (float) DistributorEmployee::where('distributor_id', $distributor->id)->where('status', 'active')->sum('salary');
        $accounts = Account::where('distributor_id', $distributor->id)->whereIn('status', [1, '1', 'active'])->orderBy('title')->get();

        return view('distributor_panel.employees.index', compact(
            'distributor',
            'employees',
            'totalEmployees',
            'activeEmployees',
            'totalMonthlySalary',
            'accounts'
        ));
    }

    /**
     * Store a new distributor employee.
     */
    public function storeEmployee(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $validated = $request->validate([
            'name'         => 'required|string|max:191',
            'phone'        => 'nullable|string|max:50',
            'cnic'         => 'nullable|string|max:50',
            'designation'  => 'nullable|string|max:100',
            'salary'       => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
            'address'      => 'nullable|string|max:1000',
        ]);

        $employee = DistributorEmployee::create([
            'distributor_id' => $distributor->id,
            'employee_code'  => DistributorEmployee::generateCode(),
            'name'           => $validated['name'],
            'phone'          => $validated['phone'] ?? null,
            'cnic'           => $validated['cnic'] ?? null,
            'designation'    => $validated['designation'] ?? null,
            'salary'         => round((float) ($validated['salary'] ?? 0), 2),
            'joining_date'   => $validated['joining_date'] ?? now()->toDateString(),
            'address'        => $validated['address'] ?? null,
            'status'         => 'active',
            'created_by'     => Auth::id(),
        ]);

        return back()->with('success', "Employee '{$employee->name}' ({$employee->employee_code}) added successfully.");
    }

    /**
     * Update an existing distributor employee.
     */
    public function updateEmployee(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $employee = DistributorEmployee::where('distributor_id', $distributor->id)->findOrFail($id);

        $validated = $request->validate([
            'name'         => 'required|string|max:191',
            'phone'        => 'nullable|string|max:50',
            'cnic'         => 'nullable|string|max:50',
            'designation'  => 'nullable|string|max:100',
            'salary'       => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
            'address'      => 'nullable|string|max:1000',
            'status'       => 'nullable|in:active,inactive',
        ]);

        $employee->update([
            'name'         => $validated['name'],
            'phone'        => $validated['phone'] ?? null,
            'cnic'         => $validated['cnic'] ?? null,
            'designation'  => $validated['designation'] ?? null,
            'salary'       => isset($validated['salary']) ? round((float) $validated['salary'], 2) : $employee->salary,
            'joining_date' => $validated['joining_date'] ?? $employee->joining_date,
            'address'      => $validated['address'] ?? null,
            'status'       => $validated['status'] ?? $employee->status,
        ]);

        return back()->with('success', "Employee '{$employee->name}' updated successfully.");
    }

    /**
     * Delete a distributor employee.
     */
    public function destroyEmployee($id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $employee = DistributorEmployee::where('distributor_id', $distributor->id)->findOrFail($id);
        $name = $employee->name;
        $employee->delete();

        return back()->with('success', "Employee '{$name}' removed successfully.");
    }

    /**
     * View salary payment history for a distributor employee.
     */
    public function employeeSalaries($id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $employee = DistributorEmployee::where('distributor_id', $distributor->id)->findOrFail($id);
        $salaries = DistributorEmployeeSalary::with('account')
            ->where('distributor_id', $distributor->id)
            ->where('distributor_employee_id', $employee->id)
            ->latest('payment_date')
            ->latest('id')
            ->paginate(20);

        $totalPaid = (float) DistributorEmployeeSalary::where('distributor_id', $distributor->id)
            ->where('distributor_employee_id', $employee->id)
            ->sum('amount');

        $accounts = Account::where('distributor_id', $distributor->id)->whereIn('status', [1, '1', 'active'])->orderBy('title')->get();

        return view('distributor_panel.employees.salaries', compact('distributor', 'employee', 'salaries', 'totalPaid', 'accounts'));
    }

    /**
     * Pay salary to a distributor employee and deduct from selected Distributor Account.
     */
    public function storeEmployeeSalary(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $employee = DistributorEmployee::where('distributor_id', $distributor->id)->findOrFail($id);

        $validated = $request->validate([
            'salary_month'   => 'required|string|max:20',
            'payment_date'   => 'required|date',
            'amount'         => 'required|numeric|min:0.01',
            'account_id'     => 'required|exists:accounts,id',
            'payment_method' => 'nullable|string|max:50',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $account = Account::where('distributor_id', $distributor->id)
            ->where('id', $validated['account_id'])
            ->firstOrFail();

        $amount = round((float) $validated['amount'], 2);

        DB::beginTransaction();
        try {
            $voucherNo = DistributorEmployeeSalary::generateVoucherNo();

            DistributorEmployeeSalary::create([
                'voucher_no'              => $voucherNo,
                'distributor_id'          => $distributor->id,
                'distributor_employee_id' => $employee->id,
                'account_id'              => $account->id,
                'salary_month'            => $validated['salary_month'],
                'payment_date'            => $validated['payment_date'],
                'amount'                  => $amount,
                'payment_method'          => $validated['payment_method'] ?: 'cash',
                'notes'                   => $validated['notes'] ?? null,
                'created_by'              => Auth::id(),
            ]);

            $account->adjustBalance(-$amount, [
                'reference_type' => 'Distributor Employee Salary',
                'reference_no'   => $voucherNo,
                'reference_id'   => $employee->id,
                'description'    => "Salary paid to {$employee->name} ({$validated['salary_month']}) - {$voucherNo}",
            ]);

            DB::commit();
            return back()->with('success', "Salary of Rs. " . number_format($amount, 2) . " paid to '{$employee->name}' ({$voucherNo}).");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error paying salary: ' . $e->getMessage());
        }
    }

    /**
     * Reverse/delete a salary payment and refund the Distributor Account.
     */
    public function destroyEmployeeSalary($salaryId)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $salary = DistributorEmployeeSalary::with('employee')
            ->where('distributor_id', $distributor->id)
            ->findOrFail($salaryId);

        DB::beginTransaction();
        try {
            $account = Account::where('distributor_id', $distributor->id)
                ->where('id', $salary->account_id)
                ->first();

            if ($account) {
                $account->adjustBalance((float) $salary->amount, [
                    'reference_type' => 'Distributor Employee Salary Reversal',
                    'reference_no'   => $salary->voucher_no,
                    'reference_id'   => $salary->distributor_employee_id,
                    'description'    => "Reversed salary voucher {$salary->voucher_no} for " . ($salary->employee->name ?? 'Employee'),
                ]);
            }

            $voucherNo = $salary->voucher_no;
            $salary->delete();

            DB::commit();
            return back()->with('success', "Salary voucher #{$voucherNo} reversed and amount refunded to account.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error reversing salary: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // DISTRIBUTOR PRODUCTS (Separate from Shop / Head Office Products)
    // =========================================================================

    /**
     * List products belonging to this distributor.
     */
    public function productsList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $assignedIds = $distributor->assignedProducts()->pluck('products.id')->toArray();

        $query = Product::with(['unit', 'category_relation', 'brand', 'variants', 'defaultVariant'])
            ->where(function ($q) use ($distributor, $assignedIds) {
                $q->where('distributor_id', $distributor->id);
                if (!empty($assignedIds)) {
                    $q->orWhereIn('id', $assignedIds);
                }
            });

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('item_name', 'like', "%{$s}%")
                  ->orWhere('item_code', 'like', "%{$s}%");
            });
        }

        $products = $query->latest('id')->paginate(20)->withQueryString();
        $units = Unit::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('distributor_panel.products.index', compact(
            'distributor',
            'products',
            'units',
            'categories',
            'brands'
        ));
    }

    /**
     * Store a new distribution-only product (isolated from Shop products).
     */
    public function storeProduct(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $validated = $request->validate([
            'item_name'       => 'required|string|max:191',
            'item_code'       => 'nullable|string|max:100',
            'unit_id'         => 'nullable|exists:units,id',
            'category_id'     => 'nullable|exists:categories,id',
            'brand_id'        => 'nullable|exists:brands,id',
            'variant_name'    => 'nullable|string|max:100',
            'cost_price'      => 'nullable|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'price'           => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $code = !empty($validated['item_code']) ? $validated['item_code'] : ('D' . $distributor->id . '-PRD-' . rand(1000, 9999));

            $product = Product::create([
                'distributor_id'  => $distributor->id,
                'creater_id'      => Auth::id(),
                'item_name'       => $validated['item_name'],
                'item_code'       => $code,
                'unit_id'         => $validated['unit_id'] ?? null,
                'category_id'     => $validated['category_id'] ?? null,
                'brand_id'        => $validated['brand_id'] ?? null,
                'wholesale_price' => round((float) ($validated['wholesale_price'] ?? 0), 2),
                'price'           => round((float) ($validated['price'] ?? 0), 2),
            ]);

            if ($request->filled('variant_name') || (float) ($validated['cost_price'] ?? 0) > 0) {
                ProductVariant::create([
                    'product_id'      => $product->id,
                    'variant_name'    => $validated['variant_name'] ?: 'Standard',
                    'cost_price'      => round((float) ($validated['cost_price'] ?? 0), 2),
                    'wholesale_price' => round((float) ($validated['wholesale_price'] ?? 0), 2),
                    'price'           => round((float) ($validated['price'] ?? 0), 2),
                    'is_active'       => true,
                    'is_default'      => true,
                ]);
            }

            DB::commit();
            return back()->with('success', "Distribution product '{$product->item_name}' created successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error creating product: ' . $e->getMessage());
        }
    }

    /**
     * Update a distribution product owned by this distributor.
     */
    public function updateProduct(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $product = Product::where('distributor_id', $distributor->id)->findOrFail($id);

        $validated = $request->validate([
            'item_name'       => 'required|string|max:191',
            'item_code'       => 'nullable|string|max:100',
            'unit_id'         => 'nullable|exists:units,id',
            'category_id'     => 'nullable|exists:categories,id',
            'brand_id'        => 'nullable|exists:brands,id',
            'wholesale_price' => 'nullable|numeric|min:0',
            'price'           => 'nullable|numeric|min:0',
        ]);

        $product->update([
            'item_name'       => $validated['item_name'],
            'item_code'       => !empty($validated['item_code']) ? $validated['item_code'] : $product->item_code,
            'unit_id'         => $validated['unit_id'] ?? null,
            'category_id'     => $validated['category_id'] ?? null,
            'brand_id'        => $validated['brand_id'] ?? null,
            'wholesale_price' => round((float) ($validated['wholesale_price'] ?? 0), 2),
            'price'           => round((float) ($validated['price'] ?? 0), 2),
        ]);

        return back()->with('success', "Product '{$product->item_name}' updated successfully.");
    }

    /**
     * Delete a distribution product owned by this distributor.
     */
    public function destroyProduct($id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $product = Product::where('distributor_id', $distributor->id)->findOrFail($id);

        $hasStock = DistributorStock::where('distributor_id', $distributor->id)->where('product_id', $product->id)->where('qty', '>', 0)->exists();
        $hasPurchases = DistributorPurchaseItem::where('product_id', $product->id)->exists();
        $hasSales = DistributorSaleItem::where('product_id', $product->id)->exists();

        if ($hasStock || $hasPurchases || $hasSales) {
            return back()->with('error', "Cannot delete '{$product->item_name}' because it has stock, purchases, or sales history.");
        }

        $name = $product->item_name;
        $product->variants()->delete();
        $product->delete();

        return back()->with('success', "Product '{$name}' deleted successfully.");
    }

    // ==========================================
    // DISTRIBUTOR EXPENSES MANAGEMENT
    // ==========================================
    public function expensesList(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $accounts = Account::where('distributor_id', $distributor->id)
            ->orderBy('title')
            ->get();

        $query = DistributorExpense::with(['account', 'creator'])
            ->where('distributor_id', $distributor->id);

        if ($request->filled('start_date')) {
            $query->whereDate('expense_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('expense_date', '<=', $request->end_date);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('voucher_no', 'like', "%{$s}%")
                  ->orWhere('reference_no', 'like', "%{$s}%")
                  ->orWhere('notes', 'like', "%{$s}%");
            });
        }

        $filteredTotal = (float) (clone $query)->sum('amount');
        $expenses = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(20)->withQueryString();

        $todayTotal = (float) DistributorExpense::where('distributor_id', $distributor->id)
            ->whereDate('expense_date', now()->format('Y-m-d'))
            ->sum('amount');
        $monthTotal = (float) DistributorExpense::where('distributor_id', $distributor->id)
            ->whereBetween('expense_date', [now()->startOfMonth()->format('Y-m-d'), now()->endOfMonth()->format('Y-m-d')])
            ->sum('amount');
        $allTimeCount = DistributorExpense::where('distributor_id', $distributor->id)->count();

        $existingCats = DistributorExpense::where('distributor_id', $distributor->id)
            ->distinct()
            ->pluck('category')
            ->filter()
            ->all();
        $categories = array_values(array_unique(array_merge(DistributorExpense::DEFAULT_CATEGORIES, $existingCats)));
        sort($categories);

        return view('distributor_panel.expenses.index', compact(
            'distributor',
            'expenses',
            'accounts',
            'categories',
            'filteredTotal',
            'todayTotal',
            'monthTotal',
            'allTimeCount'
        ));
    }

    public function storeExpense(Request $request)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $validated = $request->validate([
            'category'       => 'required|string|max:100',
            'title'          => 'required|string|max:200',
            'expense_date'   => 'required|date',
            'amount'         => 'required|numeric|min:0.01',
            'account_id'     => 'nullable|exists:accounts,id',
            'payment_method' => 'nullable|string|max:50',
            'reference_no'   => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $account = null;
        if (!empty($validated['account_id'])) {
            $account = Account::where('distributor_id', $distributor->id)
                ->where('id', $validated['account_id'])
                ->firstOrFail();
        }

        $amount = round((float) $validated['amount'], 2);

        DB::beginTransaction();
        try {
            $voucherNo = DistributorExpense::generateVoucherNo();

            $expense = DistributorExpense::create([
                'voucher_no'     => $voucherNo,
                'distributor_id' => $distributor->id,
                'account_id'     => $account ? $account->id : null,
                'category'       => trim($validated['category']),
                'title'          => trim($validated['title']),
                'expense_date'   => $validated['expense_date'],
                'amount'         => $amount,
                'payment_method' => $validated['payment_method'] ?: 'cash',
                'reference_no'   => $validated['reference_no'] ?? null,
                'notes'          => $validated['notes'] ?? null,
                'created_by'     => Auth::id(),
            ]);

            if ($account) {
                $account->adjustBalance(-$amount, [
                    'reference_type' => 'Distributor Expense',
                    'reference_no'   => $voucherNo,
                    'reference_id'   => $expense->id,
                    'description'    => "Expense ({$expense->category}): {$expense->title} - {$voucherNo}",
                ]);
            }

            DB::commit();
            return back()->with('success', "Expense '{$expense->title}' (Rs. " . number_format($amount, 2) . ") recorded ({$voucherNo}).");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error saving expense: ' . $e->getMessage());
        }
    }

    public function updateExpense(Request $request, $id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $expense = DistributorExpense::where('distributor_id', $distributor->id)->findOrFail($id);

        $validated = $request->validate([
            'category'       => 'required|string|max:100',
            'title'          => 'required|string|max:200',
            'expense_date'   => 'required|date',
            'amount'         => 'required|numeric|min:0.01',
            'account_id'     => 'nullable|exists:accounts,id',
            'payment_method' => 'nullable|string|max:50',
            'reference_no'   => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $newAccount = null;
        if (!empty($validated['account_id'])) {
            $newAccount = Account::where('distributor_id', $distributor->id)
                ->where('id', $validated['account_id'])
                ->firstOrFail();
        }

        $oldAmount = (float) $expense->amount;
        $oldAccountId = $expense->account_id;
        $newAmount = round((float) $validated['amount'], 2);

        DB::beginTransaction();
        try {
            if ($oldAccountId) {
                $oldAccount = Account::where('distributor_id', $distributor->id)->find($oldAccountId);
                if ($oldAccount) {
                    $oldAccount->adjustBalance($oldAmount, [
                        'reference_type' => 'Distributor Expense Adjustment',
                        'reference_no'   => $expense->voucher_no,
                        'reference_id'   => $expense->id,
                        'description'    => "Reversed old amount for edited expense {$expense->voucher_no}",
                    ]);
                }
            }

            $expense->update([
                'account_id'     => $newAccount ? $newAccount->id : null,
                'category'       => trim($validated['category']),
                'title'          => trim($validated['title']),
                'expense_date'   => $validated['expense_date'],
                'amount'         => $newAmount,
                'payment_method' => $validated['payment_method'] ?: 'cash',
                'reference_no'   => $validated['reference_no'] ?? null,
                'notes'          => $validated['notes'] ?? null,
            ]);

            if ($newAccount) {
                $newAccount->adjustBalance(-$newAmount, [
                    'reference_type' => 'Distributor Expense',
                    'reference_no'   => $expense->voucher_no,
                    'reference_id'   => $expense->id,
                    'description'    => "Updated expense ({$expense->category}): {$expense->title} - {$expense->voucher_no}",
                ]);
            }

            DB::commit();
            return back()->with('success', "Expense voucher {$expense->voucher_no} updated successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error updating expense: ' . $e->getMessage());
        }
    }

    public function destroyExpense($id)
    {
        $this->enforceBookerRestriction();
        $distributor = $this->getDistributor();

        $expense = DistributorExpense::where('distributor_id', $distributor->id)->findOrFail($id);

        DB::beginTransaction();
        try {
            if ($expense->account_id) {
                $account = Account::where('distributor_id', $distributor->id)->find($expense->account_id);
                if ($account) {
                    $account->adjustBalance((float) $expense->amount, [
                        'reference_type' => 'Distributor Expense Reversal',
                        'reference_no'   => $expense->voucher_no,
                        'reference_id'   => $expense->id,
                        'description'    => "Deleted expense voucher {$expense->voucher_no}: {$expense->title}",
                    ]);
                }
            }

            $voucherNo = $expense->voucher_no;
            $expense->delete();

            DB::commit();
            return back()->with('success', "Expense voucher {$voucherNo} deleted and amount refunded to account.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error deleting expense: ' . $e->getMessage());
        }
    }
}