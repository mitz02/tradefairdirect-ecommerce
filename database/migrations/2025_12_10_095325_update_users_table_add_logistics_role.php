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
        
        // Update role enum to include 'logistics' - only for MySQL/MariaDB
        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'vendor', 'customer', 'buyer', 'logistics') DEFAULT 'customer'");
        }
        // For SQLite and PostgreSQL, we'll handle it in the application layer
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        
        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'vendor', 'customer', 'buyer') DEFAULT 'customer'");
        }
    }
};
