<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (!Schema::hasColumn('product_variants', 'group_code')) {
                $table->string('group_code', 255)->nullable()->after('barcode_path')->index();
            }
        });

        // Migrate any existing product-level group_code values to each product's default/first variant
        if (Schema::hasColumn('products', 'group_code')) {
            $productsWithGroup = DB::table('products')
                ->whereNotNull('group_code')
                ->where('group_code', '!=', '')
                ->select('id', 'group_code')
                ->get();

            foreach ($productsWithGroup as $prod) {
                $variant = DB::table('product_variants')
                    ->where('product_id', $prod->id)
                    ->orderByDesc('is_default')
                    ->orderBy('id')
                    ->first();

                if ($variant && empty($variant->group_code)) {
                    DB::table('product_variants')
                        ->where('id', $variant->id)
                        ->update(['group_code' => $prod->group_code]);
                }
            }

            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex(['group_code']);
                $table->dropColumn('group_code');
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'group_code')) {
                $table->string('group_code', 255)->nullable()->after('barcode_path')->index();
            }
        });

        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'group_code')) {
                $table->dropIndex(['group_code']);
                $table->dropColumn('group_code');
            }
        });
    }
};
