<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('production_leftovers', 'used_qty')) {
            Schema::table('production_leftovers', function (Blueprint $table) {
                $table->decimal('used_qty', 14, 3)->default(0)->after('qty');
            });

            DB::table('production_leftovers')
                ->where('status', 'reused')
                ->update(['used_qty' => DB::raw('qty')]);
        }

        if (!Schema::hasTable('production_leftover_usages')) {
            Schema::create('production_leftover_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('production_entry_id')->constrained('production_entries')->cascadeOnDelete();
                $table->foreignId('production_leftover_id')->constrained('production_leftovers')->cascadeOnDelete();
                $table->decimal('qty_used', 14, 3)->default(0);
                $table->string('unit', 30)->nullable();
                $table->string('notes', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();

                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('production_leftover_usages');

        if (Schema::hasColumn('production_leftovers', 'used_qty')) {
            Schema::table('production_leftovers', function (Blueprint $table) {
                $table->dropColumn('used_qty');
            });
        }
    }
};
