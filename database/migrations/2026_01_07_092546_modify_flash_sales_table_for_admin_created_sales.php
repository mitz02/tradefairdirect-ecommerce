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
        Schema::table('flash_sales', function (Blueprint $table) {
            // Make vendor_id and product_id nullable for admin-created flash sales
            $table->foreignId('vendor_id')->nullable()->change();
            $table->foreignId('product_id')->nullable()->change();
            
            // Add title and description for admin-created flash sales
            $table->string('title')->nullable()->after('id');
            $table->text('description')->nullable()->after('title');
            
            // Add created_by to track who created it (admin or vendor)
            $table->enum('created_by_type', ['admin', 'vendor'])->default('vendor')->after('description');
            $table->foreignId('created_by_admin')->nullable()->constrained('admins')->onDelete('set null')->after('created_by_type');
            
            // Make flash_sale_price, original_price, discount_percentage nullable for admin-created (will be in pivot)
            $table->decimal('flash_sale_price', 10, 2)->nullable()->change();
            $table->decimal('original_price', 10, 2)->nullable()->change();
            $table->decimal('discount_percentage', 5, 2)->nullable()->change();
            $table->integer('quantity_allocated')->nullable()->change();
            $table->integer('quantity_sold')->default(0)->change();
            
            // Add index for homepage display
            $table->index(['status', 'is_featured', 'start_time', 'end_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flash_sales', function (Blueprint $table) {
            $table->dropColumn(['title', 'description', 'created_by_type', 'created_by_admin']);
            $table->dropIndex(['status', 'is_featured', 'start_time', 'end_time']);
            
            // Note: We can't easily revert nullable changes without data loss
            // This is a one-way migration
        });
    }
};
