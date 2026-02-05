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
        // Delete PRODUCTS_HERO_BANNER_2 slot and its associated pricings
        DB::table('banner_slot_pricings')
            ->whereIn('banner_slot_id', function($query) {
                $query->select('id')
                    ->from('banner_slots')
                    ->where('code', 'PRODUCTS_HERO_BANNER_2');
            })
            ->delete();
            
        DB::table('banner_slots')
            ->where('code', 'PRODUCTS_HERO_BANNER_2')
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate PRODUCTS_HERO_BANNER_2 slot
        $slotId = DB::table('banner_slots')->insertGetId([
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
