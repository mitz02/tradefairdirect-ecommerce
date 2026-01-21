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
        if (Schema::hasTable('guest_sessions')) {
            // Only run if table exists (for existing installations)
            if (Schema::hasColumn('guest_sessions', 'session_id')) {
                Schema::table('guest_sessions', function (Blueprint $table) {
                    // Rename session_id to guest_token if it exists
                    $table->renameColumn('session_id', 'guest_token');
                    
                    // Remove user conversion fields (no longer needed)
                    if (Schema::hasColumn('guest_sessions', 'converted_to_user')) {
                        $table->dropColumn('converted_to_user');
                    }
                    if (Schema::hasColumn('guest_sessions', 'user_id')) {
                        $table->dropForeign(['user_id']);
                        $table->dropColumn('user_id');
                    }
                });
            }
        }
        
        if (Schema::hasTable('buyer_orders')) {
            Schema::table('buyer_orders', function (Blueprint $table) {
                // Rename guest_session_id to guest_token if it exists
                if (Schema::hasColumn('buyer_orders', 'guest_session_id')) {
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
            if (Schema::hasColumn('buyer_orders', 'tracking_token')) {
                $table->dropIndex(['tracking_token']);
                $table->dropColumn('tracking_token');
            }
            
            if (Schema::hasColumn('buyer_orders', 'guest_token')) {
                $table->dropIndex(['guest_token']);
                $table->renameColumn('guest_token', 'guest_session_id');
                $table->foreignId('guest_session_id')->nullable()->change();
                $table->foreign('guest_session_id')->references('id')->on('guest_sessions')->nullOnDelete();
                $table->index('guest_session_id');
            }
        });

        Schema::table('guest_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('guest_sessions', 'guest_token')) {
                $table->dropIndex(['guest_token']);
                $table->renameColumn('guest_token', 'session_id');
            }
            
            if (!Schema::hasColumn('guest_sessions', 'converted_to_user')) {
                $table->boolean('converted_to_user')->default(false);
            }
            if (!Schema::hasColumn('guest_sessions', 'user_id')) {
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            }
            
            $table->index('session_id');
        });
    }
};
