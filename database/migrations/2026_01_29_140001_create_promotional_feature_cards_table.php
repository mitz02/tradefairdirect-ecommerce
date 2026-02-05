<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotional_feature_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('link_type', 20)->default('url'); // 'product', 'store', 'url'
            $table->string('link_value')->nullable(); // product_id, store_slug, or full URL
            $table->string('image')->nullable();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('badge_text')->nullable();
            $table->string('badge_color', 50)->nullable(); // e.g. orange-500, pink-500, blue-500
            $table->string('cta_text', 100)->nullable(); // "Shop Now", "Explore"
            $table->unsignedInteger('duration_days')->default(7);
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->enum('payment_status', ['pending', 'paid'])->default('pending');
            $table->boolean('is_active')->default(false); // admin toggles to show on homepage
            $table->text('admin_note')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotional_feature_cards');
    }
};
