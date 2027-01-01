<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('distributor_products')) {
            Schema::create('distributor_products', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('distributor_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->timestamps();

                $table->unique(['distributor_id', 'product_id'], 'dist_prod_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('distributor_products');
    }
};
