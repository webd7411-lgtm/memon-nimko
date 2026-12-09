<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_stages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('name', 100);
            $table->string('code', 40)->unique();
            $table->string('colour', 20)->default('#e2e8f0');
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->string('cost_type', 20)->nullable();
            $table->boolean('is_final')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['name' => 'Floor Hold / Bulk', 'code' => 'floor_hold', 'colour' => '#fef3c7', 'sort_order' => 1, 'cost_type' => 'other', 'is_final' => false],
            ['name' => 'Finishing', 'code' => 'finishing', 'colour' => '#e0f2fe', 'sort_order' => 2, 'cost_type' => 'finishing', 'is_final' => false],
            ['name' => 'Packing', 'code' => 'packing', 'colour' => '#ede9fe', 'sort_order' => 3, 'cost_type' => 'packing', 'is_final' => false],
            ['name' => 'Warehouse (Finished)', 'code' => 'warehouse', 'colour' => '#dcfce7', 'sort_order' => 4, 'cost_type' => null, 'is_final' => true],
        ];

        foreach ($rows as $row) {
            DB::table('production_stages')->insert($row + [
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('production_stages');
    }
};
