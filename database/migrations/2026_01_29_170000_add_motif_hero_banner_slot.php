<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations. Add MOTIF_HERO slot for vendor storefront hero (desktop 1200×550, mobile 380×220).
     */
    public function up(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
            return;
        }
        if (DB::table('banner_slots')->where('code', 'MOTIF_HERO')->exists()) {
            return;
        }
        $slotId = DB::table('banner_slots')->insertGetId([
            'name' => 'Motif Storefront Hero',
            'code' => 'MOTIF_HERO',
            'description' => 'Hero slider on your Motif theme storefront. Design in Banner Customizer, then activate in Storefront Settings. No payment required.',
            'desktop_width_min' => 1200,
            'desktop_width_max' => 1200,
            'desktop_height_min' => 550,
            'desktop_height_max' => 550,
            'mobile_width_min' => 380,
            'mobile_width_max' => 380,
            'mobile_height_min' => 220,
            'mobile_height_max' => 220,
            'display_order' => 10,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if (\Illuminate\Support\Facades\Schema::hasTable('banner_slot_pricings')) {
            DB::table('banner_slot_pricings')->insert([
                'banner_slot_id' => $slotId,
                'duration_days' => 365,
                'price' => 0,
                'is_active' => true,
                'display_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
            return;
        }
        $id = DB::table('banner_slots')->where('code', 'MOTIF_HERO')->value('id');
        if ($id && \Illuminate\Support\Facades\Schema::hasTable('banner_slot_pricings')) {
            DB::table('banner_slot_pricings')->where('banner_slot_id', $id)->delete();
        }
        DB::table('banner_slots')->where('code', 'MOTIF_HERO')->delete();
    }
};
