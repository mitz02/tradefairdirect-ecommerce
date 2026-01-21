<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('phone')->unique();
            $table->string('email')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            
            // KYC Documents
            $table->string('government_id_type')->nullable(); // NIN, Driver's License, etc.
            $table->string('government_id_number')->nullable();
            $table->string('government_id_file')->nullable(); // Path to uploaded file
            $table->string('profile_photo')->nullable();
            
            // Vehicle documentation
            $table->json('vehicle_documents')->nullable(); // Array of document paths
            
            // Delivery Coverage
            $table->enum('delivery_coverage', ['lagos_only', 'southwest', 'nationwide'])->default('lagos_only');
            
            // Wallet
            $table->decimal('wallet_balance', 15, 2)->default(0);
            $table->decimal('pending_balance', 15, 2)->default(0);
            $table->decimal('withdrawable_balance', 15, 2)->default(0);
            
            // Performance Metrics
            $table->integer('total_deliveries')->default(0);
            $table->integer('completed_deliveries')->default(0);
            $table->integer('cancelled_deliveries')->default(0);
            $table->decimal('success_rate', 5, 2)->default(0); // Percentage
            $table->decimal('average_rating', 3, 2)->default(0); // 0-5
            $table->integer('ranking_position')->nullable();
            
            // Settings
            $table->boolean('is_online')->default(false);
            $table->boolean('accepting_orders')->default(true);
            $table->json('settings')->nullable();
            
            // Admin Notes
            $table->text('admin_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('status');
            $table->index('is_online');
            $table->index('ranking_position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_users');
    }
};
