<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('buyer_orders')->onDelete('cascade');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->onDelete('cascade');
            $table->string('dispute_number')->unique();
            $table->enum('type', ['damaged', 'missing', 'wrong_item', 'quality_issue', 'other'])->default('other');
            $table->string('subject');
            $table->text('description');
            $table->json('evidence')->nullable(); // Array of image/file URLs
            $table->enum('status', ['open', 'under_review', 'resolved', 'closed', 'rejected'])->default('open');
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            
            $table->index('buyer_id');
            $table->index('order_id');
            $table->index('status');
            $table->index('dispute_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_disputes');
    }
};
