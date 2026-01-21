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
        Schema::table('vendors', function (Blueprint $table) {
            // KYC Status
            $table->enum('kyc_status', ['pending', 'submitted', 'approved', 'rejected'])->default('pending')->after('is_verified');
            $table->text('kyc_rejection_reason')->nullable()->after('kyc_status');
            $table->timestamp('kyc_submitted_at')->nullable()->after('kyc_rejection_reason');
            $table->timestamp('kyc_approved_at')->nullable()->after('kyc_submitted_at');
            $table->foreignId('kyc_approved_by')->nullable()->constrained('users')->onDelete('set null')->after('kyc_approved_at');
            
            // KYC Documents
            $table->string('kyc_government_id_type')->nullable()->after('kyc_approved_by'); // NIN, Driver's License, Passport, etc.
            $table->string('kyc_government_id_number')->nullable()->after('kyc_government_id_type');
            $table->string('kyc_government_id_file')->nullable()->after('kyc_government_id_number'); // Path to uploaded file
            $table->string('kyc_business_registration_file')->nullable()->after('kyc_government_id_file');
            $table->string('kyc_tax_certificate_file')->nullable()->after('kyc_business_registration_file');
            $table->string('kyc_bank_statement_file')->nullable()->after('kyc_tax_certificate_file');
            $table->string('kyc_address_proof_file')->nullable()->after('kyc_bank_statement_file');
            $table->json('kyc_additional_documents')->nullable()->after('kyc_address_proof_file'); // Array of additional document paths
            
            // KYC Personal Information
            $table->string('kyc_full_name')->nullable()->after('kyc_additional_documents');
            $table->date('kyc_date_of_birth')->nullable()->after('kyc_full_name');
            $table->string('kyc_nationality')->nullable()->after('kyc_date_of_birth');
            $table->text('kyc_business_address')->nullable()->after('kyc_nationality');
            $table->string('kyc_phone_number')->nullable()->after('kyc_business_address');
            $table->string('kyc_email')->nullable()->after('kyc_phone_number');
            
            // Admin Notes
            $table->text('kyc_admin_notes')->nullable()->after('kyc_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropForeign(['kyc_approved_by']);
            $table->dropColumn([
                'kyc_status',
                'kyc_rejection_reason',
                'kyc_submitted_at',
                'kyc_approved_at',
                'kyc_approved_by',
                'kyc_government_id_type',
                'kyc_government_id_number',
                'kyc_government_id_file',
                'kyc_business_registration_file',
                'kyc_tax_certificate_file',
                'kyc_bank_statement_file',
                'kyc_address_proof_file',
                'kyc_additional_documents',
                'kyc_full_name',
                'kyc_date_of_birth',
                'kyc_nationality',
                'kyc_business_address',
                'kyc_phone_number',
                'kyc_email',
                'kyc_admin_notes',
            ]);
        });
    }
};
