<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('payrolls', 'present_days')) {
                $table->decimal('present_days', 5, 1)->default(0)->after('gross_salary');
            }
            if (!Schema::hasColumn('payrolls', 'earned_salary')) {
                $table->decimal('earned_salary', 12, 2)->default(0)->after('present_days');
            }
        });

        DB::table('payrolls')->where('earned_salary', 0)->update([
            'earned_salary' => DB::raw('gross_salary'),
        ]);
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $cols = array_filter(['present_days', 'earned_salary'], fn ($c) => Schema::hasColumn('payrolls', $c));
            if (!empty($cols)) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
