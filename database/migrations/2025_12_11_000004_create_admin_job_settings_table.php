<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_job_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('job_posting_is_paid')->default(false);
            $table->decimal('job_posting_price', 10, 2)->default(0.00);
            $table->integer('max_buyer_files')->default(5);
            $table->json('allowed_file_types')->nullable(); // ['pdf', 'doc', 'docx', 'txt']
            $table->timestamps();
        });
        
        // Insert default settings
        \Illuminate\Support\Facades\DB::table('admin_job_settings')->insert([
            'job_posting_is_paid' => false,
            'job_posting_price' => 0.00,
            'max_buyer_files' => 5,
            'allowed_file_types' => json_encode(['pdf', 'doc', 'docx', 'txt']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_job_settings');
    }
};

