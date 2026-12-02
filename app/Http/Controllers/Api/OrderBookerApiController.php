<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BookerLocation;
use App\Models\Distributor;
use App\Models\DistributorCustomer;
use App\Models\DistributorShopBooking;
use App\Models\DistributorShopBookingItem;
use App\Models\DistributorStock;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OrderBookerApiController extends Controller
{
    /**
     * Authenticate an Order Booker and issue a Sanctum Bearer token.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'       => 'required|email',
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if ($user->usertype !== 'order_booker') {
            return response()->json([
                'success' => false,
                'message' => 'This app is only for active Order Bookers.',
            ], 403);
        }

        $distributor = $user->distributor_id ? Distributor::find($user->distributor_id) : null;
        if (!$distributor) {
            return response()->json([
                'success' => false,
                'message' => 'Order Booker is not linked to an active distributor.',
            ], 403);
        }

        $tokenName = $request->input('device_name', 'order_booker_flutter');
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'success' => true,
            'token'   => $token,
            'user'    => $this->formatUserPayload($user, $distributor),
        ]);
    }

    /**
     * Revoke the current access token and mark tracking inactive.
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->is_tracking_active = false;
            $user->save();
            $request->user()->currentAccessToken()?->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Return authenticated Order Booker profile and assigned areas.
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $distributor = $user->distributor_id ? Distributor::find($user->distributor_id) : null;

        return response()->json([
            'success' => true,
            'user'    => $this->formatUserPayload($user, $distributor),
        ]);
    }

    /**
     * Download all master data needed for online & offline operation:
     * - Registered shops in the booker's assigned area(s) with GPS coordinates
     * - Product catalog with variants & distributor stock
     */
    public function syncData(Request $request)
    {
        $user = $request->user();
        $distributorId = $user->distributor_id;
        $assignedAreas = $this->normalizeAreas($user->assigned_areas);

        $shopQuery = DistributorCustomer::with('tier')
            ->where('distributor_id', $distributorId)
            ->where('status', 'active');

        if (!empty($assignedAreas)) {
            $shopQuery->where(function ($q) use ($assignedAreas, $user) {
                $q->whereIn('area', $assignedAreas)
                  ->orWhere('booker_user_id', $user->id);
            });
        } else {
            // Fallback: if no area assigned yet, show shops directly assigned to this booker (if any)
            $hasDirectShops = DistributorCustomer::where('distributor_id', $distributorId)
                ->where('status', 'active')
                ->where('booker_user_id', $user->id)
                ->exists();
            if ($hasDirectShops) {
                $shopQuery->where('booker_user_id', $user->id);
            }
        }

        $shops = $shopQuery->orderBy('shop_name')->get()->map(function ($c) {
            return [
                'id'                   => $c->id,
                'shop_name'            => $c->shop_name,
                'owner_name'           => $c->owner_name,
                'phone'                => $c->phone,
                'area'                 => $c->area,
                'address'              => $c->address,
                'latitude'             => $c->latitude !== null ? (float) $c->latitude : null,
                'longitude'            => $c->longitude !== null ? (float) $c->longitude : null,
                'current_balance'      => (float) $c->current_balance,
                'effective_discount'   => (float) $c->effective_discount,
                'trade_offer_buy_qty'  => (float) ($c->trade_offer_buy_qty ?? 0),
                'trade_offer_free_qty' => (float) ($c->trade_offer_free_qty ?? 0),
            ];
        })->values();

        $stockMap = DistributorStock::where('distributor_id', $distributorId)
            ->get()
            ->keyBy(fn ($st) => $st->product_id . '_' . ($st->variant_id ?? 0));

        $products = Product::with(['unit', 'variants', 'category_relation'])
            ->orderBy('item_name')
            ->get()
            ->map(function ($p) use ($stockMap) {
                $baseStock = $stockMap->get($p->id . '_0');
                $variants = $p->variants->map(function ($v) use ($p, $stockMap) {
                    $vStock = $stockMap->get($p->id . '_' . $v->id);
                    return [
                        'id'              => $v->id,
                        'name'            => $v->size_label ?: $v->variant_name,
                        'price'           => (float) ($v->wholesale_price > 0 ? $v->wholesale_price : $v->price),
                        'retail_price'    => (float) $v->price,
                        'available_stock' => (float) ($vStock?->qty ?? 0),
                    ];
                })->values();

                return [
                    'id'              => $p->id,
                    'item_name'       => $p->item_name,
                    'item_code'       => $p->item_code,
                    'category_name'   => $p->category_relation?->name ?? 'General',
                    'unit_name'       => $p->unit?->name ?? ($p->unit_type ?? 'PCS'),
                    'price'           => (float) ($p->wholesale_price ?? $p->price ?? 0),
                    'available_stock' => (float) ($baseStock?->qty ?? 0),
                    'variants'        => $variants,
                ];
            })->values();

        return response()->json([
            'success'        => true,
            'server_time'    => now()->toIso8601String(),
            'assigned_areas' => $assignedAreas,
            'shops'          => $shops,
            'products'       => $products,
        ]);
    }

    /**
     * Today's KPIs for the Order Booker home screen.
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $today = now()->toDateString();

        $baseQuery = DistributorShopBooking::where('distributor_id', $user->distributor_id)
            ->where('booker_user_id', $user->id);

        return response()->json([
            'success' => true,
            'stats'   => [
                'today_count'    => (clone $baseQuery)->whereDate('booking_date', $today)->count(),
                'today_amount'   => (float) (clone $baseQuery)->whereDate('booking_date', $today)->sum('grand_total'),
                'pending_count'  => (clone $baseQuery)->where('status', 'booked')->count(),
                'delivered_count'=> (clone $baseQuery)->where('status', 'delivered')->count(),
            ],
        ]);
    }

    /**
     * List bookings created by this Order Booker.
     */
    public function bookings(Request $request)
    {
        $user = $request->user();

        $query = DistributorShopBooking::with(['customer', 'items.product', 'items.variant'])
            ->where('distributor_id', $user->distributor_id)
            ->where('booker_user_id', $user->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date')) {
            $query->whereDate('booking_date', $request->date);
        }

        $bookings = $query->latest('id')->limit(100)->get()->map(function ($b) {
            return [
                'id'            => $b->id,
                'booking_no'    => $b->booking_no,
                'client_uuid'   => $b->client_uuid,
                'booking_date'  => optional($b->booking_date)->format('Y-m-d'),
                'shop_id'       => $b->distributor_customer_id,
                'shop_name'     => $b->customer?->shop_name ?? 'Unknown Shop',
                'shop_area'     => $b->customer?->area,
                'payment_type'  => $b->payment_type ?? 'cash',
                'total_items'   => (int) $b->total_items,
                'total_qty'     => (float) $b->total_qty,
                'subtotal'      => (float) $b->subtotal,
                'discount'      => (float) $b->discount,
                'grand_total'   => (float) $b->grand_total,
                'status'        => $b->status,
                'notes'         => $b->notes,
                'items'         => $b->items->map(fn ($it) => [
                    'product_id'   => $it->product_id,
                    'product_name' => $it->product?->item_name ?? 'Product',
                    'variant_id'   => $it->variant_id,
                    'variant_name' => $it->variant ? ($it->variant->size_label ?: $it->variant->variant_name) : null,
                    'qty'          => (float) $it->qty,
                    'trade_offer'  => (float) ($it->trade_offer ?? 0),
                    'unit_price'   => (float) $it->unit_price,
                    'subtotal'     => (float) $it->subtotal,
                ])->values(),
            ];
        })->values();

        return response()->json([
            'success'  => true,
            'bookings' => $bookings,
        ]);
    }

    /**
     * Store a single order booking (idempotent via client_uuid for offline reliability).
     */
    public function storeBooking(Request $request)
    {
        $request->validate([
            'distributor_customer_id' => 'required|integer|exists:distributor_customers,id',
            'payment_type'            => 'nullable|in:cash,credit',
            'booking_date'            => 'nullable|date',
            'client_uuid'             => 'nullable|string|max:64',
            'booking_lat'             => 'nullable|numeric|between:-90,90',
            'booking_lng'             => 'nullable|numeric|between:-180,180',
            'notes'                   => 'nullable|string|max:1000',
            'items'                   => 'required|array|min:1',
            'items.*.product_id'      => 'required|integer|exists:products,id',
            'items.*.variant_id'      => 'nullable|integer',
            'items.*.qty'             => 'required|numeric|min:0',
            'items.*.trade_offer'     => 'nullable|numeric|min:0',
            'items.*.unit_price'      => 'required|numeric|min:0',
        ]);

        try {
            $booking = $this->createBookingRecord($request->user(), $request->all());

            return response()->json([
                'success'     => true,
                'message'     => "Booking {$booking->booking_no} saved successfully.",
                'booking_id'  => $booking->id,
                'booking_no'  => $booking->booking_no,
                'client_uuid' => $booking->client_uuid,
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Batch sync offline-queued bookings from the Flutter app.
     */
    public function syncBookings(Request $request)
    {
        $request->validate([
            'bookings'   => 'required|array|min:1',
            'bookings.*' => 'required|array',
        ]);

        $user = $request->user();
        $results = [];

        foreach ($request->bookings as $payload) {
            $uuid = $payload['client_uuid'] ?? null;
            try {
                $booking = $this->createBookingRecord($user, $payload);
                $results[] = [
                    'client_uuid' => $uuid,
                    'success'     => true,
                    'booking_id'  => $booking->id,
                    'booking_no'  => $booking->booking_no,
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'client_uuid' => $uuid,
                    'success'     => false,
                    'message'     => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    /**
     * Receive live or offline-queued GPS location points from the Order Booker app.
     */
    public function updateLocation(Request $request)
    {
        $user = $request->user();

        // Support either a batch array `locations` or a single point payload
        $points = $request->has('locations')
            ? $request->input('locations', [])
            : [$request->only(['latitude', 'longitude', 'accuracy', 'speed', 'battery_level', 'is_offline_sync', 'recorded_at'])];

        $validator = validator(['points' => $points], [
            'points'                 => 'required|array|min:1|max:200',
            'points.*.latitude'      => 'required|numeric|between:-90,90',
            'points.*.longitude'     => 'required|numeric|between:-180,180',
            'points.*.accuracy'      => 'nullable|numeric|min:0',
            'points.*.speed'         => 'nullable|numeric|min:0',
            'points.*.battery_level' => 'nullable|integer|min:0|max:100',
            'points.*.is_offline_sync' => 'nullable|boolean',
            'points.*.recorded_at'   => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid location payload.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $rows = [];
        $latestPoint = null;
        $now = now();

        foreach ($points as $pt) {
            $recordedAt = !empty($pt['recorded_at']) ? Carbon::parse($pt['recorded_at']) : $now;
            $row = [
                'user_id'         => $user->id,
                'distributor_id'  => $user->distributor_id,
                'latitude'        => (float) $pt['latitude'],
                'longitude'       => (float) $pt['longitude'],
                'accuracy'        => isset($pt['accuracy']) ? (float) $pt['accuracy'] : null,
                'speed'           => isset($pt['speed']) ? (float) $pt['speed'] : null,
                'battery_level'   => isset($pt['battery_level']) ? (int) $pt['battery_level'] : null,
                'is_offline_sync' => (bool) ($pt['is_offline_sync'] ?? false),
                'recorded_at'     => $recordedAt,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            $rows[] = $row;

            if ($latestPoint === null || $recordedAt->greaterThan($latestPoint['recorded_at'])) {
                $latestPoint = $row;
            }
        }

        BookerLocation::insert($rows);

        if ($latestPoint) {
            $user->last_lat = $latestPoint['latitude'];
            $user->last_lng = $latestPoint['longitude'];
            $user->last_seen_at = $latestPoint['recorded_at'];
            $user->is_tracking_active = true;
            $user->save();
        }

        return response()->json([
            'success' => true,
            'saved'   => count($rows),
        ]);
    }

    /**
     * Shared booking creation helper with idempotency (client_uuid).
     */
    protected function createBookingRecord(User $user, array $payload): DistributorShopBooking
    {
        if (!empty($payload['client_uuid'])) {
            $existing = DistributorShopBooking::where('client_uuid', $payload['client_uuid'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($user, $payload) {
            $customer = DistributorCustomer::where('distributor_id', $user->distributor_id)
                ->findOrFail($payload['distributor_customer_id']);

            $subtotal = 0;
            $totalQty = 0;
            $itemsData = [];

            foreach ($payload['items'] ?? [] as $item) {
                $qty = (float) ($item['qty'] ?? 0);
                $tradeOffer = max(0, (float) ($item['trade_offer'] ?? 0));
                $price = (float) ($item['unit_price'] ?? 0);

                if ($qty <= 0 && $tradeOffer <= 0) {
                    continue;
                }

                $lineSubtotal = $qty * $price;
                $subtotal += $lineSubtotal;
                $totalQty += $qty;

                $itemsData[] = [
                    'product_id'  => (int) $item['product_id'],
                    'variant_id'  => !empty($item['variant_id']) ? (int) $item['variant_id'] : null,
                    'qty'         => $qty,
                    'trade_offer' => $tradeOffer,
                    'unit_price'  => $price,
                    'subtotal'    => $lineSubtotal,
                ];
            }

            if (empty($itemsData)) {
                throw new \RuntimeException('Please add at least one product with quantity.');
            }

            $approvedPct = (float) $customer->effective_discount;
            $discount = round(($subtotal * $approvedPct) / 100, 2);
            $grandTotal = max(0, $subtotal - $discount);

            $booking = DistributorShopBooking::create([
                'booking_no'              => DistributorShopBooking::generateBookingNo(),
                'client_uuid'             => $payload['client_uuid'] ?? null,
                'distributor_id'          => $user->distributor_id,
                'booker_user_id'          => $user->id,
                'distributor_customer_id' => $customer->id,
                'booking_date'            => !empty($payload['booking_date'])
                    ? Carbon::parse($payload['booking_date'])->toDateString()
                    : now()->toDateString(),
                'payment_type'            => $payload['payment_type'] ?? 'cash',
                'total_items'             => count($itemsData),
                'total_qty'               => $totalQty,
                'subtotal'                => $subtotal,
                'discount'                => $discount,
                'grand_total'             => $grandTotal,
                'status'                  => 'booked',
                'notes'                   => $payload['notes'] ?? null,
                'booking_lat'             => isset($payload['booking_lat']) ? (float) $payload['booking_lat'] : null,
                'booking_lng'             => isset($payload['booking_lng']) ? (float) $payload['booking_lng'] : null,
            ]);

            foreach ($itemsData as $it) {
                DistributorShopBookingItem::create([
                    'booking_id'  => $booking->id,
                    'product_id'  => $it['product_id'],
                    'variant_id'  => $it['variant_id'],
                    'qty'         => $it['qty'],
                    'trade_offer' => $it['trade_offer'],
                    'unit_price'  => $it['unit_price'],
                    'subtotal'    => $it['subtotal'],
                ]);
            }

            return $booking;
        });
    }

    protected function formatUserPayload(User $user, ?Distributor $distributor): array
    {
        return [
            'id'               => $user->id,
            'name'             => $user->name,
            'email'            => $user->email,
            'distributor_id'   => $user->distributor_id,
            'distributor_name' => $distributor?->name ?? $distributor?->company_name ?? 'Distributor',
            'assigned_areas'   => $this->normalizeAreas($user->assigned_areas),
        ];
    }

    protected function normalizeAreas($areas): array
    {
        if (empty($areas)) {
            return [];
        }
        if (is_string($areas)) {
            $decoded = json_decode($areas, true);
            $areas = is_array($decoded) ? $decoded : explode(',', $areas);
        }
        return array_values(array_filter(array_map('trim', (array) $areas)));
    }
}
