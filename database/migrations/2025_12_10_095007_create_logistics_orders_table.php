<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_order_id')->constrained('buyer_orders')->onDelete('cascade');
            $table->foreignId('logistics_user_id')->nullable()->constrained('logistics_users')->onDelete('set null');
            $table->foreignId('vehicle_id')->nullable()->constrained('logistics_vehicles')->onDelete('set null');
            
            // Order Details
            $table->string('order_number')->unique();
            $table->enum('status', ['new', 'accepted', 'picked_up', 'in_transit', 'near_delivery', 'delivered', 'completed', 'cancelled', 'rejected'])->default('new');
            
            // Locations
            $table->json('pickup_location'); // Vendor/shop address
            $table->json('delivery_location'); // Buyer address
            $table->decimal('estimated_distance_km', 10, 2)->nullable();
            $table->decimal('actual_distance_km', 10, 2)->nullable();
            
            // Product Info
            $table->text('product_description')->nullable();
            $table->decimal('estimated_weight_kg', 10, 2)->nullable();
            $table->json('product_images')->nullable();
            
            // Pricing
            $table->decimal('negotiated_price', 15, 2)->nullable();
            $table->decimal('platform_fee', 15, 2)->default(0);
            $table->decimal('logistics_earnings', 15, 2)->default(0);
            $table->enum('payment_status', ['pending', 'paid', 'released', 'refunded'])->default('pending');
            
            // Negotiation
            $table->text('negotiation_notes')->nullable();
            $table->timestamp('price_agreed_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('in_transit_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            
            // Tracking
            $table->json('gps_coordinates')->nullable(); // For future GPS tracking
            $table->text('delivery_notes')->nullable();
            $table->string('delivery_proof_image')->nullable();
            
            // Rejection
            $table->text('rejection_reason')->nullable();
            $table->timestamp('rejected_at')->nullable();
            
            $table->timestamps();
            
            $table->index('buyer_order_id');
            $table->index('logistics_user_id');
            $table->index('status');
            $table->index('order_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_orders');
    }
};
