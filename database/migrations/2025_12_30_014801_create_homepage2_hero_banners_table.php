<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('homepage2_hero_banners', function (Blueprint $table) {
            $table->id();
            
            // Main Hero Banner (Left Side)
            $table->string('main_banner_image')->nullable();
            $table->string('main_banner_title')->nullable();
            $table->string('main_banner_subtitle')->nullable();
            $table->string('main_banner_discount')->nullable();
            $table->string('main_banner_brand')->nullable();
            $table->string('main_banner_button_text')->default('Shop Now');
            $table->string('main_banner_button_link')->nullable();
            $table->string('main_banner_button_bg_color')->default('#FCD34D'); // yellow-400
            $table->string('main_banner_button_text_color')->default('#000000'); // black
            
            // Side Banner 1 (Right Top)
            $table->string('side_banner_1_image')->nullable();
            $table->string('side_banner_1_title')->nullable();
            $table->string('side_banner_1_description')->nullable();
            $table->string('side_banner_1_discount')->nullable();
            $table->string('side_banner_1_button_text')->default('Shop Now');
            $table->string('side_banner_1_button_link')->nullable();
            $table->string('side_banner_1_button_bg_color')->default('#FCD34D'); // yellow-400
            $table->string('side_banner_1_button_text_color')->default('#000000'); // black
            
            // Side Banner 2 (Right Bottom)
            $table->string('side_banner_2_image')->nullable();
            $table->string('side_banner_2_title')->nullable();
            $table->string('side_banner_2_description')->nullable();
            $table->string('side_banner_2_discount')->nullable();
            $table->string('side_banner_2_button_text')->default('Shop Now');
            $table->string('side_banner_2_button_link')->nullable();
            $table->string('side_banner_2_button_bg_color')->default('#FCD34D'); // yellow-400
            $table->string('side_banner_2_button_text_color')->default('#000000'); // black
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('homepage2_hero_banners');
    }
};
