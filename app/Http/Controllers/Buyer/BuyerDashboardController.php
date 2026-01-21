<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\VendorJob;
use App\Models\Buyer\BuyerFile;
use App\Models\AdminJobSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerDashboardController extends Controller
{
    /**
     * Display the buyer dashboard
     */
    public function index(): Response
    {
        $buyer = auth()->user();
        
        // Get dashboard statistics
        $totalOrders = $buyer->buyerOrders()->count();
        $pendingOrders = $buyer->buyerOrders()->where('status', 'pending')->count();
        $completedOrders = $buyer->buyerOrders()->where('status', 'completed')->count();
        $walletBalance = $buyer->wallet_balance ?? 0;
        $unreadMessages = $buyer->buyerMessages()->where('is_read', false)->count();
        $unreadNotifications = $buyer->buyerNotifications()->where('is_read', false)->count();
        $activeJobApplications = $buyer->buyerJobApplications()->whereIn('status', ['pending', 'reviewed'])->count();
        
        // Calculate trends (comparing with last month)
        $lastMonthStart = now()->subMonth()->startOfMonth();
        $lastMonthEnd = now()->subMonth()->endOfMonth();
        $thisMonthStart = now()->startOfMonth();
        
        $lastMonthOrders = $buyer->buyerOrders()
            ->where('created_at', '>=', $lastMonthStart)
            ->where('created_at', '<=', $lastMonthEnd)
            ->count();
        $thisMonthOrders = $buyer->buyerOrders()
            ->where('created_at', '>=', $thisMonthStart)
            ->count();
        
        $orderTrend = $lastMonthOrders > 0 
            ? round((($thisMonthOrders - $lastMonthOrders) / $lastMonthOrders) * 100, 1)
            : ($thisMonthOrders > 0 ? 100 : 0);
        
        // Calculate total spent
        $totalSpent = $buyer->buyerOrders()
            ->where('payment_status', 'paid')
            ->sum('total');
        
        $lastMonthSpent = $buyer->buyerOrders()
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $lastMonthStart)
            ->where('created_at', '<=', $lastMonthEnd)
            ->sum('total');
        
        $thisMonthSpent = $buyer->buyerOrders()
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $thisMonthStart)
            ->sum('total');
        
        $spentTrend = $lastMonthSpent > 0
            ? round((($thisMonthSpent - $lastMonthSpent) / $lastMonthSpent) * 100, 1)
            : ($thisMonthSpent > 0 ? 100 : 0);
        
        // Monthly order data for chart (last 12 months)
        $monthlyOrders = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthlyOrders[] = [
                'month' => $month->format('M'),
                'orders' => $buyer->buyerOrders()
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->count(),
                'spent' => $buyer->buyerOrders()
                    ->where('payment_status', 'paid')
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->sum('total'),
            ];
        }
        
        $stats = [
            'total_orders' => $totalOrders,
            'pending_orders' => $pendingOrders,
            'completed_orders' => $completedOrders,
            'wallet_balance' => $walletBalance,
            'unread_messages' => $unreadMessages,
            'unread_notifications' => $unreadNotifications,
            'active_job_applications' => $activeJobApplications,
            'total_spent' => $totalSpent,
            'order_trend' => $orderTrend,
            'spent_trend' => $spentTrend,
            'monthly_data' => $monthlyOrders,
        ];

        // Recent orders
        $recentOrders = $buyer->buyerOrders()
            ->with(['vendor', 'items.product'])
            ->latest()
            ->limit(5)
            ->get();

        // Recent notifications
        $recentNotifications = $buyer->buyerNotifications()
            ->latest()
            ->limit(5)
            ->get();

        // Available jobs (latest 5)
        $availableJobs = VendorJob::where('status', 'open')
            ->where('approval_status', 'approved')
            ->with(['vendor.user'])
            ->latest()
            ->limit(5)
            ->get();

        // Buyer's uploaded files
        $uploadedFiles = BuyerFile::where('buyer_id', $buyer->id)
            ->where('is_active', true)
            ->latest()
            ->limit(3)
            ->get();
        
        $uploadedFilesCount = BuyerFile::where('buyer_id', $buyer->id)
            ->where('is_active', true)
            ->count();

        $settings = AdminJobSetting::getSettings();

        return Inertia::render('buyer/dashboard/Index', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'recentNotifications' => $recentNotifications,
            'availableJobs' => $availableJobs,
            'uploadedFiles' => $uploadedFiles,
            'uploadedFilesCount' => $uploadedFilesCount,
            'maxFiles' => $settings->max_buyer_files ?? 5,
            'allowedTypes' => $settings->allowed_file_types ?? ['pdf', 'doc', 'docx', 'txt'],
        ]);
    }
}
