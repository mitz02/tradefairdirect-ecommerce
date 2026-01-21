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
        // Check if columns already exist (in case migration was partially run)
        if (Schema::hasColumn('flash_sale_products', 'approval_status')) {
            // Columns already exist, skip migration
            return;
        }
        
        $driver = \DB::connection()->getDriverName();
        
        Schema::table('flash_sale_products', function (Blueprint $table) use ($driver) {
            if (in_array($driver, ['mysql', 'mariadb'])) {
                $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending')->after('quantity_sold');
            } else {
                // SQLite and PostgreSQL use string (validation handled at application level)
                $table->string('approval_status', 20)->default('pending')->after('quantity_sold');
            }
            
            $table->text('rejection_reason')->nullable()->after('approval_status');
            $table->foreignId('approved_by')->nullable()->constrained('admins')->onDelete('set null')->after('rejection_reason');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            
            $table->index('approval_status');
            $table->index('approved_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flash_sale_products', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropIndex(['approval_status']);
            $table->dropIndex(['approved_by']);
            $table->dropColumn(['approval_status', 'rejection_reason', 'approved_by', 'approved_at']);
        });
    }
};
