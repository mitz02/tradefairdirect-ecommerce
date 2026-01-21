<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Basic", "Premium", "Enterprise"
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('monthly_price', 15, 2); // Monthly subscription price
            $table->integer('product_limit'); // Maximum number of products allowed
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0); // For ordering packages
            $table->json('features')->nullable(); // Additional features as JSON
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_packages');
    }
};
