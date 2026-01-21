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
        Schema::create('admin_image_settings', function (Blueprint $table) {
            $table->id();
            $table->enum('size_unit', ['kb', 'mb'])->default('mb');
            $table->decimal('max_file_size', 10, 2)->default(5.0); // 5 MB default
            $table->integer('max_width')->default(1200); // pixels
            $table->integer('max_height')->default(1200); // pixels
            $table->decimal('compression_quality', 5, 2)->default(85.00); // 0-100
            $table->boolean('enable_compression')->default(true);
            $table->decimal('rejection_threshold_multiplier', 5, 2)->default(2.0); // Reject if 2x over limit
            $table->timestamps();
        });
        
        // Insert default settings
        \Illuminate\Support\Facades\DB::table('admin_image_settings')->insert([
            'size_unit' => 'mb',
            'max_file_size' => 5.0,
            'max_width' => 1200,
            'max_height' => 1200,
            'compression_quality' => 85.00,
            'enable_compression' => true,
            'rejection_threshold_multiplier' => 2.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_image_settings');
    }
};
