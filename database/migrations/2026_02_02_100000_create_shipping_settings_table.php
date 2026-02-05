<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_settings', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name')->default('Kaduna Plaza Tradefair');
            $table->string('shop_address')->default('Shop D 05, Kaduna Plaza Tradefair, Kaduna, Nigeria');
            $table->decimal('shop_latitude', 10, 8)->default(10.5150);
            $table->decimal('shop_longitude', 11, 8)->default(7.4300);
            $table->decimal('base_shipping_fee', 15, 2)->default(500);
            $table->decimal('price_per_km', 15, 2)->default(50);
            $table->decimal('max_delivery_radius_km', 10, 2)->default(100);
            $table->decimal('free_delivery_radius_km', 10, 2)->nullable();
            $table->boolean('shipping_enabled')->default(true);
            $table->integer('estimated_delivery_days_min')->default(1);
            $table->integer('estimated_delivery_days_max')->default(5);
            $table->timestamps();
        });

        // Seed default values
        DB::table('shipping_settings')->insert([
            'shop_name' => 'Kaduna Plaza Tradefair',
            'shop_address' => 'Shop D 05, Kaduna Plaza Tradefair, Kaduna, Nigeria',
            'shop_latitude' => 10.5150,
            'shop_longitude' => 7.4300,
            'base_shipping_fee' => 500,
            'price_per_km' => 50,
            'max_delivery_radius_km' => 100,
            'free_delivery_radius_km' => null,
            'shipping_enabled' => true,
            'estimated_delivery_days_min' => 1,
            'estimated_delivery_days_max' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_settings');
    }
};
