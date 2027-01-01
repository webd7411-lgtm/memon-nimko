<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['purchases', 'inward_gatepasses'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'is_checked')) {
                    $table->boolean('is_checked')->default(false);
                }
                if (!Schema::hasColumn($tableName, 'checked_by')) {
                    $table->unsignedBigInteger('checked_by')->nullable();
                }
                if (!Schema::hasColumn($tableName, 'checked_at')) {
                    $table->timestamp('checked_at')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['purchases', 'inward_gatepasses'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $cols = array_filter(
                    ['is_checked', 'checked_by', 'checked_at'],
                    fn ($col) => Schema::hasColumn($tableName, $col)
                );
                if (!empty($cols)) {
                    $table->dropColumn(array_values($cols));
                }
            });
        }
    }
};
