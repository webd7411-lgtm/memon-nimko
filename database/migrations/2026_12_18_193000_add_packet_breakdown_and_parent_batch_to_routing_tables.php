<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('batch_routing_logs') && !Schema::hasColumn('batch_routing_logs', 'packet_breakdown')) {
            Schema::table('batch_routing_logs', function (Blueprint $table) {
                $table->json('packet_breakdown')->nullable()->after('container_qty');
            });
        }

        if (Schema::hasTable('production_batches') && !Schema::hasColumn('production_batches', 'parent_batch_id')) {
            Schema::table('production_batches', function (Blueprint $table) {
                $table->unsignedBigInteger('parent_batch_id')->nullable()->index()->after('production_entry_item_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('batch_routing_logs') && Schema::hasColumn('batch_routing_logs', 'packet_breakdown')) {
            Schema::table('batch_routing_logs', function (Blueprint $table) {
                $table->dropColumn('packet_breakdown');
            });
        }

        if (Schema::hasTable('production_batches') && Schema::hasColumn('production_batches', 'parent_batch_id')) {
            Schema::table('production_batches', function (Blueprint $table) {
                $table->dropColumn('parent_batch_id');
            });
        }
    }
};
