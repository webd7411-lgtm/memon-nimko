<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('distributor_expenses')) {
            Schema::create('distributor_expenses', function (Blueprint $table) {
                $table->id();
                $table->string('voucher_no')->unique();
                $table->unsignedBigInteger('distributor_id')->index();
                $table->unsignedBigInteger('account_id')->nullable()->index();
                $table->string('category', 100)->index();
                $table->string('title', 200);
                $table->date('expense_date')->index();
                $table->decimal('amount', 15, 2);
                $table->string('payment_method', 50)->default('cash');
                $table->string('reference_no', 100)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // Register 'Portal Expenses' permission
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $perm = Permission::firstOrCreate([
            'name' => 'Portal Expenses',
            'guard_name' => 'web',
        ]);

        foreach (['Distributor', 'Super Admin', 'super-admin', 'Admin'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role && !$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('distributor_expenses');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::where('name', 'Portal Expenses')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
