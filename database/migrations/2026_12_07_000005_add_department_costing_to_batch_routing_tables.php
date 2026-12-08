<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('production_batches')) {
            Schema::table('production_batches', function (Blueprint $table) {
                if (!Schema::hasColumn('production_batches', 'current_department_id')) {
                    $table->unsignedBigInteger('current_department_id')->nullable()->after('current_stage')->index();
                }
                if (!Schema::hasColumn('production_batches', 'material_cost')) {
                    $table->decimal('material_cost', 14, 4)->default(0)->after('total_routing_cost');
                }
                if (!Schema::hasColumn('production_batches', 'labour_cost')) {
                    $table->decimal('labour_cost', 14, 4)->default(0)->after('material_cost');
                }
                if (!Schema::hasColumn('production_batches', 'extra_cost')) {
                    $table->decimal('extra_cost', 14, 4)->default(0)->after('labour_cost');
                }
                if (!Schema::hasColumn('production_batches', 'department_costs')) {
                    $table->decimal('department_costs', 14, 4)->default(0)->after('extra_cost');
                }
                if (!Schema::hasColumn('production_batches', 'total_cost')) {
                    $table->decimal('total_cost', 14, 4)->default(0)->after('department_costs');
                }
                if (!Schema::hasColumn('production_batches', 'cost_per_unit')) {
                    $table->decimal('cost_per_unit', 16, 4)->default(0)->after('total_cost');
                }
            });

            if (Schema::hasColumn('production_batches', 'current_department_id')) {
                // Add FK separately so partial upgrades don't fail on existing indexes.
                try {
                    Schema::table('production_batches', function (Blueprint $table) {
                        $table->foreign('current_department_id')->references('id')->on('departments')->nullOnDelete();
                    });
                } catch (\Throwable $e) {
                    // Already exists or legacy data needs cleanup; columns remain usable.
                }
            }
        }

        if (Schema::hasTable('batch_routing_logs')) {
            Schema::table('batch_routing_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('batch_routing_logs', 'from_department_id')) {
                    $table->unsignedBigInteger('from_department_id')->nullable()->index();
                }
                if (!Schema::hasColumn('batch_routing_logs', 'to_department_id')) {
                    $table->unsignedBigInteger('to_department_id')->nullable()->index();
                }
                if (!Schema::hasColumn('batch_routing_logs', 'department_id')) {
                    $table->unsignedBigInteger('department_id')->nullable()->index();
                }
            });
        }

        if (Schema::hasTable('department_raw_material_stocks') && !Schema::hasColumn('department_raw_material_stocks', 'avg_rate')) {
            Schema::table('department_raw_material_stocks', function (Blueprint $table) {
                $table->decimal('avg_rate', 16, 4)->default(0);
            });
        }

        if (Schema::hasTable('stocks') && !Schema::hasColumn('stocks', 'cost_price')) {
            Schema::table('stocks', function (Blueprint $table) {
                $table->decimal('cost_price', 16, 4)->default(0);
            });
        }

        Schema::create('batch_cost_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('batch_id')->index();
            $table->unsignedBigInteger('department_id')->nullable()->index();
            $table->string('cost_type', 30)->index();
            $table->decimal('amount', 14, 4)->default(0);
            $table->string('notes', 255)->nullable();
            $table->string('source_type', 40)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('batch_id')->references('id')->on('production_batches')->cascadeOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_cost_entries');

        if (Schema::hasTable('production_batches')) {
            $columns = ['current_department_id', 'material_cost', 'labour_cost', 'extra_cost', 'department_costs', 'total_cost', 'cost_per_unit'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('production_batches', $column)) {
                    if ($column === 'current_department_id') {
                        try { Schema::table('production_batches', fn (Blueprint $table) => $table->dropForeign(['current_department_id'])); } catch (\Throwable $e) {}
                    }
                    Schema::table('production_batches', fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }

        if (Schema::hasTable('batch_routing_logs')) {
            foreach (['from_department_id', 'to_department_id', 'department_id'] as $column) {
                if (Schema::hasColumn('batch_routing_logs', $column)) {
                    Schema::table('batch_routing_logs', fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
    }
};
