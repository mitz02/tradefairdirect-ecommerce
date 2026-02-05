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
        Schema::create('sponsored_product_pending_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('vendor_products')->onDelete('cascade');
            $table->unsignedInteger('days');
            $table->decimal('amount', 12, 2);
            $table->string('transaction_id')->unique()->comment('tx_ref or session ref for payment verification');
            $table->string('payment_method')->default('flutterwave'); // stripe, flutterwave, wallet
            $table->timestamps();

            $table->index('transaction_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsored_product_pending_payments');
    }
};
