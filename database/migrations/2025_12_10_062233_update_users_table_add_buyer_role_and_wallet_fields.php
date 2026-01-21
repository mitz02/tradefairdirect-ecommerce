<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        
        // Add wallet_balance and referral_code if they don't exist
        if (!Schema::hasColumn('users', 'wallet_balance')) {
            Schema::table('users', function (Blueprint $table) {
                $table->decimal('wallet_balance', 15, 2)->default(0)->after('role');
            });
        }
        
        if (!Schema::hasColumn('users', 'referral_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('referral_code')->unique()->nullable()->after('wallet_balance');
            });
        }

        // Update role enum to include 'buyer' - only for MySQL/MariaDB
        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'vendor', 'customer', 'buyer') DEFAULT 'customer'");
        }
        // For SQLite and PostgreSQL, we'll handle it in the application layer
        // The role column will accept 'buyer' as a string value
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        
        if (Schema::hasColumn('users', 'wallet_balance')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('wallet_balance');
            });
        }
        
        if (Schema::hasColumn('users', 'referral_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('referral_code');
            });
        }

        // Revert role enum for MySQL/MariaDB
        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'vendor', 'customer') DEFAULT 'customer'");
        }
    }
};
