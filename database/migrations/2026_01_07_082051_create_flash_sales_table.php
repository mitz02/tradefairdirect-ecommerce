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
        Schema::create('flash_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('users')->onDelete('cascade'); // References users.id (vendor's user_id)
            $table->foreignId('product_id')->constrained('vendor_products')->onDelete('cascade');
            $table->decimal('flash_sale_price', 10, 2);
            $table->decimal('original_price', 10, 2); // Price at time of flash sale creation
            $table->decimal('discount_percentage', 5, 2); // Calculated discount percentage
            $table->integer('quantity_allocated'); // Quantity allocated for flash sale
            $table->integer('quantity_sold')->default(0); // Track sold quantity
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->enum('status', ['pending', 'approved', 'active', 'expired', 'rejected', 'paused'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('admins')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_featured')->default(false); // For homepage featuring
            $table->timestamps();
            
            // Indexes
            $table->index('vendor_id');
            $table->index('product_id');
            $table->index('status');
            $table->index('start_time');
            $table->index('end_time');
            $table->index(['product_id', 'status']); // For checking active flash sales per product
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flash_sales');
    }
};
