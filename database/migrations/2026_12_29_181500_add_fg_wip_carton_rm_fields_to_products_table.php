<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'product_type')) {
                    $table->string('product_type', 10)->default('fg')->after('unit_type');
                }
                if (!Schema::hasColumn('products', 'pcs_per_carton')) {
                    $table->integer('pcs_per_carton')->nullable()->default(1)->after('product_type');
                }
                if (!Schema::hasColumn('products', 'raw_material_usage_qty')) {
                    $table->decimal('raw_material_usage_qty', 12, 3)->nullable()->default(0)->after('pcs_per_carton');
                }
                if (!Schema::hasColumn('products', 'raw_material_usage_unit')) {
                    $table->string('raw_material_usage_unit', 10)->nullable()->default('gm')->after('raw_material_usage_qty');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                foreach (['raw_material_usage_unit', 'raw_material_usage_qty', 'pcs_per_carton', 'product_type'] as $col) {
                    if (Schema::hasColumn('products', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
