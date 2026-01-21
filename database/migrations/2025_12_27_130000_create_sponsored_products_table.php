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
        Schema::create('sponsored_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('vendor_products')->onDelete('cascade');
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('position')->default(1)->comment('Display position/priority');
            $table->boolean('is_active')->default(true);
            $table->integer('clicks')->default(0);
            $table->integer('impressions')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('admins')->onDelete('set null');
            $table->timestamps();
            
            $table->index('start_date');
            $table->index('end_date');
            $table->index('is_active');
            $table->index('position');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsored_products');
    }
};

