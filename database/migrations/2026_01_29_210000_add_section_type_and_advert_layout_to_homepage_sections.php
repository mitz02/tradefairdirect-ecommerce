<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->string('section_type', 32)->default('products')->after('layout'); // 'products' | 'advert_banner'
            $table->string('advert_layout', 32)->nullable()->after('section_type');   // 'one_column' | 'two_column' (when section_type = advert_banner)
        });
    }

    public function down(): void
    {
        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->dropColumn(['section_type', 'advert_layout']);
        });
    }
};
