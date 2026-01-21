<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('order_id')->nullable()->constrained('buyer_orders')->onDelete('cascade');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->onDelete('cascade');
            $table->foreignId('logistics_provider_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->enum('sender_type', ['buyer', 'vendor', 'logistics'])->default('buyer');
            $table->text('message');
            $table->json('attachments')->nullable(); // Array of image/file URLs
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->string('whatsapp_fallback_url')->nullable();
            $table->timestamps();
            
            $table->index('buyer_id');
            $table->index('order_id');
            $table->index(['buyer_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_messages');
    }
};
