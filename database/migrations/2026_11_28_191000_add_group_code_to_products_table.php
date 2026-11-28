<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'group_code')) {
                $table->string('group_code', 255)->nullable()->after('barcode_path')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'group_code')) {
                $table->dropIndex(['group_code']);
                $table->dropColumn('group_code');
            }
        });
    }
};
