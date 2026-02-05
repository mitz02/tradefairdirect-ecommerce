<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_section_banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homepage_section_id')->constrained('homepage_sections')->cascadeOnDelete();
            $table->foreignId('vendor_banner_id')->constrained('vendor_banners')->cascadeOnDelete();
            $table->string('position', 16); // 'single' (one_column) | 'left' | 'right' (two_column)
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['homepage_section_id', 'position'], 'homepage_section_banners_section_position_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_section_banners');
    }
};
