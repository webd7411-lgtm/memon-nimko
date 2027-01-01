<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('distributor_purchase_items') && !Schema::hasColumn('distributor_purchase_items', 'discount_percent')) {
            Schema::table('distributor_purchase_items', function (Blueprint $table) {
                $table->decimal('discount_percent', 8, 2)->default(0.00)->after('unit_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('distributor_purchase_items') && Schema::hasColumn('distributor_purchase_items', 'discount_percent')) {
            Schema::table('distributor_purchase_items', function (Blueprint $table) {
                $table->dropColumn('discount_percent');
            });
        }
    }
};
