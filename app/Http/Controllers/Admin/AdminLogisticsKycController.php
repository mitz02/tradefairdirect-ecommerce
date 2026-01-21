<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminLogisticsKycController extends Controller
{
    /**
     * Display all logistics KYC submissions
     */
    public function index(Request $request): Response
    {
        $query = LogisticsUser::with(['user', 'approvedBy'])
            ->whereIn('status', ['pending', 'approved', 'rejected']);

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('phone', 'like', "%{$search}%")
                  ->orWhere('government_id_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $logistics = $query->latest()->paginate(15);

        return Inertia::render('admin/kyc/logistics/Index', [
            'logistics' => $logistics->through(function ($logistic) {
                return [
                    'id' => $logistic->id,
                    'user' => $logistic->user,
                    'phone' => $logistic->phone,
                    'email' => $logistic->email,
                    'status' => $logistic->status,
                    'government_id_type' => $logistic->government_id_type,
                    'government_id_number' => $logistic->government_id_number,
                    'delivery_coverage' => $logistic->delivery_coverage,
                ];
            }),
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    /**
     * Show logistics KYC details
     */
    public function show(LogisticsUser $logisticsUser): Response
    {
        $logisticsUser->load(['user', 'approvedBy', 'vehicles']);

        return Inertia::render('admin/kyc/logistics/Show', [
            'logisticsUser' => [
                'id' => $logisticsUser->id,
                'user' => $logisticsUser->user,
                'phone' => $logisticsUser->phone,
                'email' => $logisticsUser->email,
                'status' => $logisticsUser->status,
                'government_id_type' => $logisticsUser->government_id_type,
                'government_id_number' => $logisticsUser->government_id_number,
                'government_id_file' => $logisticsUser->government_id_file,
                'profile_photo' => $logisticsUser->profile_photo,
                'vehicle_documents' => $logisticsUser->vehicle_documents,
                'delivery_coverage' => $logisticsUser->delivery_coverage,
                'approved_at' => $logisticsUser->approved_at,
                'approved_by' => $logisticsUser->approvedBy,
                'admin_notes' => $logisticsUser->admin_notes,
            ],
        ]);
    }

    /**
     * Approve logistics KYC
     */
    public function approve(Request $request, LogisticsUser $logisticsUser)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $logisticsUser->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => auth('admin')->id(),
            'admin_notes' => $validated['notes'] ?? null,
        ]);

        // Create notification for logistics user
        \App\Models\Logistics\LogisticsNotification::create([
            'logistics_user_id' => $logisticsUser->id,
            'type' => 'kyc_approved',
            'title' => 'KYC Approved',
            'message' => 'Your KYC documents have been approved. You are now visible to buyers.',
            'is_read' => false,
        ]);

        return back()->with('success', 'Logistics KYC approved successfully.');
    }

    /**
     * Reject logistics KYC
     */
    public function reject(Request $request, LogisticsUser $logisticsUser)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $logisticsUser->update([
            'status' => 'rejected',
            'admin_notes' => ($validated['notes'] ?? '') . "\nRejection Reason: " . $validated['rejection_reason'],
        ]);

        // Create notification for logistics user
        \App\Models\Logistics\LogisticsNotification::create([
            'logistics_user_id' => $logisticsUser->id,
            'type' => 'kyc_rejected',
            'title' => 'KYC Rejected',
            'message' => 'Your KYC documents have been rejected. Reason: ' . $validated['rejection_reason'],
            'is_read' => false,
        ]);

        return back()->with('success', 'Logistics KYC rejected successfully.');
    }
}
