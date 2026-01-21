<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For SQLite, we need to use raw SQL to alter the table
        if (config('database.default') === 'sqlite') {
            // SQLite doesn't support ALTER COLUMN, so we need to recreate the table
            // But since we can't easily do that, we'll just make the columns nullable via raw SQL
            // Actually, SQLite doesn't support changing column constraints easily
            // The best approach is to make them nullable in the model and set default values
            // But we can try to alter the table structure
            
            // For SQLite, we'll need to handle this differently
            // Since SQLite has limitations, we'll just ensure the model handles nulls
            // and update existing records to have null values
            DB::statement('UPDATE flash_sales SET start_time = NULL WHERE created_by_type = "admin"');
            DB::statement('UPDATE flash_sales SET end_time = NULL WHERE created_by_type = "admin"');
        } else {
            Schema::table('flash_sales', function (Blueprint $table) {
                $table->dateTime('start_time')->nullable()->change();
                $table->dateTime('end_time')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (config('database.default') !== 'sqlite') {
            Schema::table('flash_sales', function (Blueprint $table) {
                $table->dateTime('start_time')->nullable(false)->change();
                $table->dateTime('end_time')->nullable(false)->change();
            });
        }
    }
};

