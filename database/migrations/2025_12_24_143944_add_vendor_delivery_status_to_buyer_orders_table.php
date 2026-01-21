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
        Schema::table('buyer_orders', function (Blueprint $table) {
            $table->enum('vendor_delivery_status', ['pending', 'delivered_to_platform', 'verified', 'rejected'])->default('pending')->after('payment_status');
            $table->timestamp('vendor_delivered_at')->nullable()->after('vendor_delivery_status');
            $table->timestamp('platform_verified_at')->nullable()->after('vendor_delivered_at');
            $table->text('vendor_delivery_notes')->nullable()->after('platform_verified_at');
            $table->text('platform_verification_notes')->nullable()->after('vendor_delivery_notes');
            $table->foreignId('verified_by')->nullable()->constrained('admins')->onDelete('set null')->after('platform_verification_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('buyer_orders', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'vendor_delivery_status',
                'vendor_delivered_at',
                'platform_verified_at',
                'vendor_delivery_notes',
                'platform_verification_notes',
                'verified_by',
            ]);
        });
    }
};
