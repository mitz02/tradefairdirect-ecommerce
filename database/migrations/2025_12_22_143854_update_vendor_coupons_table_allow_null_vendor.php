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
        Schema::table('vendor_coupons', function (Blueprint $table) {
            // Drop the foreign key constraint first
            $table->dropForeign(['vendor_id']);
            // Make vendor_id nullable for platform-wide coupons (admin coupons)
            $table->foreignId('vendor_id')->nullable()->change();
            // Re-add foreign key constraint
            $table->foreign('vendor_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_coupons', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            // Revert to non-nullable
            $table->foreignId('vendor_id')->nullable(false)->change();
            $table->foreign('vendor_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
