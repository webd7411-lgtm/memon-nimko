<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('production_entries') && !Schema::hasColumn('production_entries', 'department_id')) {
            Schema::table('production_entries', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('branch_id')->index();
                $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            });
        }

        if (Schema::hasTable('production_raw_material_usage')) {
            if (!Schema::hasColumn('production_raw_material_usage', 'department_id')) {
                Schema::table('production_raw_material_usage', function (Blueprint $table) {
                    $table->unsignedBigInteger('department_id')->nullable()->index();
                    $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
                });
            }

            if (!Schema::hasColumn('production_raw_material_usage', 'stock_source')) {
                Schema::table('production_raw_material_usage', function (Blueprint $table) {
                    $table->string('stock_source', 30)->default('warehouse')->index();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('production_raw_material_usage')) {
            if (Schema::hasColumn('production_raw_material_usage', 'department_id')) {
                Schema::table('production_raw_material_usage', function (Blueprint $table) {
                    $table->dropForeign(['department_id']);
                    $table->dropColumn('department_id');
                });
            }

            if (Schema::hasColumn('production_raw_material_usage', 'stock_source')) {
                Schema::table('production_raw_material_usage', function (Blueprint $table) {
                    $table->dropColumn('stock_source');
                });
            }
        }

        if (Schema::hasTable('production_entries') && Schema::hasColumn('production_entries', 'department_id')) {
            Schema::table('production_entries', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
                $table->dropColumn('department_id');
            });
        }
    }
};
