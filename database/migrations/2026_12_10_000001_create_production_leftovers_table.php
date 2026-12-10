<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_leftovers', function (Blueprint $table) {
            $table->id();
            $table->string('leftover_no', 60)->unique();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('department_id')->nullable()->index();
            $table->unsignedBigInteger('batch_id')->nullable()->index();
            $table->unsignedBigInteger('production_entry_id')->nullable()->index();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedBigInteger('variant_id')->nullable()->index();
            $table->string('batch_no', 60)->nullable();
            $table->string('source_stage', 40)->nullable();
            $table->decimal('qty', 14, 3)->default(0);
            $table->decimal('qty_stock', 14, 3)->default(0);
            $table->string('unit', 30)->nullable();
            $table->string('reason', 50)->default('packing_remaining');
            $table->string('status', 20)->default('available')->index();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('batch_id')->references('id')->on('production_batches')->nullOnDelete();
            $table->foreign('production_entry_id')->references('id')->on('production_entries')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_leftovers');
    }
};
