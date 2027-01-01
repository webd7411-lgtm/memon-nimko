<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('machine_running_items')) {
            Schema::create('machine_running_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->unsignedBigInteger('machine_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->string('stage_code', 40)->nullable();
                // running | transferred | removed
                $table->string('status', 20)->default('running')->index();
                $table->decimal('qty_produced', 15, 3)->nullable();
                $table->unsignedBigInteger('batch_id')->nullable()->index();
                $table->string('remarks', 500)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->unsignedBigInteger('started_by')->nullable();
                $table->unsignedBigInteger('ended_by')->nullable();
                $table->timestamps();

                $table->foreign('machine_id')->references('id')->on('production_machines')->onDelete('cascade');
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            });
        }

        // Cleanup: batches that already moved to another stage after being put on a machine
        // should no longer show on that machine's card.
        if (Schema::hasTable('production_batches') && Schema::hasColumn('production_batches', 'machine_id')) {
            $batches = DB::table('production_batches')->whereNotNull('machine_id')->get(['id', 'machine_id', 'current_stage']);
            foreach ($batches as $b) {
                $lastLog = DB::table('batch_routing_logs')
                    ->where('batch_id', $b->id)
                    ->where('qty_moved', '>', 0)
                    ->orderByDesc('id')
                    ->first();

                $movedAway = $lastLog
                    && $lastLog->from_stage
                    && $lastLog->from_stage !== $lastLog->to_stage
                    && !str_starts_with((string) $lastLog->remarks, 'Assigned to machine');

                if ($movedAway) {
                    DB::table('production_batches')->where('id', $b->id)->update(['machine_id' => null]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_running_items');
    }
};
