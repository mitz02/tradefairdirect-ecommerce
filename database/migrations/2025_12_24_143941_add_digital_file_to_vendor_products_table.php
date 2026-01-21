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
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->boolean('is_digital')->default(false)->after('type');
            $table->string('digital_file_path')->nullable()->after('is_digital');
            $table->string('digital_file_name')->nullable()->after('digital_file_path');
            $table->integer('digital_file_size')->nullable()->after('digital_file_name'); // in bytes
            $table->string('digital_file_mime_type')->nullable()->after('digital_file_size');
            $table->integer('download_limit')->nullable()->after('digital_file_mime_type'); // null = unlimited
            $table->integer('download_count')->default(0)->after('download_limit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->dropColumn([
                'is_digital',
                'digital_file_path',
                'digital_file_name',
                'digital_file_size',
                'digital_file_mime_type',
                'download_limit',
                'download_count',
            ]);
        });
    }
};
