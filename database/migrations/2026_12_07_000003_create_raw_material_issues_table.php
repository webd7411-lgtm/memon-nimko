<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_material_issues', function (Blueprint $table) {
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

        Schema::create('raw_material_issue_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('issue_id')->index();
            $table->unsignedBigInteger('raw_material_id')->index();
            $table->string('unit', 40)->nullable();
            $table->decimal('conversion_factor', 12, 4)->default(1);
            $table->decimal('qty', 14, 4)->default(0);
            $table->decimal('qty_stock', 14, 4)->default(0);
            $table->decimal('rate', 16, 4)->default(0);
            $table->decimal('value', 16, 2)->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->foreign('issue_id')->references('id')->on('raw_material_issues')->cascadeOnDelete();
            $table->foreign('raw_material_id')->references('id')->on('raw_materials')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_material_issue_items');
        Schema::dropIfExists('raw_material_issues');
    }
};
