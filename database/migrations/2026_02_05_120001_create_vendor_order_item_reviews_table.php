<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_order_item_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('buyer_orders')->onDelete('cascade');
            $table->foreignId('order_item_id')->constrained('buyer_order_items')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('vendor_products')->onDelete('cascade');
            $table->integer('rating')->unsigned(); // 1-5 stars
            $table->text('review')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'order_item_id']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_order_item_reviews');
    }
};
