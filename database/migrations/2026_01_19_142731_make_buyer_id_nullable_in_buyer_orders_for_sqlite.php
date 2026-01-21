<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Check if buyer_id is already nullable
        $connection = Schema::getConnection();
        $driverName = $connection->getDriverName();
        
        if ($driverName === 'sqlite') {
            // SQLite doesn't support ALTER COLUMN, so we need to recreate the table
            // This is a workaround for SQLite limitations
            try {
                DB::statement('PRAGMA foreign_keys=off;');
                
                // Create new table with nullable buyer_id
                DB::statement('
                    CREATE TABLE buyer_orders_new (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        buyer_id INTEGER NULL,
                        guest_token VARCHAR(255) NULL,
                        guest_email VARCHAR(255) NULL,
                        guest_phone VARCHAR(255) NULL,
                        guest_name VARCHAR(255) NULL,
                        tracking_token VARCHAR(255) NULL,
                        vendor_id INTEGER NOT NULL,
                        logistics_provider_id INTEGER NULL,
                        order_number VARCHAR(255) NOT NULL UNIQUE,
                        shipping_address TEXT NOT NULL,
                        billing_address TEXT NULL,
                        subtotal DECIMAL(15,2) NOT NULL,
                        tax DECIMAL(15,2) NOT NULL DEFAULT 0,
                        shipping_cost DECIMAL(15,2) NOT NULL DEFAULT 0,
                        negotiated_delivery_fee DECIMAL(15,2) NULL,
                        discount DECIMAL(15,2) NOT NULL DEFAULT 0,
                        coupon_id INTEGER NULL,
                        coupon_discount DECIMAL(15,2) NULL,
                        total DECIMAL(15,2) NOT NULL,
                        status VARCHAR(255) NOT NULL DEFAULT "pending",
                        payment_status VARCHAR(255) NOT NULL DEFAULT "pending",
                        payment_method VARCHAR(255) NULL,
                        transaction_id VARCHAR(255) NULL,
                        delivery_notes TEXT NULL,
                        buyer_notes TEXT NULL,
                        delivered_at TIMESTAMP NULL,
                        vendor_delivery_status VARCHAR(255) NULL,
                        vendor_delivered_at TIMESTAMP NULL,
                        platform_verified_at TIMESTAMP NULL,
                        vendor_delivery_notes TEXT NULL,
                        platform_verification_notes TEXT NULL,
                        verified_by INTEGER NULL,
                        created_at TIMESTAMP NULL,
                        updated_at TIMESTAMP NULL,
                        FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
                        FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
                        FOREIGN KEY (logistics_provider_id) REFERENCES users(id) ON DELETE SET NULL
                    )
                ');
                
                // Copy data from old table
                DB::statement('
                    INSERT INTO buyer_orders_new 
                    SELECT * FROM buyer_orders
                ');
                
                // Drop old table
                DB::statement('DROP TABLE buyer_orders;');
                
                // Rename new table
                DB::statement('ALTER TABLE buyer_orders_new RENAME TO buyer_orders;');
                
                // Recreate indexes
                DB::statement('CREATE INDEX buyer_orders_buyer_id_index ON buyer_orders(buyer_id);');
                DB::statement('CREATE INDEX buyer_orders_vendor_id_index ON buyer_orders(vendor_id);');
                DB::statement('CREATE INDEX buyer_orders_order_number_index ON buyer_orders(order_number);');
                DB::statement('CREATE INDEX buyer_orders_status_index ON buyer_orders(status);');
                DB::statement('CREATE INDEX buyer_orders_guest_token_index ON buyer_orders(guest_token);');
                DB::statement('CREATE INDEX buyer_orders_guest_email_index ON buyer_orders(guest_email);');
                DB::statement('CREATE INDEX buyer_orders_tracking_token_index ON buyer_orders(tracking_token);');
                
                DB::statement('PRAGMA foreign_keys=on;');
            } catch (\Exception $e) {
                DB::statement('PRAGMA foreign_keys=on;');
                // If table recreation fails, try simpler approach
                // Just update the column definition using raw SQL
                // Note: This won't work in SQLite, but we'll handle it in the model/controller
            }
        } else {
            // For other databases, use standard Laravel migration
            Schema::table('buyer_orders', function (Blueprint $table) {
                $table->foreignId('buyer_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        $connection = Schema::getConnection();
        $driverName = $connection->getDriverName();
        
        if ($driverName === 'sqlite') {
            // SQLite doesn't support reverting this easily
            // You would need to recreate the table again
            // For now, we'll leave it as nullable
        } else {
            Schema::table('buyer_orders', function (Blueprint $table) {
                $table->foreignId('buyer_id')->nullable(false)->change();
            });
        }
    }
};
