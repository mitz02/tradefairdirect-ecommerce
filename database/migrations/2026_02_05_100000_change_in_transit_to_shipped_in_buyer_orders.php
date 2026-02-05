<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Change order status 'in_transit' to 'shipped' in buyer_orders.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            // Update existing records first
            DB::table('buyer_orders')->where('status', 'in_transit')->update(['status' => 'shipped']);
            // Modify enum to replace in_transit with shipped
            DB::statement("ALTER TABLE buyer_orders MODIFY COLUMN status ENUM('pending', 'processing', 'picked', 'shipped', 'delivered', 'completed', 'cancelled') DEFAULT 'pending'");
        } elseif ($driver === 'sqlite') {
            DB::table('buyer_orders')->where('status', 'in_transit')->update(['status' => 'shipped']);
            // SQLite doesn't have enum - the check might be in a different migration, skip enum change
        } else {
            // PostgreSQL and others - just update data; enum/constraint may vary
            DB::table('buyer_orders')->where('status', 'in_transit')->update(['status' => 'shipped']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::table('buyer_orders')->where('status', 'shipped')->update(['status' => 'in_transit']);
            DB::statement("ALTER TABLE buyer_orders MODIFY COLUMN status ENUM('pending', 'processing', 'picked', 'in_transit', 'delivered', 'completed', 'cancelled') DEFAULT 'pending'");
        } elseif ($driver === 'sqlite') {
            DB::table('buyer_orders')->where('status', 'shipped')->update(['status' => 'in_transit']);
        } else {
            DB::table('buyer_orders')->where('status', 'shipped')->update(['status' => 'in_transit']);
        }
    }
};
