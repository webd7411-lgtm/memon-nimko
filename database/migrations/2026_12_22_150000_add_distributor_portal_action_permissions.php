<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Action-level permissions grouped by Distributor Portal module.
     */
    private array $actionPermissions = [
        // Stock
        'Portal Stock Opening',
        // Products
        'Portal Products Create',
        'Portal Products Edit',
        'Portal Products Delete',
        // Demand Orders
        'Portal Orders Create',
        'Portal Orders Edit',
        'Portal Orders Delete',
        // Customers
        'Portal Customers Create',
        'Portal Customers Edit',
        // Customer Payments
        'Portal Customer Payments Create',
        'Portal Customer Payments Delete',
        // Secondary Sales
        'Portal Sales Create',
        'Portal Sales Print',
        // Sales Returns
        'Portal Returns Create',
        'Portal Returns Print',
        // Accounts
        'Portal Accounts Create',
        'Portal Accounts Delete',
        // Payments to Company
        'Portal Payments Create',
        'Portal Payments Edit',
        'Portal Payments Delete',
        // Claims
        'Portal Claims Create',
        // Shop Bookings
        'Portal Shop Bookings Edit',
        'Portal Shop Bookings Deliver',
        'Portal Shop Bookings Cancel',
        // Booker Interface
        'Portal Booker Create',
        'Portal Booker Edit',
        // Vendors
        'Portal Vendors Create',
        'Portal Vendors Edit',
        'Portal Vendors Payment',
        // Purchases
        'Portal Purchases Create',
        'Portal Purchases Edit',
        'Portal Purchases Delete',
        // Employees
        'Portal Employees Create',
        'Portal Employees Edit',
        'Portal Employees Delete',
        'Portal Employees Salary',
        // Expenses
        'Portal Expenses Create',
        'Portal Expenses Edit',
        'Portal Expenses Delete',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $created = [];
        foreach ($this->actionPermissions as $name) {
            $created[] = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        // Auto-grant all action permissions to Distributor & Admin roles
        // so existing full-access users keep working seamlessly.
        foreach (['Distributor', 'Super Admin', 'super-admin', 'Admin'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role) {
                $role->givePermissionTo($created);
            }
        }

        // Ensure existing order_booker users can still create/edit bookings
        if (\Schema::hasTable('users')) {
            $bookers = \App\Models\User::where('usertype', 'order_booker')->get();
            foreach ($bookers as $booker) {
                if (method_exists($booker, 'givePermissionTo')) {
                    $booker->givePermissionTo(['Portal Booker Create', 'Portal Booker Edit']);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', $this->actionPermissions)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
