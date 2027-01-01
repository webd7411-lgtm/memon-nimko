<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('production_entries')) {
            Schema::table('production_entries', function (Blueprint $table) {
                if (!Schema::hasColumn('production_entries', 'extra_cost')) {
                    $table->decimal('extra_cost', 14, 2)->default(0)->after('labour_cost');
                }
            });
        }

        if (Schema::hasTable('production_entry_items')) {
            Schema::table('production_entry_items', function (Blueprint $table) {
                if (!Schema::hasColumn('production_entry_items', 'extra_cost')) {
                    $table->decimal('extra_cost', 14, 2)->default(0)->after('total_labour_cost');
                }
                if (!Schema::hasColumn('production_entry_items', 'extra_cost_remark')) {
                    $table->string('extra_cost_remark')->nullable()->after('extra_cost');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('production_entry_items')) {
            Schema::table('production_entry_items', function (Blueprint $table) {
                foreach (['extra_cost_remark', 'extra_cost'] as $col) {
                    if (Schema::hasColumn('production_entry_items', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('production_entries') && Schema::hasColumn('production_entries', 'extra_cost')) {
            Schema::table('production_entries', function (Blueprint $table) {
                $table->dropColumn('extra_cost');
            });
        }
    }
};
