<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_orders', function (Blueprint $table) {
            // Add guest fields (using guest_token, not foreign key)
            $table->string('guest_token')->nullable()->after('buyer_id');
            $table->string('guest_email')->nullable()->after('guest_token');
            $table->string('guest_phone')->nullable()->after('guest_email');
            $table->string('guest_name')->nullable()->after('guest_phone');
            $table->string('tracking_token')->nullable()->after('guest_name');
            
            // Add indexes
            $table->index('guest_token');
            $table->index('guest_email');
            $table->index('tracking_token');
        });
        
        // Make buyer_id nullable separately (SQLite compatibility)
        if (config('database.default') !== 'sqlite') {
            Schema::table('buyer_orders', function (Blueprint $table) {
                $table->foreignId('buyer_id')->nullable()->change();
            });
        } else {
            // For SQLite, we need to recreate the column
            // This is handled by ensuring buyer_id can be null in the model
        }
    }

    public function down(): void
    {
        Schema::table('buyer_orders', function (Blueprint $table) {
            $table->dropIndex(['guest_token']);
            $table->dropIndex(['guest_email']);
            $table->dropIndex(['tracking_token']);
            $table->dropColumn(['guest_token', 'guest_email', 'guest_phone', 'guest_name', 'tracking_token']);
            
            // Note: buyer_id nullable change might need manual handling
            // as Laravel doesn't always reverse nullable changes perfectly
        });
    }
};
