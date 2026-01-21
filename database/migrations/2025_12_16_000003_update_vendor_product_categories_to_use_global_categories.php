<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // For SQLite, we need to recreate the table to change foreign key
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            // SQLite doesn't support dropping foreign keys directly
            // We'll need to recreate the table
            Schema::table('vendor_product_categories', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
            });
        } else {
            // For other databases, drop the foreign key
            Schema::table('vendor_product_categories', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
            });
        }

        // Change the foreign key to reference product_categories instead of vendor_categories
        Schema::table('vendor_product_categories', function (Blueprint $table) {
            $table->foreign('category_id')
                  ->references('id')
                  ->on('product_categories')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_product_categories', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('vendor_product_categories', function (Blueprint $table) {
            $table->foreign('category_id')
                  ->references('id')
                  ->on('vendor_categories')
                  ->onDelete('cascade');
        });
    }
};

