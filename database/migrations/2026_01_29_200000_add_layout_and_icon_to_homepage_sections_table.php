<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->string('layout', 32)->default('trending')->after('sort_order'); // 'featured' | 'trending'
            $table->string('icon', 128)->nullable()->after('layout'); // e.g. 'bi bi-star' or image path
        });
    }

    public function down(): void
    {
        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->dropColumn(['layout', 'icon']);
        });
    }
};
