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
        if (!Schema::hasTable('distributor_vendors')) {
            Schema::create('distributor_vendors', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('distributor_id')->index();
                $table->string('name');
                $table->string('company_name')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->decimal('opening_balance', 15, 2)->default(0.00);
                $table->decimal('current_balance', 15, 2)->default(0.00);
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('distributor_purchases')) {
            Schema::create('distributor_purchases', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_no')->unique();
                $table->unsignedBigInteger('distributor_id')->index();
                $table->unsignedBigInteger('distributor_vendor_id')->index();
                $table->date('purchase_date');
                $table->decimal('subtotal', 15, 2)->default(0.00);
                $table->decimal('discount', 15, 2)->default(0.00);
                $table->decimal('extra_cost', 15, 2)->default(0.00);
                $table->decimal('grand_total', 15, 2)->default(0.00);
                $table->decimal('paid_amount', 15, 2)->default(0.00);
                $table->decimal('due_amount', 15, 2)->default(0.00);
                $table->string('payment_type', 20)->default('credit'); // cash, credit, partial
                $table->unsignedBigInteger('account_id')->nullable()->index();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('distributor_purchase_items')) {
            Schema::create('distributor_purchase_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('distributor_purchase_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('variant_id')->nullable()->index();
                $table->decimal('qty', 15, 2)->default(0.00);
                $table->decimal('unit_price', 15, 2)->default(0.00);
                $table->decimal('discount', 15, 2)->default(0.00); // per-unit discount
                $table->decimal('subtotal', 15, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('distributor_vendor_ledgers')) {
            Schema::create('distributor_vendor_ledgers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('distributor_id')->index();
                $table->unsignedBigInteger('distributor_vendor_id')->index();
                $table->date('date');
                $table->string('type', 30); // opening, purchase, payment, adjustment, purchase_delete
                $table->string('reference_no')->nullable();
                $table->unsignedBigInteger('account_id')->nullable()->index();
                $table->text('description')->nullable();
                $table->decimal('debit', 15, 2)->default(0.00);  // Decreases payable (payment made / reversal)
                $table->decimal('credit', 15, 2)->default(0.00); // Increases payable (purchase bill)
                $table->decimal('balance', 15, 2)->default(0.00);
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
        Schema::dropIfExists('distributor_vendor_ledgers');
        Schema::dropIfExists('distributor_purchase_items');
        Schema::dropIfExists('distributor_purchases');
        Schema::dropIfExists('distributor_vendors');
    }
};
