<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_jobs', function (Blueprint $table) {
            $table->enum('salary_type', ['fixed', 'range', 'negotiable'])->default('negotiable');
            $table->decimal('salary_amount', 12, 2)->nullable();
            // Make salary_min and salary_max nullable if they aren't already
            $table->decimal('salary_min', 12, 2)->nullable()->change();
            $table->decimal('salary_max', 12, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('vendor_jobs', function (Blueprint $table) {
            $table->dropColumn(['salary_type', 'salary_amount']);
        });
    }
};
