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
        // 1. Add area assignment & live GPS snapshot columns to users (Order Bookers)
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'assigned_areas')) {
                    $table->json('assigned_areas')->nullable()->after('distributor_id');
                }
                if (!Schema::hasColumn('users', 'last_lat')) {
                    $table->decimal('last_lat', 10, 7)->nullable()->after('assigned_areas');
                }
                if (!Schema::hasColumn('users', 'last_lng')) {
                    $table->decimal('last_lng', 10, 7)->nullable()->after('last_lat');
                }
                if (!Schema::hasColumn('users', 'last_seen_at')) {
                    $table->timestamp('last_seen_at')->nullable()->after('last_lng');
                }
                if (!Schema::hasColumn('users', 'is_tracking_active')) {
                    $table->boolean('is_tracking_active')->default(false)->after('last_seen_at');
                }
            });
        }

        // 2. Add GPS coordinates to distributor_customers (Registered Shops)
        if (Schema::hasTable('distributor_customers')) {
            Schema::table('distributor_customers', function (Blueprint $table) {
                if (!Schema::hasColumn('distributor_customers', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable()->after('address');
                }
                if (!Schema::hasColumn('distributor_customers', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
                }
            });
        }

        // 3. Add offline idempotency & GPS coordinates to distributor_shop_bookings
        if (Schema::hasTable('distributor_shop_bookings')) {
            Schema::table('distributor_shop_bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('distributor_shop_bookings', 'client_uuid')) {
                    $table->string('client_uuid', 64)->nullable()->unique()->after('booking_no');
                }
                if (!Schema::hasColumn('distributor_shop_bookings', 'booking_lat')) {
                    $table->decimal('booking_lat', 10, 7)->nullable()->after('notes');
                }
                if (!Schema::hasColumn('distributor_shop_bookings', 'booking_lng')) {
                    $table->decimal('booking_lng', 10, 7)->nullable()->after('booking_lat');
                }
            });
        }

        // 4. Create booker_locations table for live GPS tracking & route history
        if (!Schema::hasTable('booker_locations')) {
            Schema::create('booker_locations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('distributor_id')->nullable()->index();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->decimal('accuracy', 8, 2)->nullable();
                $table->decimal('speed', 8, 2)->nullable();
                $table->unsignedTinyInteger('battery_level')->nullable();
                $table->boolean('is_offline_sync')->default(false);
                $table->timestamp('recorded_at')->index();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booker_locations');

        if (Schema::hasTable('distributor_shop_bookings')) {
            Schema::table('distributor_shop_bookings', function (Blueprint $table) {
                foreach (['client_uuid', 'booking_lat', 'booking_lng'] as $col) {
                    if (Schema::hasColumn('distributor_shop_bookings', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('distributor_customers')) {
            Schema::table('distributor_customers', function (Blueprint $table) {
                foreach (['latitude', 'longitude'] as $col) {
                    if (Schema::hasColumn('distributor_customers', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['assigned_areas', 'last_lat', 'last_lng', 'last_seen_at', 'is_tracking_active'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
