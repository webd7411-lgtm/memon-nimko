<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id')->nullable()->change();
            $table->foreignId('customer_id')
                ->nullable()
                ->after('vendor_id')
                ->constrained('customers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('purchases')->whereNotNull('customer_id')->exists()) {
            throw new RuntimeException('Cannot remove customer purchases while customer-linked purchases exist.');
        }

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->unsignedBigInteger('vendor_id')->nullable(false)->change();
        });
    }
};
