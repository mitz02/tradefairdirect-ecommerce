<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminVendorKycController extends Controller
{
    /**
     * Display all vendor KYC submissions
     */
    public function index(Request $request): Response
    {
        $query = Vendor::with(['user', 'kycApprovedBy'])
            ->whereIn('kyc_status', ['pending', 'submitted', 'approved', 'rejected']);

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('kyc_status', $request->status);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('store_name', 'like', "%{$search}%")
                  ->orWhere('kyc_government_id_number', 'like', "%{$search}%")
                  ->orWhere('kyc_full_name', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $vendors = $query->latest('kyc_submitted_at')->paginate(15);

        // Statistics
        $stats = [
            'total' => Vendor::whereIn('kyc_status', ['pending', 'submitted', 'approved', 'rejected'])->count(),
            'pending' => Vendor::where('kyc_status', 'pending')->count(),
            'submitted' => Vendor::where('kyc_status', 'submitted')->count(),
            'approved' => Vendor::where('kyc_status', 'approved')->count(),
            'rejected' => Vendor::where('kyc_status', 'rejected')->count(),
        ];

        return Inertia::render('admin/kyc/vendors/Index', [
            'vendors' => $vendors,
            'stats' => $stats,
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    /**
     * Show vendor KYC details
     */
    public function show(Vendor $vendor): Response
    {
        $vendor->load(['user', 'kycApprovedBy']);

        return Inertia::render('admin/kyc/vendors/Show', [
            'vendor' => [
                'id' => $vendor->id,
                'store_name' => $vendor->store_name,
                'user' => $vendor->user,
                'kyc_status' => $vendor->kyc_status,
                'kyc_rejection_reason' => $vendor->kyc_rejection_reason,
                'kyc_submitted_at' => $vendor->kyc_submitted_at,
                'kyc_approved_at' => $vendor->kyc_approved_at,
                'kyc_approved_by' => $vendor->kycApprovedBy,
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
                'kyc_admin_notes' => $vendor->kyc_admin_notes,
                'store_logo' => $vendor->store_logo,
            ],
        ]);
    }

    /**
     * Approve vendor KYC
     */
    public function approve(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $vendor->update([
            'kyc_status' => 'approved',
            'kyc_approved_at' => now(),
            'kyc_approved_by' => auth('admin')->id(),
            'kyc_admin_notes' => $validated['notes'] ?? null,
            'kyc_rejection_reason' => null,
            'status' => 'active', // Activate vendor
            'is_verified' => true,
        ]);

        // Create notification for vendor
        \App\Models\VendorNotification::create([
            'vendor_id' => $vendor->id,
            'type' => 'kyc_approved',
            'title' => 'KYC Approved',
            'message' => 'Your KYC documents have been approved. You can now create products and jobs.',
            'is_read' => false,
        ]);

        return back()->with('success', 'Vendor KYC approved successfully.');
    }

    /**
     * Reject vendor KYC
     */
    public function reject(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $vendor->update([
            'kyc_status' => 'rejected',
            'kyc_rejection_reason' => $validated['rejection_reason'],
            'kyc_admin_notes' => $validated['notes'] ?? null,
            'status' => 'pending', // Keep vendor pending
        ]);

        // Create notification for vendor
        \App\Models\VendorNotification::create([
            'vendor_id' => $vendor->id,
            'type' => 'kyc_rejected',
            'title' => 'KYC Rejected',
            'message' => 'Your KYC documents have been rejected. Reason: ' . $validated['rejection_reason'],
            'is_read' => false,
        ]);

        return back()->with('success', 'Vendor KYC rejected successfully.');
    }
}
