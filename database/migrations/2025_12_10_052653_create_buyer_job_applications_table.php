<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('job_id')->constrained('vendor_jobs')->onDelete('cascade');
            $table->string('resume_path')->nullable();
            $table->text('cover_letter')->nullable();
            $table->json('application_data')->nullable(); // Additional form fields
            $table->enum('status', ['pending', 'reviewed', 'accepted', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            
            $table->index('buyer_id');
            $table->index('job_id');
            $table->index('status');
            $table->unique(['buyer_id', 'job_id']); // One application per buyer per job
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_job_applications');
    }
};
