<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Reduce HOMEPAGE_ADVERT_ONE_COLUMN banner height by 2/6 (new height = 4/6 of original).
     * Original: Desktop 250-400px, Mobile 180-250px
     * New: Desktop 167-267px, Mobile 120-167px
     */
    public function up(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
            return;
        }

        DB::table('banner_slots')
            ->where('code', 'HOMEPAGE_ADVERT_ONE_COLUMN')
            ->update([
                'desktop_height_min' => 167,
                'desktop_height_max' => 267,
                'mobile_height_min' => 120,
                'mobile_height_max' => 167,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
            return;
        }

        DB::table('banner_slots')
            ->where('code', 'HOMEPAGE_ADVERT_ONE_COLUMN')
            ->update([
                'desktop_height_min' => 250,
                'desktop_height_max' => 400,
                'mobile_height_min' => 180,
                'mobile_height_max' => 250,
                'updated_at' => now(),
            ]);
    }
};
