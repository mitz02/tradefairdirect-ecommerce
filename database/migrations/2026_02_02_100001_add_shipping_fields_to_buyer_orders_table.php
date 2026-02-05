<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_orders', function (Blueprint $table) {
            $table->decimal('delivery_lat', 10, 8)->nullable()->after('shipping_address');
            $table->decimal('delivery_lng', 11, 8)->nullable()->after('delivery_lat');
            $table->decimal('distance_km', 10, 2)->nullable()->after('delivery_lng');
            $table->string('estimated_delivery_time', 100)->nullable()->after('distance_km');
        });
    }

    public function down(): void
    {
        Schema::table('buyer_orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_lat', 'delivery_lng', 'distance_km', 'estimated_delivery_time']);
        });
    }
};
