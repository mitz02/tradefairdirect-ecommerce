<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_jobs', function (Blueprint $table) {
            $table->decimal('salary_min', 12, 2)->nullable()->after('required_file_types');
            $table->decimal('salary_max', 12, 2)->nullable()->after('salary_min');
            $table->string('salary_currency', 3)->default('NGN')->after('salary_max');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_jobs', function (Blueprint $table) {
            $table->dropColumn(['salary_min', 'salary_max', 'salary_currency']);
        });
    }
};
