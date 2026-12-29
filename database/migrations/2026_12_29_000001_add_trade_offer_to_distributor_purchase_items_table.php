<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('distributor_purchase_items') && !Schema::hasColumn('distributor_purchase_items', 'trade_offer')) {
            Schema::table('distributor_purchase_items', function (Blueprint $table) {
                $table->decimal('trade_offer', 12, 2)->default(0)->after('qty');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('distributor_purchase_items') && Schema::hasColumn('distributor_purchase_items', 'trade_offer')) {
            Schema::table('distributor_purchase_items', function (Blueprint $table) {
                $table->dropColumn('trade_offer');
            });
        }
    }
};
