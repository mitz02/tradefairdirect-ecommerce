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
        Schema::table('sponsored_products', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('product_id')->constrained('vendors')->onDelete('cascade');
            $table->unsignedInteger('days')->nullable()->after('end_date')->comment('Duration in days (e.g. 7, 14)');
            $table->decimal('amount_paid', 12, 2)->nullable()->after('days');
            $table->string('payment_reference')->nullable()->after('amount_paid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sponsored_products', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn(['days', 'amount_paid', 'payment_reference']);
        });
    }
};
