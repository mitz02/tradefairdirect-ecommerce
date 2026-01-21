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
        Schema::table('admin_image_settings', function (Blueprint $table) {
            $table->integer('min_width')->default(400)->after('max_height');
            $table->integer('min_height')->default(400)->after('min_width');
        });
        
        // Update existing records with default min dimensions
        \Illuminate\Support\Facades\DB::table('admin_image_settings')
            ->update([
                'min_width' => 400,
                'min_height' => 400,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_image_settings', function (Blueprint $table) {
            $table->dropColumn(['min_width', 'min_height']);
        });
    }
};
