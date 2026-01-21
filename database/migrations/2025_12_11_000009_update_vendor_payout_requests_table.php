<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_payout_requests', function (Blueprint $table) {
            // Add admin_id for admin approval
            if (!Schema::hasColumn('vendor_payout_requests', 'admin_id')) {
                $table->foreignId('admin_id')->nullable()->constrained('admins')->onDelete('set null')->after('vendor_id');
            }
            // Add rejection_reason
            if (!Schema::hasColumn('vendor_payout_requests', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('notes');
            }
            // Add reference number
            if (!Schema::hasColumn('vendor_payout_requests', 'reference_number')) {
                $table->string('reference_number')->unique()->nullable()->after('id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendor_payout_requests', function (Blueprint $table) {
            if (Schema::hasColumn('vendor_payout_requests', 'admin_id')) {
                $table->dropForeign(['admin_id']);
                $table->dropColumn('admin_id');
            }
            if (Schema::hasColumn('vendor_payout_requests', 'rejection_reason')) {
                $table->dropColumn('rejection_reason');
            }
            if (Schema::hasColumn('vendor_payout_requests', 'reference_number')) {
                $table->dropColumn('reference_number');
            }
        });
    }
};

