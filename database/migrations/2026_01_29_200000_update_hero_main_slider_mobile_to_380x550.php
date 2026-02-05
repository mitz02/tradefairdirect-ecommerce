<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations. Set main hero slider (HERO_MAIN_SLIDER) mobile dimensions to 380×550.
     */
    public function up(): void
    {
        DB::table('banner_slots')
            ->where('code', 'HERO_MAIN_SLIDER')
            ->update([
                'mobile_height_min' => 550,
                'mobile_height_max' => 550,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('banner_slots')
            ->where('code', 'HERO_MAIN_SLIDER')
            ->update([
                'mobile_height_min' => 220,
                'mobile_height_max' => 220,
            ]);
    }
};
