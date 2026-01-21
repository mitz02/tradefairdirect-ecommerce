<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite doesn't support ALTER COLUMN for enum, so we need to recreate the table
        if (DB::getDriverName() === 'sqlite') {
            // Drop temporary table if it exists from a previous failed migration
            DB::statement('DROP TABLE IF EXISTS vendor_products_new');
            
            // Create a temporary table with the new enum values
            DB::statement('
                CREATE TABLE vendor_products_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    vendor_id INTEGER NOT NULL,
                    name VARCHAR(255) NOT NULL,
                    slug VARCHAR(255) NOT NULL UNIQUE,
                    description TEXT,
                    short_description VARCHAR(500),
                    type VARCHAR(20) DEFAULT "simple" CHECK(type IN ("simple", "variable")),
                    price DECIMAL(10,2) NOT NULL,
                    sale_price DECIMAL(10,2),
                    stock_quantity INTEGER DEFAULT 0,
                    sku VARCHAR(100) NOT NULL,
                    status VARCHAR(20) DEFAULT "draft" CHECK(status IN ("draft", "pending", "active", "published", "inactive")),
                    featured BOOLEAN DEFAULT 0,
                    allow_reviews BOOLEAN DEFAULT 1,
                    images TEXT,
                    meta_title VARCHAR(255),
                    meta_description TEXT,
                    created_at TIMESTAMP,
                    updated_at TIMESTAMP,
                    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ');

            // Copy data from old table to new table
            DB::statement('
                INSERT INTO vendor_products_new 
                SELECT * FROM vendor_products
            ');

            // Drop old table
            DB::statement('DROP TABLE vendor_products');

            // Rename new table
            DB::statement('ALTER TABLE vendor_products_new RENAME TO vendor_products');

            // Recreate indexes
            DB::statement('CREATE INDEX vendor_products_vendor_id_index ON vendor_products(vendor_id)');
            DB::statement('CREATE INDEX vendor_products_status_index ON vendor_products(status)');
            DB::statement('CREATE INDEX vendor_products_type_index ON vendor_products(type)');
        } else {
            // For MySQL/PostgreSQL, we can modify the enum directly
            DB::statement("ALTER TABLE vendor_products MODIFY COLUMN status ENUM('draft', 'pending', 'active', 'published', 'inactive') DEFAULT 'draft'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // Revert to original enum values
            DB::statement('
                CREATE TABLE vendor_products_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    vendor_id INTEGER NOT NULL,
                    name VARCHAR(255) NOT NULL,
                    slug VARCHAR(255) NOT NULL UNIQUE,
                    description TEXT,
                    short_description VARCHAR(500),
                    type VARCHAR(20) DEFAULT "simple" CHECK(type IN ("simple", "variable")),
                    price DECIMAL(10,2) NOT NULL,
                    sale_price DECIMAL(10,2),
                    stock_quantity INTEGER DEFAULT 0,
                    sku VARCHAR(100) NOT NULL,
                    status VARCHAR(20) DEFAULT "draft" CHECK(status IN ("draft", "pending", "active", "inactive")),
                    featured BOOLEAN DEFAULT 0,
                    allow_reviews BOOLEAN DEFAULT 1,
                    images TEXT,
                    meta_title VARCHAR(255),
                    meta_description TEXT,
                    created_at TIMESTAMP,
                    updated_at TIMESTAMP,
                    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ');

            // Copy data (filtering out 'published' status, converting to 'active')
            DB::statement('
                INSERT INTO vendor_products_new 
                SELECT 
                    id, vendor_id, name, slug, description, short_description, type, 
                    price, sale_price, stock_quantity, sku,
                    CASE WHEN status = "published" THEN "active" ELSE status END as status,
                    featured, images, meta_title, meta_description, created_at, updated_at
                FROM vendor_products
            ');

            DB::statement('DROP TABLE vendor_products');
            DB::statement('ALTER TABLE vendor_products_new RENAME TO vendor_products');

            DB::statement('CREATE INDEX vendor_products_vendor_id_index ON vendor_products(vendor_id)');
            DB::statement('CREATE INDEX vendor_products_status_index ON vendor_products(status)');
            DB::statement('CREATE INDEX vendor_products_type_index ON vendor_products(type)');
        } else {
            DB::statement("ALTER TABLE vendor_products MODIFY COLUMN status ENUM('draft', 'pending', 'active', 'inactive') DEFAULT 'draft'");
        }
    }
};
