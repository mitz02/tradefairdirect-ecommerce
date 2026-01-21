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
        // Change payment_status from enum to string to allow 'refunded' status
        // This works for both SQLite and MySQL/PostgreSQL
        Schema::table('vendor_banners', function (Blueprint $table) {
            // For SQLite, we need to drop and recreate, but Laravel handles this
            // by detecting the driver. For MySQL/PostgreSQL, we can use change()
            if (\Illuminate\Support\Facades\DB::getDriverName() === 'sqlite') {
                // SQLite: Drop column and add new one
                $table->dropColumn('payment_status');
            }
        });
        
        Schema::table('vendor_banners', function (Blueprint $table) {
            if (\Illuminate\Support\Facades\DB::getDriverName() === 'sqlite') {
                $table->string('payment_status')->default('pending');
            } else {
                $table->string('payment_status')->default('pending')->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to enum (only works for MySQL/PostgreSQL)
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite') {
            Schema::table('vendor_banners', function (Blueprint $table) {
                $table->enum('payment_status', ['pending', 'paid'])->default('pending')->change();
            });
        }
    }
};
