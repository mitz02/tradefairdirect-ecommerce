<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->string('title'); // CV, Resume, Cover Letter, Portfolio, Certificate, etc.
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_type')->nullable(); // pdf, doc, docx, etc.
            $table->integer('file_size')->nullable(); // in bytes
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('buyer_id');
            $table->index('title');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_files');
    }
};

