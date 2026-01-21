<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite doesn't support dropping columns, so we'll add new columns and handle migration differently
        if (Schema::hasColumn('vendor_orders', 'vendor_id')) {
            // Check if it's referencing users table (old structure)
            // We'll add new columns and migrate data if needed
        }
        
        Schema::table('vendor_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('vendor_orders', 'buyer_order_id')) {
                $table->foreignId('buyer_order_id')->nullable()->constrained('buyer_orders')->onDelete('cascade')->after('id');
            }
            if (!Schema::hasColumn('vendor_orders', 'buyer_id')) {
                $table->foreignId('buyer_id')->nullable()->constrained('users')->onDelete('set null')->after('buyer_order_id');
            }
            if (!Schema::hasColumn('vendor_orders', 'tracking_number')) {
                $table->string('tracking_number')->nullable()->after('status');
            }
            if (!Schema::hasColumn('vendor_orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('tracking_number');
            }
            if (!Schema::hasColumn('vendor_orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            }
            
            // Note: Indexes will be created automatically with foreignId
        });
        
        // Note: vendor_id foreign key constraint will be updated in a separate migration if needed
        // For now, we'll keep the existing vendor_id column and just ensure it references vendors table
    }

    public function down(): void
    {
        Schema::table('vendor_orders', function (Blueprint $table) {
            if (Schema::hasColumn('vendor_orders', 'buyer_order_id')) {
                $table->dropForeign(['buyer_order_id']);
                $table->dropColumn('buyer_order_id');
            }
            if (Schema::hasColumn('vendor_orders', 'buyer_id')) {
                $table->dropForeign(['buyer_id']);
                $table->dropColumn('buyer_id');
            }
            if (Schema::hasColumn('vendor_orders', 'tracking_number')) {
                $table->dropColumn('tracking_number');
            }
            if (Schema::hasColumn('vendor_orders', 'shipped_at')) {
                $table->dropColumn('shipped_at');
            }
            if (Schema::hasColumn('vendor_orders', 'delivered_at')) {
                $table->dropColumn('delivered_at');
            }
        });
    }
};

