<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Update shop coordinates to correct location: 6.4666°N, 3.2533°E (Lagos, Nigeria)
     */
    public function up(): void
    {
        DB::table('shipping_settings')->update([
            'shop_latitude' => 6.4666,
            'shop_longitude' => 3.2533,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('shipping_settings')->update([
            'shop_latitude' => 10.5150,
            'shop_longitude' => 7.4300,
            'updated_at' => now(),
        ]);
    }
};
