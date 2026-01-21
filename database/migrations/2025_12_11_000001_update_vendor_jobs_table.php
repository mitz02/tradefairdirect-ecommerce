<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_jobs', function (Blueprint $table) {
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending')->after('status');
            $table->text('rejection_reason')->nullable()->after('approval_status');
            $table->timestamp('approved_at')->nullable()->after('rejection_reason');
            $table->boolean('is_paid')->default(false)->after('approved_at');
            $table->decimal('posting_price', 10, 2)->nullable()->after('is_paid');
            $table->string('payment_reference')->nullable()->after('posting_price');
            $table->boolean('payment_status')->default(false)->after('payment_reference');
            $table->json('required_file_types')->nullable()->after('payment_status'); // ['cv', 'resume', 'cover_letter', 'portfolio', 'certificate']
        });
    }

    public function down(): void
    {
        Schema::table('vendor_jobs', function (Blueprint $table) {
            $table->dropColumn([
                'approval_status',
                'rejection_reason',
                'approved_at',
                'is_paid',
                'posting_price',
                'payment_reference',
                'payment_status',
                'required_file_types'
            ]);
        });
    }
};

