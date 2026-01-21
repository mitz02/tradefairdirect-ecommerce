<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_user_id')->constrained('logistics_users')->onDelete('cascade');
            $table->foreignId('logistics_order_id')->nullable()->constrained('logistics_orders')->onDelete('set null');
            
            $table->string('type'); // new_order, price_confirmed, delivery_update, rating_received, payout_approved, dispute_alert
            $table->string('title');
            $table->text('message');
            $table->string('action_url')->nullable();
            
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->boolean('email_sent')->default(false);
            $table->boolean('sms_sent')->default(false);
            
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index('logistics_user_id');
            $table->index('is_read');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_notifications');
    }
};
