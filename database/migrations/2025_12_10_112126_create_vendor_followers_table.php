<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_followers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->boolean('notify_new_products')->default(true);
            $table->boolean('notify_discounts')->default(true);
            $table->boolean('notify_updates')->default(true);
            $table->timestamps();
            
            $table->unique(['vendor_id', 'buyer_id']);
            $table->index('vendor_id');
            $table->index('buyer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_followers');
    }
};
