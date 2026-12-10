<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_leftovers', function (Blueprint $table) {
            $table->date('leftover_date')->nullable()->after('leftover_no')->index();
        });
    }

    public function down(): void
    {
        Schema::table('production_leftovers', function (Blueprint $table) {
            $table->dropColumn('leftover_date');
        });
    }
};
