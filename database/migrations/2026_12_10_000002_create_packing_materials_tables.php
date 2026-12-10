<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packing_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 80)->nullable()->unique();
            $table->string('unit', 50)->default('piece');
            $table->string('consumption_unit', 50)->nullable();
            $table->decimal('conversion_factor', 12, 4)->default(1);
            $table->decimal('alert_qty', 14, 4)->default(0);
            $table->decimal('initial_price', 16, 4)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('packing_material_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packing_material_id')->constrained('packing_materials')->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('warehouse_id')->nullable()->index();
            $table->decimal('qty', 14, 4)->default(0);
            $table->decimal('avg_rate', 16, 4)->default(0);
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->nullOnDelete();
            $table->unique(['branch_id', 'warehouse_id', 'packing_material_id'], 'pms_branch_wh_material_unique');
        });

        Schema::create('packing_material_purchases', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('invoice_no')->unique();
            $table->unsignedBigInteger('vendor_id')->nullable()->index();
            $table->string('vendor_name')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable()->index();
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->timestamps();

            $table->foreign('vendor_id')->references('id')->on('vendors')->nullOnDelete();
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::create('packing_material_purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('packing_material_purchases')->cascadeOnDelete();
            $table->foreignId('packing_material_id')->constrained('packing_materials')->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->decimal('qty', 14, 4)->default(0);
            $table->decimal('price_per_unit', 16, 4)->default(0);
            $table->decimal('total', 16, 2)->default(0);
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::create('packing_material_issues', function (Blueprint $table) {
            $table->id();
            $table->string('issue_no', 60)->unique();
            $table->date('issue_date')->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('from_warehouse_id')->nullable()->index();
            $table->unsignedBigInteger('department_id')->index();
            $table->decimal('total_qty', 14, 4)->default(0);
            $table->decimal('total_value', 16, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            $table->foreign('from_warehouse_id')->references('id')->on('warehouses')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('packing_material_issue_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('issue_id')->index();
            $table->unsignedBigInteger('packing_material_id')->index();
            $table->string('unit', 40)->nullable();
            $table->decimal('conversion_factor', 12, 4)->default(1);
            $table->decimal('qty', 14, 4)->default(0);
            $table->decimal('qty_stock', 14, 4)->default(0);
            $table->decimal('rate', 16, 4)->default(0);
            $table->decimal('value', 16, 2)->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->foreign('issue_id')->references('id')->on('packing_material_issues')->cascadeOnDelete();
            $table->foreign('packing_material_id')->references('id')->on('packing_materials')->cascadeOnDelete();
        });

        Schema::create('department_packing_material_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('department_id')->index();
            $table->unsignedBigInteger('packing_material_id')->index();
            $table->decimal('qty', 14, 4)->default(0);
            $table->decimal('avg_rate', 16, 4)->default(0);
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->cascadeOnDelete();
            $table->foreign('packing_material_id')->references('id')->on('packing_materials')->cascadeOnDelete();
            $table->unique(['branch_id', 'department_id', 'packing_material_id'], 'dept_pms_unique');
        });

        Schema::create('production_packing_material_usage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('production_entry_id')->nullable()->index();
            $table->unsignedBigInteger('batch_id')->nullable()->index();
            $table->unsignedBigInteger('department_id')->nullable()->index();
            $table->unsignedBigInteger('packing_material_id')->index();
            $table->decimal('qty_used', 14, 4)->default(0);
            $table->decimal('cost_per_unit', 16, 4)->default(0);
            $table->decimal('total_cost', 16, 2)->default(0);
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            $table->foreign('production_entry_id')->references('id')->on('production_entries')->nullOnDelete();
            $table->foreign('batch_id')->references('id')->on('production_batches')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('packing_material_id')->references('id')->on('packing_materials')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_packing_material_usage');
        Schema::dropIfExists('department_packing_material_stocks');
        Schema::dropIfExists('packing_material_issue_items');
        Schema::dropIfExists('packing_material_issues');
        Schema::dropIfExists('packing_material_purchase_items');
        Schema::dropIfExists('packing_material_purchases');
        Schema::dropIfExists('packing_material_stocks');
        Schema::dropIfExists('packing_materials');
    }
};
