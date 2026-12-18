<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('production_machines')) {
            Schema::create('production_machines', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name', 120);
                $table->string('code', 40)->nullable();
                $table->string('default_stage_code', 40)->nullable();
                $table->string('capacity_note', 120)->nullable();
                $table->string('status', 25)->default('active')->index();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('production_batches') && !Schema::hasColumn('production_batches', 'machine_id')) {
            Schema::table('production_batches', function (Blueprint $table) {
                $table->unsignedBigInteger('machine_id')->nullable()->index()->after('container_qty');
                $table->foreign('machine_id')
                    ->references('id')
                    ->on('production_machines')
                    ->onDelete('set null');
            });
        }

        if (Schema::hasTable('batch_routing_logs') && !Schema::hasColumn('batch_routing_logs', 'machine_id')) {
            Schema::table('batch_routing_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('machine_id')->nullable()->index()->after('container_qty');
                $table->foreign('machine_id')
                    ->references('id')
                    ->on('production_machines')
                    ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('batch_routing_logs') && Schema::hasColumn('batch_routing_logs', 'machine_id')) {
            Schema::table('batch_routing_logs', function (Blueprint $table) {
                $table->dropForeign(['machine_id']);
                $table->dropColumn('machine_id');
            });
        }

        if (Schema::hasTable('production_batches') && Schema::hasColumn('production_batches', 'machine_id')) {
            Schema::table('production_batches', function (Blueprint $table) {
                $table->dropForeign(['machine_id']);
                $table->dropColumn('machine_id');
            });
        }

        Schema::dropIfExists('production_machines');
    }
};
