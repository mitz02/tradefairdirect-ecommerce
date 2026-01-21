<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banner_slots', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('desktop_width_min')->nullable();
            $table->unsignedInteger('desktop_width_max')->nullable();
            $table->unsignedInteger('desktop_height_min')->nullable();
            $table->unsignedInteger('desktop_height_max')->nullable();
            $table->unsignedInteger('mobile_width_min')->nullable();
            $table->unsignedInteger('mobile_width_max')->nullable();
            $table->unsignedInteger('mobile_height_min')->nullable();
            $table->unsignedInteger('mobile_height_max')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        DB::table('banner_slots')->insert([
            [
                'name' => 'Main Hero Slider (Large Banner)',
                'code' => 'HERO_MAIN_SLIDER',
                'description' => 'Large prominent slider banner on the left side of homepage hero section. Requires both desktop and mobile versions.',
                'desktop_width_min' => 800,
                'desktop_width_max' => 1200,
                'desktop_height_min' => 350,
                'desktop_height_max' => 550,
                'mobile_width_min' => 360,
                'mobile_width_max' => 540,
                'mobile_height_min' => 240,
                'mobile_height_max' => 360,
                'display_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Hero Right Side - Top Banner',
                'code' => 'HERO_SIDE_TOP',
                'description' => 'Smaller promotional banner in the top right corner of the hero section.',
                'desktop_width_min' => 300,
                'desktop_width_max' => 500,
                'desktop_height_min' => 200,
                'desktop_height_max' => 280,
                'mobile_width_min' => null,
                'mobile_width_max' => null,
                'mobile_height_min' => null,
                'mobile_height_max' => null,
                'display_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Hero Right Side - Bottom Banner',
                'code' => 'HERO_SIDE_BOTTOM',
                'description' => 'Smaller promotional banner in the bottom right corner of the hero section.',
                'desktop_width_min' => 300,
                'desktop_width_max' => 500,
                'desktop_height_min' => 200,
                'desktop_height_max' => 280,
                'mobile_width_min' => null,
                'mobile_width_max' => null,
                'mobile_height_min' => null,
                'mobile_height_max' => null,
                'display_order' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_slots');
    }
};

