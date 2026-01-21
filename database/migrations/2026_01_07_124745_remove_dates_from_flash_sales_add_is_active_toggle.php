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
        // SQLite doesn't support dropping columns, so we need to recreate the table
        if (config('database.default') === 'sqlite') {
            // For SQLite, we'll add the new column and ignore the old ones
            Schema::table('flash_sales', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('is_featured');
            });
        } else {
            Schema::table('flash_sales', function (Blueprint $table) {
                // Remove date columns
                $table->dropColumn(['start_time', 'end_time']);
                
                // Add is_active toggle for admin control
                $table->boolean('is_active')->default(true)->after('is_featured');
                
                // Remove date indexes
                $table->dropIndex(['start_time']);
                $table->dropIndex(['end_time']);
                $table->dropIndex(['status', 'is_featured', 'start_time', 'end_time']);
            });
        }
        
        // Add new index for active flash sales (works for both)
        Schema::table('flash_sales', function (Blueprint $table) {
            $table->index(['status', 'is_active', 'is_featured']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flash_sales', function (Blueprint $table) {
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->dropColumn('is_active');
            
            $table->index('start_time');
            $table->index('end_time');
            $table->index(['status', 'is_featured', 'start_time', 'end_time']);
            $table->dropIndex(['status', 'is_active', 'is_featured']);
        });
    }
};
