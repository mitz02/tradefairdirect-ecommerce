<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_user_id')->constrained('logistics_users')->onDelete('cascade');
            $table->enum('vehicle_type', ['bike', 'keke', 'car', 'bus', 'truck', 'bicycle'])->default('bike');
            $table->string('plate_number')->nullable(); // Not required for bicycles
            $table->string('make')->nullable(); // e.g., Honda, Toyota
            $table->string('model')->nullable();
            $table->year('year')->nullable();
            $table->string('color')->nullable();
            
            // Vehicle Photos (max 3)
            $table->json('photos')->nullable(); // Array of image paths
            
            // Load Capacity
            $table->decimal('max_weight_kg', 10, 2)->nullable();
            $table->string('load_capacity_description')->nullable();
            
            // Status
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            $table->index('logistics_user_id');
            $table->index('vehicle_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_vehicles');
    }
};
