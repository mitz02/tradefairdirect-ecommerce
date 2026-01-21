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
        if (config('database.default') === 'sqlite') {
            // Recreate the table with proper structure
            DB::statement('DROP TABLE IF EXISTS flash_sales_backup');
            DB::statement('CREATE TABLE flash_sales_backup AS SELECT * FROM flash_sales');
            
            // Drop the current table
            DB::statement('DROP TABLE flash_sales');
            
            // Recreate with proper structure
            Schema::create('flash_sales', function (Blueprint $table) {
                $table->id();
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->foreignId('vendor_id')->nullable()->constrained('users')->onDelete('cascade');
                $table->foreignId('product_id')->nullable()->constrained('vendor_products')->onDelete('cascade');
                $table->decimal('flash_sale_price', 10, 2)->nullable();
                $table->decimal('original_price', 10, 2)->nullable();
                $table->decimal('discount_percentage', 5, 2)->nullable();
                $table->integer('quantity_allocated')->nullable();
                $table->integer('quantity_sold')->default(0);
                $table->dateTime('start_time')->nullable();
                $table->dateTime('end_time')->nullable();
                $table->enum('status', ['pending', 'approved', 'active', 'expired', 'rejected', 'paused'])->default('pending');
                $table->text('rejection_reason')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('admins')->onDelete('set null');
                $table->timestamp('approved_at')->nullable();
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_active')->default(true);
                $table->enum('created_by_type', ['admin', 'vendor'])->default('vendor');
                $table->foreignId('created_by_admin')->nullable()->constrained('admins')->onDelete('set null');
                $table->timestamps();
                
                $table->index('vendor_id');
                $table->index('product_id');
                $table->index('status');
                $table->index(['status', 'is_active', 'is_featured']);
            });
            
            // Copy data back (excluding start_time and end_time for admin-created sales)
            DB::statement('
                INSERT INTO flash_sales (
                    id, title, description, vendor_id, product_id, flash_sale_price, original_price,
                    discount_percentage, quantity_allocated, quantity_sold, start_time, end_time,
                    status, rejection_reason, approved_by, approved_at, is_featured, is_active,
                    created_by_type, created_by_admin, created_at, updated_at
                )
                SELECT 
                    id, title, description, vendor_id, product_id, flash_sale_price, original_price,
                    discount_percentage, quantity_allocated, quantity_sold,
                    CASE WHEN created_by_type = "admin" THEN NULL ELSE start_time END,
                    CASE WHEN created_by_type = "admin" THEN NULL ELSE end_time END,
                    status, rejection_reason, approved_by, approved_at, is_featured, is_active,
                    created_by_type, created_by_admin, created_at, updated_at
                FROM flash_sales_backup
            ');
            
            // Drop backup table
            DB::statement('DROP TABLE flash_sales_backup');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This migration is not easily reversible
    }
};

