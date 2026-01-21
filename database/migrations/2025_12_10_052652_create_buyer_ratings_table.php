<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('buyer_orders')->onDelete('cascade');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->onDelete('cascade');
            $table->foreignId('logistics_provider_id')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('rating_type', ['vendor', 'logistics', 'product'])->default('vendor');
            $table->integer('rating')->unsigned(); // 1-5 stars
            $table->text('review')->nullable();
            $table->json('media')->nullable(); // Array of image/video URLs
            $table->boolean('is_verified_purchase')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            
            $table->index('buyer_id');
            $table->index('vendor_id');
            $table->index('order_id');
            $table->index('rating_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_ratings');
    }
};
