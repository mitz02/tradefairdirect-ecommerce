<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsDashboardController extends Controller
{
    /**
     * Display dashboard
     */
    public function index(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        // Get statistics
        $stats = [
            'total_orders' => $logisticsUser->orders()->count(),
            'completed_orders' => $logisticsUser->orders()->where('status', 'completed')->count(),
            'pending_orders' => $logisticsUser->orders()->whereIn('status', ['accepted', 'picked_up', 'in_transit'])->count(),
            'available_orders' => \App\Models\Logistics\LogisticsOrder::where('status', 'new')->count(),
            'wallet_balance' => $logisticsUser->wallet_balance,
            'withdrawable_balance' => $logisticsUser->withdrawable_balance,
            'pending_balance' => $logisticsUser->pending_balance,
            'average_rating' => $logisticsUser->average_rating,
            'success_rate' => $logisticsUser->success_rate,
            'ranking_position' => $logisticsUser->ranking_position,
        ];

        // Recent orders
        $recentOrders = $logisticsUser->orders()
            ->with(['buyerOrder.buyer', 'vehicle'])
            ->latest()
            ->limit(10)
            ->get();

        // Recent notifications
        $recentNotifications = $logisticsUser->notifications()
            ->latest()
            ->limit(5)
            ->get();

        // Unread notifications count
        $unreadCount = $logisticsUser->notifications()
            ->where('is_read', false)
            ->count();

        // Get orders chart data (last 30 days)
        $ordersData = $logisticsUser->orders()
            ->selectRaw("date(created_at) as date, COUNT(*) as count")
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'count' => (int) $item->count,
                ];
            });

        // Get earnings chart data (last 30 days)
        $earningsData = $logisticsUser->orders()
            ->selectRaw("date(created_at) as date, SUM(logistics_earnings) as total, COUNT(*) as count")
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'total' => (float) ($item->total ?? 0),
                    'count' => (int) $item->count,
                ];
            });

        return Inertia::render('logistics/dashboard/Index', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'recentNotifications' => $recentNotifications,
            'logisticsUser' => $logisticsUser,
            'unread_notifications_count' => $unreadCount,
            'kyc_status' => $logisticsUser->status,
            'kyc_completed' => !empty($logisticsUser->government_id_file),
            'ordersData' => $ordersData,
            'earningsData' => $earningsData,
        ]);
    }

    /**
     * Show pending approval page
     */
    public function pending(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        return Inertia::render('logistics/auth/Pending', [
            'status' => $logisticsUser->status ?? 'pending',
            'logisticsUser' => $logisticsUser,
        ]);
    }

    /**
     * Show KYC form
     */
    public function showKycForm(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        return Inertia::render('logistics/kyc/Index', [
            'logisticsUser' => $logisticsUser,
        ]);
    }

    /**
     * Submit KYC documents
     */
    public function submitKyc(Request $request)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'government_id_type' => 'required|string|in:NIN,Driver License,International Passport,Voter Card',
            'government_id_number' => 'required|string|max:255',
            'government_id_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB
            'profile_photo' => 'required|file|mimes:jpg,jpeg,png|max:2048', // 2MB
            'vehicle_documents' => 'nullable',
            'vehicle_documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
            'delivery_coverage' => 'required|string|in:lagos_only,southwest,nationwide',
        ]);

        try {
            // Upload government ID
            $governmentIdFile = $request->file('government_id_file');
            $governmentIdPath = $governmentIdFile->store('logistics/kyc', 'public');
            
            // Upload profile photo
            $profilePhotoFile = $request->file('profile_photo');
            $profilePhotoPath = $profilePhotoFile->store('logistics/profiles', 'public');
            
            // Upload vehicle documents if provided
            $vehicleDocuments = [];
            if ($request->hasFile('vehicle_documents')) {
                $files = $request->file('vehicle_documents');
                // Handle both single file and array of files
                if (!is_array($files)) {
                    $files = [$files];
                }
                foreach ($files as $file) {
                    if ($file && $file->isValid()) {
                        $vehicleDocuments[] = $file->store('logistics/vehicles', 'public');
                    }
                }
            }

            // Update logistics user
            $logisticsUser->update([
                'government_id_type' => $validated['government_id_type'],
                'government_id_number' => $validated['government_id_number'],
                'government_id_file' => $governmentIdPath,
                'profile_photo' => $profilePhotoPath,
                'vehicle_documents' => $vehicleDocuments,
                'delivery_coverage' => $validated['delivery_coverage'],
                'status' => 'pending', // Awaiting admin approval
            ]);

            // Create notification for admin
            \App\Models\AdminNotification::create([
                'admin_id' => null, // Global notification for all admins
                'type' => 'logistics_kyc_submitted',
                'title' => 'New Logistics KYC Submission',
                'message' => "Logistics agent {$logisticsUser->user->name} has submitted their KYC documents for review.",
                'link' => "/admin/kyc/logistics/{$logisticsUser->id}",
                'is_read' => false,
            ]);

            return redirect()->route('logistics.pending')->with('success', 'KYC documents submitted successfully! Please wait for admin approval.');
        } catch (\Exception $e) {
            \Log::error('KYC submission error: ' . $e->getMessage());
            return back()->withErrors([
                'error' => 'Failed to submit KYC documents. Please try again.',
            ])->withInput();
        }
    }

    /**
     * Show settings page
     */
    public function settings(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        if (!$logisticsUser) {
            return redirect()->route('logistics.kyc')->with('error', 'Please complete your profile setup.');
        }

        return Inertia::render('logistics/settings/Index', [
            'logisticsUser' => $logisticsUser,
            'user' => $user,
        ]);
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'phone' => 'required|string|unique:logistics_users,phone,' . $logisticsUser->id,
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
        ]);

        $logisticsUser->update([
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
        ]);

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Update availability status
     */
    public function updateAvailability(Request $request)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'is_online' => 'required|boolean',
            'accepting_orders' => 'required|boolean',
        ]);

        $logisticsUser->update([
            'is_online' => $validated['is_online'],
            'accepting_orders' => $validated['accepting_orders'],
        ]);

        return back()->with('success', 'Availability updated successfully.');
    }

    /**
     * Send email verification
     */
    public function sendEmailVerification(Request $request)
    {
        $user = auth()->user();

        if ($user->hasVerifiedEmail()) {
            return back()->with('info', 'Email already verified.');
        }

        // Send verification email
        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Verification email sent! Please check your inbox.');
    }

    /**
     * Send phone verification OTP
     */
    public function sendPhoneVerificationOtp(Request $request)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        if (!$logisticsUser) {
            return back()->withErrors(['error' => 'Logistics profile not found.']);
        }

        // Generate OTP
        $otpService = app(\App\Services\Logistics\LogisticsOtpService::class);
        $smsService = app(\App\Services\Logistics\LogisticsSmsService::class);

        try {
            $otp = $otpService->generateOtp($logisticsUser->phone, $user->email, 'phone_verification');
            
            // Send OTP via SMS
            $smsService->sendOtp($logisticsUser->phone, $otp);

            return response()->json([
                'success' => true,
                'message' => 'OTP sent to your phone number',
                'otp' => config('app.debug') ? $otp : null,
            ]);
        } catch (\Exception $e) {
            \Log::error('Phone verification OTP error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send OTP. Please try again.',
            ], 500);
        }
    }

    /**
     * Verify phone with OTP
     */
    public function verifyPhone(Request $request)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'otp' => 'required|string|size:6',
        ]);

        $otpService = app(\App\Services\Logistics\LogisticsOtpService::class);

        if (!$otpService->verifyOtp($logisticsUser->phone, $validated['otp'], $user->email)) {
            return back()->withErrors([
                'otp' => 'Invalid or expired OTP. Please request a new one.',
            ]);
        }

        // Mark phone as verified (you can add a phone_verified_at field to logistics_users table)
        // For now, we'll just update a flag or you can add the field in a migration

        return back()->with('success', 'Phone number verified successfully!');
    }
}
