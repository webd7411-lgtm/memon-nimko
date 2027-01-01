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
        if (!Schema::hasTable('distributor_employees')) {
            Schema::create('distributor_employees', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('distributor_id')->index();
                $table->string('employee_code')->unique();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->string('cnic')->nullable();
                $table->string('designation')->nullable();
                $table->decimal('salary', 15, 2)->default(0.00);
                $table->date('joining_date')->nullable();
                $table->text('address')->nullable();
                $table->string('status', 20)->default('active');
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
        Schema::dropIfExists('distributor_employees');
    }
};
