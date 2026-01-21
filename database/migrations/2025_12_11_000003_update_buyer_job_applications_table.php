<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_job_applications', function (Blueprint $table) {
            $table->json('selected_files')->nullable()->after('resume_path'); // Array of file IDs that buyer selected
            $table->json('application_files')->nullable()->after('selected_files'); // Array of file paths submitted with application
        });
    }

    public function down(): void
    {
        Schema::table('buyer_job_applications', function (Blueprint $table) {
            $table->dropColumn(['selected_files', 'application_files']);
        });
    }
};

