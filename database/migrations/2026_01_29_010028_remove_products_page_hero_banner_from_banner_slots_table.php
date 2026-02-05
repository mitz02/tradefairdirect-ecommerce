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
        // Delete PRODUCTS_HERO_BANNER slot and its associated pricings
        DB::table('banner_slot_pricings')
            ->whereIn('banner_slot_id', function($query) {
                $query->select('id')
                    ->from('banner_slots')
                    ->where('code', 'PRODUCTS_HERO_BANNER');
            })
            ->delete();
            
        DB::table('banner_slots')
            ->where('code', 'PRODUCTS_HERO_BANNER')
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate PRODUCTS_HERO_BANNER slot
        $slotId = DB::table('banner_slots')->insertGetId([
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
        ]);
        
        // Recreate default pricings
        $defaultPricings = [
            ['duration_days' => 7, 'price' => 15000, 'display_order' => 1],
            ['duration_days' => 14, 'price' => 27000, 'display_order' => 2],
            ['duration_days' => 30, 'price' => 50000, 'display_order' => 3],
        ];
        
        foreach ($defaultPricings as $pricing) {
            DB::table('banner_slot_pricings')->insert(array_merge($pricing, [
                'banner_slot_id' => $slotId,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
};
