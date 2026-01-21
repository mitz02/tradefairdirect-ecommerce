<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('guest_token')->unique(); // Secure hashed token identifier
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('email')->nullable(); // Collected at checkout
            $table->string('phone')->nullable(); // Collected at checkout
            $table->timestamp('last_activity')->nullable();
            $table->timestamp('expires_at')->nullable(); // Auto-expire after 30 days
            $table->timestamps();
            
            $table->index('guest_token');
            $table->index('email');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_sessions');
    }
};
