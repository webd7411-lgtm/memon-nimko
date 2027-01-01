<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('payrolls', 'absent_days')) {
                $table->unsignedInteger('absent_days')->default(0)->after('leave_deduction');
            }
            if (!Schema::hasColumn('payrolls', 'unpaid_leave_days')) {
                $table->unsignedInteger('unpaid_leave_days')->default(0)->after('absent_days');
            }
            if (!Schema::hasColumn('payrolls', 'payment_account_id')) {
                $table->unsignedBigInteger('payment_account_id')->nullable()->after('payment_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $cols = array_filter(
                ['absent_days', 'unpaid_leave_days', 'payment_account_id'],
                fn ($col) => Schema::hasColumn('payrolls', $col)
            );
            if (!empty($cols)) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
