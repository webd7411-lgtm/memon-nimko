<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Page-level permissions for the Distributor Portal.
     */
    private array $portalPermissions = [
        'Distributor Portal',
        'Portal Dashboard',
        'Portal Stock',
        'Portal Products',
        'Portal Demand Orders',
        'Portal Customers',
        'Portal Customer Payments',
        'Portal Secondary Sales',
        'Portal Sales Returns',
        'Portal Accounts',
        'Portal Company Ledger',
        'Portal Payments to Company',
        'Portal Claims',
        'Portal Shop Bookings',
        'Portal Booker Interface',
        'Portal Vendors',
        'Portal Purchases',
        'Portal Employees',
    ];

    /**
     * Company-side permission for managing Distributor Staff & Order Bookers.
     */
    private array $adminPermissions = [
        'Distributor Staff Users',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = array_merge($this->portalPermissions, $this->adminPermissions);
        $createdPortal = [];

        foreach ($allPermissions as $name) {
            $perm = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);

            if (in_array($name, $this->portalPermissions, true)) {
                $createdPortal[] = $perm;
            }
        }

        // Auto-grant all Portal page permissions to existing Distributor role
        // so current distributors keep full access without disruption.
        $distributorRole = Role::firstOrCreate([
            'name' => 'Distributor',
            'guard_name' => 'web',
        ]);
        $distributorRole->givePermissionTo($createdPortal);

        // Grant all new permissions to Super Admin / super-admin roles if present
        foreach (['Super Admin', 'super-admin', 'Admin'] as $adminRoleName) {
            $role = Role::where('name', $adminRoleName)->where('guard_name', 'web')->first();
            if ($role) {
                $role->givePermissionTo($allPermissions);
            }
        }

        // Ensure existing order_booker users have Portal access + Booker Interface
        if (\Schema::hasTable('users')) {
            $bookerUsers = \App\Models\User::where('usertype', 'order_booker')->get();
            foreach ($bookerUsers as $booker) {
                if (method_exists($booker, 'givePermissionTo')) {
                    $booker->givePermissionTo(['Distributor Portal', 'Portal Booker Interface']);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $toRemove = array_merge(
            array_diff($this->portalPermissions, ['Distributor Portal']),
            $this->adminPermissions
        );

        Permission::whereIn('name', $toRemove)->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
