<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('vendor_products')->onDelete('cascade');
            $table->foreignId('category_id')->constrained('vendor_categories')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['product_id', 'category_id']);
            $table->index('vendor_id');
            $table->index('product_id');
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_product_categories');
    }
};

