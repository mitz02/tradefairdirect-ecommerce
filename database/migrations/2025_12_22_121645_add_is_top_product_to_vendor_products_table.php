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
        $driver = DB::getDriverName();
        
        if ($driver === 'sqlite') {
            // SQLite doesn't support adding columns with AFTER, so we'll add it at the end
            DB::statement('ALTER TABLE vendor_products ADD COLUMN is_top_product BOOLEAN DEFAULT 0');
        } else {
            Schema::table('vendor_products', function (Blueprint $table) {
                $table->boolean('is_top_product')->default(false)->after('featured');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->dropColumn('is_top_product');
        });
    }
};
