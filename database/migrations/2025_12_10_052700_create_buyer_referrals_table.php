<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->string('referral_code')->unique();
            $table->foreignId('referred_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->integer('total_referrals')->default(0);
            $table->integer('successful_referrals')->default(0);
            $table->decimal('total_earnings', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('buyer_id');
            $table->index('referral_code');
            $table->index('referred_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_referrals');
    }
};
