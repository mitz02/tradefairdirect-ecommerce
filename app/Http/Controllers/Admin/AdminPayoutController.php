<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorPayoutRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminPayoutController extends Controller
{
    /**
     * Display all payout requests
     */
    public function index(Request $request): Response
    {
        $query = VendorPayoutRequest::with(['vendor.user', 'admin'])
            ->latest();

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by vendor
        if ($request->has('vendor_id') && $request->vendor_id) {
            $query->where('vendor_id', $request->vendor_id);
        }

        $payoutRequests = $query->paginate(20);

        // Statistics
        $stats = [
            'pending' => VendorPayoutRequest::where('status', 'pending')->count(),
            'processing' => VendorPayoutRequest::where('status', 'processing')->count(),
            'completed' => VendorPayoutRequest::where('status', 'completed')->count(),
            'rejected' => VendorPayoutRequest::where('status', 'rejected')->count(),
            'total_pending_amount' => (float) VendorPayoutRequest::where('status', 'pending')->sum('amount'),
        ];

        return Inertia::render('admin/payouts/Index', [
            'payoutRequests' => $payoutRequests,
            'stats' => $stats,
            'filters' => $request->only(['status', 'vendor_id']),
        ]);
    }

    /**
     * Show a specific payout request
     */
    public function show(VendorPayoutRequest $vendorPayoutRequest): Response
    {
        $vendorPayoutRequest->load(['vendor.user', 'admin']);

        return Inertia::render('admin/payouts/Show', [
            'payoutRequest' => $vendorPayoutRequest,
        ]);
    }

    /**
     * Approve a payout request
     */
    public function approve(Request $request, VendorPayoutRequest $vendorPayoutRequest)
    {
        $admin = auth('admin')->user();

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $vendorPayoutRequest->update([
            'status' => 'processing',
            'admin_id' => $admin->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Send notification to vendor
        $vendor = $vendorPayoutRequest->vendor;
        if ($vendor && $vendor->user_id) {
            \App\Models\VendorNotification::create([
                'vendor_id' => $vendor->user_id,
                'type' => 'payout',
                'title' => 'Payout Request Approved',
                'message' => "Your payout request #{$vendorPayoutRequest->reference_number} for " . 
                            number_format($vendorPayoutRequest->amount, 2) . 
                            " has been approved and is now being processed.",
                'data' => [
                    'payout_request_id' => $vendorPayoutRequest->id,
                    'reference_number' => $vendorPayoutRequest->reference_number,
                    'amount' => $vendorPayoutRequest->amount,
                    'status' => 'processing',
                ],
                'is_read' => false,
            ]);
        }

        return back()->with('success', 'Payout request approved and set to processing.');
    }

    /**
     * Complete a payout request
     */
    public function complete(Request $request, VendorPayoutRequest $vendorPayoutRequest)
    {
        $admin = auth('admin')->user();

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        // Deduct from vendor wallet
        $vendor = $vendorPayoutRequest->vendor;
        $vendor->wallet_balance = max(0, (float) $vendor->wallet_balance - (float) $vendorPayoutRequest->amount);
        $vendor->save();

        $vendorPayoutRequest->update([
            'status' => 'completed',
            'admin_id' => $admin->id,
            'processed_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        // Send notification to vendor
        if ($vendor && $vendor->user_id) {
            \App\Models\VendorNotification::create([
                'vendor_id' => $vendor->user_id,
                'type' => 'payout',
                'title' => 'Payout Completed',
                'message' => "Your payout request #{$vendorPayoutRequest->reference_number} for " . 
                            number_format($vendorPayoutRequest->amount, 2) . 
                            " has been completed. The amount has been deducted from your wallet balance.",
                'data' => [
                    'payout_request_id' => $vendorPayoutRequest->id,
                    'reference_number' => $vendorPayoutRequest->reference_number,
                    'amount' => $vendorPayoutRequest->amount,
                    'status' => 'completed',
                ],
                'is_read' => false,
            ]);
        }

        return back()->with('success', 'Payout request marked as completed.');
    }

    /**
     * Reject a payout request
     */
    public function reject(Request $request, VendorPayoutRequest $vendorPayoutRequest)
    {
        $admin = auth('admin')->user();

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $vendorPayoutRequest->update([
            'status' => 'rejected',
            'admin_id' => $admin->id,
            'processed_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        // Send notification to vendor
        $vendor = $vendorPayoutRequest->vendor;
        if ($vendor && $vendor->user_id) {
            \App\Models\VendorNotification::create([
                'vendor_id' => $vendor->user_id,
                'type' => 'payout',
                'title' => 'Payout Request Rejected',
                'message' => "Your payout request #{$vendorPayoutRequest->reference_number} for " . 
                            number_format($vendorPayoutRequest->amount, 2) . 
                            " has been rejected. Reason: {$validated['rejection_reason']}",
                'data' => [
                    'payout_request_id' => $vendorPayoutRequest->id,
                    'reference_number' => $vendorPayoutRequest->reference_number,
                    'amount' => $vendorPayoutRequest->amount,
                    'status' => 'rejected',
                    'rejection_reason' => $validated['rejection_reason'],
                ],
                'is_read' => false,
            ]);
        }

        return back()->with('success', 'Payout request rejected.');
    }
}

