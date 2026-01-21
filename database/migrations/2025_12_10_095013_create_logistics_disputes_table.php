<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_order_id')->constrained('logistics_orders')->onDelete('cascade');
            $table->foreignId('logistics_user_id')->constrained('logistics_users')->onDelete('cascade');
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            
            $table->enum('type', ['delivery_failed', 'damaged_product', 'wrong_address', 'payment_issue', 'other'])->default('other');
            $table->enum('status', ['open', 'investigating', 'resolved', 'closed'])->default('open');
            $table->enum('raised_by', ['buyer', 'logistics', 'vendor'])->default('buyer');
            
            $table->text('description');
            $table->json('evidence_photos')->nullable(); // Array of image paths
            $table->json('gps_data')->nullable(); // GPS coordinates if available
            $table->json('chat_logs')->nullable(); // Relevant chat messages
            
            // Resolution
            $table->text('resolution_notes')->nullable();
            $table->enum('resolution_type', ['refund', 'redelivery', 'partial_refund', 'no_action'])->nullable();
            $table->decimal('refund_amount', 15, 2)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            $table->index('logistics_order_id');
            $table->index('logistics_user_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_disputes');
    }
};
