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
        if (!Schema::hasTable('distributor_employee_salaries')) {
            Schema::create('distributor_employee_salaries', function (Blueprint $table) {
                $table->id();
                $table->string('voucher_no')->unique();
                $table->unsignedBigInteger('distributor_id')->index();
                $table->unsignedBigInteger('distributor_employee_id')->index();
                $table->unsignedBigInteger('account_id')->index();
                $table->string('salary_month', 20); // e.g. 2026-12
                $table->date('payment_date');
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->string('payment_method', 50)->default('cash');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distributor_employee_salaries');
    }
};
