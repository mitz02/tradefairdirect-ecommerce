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
        Schema::table('vendor_product_attributes', function (Blueprint $table) {
            // Change enum type to support all attribute types
            $table->dropColumn('type');
        });
        
        Schema::table('vendor_product_attributes', function (Blueprint $table) {
            $table->enum('type', ['select', 'color', 'image', 'text'])->default('select')->after('name');
            $table->boolean('used_for_variations')->default(true)->after('options');
            $table->boolean('visible')->default(true)->after('used_for_variations');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_product_attributes', function (Blueprint $table) {
            $table->dropColumn(['used_for_variations', 'visible']);
            $table->dropColumn('type');
        });
        
        Schema::table('vendor_product_attributes', function (Blueprint $table) {
            $table->enum('type', ['text', 'color'])->default('text')->after('name');
        });
    }
};
