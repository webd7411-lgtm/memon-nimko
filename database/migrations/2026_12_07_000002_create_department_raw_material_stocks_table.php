<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_raw_material_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('department_id')->index();
            $table->unsignedBigInteger('raw_material_id')->index();
            $table->decimal('qty', 14, 4)->default(0);
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->cascadeOnDelete();
            $table->foreign('raw_material_id')->references('id')->on('raw_materials')->cascadeOnDelete();

            $table->unique(
                ['branch_id', 'department_id', 'raw_material_id'],
                'dept_rm_stock_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_raw_material_stocks');
    }
};
