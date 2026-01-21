<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_otp_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->index();
            $table->string('email')->nullable()->index();
            $table->string('otp', 6);
            $table->enum('type', ['registration', 'login', 'password_reset'])->default('registration');
            $table->boolean('is_verified')->default(false);
            $table->integer('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            
            $table->index(['phone', 'otp', 'is_verified']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_otp_verifications');
    }
};
