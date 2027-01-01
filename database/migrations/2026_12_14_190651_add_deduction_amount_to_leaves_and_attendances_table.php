<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['leaves', 'attendances'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'deduction_amount')) {
                    $table->decimal('deduction_amount', 12, 2)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['leaves', 'attendances'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'deduction_amount')) {
                    $table->dropColumn('deduction_amount');
                }
            });
        }
    }
};
