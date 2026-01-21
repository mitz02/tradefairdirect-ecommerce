<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_dispute_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('vendor_dispute_tickets', 'buyer_id')) {
                $table->foreignId('buyer_id')->nullable()->constrained('users')->onDelete('set null')->after('vendor_id');
            }
            if (!Schema::hasColumn('vendor_dispute_tickets', 'buyer_order_id')) {
                $table->foreignId('buyer_order_id')->nullable()->constrained('buyer_orders')->onDelete('cascade')->after('order_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendor_dispute_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('vendor_dispute_tickets', 'buyer_id')) {
                $table->dropForeign(['buyer_id']);
                $table->dropColumn('buyer_id');
            }
            if (Schema::hasColumn('vendor_dispute_tickets', 'buyer_order_id')) {
                $table->dropForeign(['buyer_order_id']);
                $table->dropColumn('buyer_order_id');
            }
        });
    }
};

