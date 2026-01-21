<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // This migration is now a no-op since we're creating tables correctly from the start
        // It's kept for backward compatibility if migrations were already run
        if (Schema::hasTable('buyer_orders')) {
            Schema::table('buyer_orders', function (Blueprint $table) {
                // Only rename if guest_session_id exists (for existing installations)
                if (Schema::hasColumn('buyer_orders', 'guest_session_id') && !Schema::hasColumn('buyer_orders', 'guest_token')) {
                    // Drop foreign key first
                    $table->dropForeign(['guest_session_id']);
                    $table->dropIndex(['guest_session_id']);
                    
                    // Rename column
                    $table->renameColumn('guest_session_id', 'guest_token');
                    
                    // Change to string (no longer foreign key)
                    $table->string('guest_token')->nullable()->change();
                    
                    // Add index
                    $table->index('guest_token');
                }
                
                // Add tracking_token if it doesn't exist
                if (!Schema::hasColumn('buyer_orders', 'tracking_token')) {
                    $table->string('tracking_token')->nullable()->after('guest_token');
                    $table->index('tracking_token');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('buyer_orders', function (Blueprint $table) {
            $table->renameColumn('guest_token', 'guest_session_id');
            $table->dropColumn('tracking_token');
            $table->dropIndex(['guest_token']);
            $table->dropIndex(['tracking_token']);
            $table->foreign('guest_session_id')->references('id')->on('guest_sessions')->nullOnDelete();
            $table->index('guest_session_id');
        });
    }
};
