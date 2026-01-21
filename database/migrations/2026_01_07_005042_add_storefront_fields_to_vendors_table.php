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
        Schema::table('vendors', function (Blueprint $table) {
            $table->enum('store_design', ['default', 'eco_fresh', 'classic_grid', 'featured_hero', 'masonry_magazine'])
                ->default('default')
                ->after('store_logo');
            $table->string('accent_color', 7)->default('#F68B1E')->after('store_design');
            $table->string('banner', 255)->nullable()->after('accent_color');
            $table->string('store_slug', 255)->nullable()->unique()->after('store_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['store_design', 'accent_color', 'banner', 'store_slug']);
        });
    }
};
