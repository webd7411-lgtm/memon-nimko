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
            if (!Schema::hasColumn('payrolls', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->default(0)->after('net_salary');
            }
            if (!Schema::hasColumn('payrolls', 'due_amount')) {
                $table->decimal('due_amount', 12, 2)->default(0)->after('paid_amount');
            }
        });

        DB::statement("ALTER TABLE payrolls MODIFY COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'generated'");

        DB::table('payrolls')->where('payment_status', 'paid')->update([
            'paid_amount' => DB::raw('net_salary'),
            'due_amount' => 0,
        ]);
        DB::table('payrolls')->where('payment_status', 'generated')->update([
            'paid_amount' => 0,
            'due_amount' => DB::raw('net_salary'),
        ]);
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $cols = array_filter(['paid_amount', 'due_amount'], fn ($c) => Schema::hasColumn('payrolls', $c));
            if (!empty($cols)) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
