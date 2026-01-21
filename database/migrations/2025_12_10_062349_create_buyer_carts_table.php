<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('vendor_products')->onDelete('cascade');
            $table->foreignId('variation_id')->nullable()->constrained('vendor_product_variations')->onDelete('cascade');
            $table->integer('quantity')->default(1);
            $table->timestamps();
            
            $table->index('buyer_id');
            $table->index('product_id');
            $table->unique(['buyer_id', 'product_id', 'variation_id']); // One cart item per product/variation combination
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_carts');
    }
};
