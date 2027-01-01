<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_batches', function (Blueprint $table) {
            $table->decimal('finishing_cost', 12, 2)->default(0)->after('qty_stock_warehouse');
            $table->decimal('packing_cost', 12, 2)->default(0)->after('finishing_cost');
            $table->decimal('other_routing_cost', 12, 2)->default(0)->after('packing_cost');
            $table->decimal('total_routing_cost', 12, 2)->default(0)->after('other_routing_cost');
        });

        Schema::table('batch_routing_logs', function (Blueprint $table) {
            $table->string('cost_type', 30)->nullable()->after('warehouse_id');
            $table->decimal('stage_cost', 12, 2)->default(0)->after('cost_type');
            $table->string('cost_notes', 255)->nullable()->after('stage_cost');
        });
    }

    public function down(): void
    {
        Schema::table('batch_routing_logs', function (Blueprint $table) {
            $table->dropColumn(['cost_type', 'stage_cost', 'cost_notes']);
        });

        Schema::table('production_batches', function (Blueprint $table) {
            $table->dropColumn(['finishing_cost', 'packing_cost', 'other_routing_cost', 'total_routing_cost']);
        });
    }
};
