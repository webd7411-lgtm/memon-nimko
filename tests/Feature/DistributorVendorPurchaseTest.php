<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountHead;
use App\Models\Distributor;
use App\Models\DistributorPurchase;
use App\Models\DistributorStock;
use App\Models\DistributorVendor;
use App\Models\DistributorVendorLedger;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DistributorVendorPurchaseTest extends TestCase
{
    use DatabaseTransactions;

    protected User $distUser;
    protected Distributor $distributor;
    protected Account $distAccount;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'Distributor Portal', 'guard_name' => 'web']);

        $this->distUser = User::factory()->create([
            'usertype' => 'distributor',
        ]);
        $this->distUser->givePermissionTo('Distributor Portal');

        $this->distributor = Distributor::create([
            'user_id'         => $this->distUser->id,
            'name'            => 'Test Distributor Co',
            'code'            => 'DIST-TEST-' . rand(1000, 9999),
            'phone'           => '03001112233',
            'opening_balance' => 0,
            'current_balance' => 0,
            'status'          => 'active',
        ]);

        $head = AccountHead::first() ?? AccountHead::create(['name' => 'Cash & Bank']);

        $this->distAccount = Account::create([
            'distributor_id'  => $this->distributor->id,
            'head_id'         => $head->id,
            'account_code'    => 'ACC-TEST-' . rand(100, 999),
            'title'           => 'Test Cash Drawer',
            'type'            => 'Debit',
            'status'          => 'active',
            'opening_balance' => 50000.00,
        ]);

        $this->product = Product::first() ?? Product::create([
            'item_name'       => 'Test Nimko Pack ' . rand(100, 999),
            'item_code'       => 'PRD-' . rand(1000, 9999),
            'price'           => 100,
            'wholesale_price' => 90,
        ]);

        // Assign test product to distributor
        $this->distributor->assignedProducts()->sync([$this->product->id]);
    }

    public function test_distributor_can_create_update_and_view_vendors_and_pages(): void
    {
        $this->actingAs($this->distUser);

        // Index page loads
        $this->get(route('distributor.vendors.index'))->assertStatus(200);

        // Create vendor with opening balance
        $res = $this->post(route('distributor.vendors.store'), [
            'name'            => 'Al-Madina Suppliers',
            'company_name'    => 'Madina Foods',
            'phone'           => '03211234567',
            'opening_balance' => 1500,
        ]);
        $res->assertRedirect();

        $vendor = DistributorVendor::where('distributor_id', $this->distributor->id)
            ->where('name', 'Al-Madina Suppliers')
            ->firstOrFail();

        $this->assertEquals(1500.0, (float) $vendor->current_balance);
        $this->assertDatabaseHas('distributor_vendor_ledgers', [
            'distributor_vendor_id' => $vendor->id,
            'type'                  => 'opening',
            'credit'                => 1500.00,
            'balance'               => 1500.00,
        ]);

        // AJAX quick-add vendor
        $ajaxRes = $this->postJson(route('distributor.vendors.store'), [
            'name' => 'Quick AJAX Vendor',
        ]);
        $ajaxRes->assertStatus(200)->assertJson(['success' => true]);

        // Update vendor
        $this->post(route('distributor.vendors.update', $vendor->id), [
            'name'         => 'Al-Madina Traders Updated',
            'company_name' => 'Madina Foods Pvt',
            'status'       => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('distributor_vendors', [
            'id'   => $vendor->id,
            'name' => 'Al-Madina Traders Updated',
        ]);

        // Ledger page loads
        $this->get(route('distributor.vendors.ledger', $vendor->id))->assertStatus(200);
    }

    public function test_credit_and_partial_vendor_purchases_update_stock_weighted_avg_ledger_and_account(): void
    {
        $this->actingAs($this->distUser);

        $vendor = DistributorVendor::create([
            'distributor_id'  => $this->distributor->id,
            'name'            => 'Karachi Wholesale',
            'opening_balance' => 0,
            'current_balance' => 0,
            'status'          => 'active',
        ]);

        // Create & index pages load
        $this->get(route('distributor.purchases.index'))->assertStatus(200);
        $this->get(route('distributor.purchases.create'))->assertStatus(200);

        // 1. Credit Purchase: 10 units @ Rs 100, discount 10/unit => effective 90/unit, subtotal 900, extra_cost 50 => grand_total 950
        $res1 = $this->post(route('distributor.purchases.store'), [
            'distributor_vendor_id' => $vendor->id,
            'purchase_date'         => now()->toDateString(),
            'product_id'            => [$this->product->id],
            'qty'                   => [10],
            'unit_price'            => [100],
            'item_discount'         => [10],
            'discount'              => 0,
            'extra_cost'            => 50,
            'payment_type'          => 'credit',
            'notes'                 => 'First credit batch',
        ]);

        $purchase1 = DistributorPurchase::where('distributor_id', $this->distributor->id)->latest('id')->firstOrFail();
        $res1->assertRedirect(route('distributor.purchases.show', $purchase1->id));

        $this->assertEquals(900.0, $purchase1->subtotal);
        $this->assertEquals(950.0, $purchase1->grand_total);
        $this->assertEquals(0.0, $purchase1->paid_amount);
        $this->assertEquals(950.0, $purchase1->due_amount);

        $stock = DistributorStock::where('distributor_id', $this->distributor->id)
            ->where('product_id', $this->product->id)
            ->firstOrFail();
        $this->assertEquals(10.0, (float) $stock->qty);
        $this->assertEquals(90.0, (float) $stock->avg_price);

        $vendor->refresh();
        $this->assertEquals(950.0, (float) $vendor->current_balance);

        // 2. Partial Purchase: 10 units @ Rs 110 => effective 110/unit, grand_total 1100, paid 400 from distAccount
        // Weighted avg should become (10*90 + 10*110) / 20 = 100.00
        $this->post(route('distributor.purchases.store'), [
            'distributor_vendor_id' => $vendor->id,
            'purchase_date'         => now()->toDateString(),
            'product_id'            => [$this->product->id],
            'qty'                   => [10],
            'unit_price'            => [110],
            'item_discount'         => [0],
            'payment_type'          => 'partial',
            'paid_amount'           => 400,
            'account_id'            => $this->distAccount->id,
        ])->assertRedirect();

        $purchase2 = DistributorPurchase::where('distributor_id', $this->distributor->id)->latest('id')->firstOrFail();
        $this->assertEquals(1100.0, $purchase2->grand_total);
        $this->assertEquals(400.0, $purchase2->paid_amount);
        $this->assertEquals(700.0, $purchase2->due_amount);

        $stock->refresh();
        $this->assertEquals(20.0, (float) $stock->qty);
        $this->assertEquals(100.0, (float) $stock->avg_price);

        $vendor->refresh();
        $this->assertEquals(1650.0, (float) $vendor->current_balance); // 950 + 700

        $this->distAccount->refresh();
        $this->assertEquals(49600.0, (float) $this->distAccount->opening_balance); // 50000 - 400

        // Show invoice page loads
        $this->get(route('distributor.purchases.show', $purchase2->id))->assertStatus(200);

        // 3. Standalone vendor payment of Rs 650
        $this->post(route('distributor.vendors.payment.store', $vendor->id), [
            'amount'         => 650,
            'date'           => now()->toDateString(),
            'account_id'     => $this->distAccount->id,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $vendor->refresh();
        $this->assertEquals(1000.0, (float) $vendor->current_balance);
        $this->distAccount->refresh();
        $this->assertEquals(48950.0, (float) $this->distAccount->opening_balance); // 49600 - 650

        // 4. Delete purchase2 -> reverses 10 qty, reverses 700 net payable, refunds 400 to account
        $this->delete(route('distributor.purchases.destroy', $purchase2->id))
            ->assertRedirect(route('distributor.purchases.index'));

        $this->assertDatabaseMissing('distributor_purchases', ['id' => $purchase2->id]);
        $stock->refresh();
        $this->assertEquals(10.0, (float) $stock->qty);

        $vendor->refresh();
        $this->assertEquals(300.0, (float) $vendor->current_balance); // 1000 - 700
        $this->distAccount->refresh();
        $this->assertEquals(49350.0, (float) $this->distAccount->opening_balance); // 48950 + 400
    }

    public function test_cannot_delete_purchase_if_stock_already_consumed(): void
    {
        $this->actingAs($this->distUser);

        $vendor = DistributorVendor::create([
            'distributor_id' => $this->distributor->id,
            'name'           => 'Stock Guard Vendor',
            'status'         => 'active',
        ]);

        $this->post(route('distributor.purchases.store'), [
            'distributor_vendor_id' => $vendor->id,
            'purchase_date'         => now()->toDateString(),
            'product_id'            => [$this->product->id],
            'qty'                   => [10],
            'unit_price'            => [50],
            'payment_type'          => 'credit',
        ]);

        $purchase = DistributorPurchase::where('distributor_id', $this->distributor->id)->latest('id')->firstOrFail();

        // Simulate selling 4 units so only 6 remain
        DistributorStock::where('distributor_id', $this->distributor->id)
            ->where('product_id', $this->product->id)
            ->update(['qty' => 6]);

        $res = $this->delete(route('distributor.purchases.destroy', $purchase->id));
        $res->assertRedirect();
        $res->assertSessionHas('error');

        // Purchase still exists
        $this->assertDatabaseHas('distributor_purchases', ['id' => $purchase->id]);
    }

    public function test_cross_distributor_isolation_and_booker_restriction(): void
    {
        $otherUser = User::factory()->create(['usertype' => 'distributor']);
        $otherUser->givePermissionTo('Distributor Portal');
        $otherDist = Distributor::create([
            'user_id' => $otherUser->id,
            'name'    => 'Other Dist',
            'code'    => 'DIST-OTHER-' . rand(1000, 9999),
            'status'  => 'active',
        ]);
        $otherVendor = DistributorVendor::create([
            'distributor_id' => $otherDist->id,
            'name'           => 'Secret Vendor',
            'status'         => 'active',
        ]);

        $this->actingAs($this->distUser);
        $this->get(route('distributor.vendors.ledger', $otherVendor->id))->assertStatus(404);
        $this->post(route('distributor.vendors.update', $otherVendor->id), ['name' => 'Hacked'])->assertStatus(404);

        // Order Booker cannot access vendor purchases
        $booker = User::factory()->create([
            'usertype'       => 'order_booker',
            'distributor_id' => $this->distributor->id,
        ]);
        $booker->givePermissionTo('Distributor Portal');

        $this->actingAs($booker);
        $this->get(route('distributor.purchases.create'))->assertRedirect(route('distributor.booker.create'));
        $this->get(route('distributor.vendors.index'))->assertRedirect(route('distributor.booker.create'));
    }

    public function test_distributor_can_edit_existing_purchase_rate_qty_and_payment(): void
    {
        $this->actingAs($this->distUser);

        $vendor = DistributorVendor::create([
            'distributor_id' => $this->distributor->id,
            'name'           => 'Editable Purchase Vendor',
            'status'         => 'active',
        ]);

        // Initial purchase: 10 qty @ Rs 80 = 800, paid 300 from distAccount, due 500
        $this->post(route('distributor.purchases.store'), [
            'distributor_vendor_id' => $vendor->id,
            'purchase_date'         => now()->toDateString(),
            'product_id'            => [$this->product->id],
            'qty'                   => [10],
            'unit_price'            => [80],
            'payment_type'          => 'partial',
            'paid_amount'           => 300,
            'account_id'            => $this->distAccount->id,
        ])->assertRedirect();

        $purchase = DistributorPurchase::where('distributor_id', $this->distributor->id)->latest('id')->firstOrFail();

        // Edit page loads
        $this->get(route('distributor.purchases.edit', $purchase->id))->assertStatus(200);

        // Update purchase: 12 qty @ Rs 75 = 900, paid 500 from distAccount, due 400
        $this->post(route('distributor.purchases.update', $purchase->id), [
            'distributor_vendor_id' => $vendor->id,
            'purchase_date'         => now()->toDateString(),
            'product_id'            => [$this->product->id],
            'qty'                   => [12],
            'unit_price'            => [75],
            'payment_type'          => 'partial',
            'paid_amount'           => 500,
            'account_id'            => $this->distAccount->id,
        ])->assertRedirect(route('distributor.purchases.show', $purchase->id));

        $purchase->refresh();
        $this->assertEquals(900.0, $purchase->grand_total);
        $this->assertEquals(500.0, $purchase->paid_amount);
        $this->assertEquals(400.0, $purchase->due_amount);

        $stock = DistributorStock::where('distributor_id', $this->distributor->id)
            ->where('product_id', $this->product->id)
            ->firstOrFail();
        $this->assertEquals(12.0, (float) $stock->qty);

        $vendor->refresh();
        $this->assertEquals(400.0, (float) $vendor->current_balance);

        $this->distAccount->refresh();
        $this->assertEquals(49500.0, (float) $this->distAccount->opening_balance); // 50000 - 500
    }

    public function test_percentage_discount_calculates_per_unit_discount_and_persists(): void
    {
        $this->actingAs($this->distUser);

        $vendor = DistributorVendor::create([
            'distributor_id' => $this->distributor->id,
            'name'           => 'Pct Discount Vendor',
            'status'         => 'active',
        ]);

        // 10 qty @ Rs 1000 with 7% discount (item_discount omitted/0 so backend computes from pct) => 70/unit => 930/unit => 9300 total
        $this->post(route('distributor.purchases.store'), [
            'distributor_vendor_id' => $vendor->id,
            'purchase_date'         => now()->toDateString(),
            'product_id'            => [$this->product->id],
            'qty'                   => [10],
            'unit_price'            => [1000],
            'item_discount_pct'     => [7],
            'item_discount'         => [0],
            'payment_type'          => 'credit',
        ])->assertRedirect();

        $purchase = DistributorPurchase::where('distributor_id', $this->distributor->id)->latest('id')->firstOrFail();
        $this->assertEquals(9300.0, $purchase->grand_total);
        $this->assertDatabaseHas('distributor_purchase_items', [
            'distributor_purchase_id' => $purchase->id,
            'discount_percent'        => 7.00,
            'discount'                => 70.00,
            'subtotal'                => 9300.00,
        ]);
    }

    public function test_distributor_can_add_opening_stock_and_quick_vendor_with_opening_balance(): void
    {
        $this->actingAs($this->distUser);

        // Quick Add Vendor with opening balance via JSON
        $res = $this->postJson(route('distributor.vendors.store'), [
            'name'            => 'Maaz Diaper Quick',
            'company_name'    => 'Maaz Plastic Industries',
            'opening_balance' => 2500,
        ]);
        $res->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals(2500.0, (float) $res->json('vendor.current_balance'));

        // Stock page loads & Opening Stock stores into DistributorStock
        $this->get(route('distributor.stock.index'))->assertStatus(200);

        $this->post(route('distributor.stock.opening'), [
            'product_id' => $this->product->id,
            'qty'        => 25,
            'avg_price'  => 1400,
        ])->assertRedirect();

        $stock = DistributorStock::where('distributor_id', $this->distributor->id)
            ->where('product_id', $this->product->id)
            ->firstOrFail();

        $this->assertEquals(25.0, (float) $stock->qty);
        $this->assertEquals(1400.0, (float) $stock->avg_price);
    }

    public function test_admin_can_assign_products_and_distributor_portal_only_shows_assigned_products(): void
    {
        $unassignedProduct = Product::create([
            'item_name'       => 'Unassigned Secret Item ' . rand(1000, 9999),
            'item_code'       => 'UNASS-' . rand(1000, 9999),
            'price'           => 200,
            'wholesale_price' => 180,
        ]);

        // 1. Distributor Portal only sees assigned product, NOT unassignedProduct
        $this->actingAs($this->distUser);
        $this->get(route('distributor.purchases.create'))
            ->assertStatus(200)
            ->assertSee($this->product->item_name)
            ->assertDontSee($unassignedProduct->item_name);

        $this->get(route('distributor.orders.create'))
            ->assertStatus(200)
            ->assertSee($this->product->item_name)
            ->assertDontSee($unassignedProduct->item_name);

        // 2. Submitting unassigned product in purchase is blocked
        $vendor = DistributorVendor::create([
            'distributor_id' => $this->distributor->id,
            'name'           => 'Vendor Filter Check',
            'status'         => 'active',
        ]);
        $res = $this->post(route('distributor.purchases.store'), [
            'distributor_vendor_id' => $vendor->id,
            'purchase_date'         => now()->toDateString(),
            'product_id'            => [$unassignedProduct->id],
            'qty'                   => [5],
            'unit_price'            => [100],
            'payment_type'          => 'credit',
        ]);
        $res->assertSessionHas('error');

        // 3. Admin assigns the second product via Admin route
        $admin = User::factory()->create(['usertype' => 'admin']);
        Permission::firstOrCreate(['name' => 'Distributors', 'guard_name' => 'web']);
        $admin->givePermissionTo('Distributors');

        $this->actingAs($admin);
        $this->get(route('admin.distributors.products', $this->distributor->id))
            ->assertStatus(200)
            ->assertSee($unassignedProduct->item_name);

        $this->post(route('admin.distributors.products.sync', $this->distributor->id), [
            'product_ids' => [$this->product->id, $unassignedProduct->id],
        ])->assertRedirect(route('admin.distributors.products', $this->distributor->id));

        // 4. Now Distributor Portal sees both products
        $this->actingAs($this->distUser);
        $this->get(route('distributor.purchases.create'))
            ->assertStatus(200)
            ->assertSee($unassignedProduct->item_name);
    }

    public function test_distributor_can_create_separate_distribution_products_isolated_from_shop(): void
    {
        $this->actingAs($this->distUser);

        // Products list loads
        $this->get(route('distributor.products.index'))->assertStatus(200);

        // Create distribution-only product with variant
        $res = $this->post(route('distributor.products.store'), [
            'item_name'       => 'Dist Exclusive Nimko',
            'variant_name'    => '500g Pack',
            'cost_price'      => 120,
            'wholesale_price' => 140,
            'price'           => 160,
        ]);
        $res->assertSessionHasNoErrors();
        $this->assertNull(session('error'), (string) session('error'));
        $res->assertSessionHas('success');

        $distProd = Product::where('distributor_id', $this->distributor->id)
            ->where('item_name', 'Dist Exclusive Nimko')
            ->firstOrFail();

        // Appears in Distributor Portal (products, purchases, stock)
        $this->get(route('distributor.products.index'))->assertStatus(200)->assertSee('Dist Exclusive Nimko');
        $this->get(route('distributor.purchases.create'))->assertStatus(200)->assertSee('Dist Exclusive Nimko');
        $this->get(route('distributor.stock.index'))->assertStatus(200)->assertSee('Dist Exclusive Nimko');

        // Does NOT appear in Shop / Admin ERP search
        $shopResults = Product::forShop()->where('item_name', 'Dist Exclusive Nimko')->count();
        $this->assertEquals(0, $shopResults);

        $this->getJson(route('search-products', ['q' => 'Dist Exclusive Nimko']))
            ->assertStatus(200)
            ->assertJsonCount(0);

        // Does NOT appear on /sale-screen either
        $admin = User::factory()->create(['usertype' => 'admin']);
        Permission::firstOrCreate(['name' => 'Sale Screen', 'guard_name' => 'web']);
        $admin->givePermissionTo('Sale Screen');
        $this->actingAs($admin);
        $this->get(route('sale.screen'))
            ->assertStatus(200)
            ->assertDontSee('Dist Exclusive Nimko');

        $this->actingAs($this->distUser);

        // Update & Delete distribution product
        $this->post(route('distributor.products.update', $distProd->id), [
            'item_name'       => 'Dist Exclusive Nimko Updated',
            'wholesale_price' => 145,
            'price'           => 165,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id'        => $distProd->id,
            'item_name' => 'Dist Exclusive Nimko Updated',
        ]);

        $this->delete(route('distributor.products.destroy', $distProd->id))->assertRedirect();
        $this->assertSoftDeleted('products', ['id' => $distProd->id]);
    }
}
