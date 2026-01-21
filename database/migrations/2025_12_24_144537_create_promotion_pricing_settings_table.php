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
        Schema::create('promotion_pricing_settings', function (Blueprint $table) {
            $table->id();
            $table->enum('duration_type', ['week', 'month'])->default('week');
            $table->integer('duration_value')->default(1); // 1, 2, etc.
            $table->decimal('price', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();
            
            $table->unique(['duration_type', 'duration_value']);
            $table->index('is_active');
        });
        
        // Insert default pricing tiers
        \Illuminate\Support\Facades\DB::table('promotion_pricing_settings')->insert([
            ['duration_type' => 'week', 'duration_value' => 1, 'price' => 5000.00, 'is_active' => true, 'display_order' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['duration_type' => 'week', 'duration_value' => 2, 'price' => 10000.00, 'is_active' => true, 'display_order' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['duration_type' => 'month', 'duration_value' => 1, 'price' => 20000.00, 'is_active' => true, 'display_order' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotion_pricing_settings');
    }
};
