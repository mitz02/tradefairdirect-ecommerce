<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class VendorKycController extends Controller
{
    /**
     * Show KYC form
     */
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        return Inertia::render('vendor/kyc/Index', [
            'vendor' => [
                'id' => $vendor->id,
                'store_name' => $vendor->store_name,
                'kyc_status' => $vendor->kyc_status ?? 'pending',
                'kyc_rejection_reason' => $vendor->kyc_rejection_reason,
                'kyc_submitted_at' => $vendor->kyc_submitted_at,
                'kyc_approved_at' => $vendor->kyc_approved_at,
                'kyc_government_id_type' => $vendor->kyc_government_id_type,
                'kyc_government_id_number' => $vendor->kyc_government_id_number,
                'kyc_government_id_file' => $vendor->kyc_government_id_file,
                'kyc_business_registration_file' => $vendor->kyc_business_registration_file,
                'kyc_tax_certificate_file' => $vendor->kyc_tax_certificate_file,
                'kyc_bank_statement_file' => $vendor->kyc_bank_statement_file,
                'kyc_address_proof_file' => $vendor->kyc_address_proof_file,
                'kyc_additional_documents' => $vendor->kyc_additional_documents,
                'kyc_full_name' => $vendor->kyc_full_name,
                'kyc_date_of_birth' => $vendor->kyc_date_of_birth,
                'kyc_nationality' => $vendor->kyc_nationality,
                'kyc_business_address' => $vendor->kyc_business_address,
                'kyc_phone_number' => $vendor->kyc_phone_number,
                'kyc_email' => $vendor->kyc_email,
                'store_logo' => $vendor->store_logo, // Selfie/profile photo
            ],
        ]);
    }

    /**
     * Submit KYC
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // If already approved, don't allow resubmission unless rejected
        if ($vendor->kyc_status === 'approved') {
            return back()->with('error', 'Your KYC has already been approved.');
        }

        $validated = $request->validate([
            'kyc_selfie' => 'required|file|mimes:jpg,jpeg,png|max:5120', // Selfie/Profile photo
            'kyc_government_id_type' => 'required|string|in:NIN,Drivers License,Passport,National ID,Voters Card',
            'kyc_government_id_number' => 'required|string|max:255',
            'kyc_government_id_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB
            'kyc_business_registration_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'kyc_tax_certificate_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'kyc_bank_statement_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'kyc_address_proof_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'kyc_additional_documents' => 'nullable|array',
            'kyc_additional_documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
            'kyc_full_name' => 'required|string|max:255',
            'kyc_date_of_birth' => 'required|date',
            'kyc_nationality' => 'required|string|max:255',
            'kyc_business_address' => 'required|string',
            'kyc_phone_number' => 'required|string|max:20',
            'kyc_email' => 'required|email|max:255',
        ]);

        // Handle file uploads
        $uploadedFiles = [];
        $selfiePath = null;

        // Handle selfie/profile photo
        if ($request->hasFile('kyc_selfie')) {
            $path = $request->file('kyc_selfie')->store('vendor_kyc', 'public');
            $selfiePath = '/storage/' . $path;
        }

        if ($request->hasFile('kyc_government_id_file')) {
            $path = $request->file('kyc_government_id_file')->store('vendor_kyc', 'public');
            $uploadedFiles['kyc_government_id_file'] = '/storage/' . $path;
        }

        if ($request->hasFile('kyc_business_registration_file')) {
            $path = $request->file('kyc_business_registration_file')->store('vendor_kyc', 'public');
            $uploadedFiles['kyc_business_registration_file'] = '/storage/' . $path;
        }

        if ($request->hasFile('kyc_tax_certificate_file')) {
            $path = $request->file('kyc_tax_certificate_file')->store('vendor_kyc', 'public');
            $uploadedFiles['kyc_tax_certificate_file'] = '/storage/' . $path;
        }

        if ($request->hasFile('kyc_bank_statement_file')) {
            $path = $request->file('kyc_bank_statement_file')->store('vendor_kyc', 'public');
            $uploadedFiles['kyc_bank_statement_file'] = '/storage/' . $path;
        }

        if ($request->hasFile('kyc_address_proof_file')) {
            $path = $request->file('kyc_address_proof_file')->store('vendor_kyc', 'public');
            $uploadedFiles['kyc_address_proof_file'] = '/storage/' . $path;
        }

        $additionalDocs = [];
        if ($request->hasFile('kyc_additional_documents')) {
            foreach ($request->file('kyc_additional_documents') as $file) {
                $path = $file->store('vendor_kyc', 'public');
                $additionalDocs[] = '/storage/' . $path;
            }
        }

        // Update vendor with KYC information
        $updateData = [
            'kyc_status' => 'submitted',
            'kyc_submitted_at' => now(),
            'kyc_rejection_reason' => null, // Clear previous rejection reason
            'kyc_government_id_type' => $validated['kyc_government_id_type'],
            'kyc_government_id_number' => $validated['kyc_government_id_number'],
            'kyc_government_id_file' => $uploadedFiles['kyc_government_id_file'] ?? $vendor->kyc_government_id_file,
            'kyc_business_registration_file' => $uploadedFiles['kyc_business_registration_file'] ?? $vendor->kyc_business_registration_file,
            'kyc_tax_certificate_file' => $uploadedFiles['kyc_tax_certificate_file'] ?? $vendor->kyc_tax_certificate_file,
            'kyc_bank_statement_file' => $uploadedFiles['kyc_bank_statement_file'] ?? $vendor->kyc_bank_statement_file,
            'kyc_address_proof_file' => $uploadedFiles['kyc_address_proof_file'] ?? $vendor->kyc_address_proof_file,
            'kyc_additional_documents' => !empty($additionalDocs) ? $additionalDocs : $vendor->kyc_additional_documents,
            'kyc_full_name' => $validated['kyc_full_name'],
            'kyc_date_of_birth' => $validated['kyc_date_of_birth'],
            'kyc_nationality' => $validated['kyc_nationality'],
            'kyc_business_address' => $validated['kyc_business_address'],
            'kyc_phone_number' => $validated['kyc_phone_number'],
            'kyc_email' => $validated['kyc_email'],
        ];

        // Update store_logo with selfie if provided
        if ($selfiePath) {
            $updateData['store_logo'] = $selfiePath;
        }

        $vendor->update($updateData);

        // Create notification for admin
        \App\Models\AdminNotification::create([
            'admin_id' => null, // Global notification for all admins
            'type' => 'vendor_kyc_submitted',
            'title' => 'New Vendor KYC Submission',
            'message' => "Vendor {$vendor->store_name} has submitted their KYC documents for review.",
            'link' => "/admin/kyc/vendors/{$vendor->id}",
            'is_read' => false,
        ]);

        return redirect()->route('vendor.kyc.index')
            ->with('success', 'KYC documents submitted successfully! Please wait for admin approval.');
    }
}
