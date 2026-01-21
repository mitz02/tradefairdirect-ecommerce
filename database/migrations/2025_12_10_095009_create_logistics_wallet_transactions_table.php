<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_user_id')->constrained('logistics_users')->onDelete('cascade');
            $table->foreignId('logistics_order_id')->nullable()->constrained('logistics_orders')->onDelete('set null');
            
            $table->enum('type', ['earning', 'withdrawal', 'refund', 'bonus', 'referral_bonus', 'penalty'])->default('earning');
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])->default('pending');
            
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_before', 15, 2);
            $table->decimal('balance_after', 15, 2);
            
            $table->string('description')->nullable();
            $table->string('reference')->unique()->nullable(); // Paystack reference, etc.
            $table->json('metadata')->nullable();
            
            // Withdrawal specific
            $table->enum('withdrawal_method', ['bank_transfer', 'paystack', 'manual'])->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_name')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            $table->index('logistics_user_id');
            $table->index('type');
            $table->index('status');
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_wallet_transactions');
    }
};
