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
        Schema::create('ai_search_logs', function (Blueprint $table) {
            $table->id();
            $table->string('original_query', 64); // SHA256 hash (64 chars)
            $table->string('provider')->nullable(); // openai, anthropic, fallback
            $table->json('parsed_result')->nullable(); // Only safe metrics, no raw data
            $table->decimal('confidence', 3, 2)->nullable();
            $table->string('status')->default('success'); // success, error, low_confidence, fallback
            $table->string('error_message', 255)->nullable(); // Truncated
            $table->integer('response_time_ms')->nullable();
            $table->string('user_ip', 64)->nullable(); // SHA256 hash
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('results_count')->nullable();
            $table->timestamps();
            
            $table->index('original_query'); // Index hash for lookups
            $table->index('status');
            $table->index('created_at');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_search_logs');
    }
};
