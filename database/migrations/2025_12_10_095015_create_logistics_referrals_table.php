<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_user_id')->constrained('logistics_users')->onDelete('cascade');
            $table->string('referral_code')->unique();
            $table->string('referral_link')->nullable();
            
            $table->integer('total_referrals')->default(0);
            $table->integer('successful_referrals')->default(0); // Completed 5+ deliveries
            $table->integer('pending_referrals')->default(0); // Registered but not completed 5 deliveries
            
            $table->decimal('total_earnings', 15, 2)->default(0);
            $table->decimal('pending_earnings', 15, 2)->default(0);
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('logistics_user_id');
            $table->index('referral_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_referrals');
    }
};
