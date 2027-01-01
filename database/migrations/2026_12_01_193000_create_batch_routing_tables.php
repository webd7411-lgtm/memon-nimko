<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_containers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('name', 100);
            $table->string('code', 30)->nullable();
            $table->string('capacity_note', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('production_batches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('production_entry_id')->nullable()->index();
            $table->unsignedBigInteger('production_entry_item_id')->nullable()->index();
            $table->string('batch_no', 60)->unique();
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('variant_id')->nullable()->index();
            $table->unsignedBigInteger('warehouse_id')->nullable()->index();
            $table->date('produced_date')->index();
            $table->string('unit', 40)->nullable();
            $table->decimal('qty_total', 12, 3)->default(0);
            $table->decimal('qty_stock_total', 12, 3)->default(0);
            $table->decimal('qty_wip', 12, 3)->default(0);
            $table->decimal('qty_warehouse', 12, 3)->default(0);
            $table->decimal('qty_stock_warehouse', 12, 3)->default(0);
            $table->string('current_stage', 40)->default('floor_hold')->index();
            $table->unsignedBigInteger('container_id')->nullable()->index();
            $table->unsignedInteger('container_qty')->nullable();
            $table->string('status', 30)->default('in_progress')->index();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('production_entry_id')->references('id')->on('production_entries')->onDelete('set null');
            $table->foreign('production_entry_item_id')->references('id')->on('production_entry_items')->onDelete('set null');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('container_id')->references('id')->on('batch_containers')->onDelete('set null');
        });

        Schema::create('batch_routing_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('batch_id')->index();
            $table->string('from_stage', 40)->nullable();
            $table->string('to_stage', 40);
            $table->unsignedBigInteger('container_id')->nullable();
            $table->unsignedInteger('container_qty')->nullable();
            $table->decimal('qty_moved', 12, 3)->default(0);
            $table->decimal('stock_qty_moved', 12, 3)->default(0);
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('moved_by')->nullable();
            $table->timestamp('moved_at')->useCurrent();
            $table->timestamps();

            $table->foreign('batch_id')->references('id')->on('production_batches')->onDelete('cascade');
            $table->foreign('container_id')->references('id')->on('batch_containers')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_routing_logs');
        Schema::dropIfExists('production_batches');
        Schema::dropIfExists('batch_containers');
    }
};
