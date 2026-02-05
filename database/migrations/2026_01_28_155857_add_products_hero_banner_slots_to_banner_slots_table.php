<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add Products Hero Banner Slot 1
        DB::table('banner_slots')->insert([
            [
                'name' => 'Products Hero Banner Slot 1',
                'code' => 'PRODUCTS_HERO_BANNER_1',
                'description' => 'Hero section banner for products page. Desktop: 1400 × 288px, Mobile: 300-500 × 200-280px',
                'desktop_width_min' => 1400,
                'desktop_width_max' => 1400,
                'desktop_height_min' => 288,
                'desktop_height_max' => 288,
                'mobile_width_min' => 300,
                'mobile_width_max' => 500,
                'mobile_height_min' => 200,
                'mobile_height_max' => 280,
                'is_active' => true,
                'display_order' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Add Products Hero Banner Slot 2
        DB::table('banner_slots')->insert([
            [
                'name' => 'Products Hero Banner Slot 2',
                'code' => 'PRODUCTS_HERO_BANNER_2',
                'description' => 'Hero section banner for products page. Desktop: 1400 × 288px, Mobile: 300-500 × 200-280px',
                'desktop_width_min' => 1400,
                'desktop_width_max' => 1400,
                'desktop_height_min' => 288,
                'desktop_height_max' => 288,
                'mobile_width_min' => 300,
                'mobile_width_max' => 500,
                'mobile_height_min' => 200,
                'mobile_height_max' => 280,
                'is_active' => true,
                'display_order' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('banner_slots')->where('code', 'PRODUCTS_HERO_BANNER_1')->delete();
        DB::table('banner_slots')->where('code', 'PRODUCTS_HERO_BANNER_2')->delete();
    }
};
