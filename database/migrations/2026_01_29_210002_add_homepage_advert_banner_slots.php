<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
            return;
        }
        $maxOrder = (int) DB::table('banner_slots')->max('display_order');
        $order = $maxOrder + 1;

        $slots = [
            [
                'name' => 'Homepage Advert – One Column (Full Width)',
                'code' => 'HOMEPAGE_ADVERT_ONE_COLUMN',
                'description' => 'Single full-width banner for homepage advert sections (one column). Admin can set dimensions in Settings.',
                'desktop_width_min' => 1000,
                'desktop_width_max' => 1400,
                'desktop_height_min' => 250,
                'desktop_height_max' => 400,
                'mobile_width_min' => 360,
                'mobile_width_max' => 400,
                'mobile_height_min' => 180,
                'mobile_height_max' => 250,
                'display_order' => $order++,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Homepage Advert – Two Column (Left)',
                'code' => 'HOMEPAGE_ADVERT_TWO_COLUMN_LEFT',
                'description' => 'Left half of a two-column advert section on the homepage. Admin can set dimensions in Settings.',
                'desktop_width_min' => 500,
                'desktop_width_max' => 700,
                'desktop_height_min' => 250,
                'desktop_height_max' => 400,
                'mobile_width_min' => 175,
                'mobile_width_max' => 200,
                'mobile_height_min' => 180,
                'mobile_height_max' => 250,
                'display_order' => $order++,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Homepage Advert – Two Column (Right)',
                'code' => 'HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT',
                'description' => 'Right half of a two-column advert section on the homepage. Admin can set dimensions in Settings.',
                'desktop_width_min' => 500,
                'desktop_width_max' => 700,
                'desktop_height_min' => 250,
                'desktop_height_max' => 400,
                'mobile_width_min' => 175,
                'mobile_width_max' => 200,
                'mobile_height_min' => 180,
                'mobile_height_max' => 250,
                'display_order' => $order++,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($slots as $slot) {
            if (DB::table('banner_slots')->where('code', $slot['code'])->exists()) {
                continue;
            }
            DB::table('banner_slots')->insert($slot);
        }
    }

    public function down(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
            return;
        }
        DB::table('banner_slots')->whereIn('code', [
            'HOMEPAGE_ADVERT_ONE_COLUMN',
            'HOMEPAGE_ADVERT_TWO_COLUMN_LEFT',
            'HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT',
        ])->delete();
    }
};
