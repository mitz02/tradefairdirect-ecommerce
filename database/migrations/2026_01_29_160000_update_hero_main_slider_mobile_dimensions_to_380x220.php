<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations. Set main homepage left slider (HERO_MAIN_SLIDER) mobile dimensions to 380×220.
     */
    public function up(): void
    {
        if (!Schema::hasTable('banner_slots')) {
            return;
        }
        DB::table('banner_slots')
            ->where('code', 'HERO_MAIN_SLIDER')
            ->update([
                'mobile_width_min' => 380,
                'mobile_width_max' => 380,
                'mobile_height_min' => 220,
                'mobile_height_max' => 220,
            ]);
    }

    /**
     * Reverse the migrations. Restore previous mobile range (360-540 × 240-360).
     */
    public function down(): void
    {
        if (!Schema::hasTable('banner_slots')) {
            return;
        }
        DB::table('banner_slots')
            ->where('code', 'HERO_MAIN_SLIDER')
            ->update([
                'mobile_width_min' => 360,
                'mobile_width_max' => 540,
                'mobile_height_min' => 240,
                'mobile_height_max' => 360,
            ]);
    }
};
