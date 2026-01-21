<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        
        // Check if column already exists
        $hasApprovalStatus = Schema::hasColumn('vendor_products', 'approval_status');
        
        if (!$hasApprovalStatus) {
            if ($driver === 'sqlite') {
                // SQLite doesn't support enum, so we use string with check constraint
                Schema::table('vendor_products', function (Blueprint $table) {
                    $table->string('approval_status')->default('pending');
                    $table->text('rejection_reason')->nullable();
                    $table->unsignedBigInteger('approved_by')->nullable();
                    $table->timestamp('approved_at')->nullable();
                });
                
                // Add foreign key separately for SQLite
                DB::statement("CREATE INDEX IF NOT EXISTS vendor_products_approval_status_index ON vendor_products(approval_status)");
                
                // Update existing records to have 'pending' status
                DB::table('vendor_products')->whereNull('approval_status')->update(['approval_status' => 'pending']);
            } else {
                Schema::table('vendor_products', function (Blueprint $table) {
                    $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending')->after('status');
                    $table->text('rejection_reason')->nullable()->after('approval_status');
                    $table->foreignId('approved_by')->nullable()->constrained('admins')->onDelete('set null')->after('rejection_reason');
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                    
                    $table->index('approval_status');
                });
            }
            
            // Add foreign key for approved_by if not exists
            if ($driver !== 'sqlite' && !Schema::hasColumn('vendor_products', 'approved_by')) {
                Schema::table('vendor_products', function (Blueprint $table) {
                    $table->foreignId('approved_by')->nullable()->constrained('admins')->onDelete('set null');
                });
            } else if ($driver === 'sqlite') {
                // For SQLite, we'll add the foreign key constraint manually if needed
                // SQLite has limited foreign key support, so we'll handle it in application logic
            }
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
        });
        
        if ($driver === 'sqlite') {
            // SQLite: drop index first, then columns
            DB::statement("DROP INDEX IF EXISTS vendor_products_approval_status_index");
        }
        
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->dropColumn(['approval_status', 'rejection_reason', 'approved_by', 'approved_at']);
        });
    }
};

