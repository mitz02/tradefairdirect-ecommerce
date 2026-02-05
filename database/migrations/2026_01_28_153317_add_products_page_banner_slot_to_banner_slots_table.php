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
        // Add Products Page Hero Banner slot
        DB::table('banner_slots')->insert([
            [
                'name' => 'Products Page Hero Banner',
                'code' => 'PRODUCTS_HERO_BANNER',
                'description' => 'Large promotional banner slider on the products listing page. Requires both desktop and mobile versions.',
                'desktop_width_min' => 1200,
                'desktop_width_max' => 1920,
                'desktop_height_min' => 208,
                'desktop_height_max' => 288,
                'mobile_width_min' => 360,
                'mobile_width_max' => 540,
                'mobile_height_min' => 208,
                'mobile_height_max' => 240,
                'is_active' => true,
                'display_order' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Update Top Right and Bottom Right banners to use single dimension for both desktop and mobile
        DB::table('banner_slots')
            ->where('code', 'HERO_SIDE_TOP')
            ->update([
                'mobile_width_min' => 300,
                'mobile_width_max' => 500,
                'mobile_height_min' => 200,
                'mobile_height_max' => 280,
                'updated_at' => now(),
            ]);

        DB::table('banner_slots')
            ->where('code', 'HERO_SIDE_BOTTOM')
            ->update([
                'mobile_width_min' => 300,
                'mobile_width_max' => 500,
                'mobile_height_min' => 200,
                'mobile_height_max' => 280,
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('banner_slots')->where('code', 'PRODUCTS_HERO_BANNER')->delete();

        // Revert Top Right and Bottom Right banners
        DB::table('banner_slots')
            ->where('code', 'HERO_SIDE_TOP')
            ->update([
                'mobile_width_min' => null,
                'mobile_width_max' => null,
                'mobile_height_min' => null,
                'mobile_height_max' => null,
            ]);

        DB::table('banner_slots')
            ->where('code', 'HERO_SIDE_BOTTOM')
            ->update([
                'mobile_width_min' => null,
                'mobile_width_max' => null,
                'mobile_height_min' => null,
                'mobile_height_max' => null,
            ]);
    }
};
