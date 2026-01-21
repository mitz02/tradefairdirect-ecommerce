<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('buyer_orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('vendor_products')->onDelete('cascade');
            $table->foreignId('variation_id')->nullable()->constrained('vendor_product_variations')->onDelete('set null');
            $table->string('product_name');
            $table->string('product_sku');
            $table->integer('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('total_price', 15, 2);
            $table->json('product_data')->nullable(); // Snapshot of product at time of order
            $table->timestamps();
            
            $table->index('order_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_order_items');
    }
};
