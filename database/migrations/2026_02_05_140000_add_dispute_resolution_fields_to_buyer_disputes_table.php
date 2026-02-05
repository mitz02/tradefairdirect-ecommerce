<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_disputes', function (Blueprint $table) {
            $table->decimal('refund_amount', 10, 2)->nullable()->after('resolution_notes');
            $table->string('resolution_type')->nullable()->after('refund_amount'); // 'refund', 'replacement', 'rejected', 'partial_refund'
            $table->foreignId('resolved_by')->nullable()->constrained('admins')->nullOnDelete()->after('resolution_type');
        });
    }

    public function down(): void
    {
        Schema::table('buyer_disputes', function (Blueprint $table) {
            $table->dropForeign(['resolved_by']);
            $table->dropColumn(['refund_amount', 'resolution_type', 'resolved_by']);
        });
    }
};
