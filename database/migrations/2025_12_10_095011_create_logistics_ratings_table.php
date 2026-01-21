<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_order_id')->constrained('logistics_orders')->onDelete('cascade');
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('logistics_user_id')->constrained('logistics_users')->onDelete('cascade');
            
            $table->integer('rating')->default(0); // 1-5
            $table->text('review')->nullable();
            
            // Rating Breakdown
            $table->integer('speed_rating')->nullable(); // 1-5
            $table->integer('professionalism_rating')->nullable(); // 1-5
            $table->integer('communication_rating')->nullable(); // 1-5
            
            $table->json('review_highlights')->nullable(); // Array of tags
            $table->json('review_images')->nullable(); // Photos if any
            
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            
            $table->index('logistics_user_id');
            $table->index('logistics_order_id');
            $table->index('rating');
            $table->unique(['logistics_order_id', 'buyer_id']); // One rating per order
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_ratings');
    }
};
