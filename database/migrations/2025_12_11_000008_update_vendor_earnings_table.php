<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_earnings', function (Blueprint $table) {
            // Add buyer_order_id for relationship with BuyerOrder
            if (!Schema::hasColumn('vendor_earnings', 'buyer_order_id')) {
                $table->foreignId('buyer_order_id')->nullable()->constrained('buyer_orders')->onDelete('set null')->after('order_id');
            }
            // Add description and type fields
            if (!Schema::hasColumn('vendor_earnings', 'description')) {
                $table->text('description')->nullable()->after('amount');
            }
            if (!Schema::hasColumn('vendor_earnings', 'type')) {
                $table->enum('type', ['order', 'refund', 'adjustment', 'commission'])->default('order')->after('description');
            }
            // Add invoice_id for linking to invoices
            if (!Schema::hasColumn('vendor_earnings', 'invoice_id')) {
                $table->string('invoice_id')->nullable()->after('transaction_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendor_earnings', function (Blueprint $table) {
            if (Schema::hasColumn('vendor_earnings', 'buyer_order_id')) {
                $table->dropForeign(['buyer_order_id']);
                $table->dropColumn('buyer_order_id');
            }
            if (Schema::hasColumn('vendor_earnings', 'description')) {
                $table->dropColumn('description');
            }
            if (Schema::hasColumn('vendor_earnings', 'type')) {
                $table->dropColumn('type');
            }
            if (Schema::hasColumn('vendor_earnings', 'invoice_id')) {
                $table->dropColumn('invoice_id');
            }
        });
    }
};

