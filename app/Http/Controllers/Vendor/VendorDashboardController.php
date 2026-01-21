<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        // If vendor profile doesn't exist, create it automatically
        if (!$vendor) {
            $vendor = \App\Models\Vendor::create([
                'user_id' => $user->id,
                'store_name' => $user->store_name ?? 'My Store',
                'store_description' => $user->store_description ?? null,
                'status' => 'active',
                'is_verified' => false,
                'wallet_balance' => 0,
            ]);
        }
        
        // Get dashboard statistics using buyerOrders (actual orders from buyers)
        $buyerOrders = $vendor->buyerOrders();
        
        $stats = [
            // Total revenue from paid orders (regardless of delivery status)
            'total_revenue' => (float) $buyerOrders
                ->where('payment_status', 'paid')
                ->sum('total'),
            // Total sales count (all orders)
            'total_sales' => $buyerOrders->count(),
            // New orders (pending payment or paid orders that need processing)
            'new_orders' => $buyerOrders
                ->where(function($query) {
                    $query->where('payment_status', 'pending')
                        ->orWhere(function($q) {
                            $q->where('payment_status', 'paid')
                              ->whereIn('status', ['pending', 'processing']);
                        });
                })
                ->count(),
            // Active products
            'active_products' => $vendor->products()
                ->where('status', 'active')
                ->count(),
        ];

        // Get recent orders
        $recentOrders = $buyerOrders
            ->with(['items', 'buyer'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'total' => $order->total,
                    'status' => $order->status,
                    'payment_status' => $order->payment_status,
                    'created_at' => $order->created_at,
                ];
            });

        // Get sales chart data (last 30 days) - only paid orders
        $salesData = $buyerOrders
            ->selectRaw("DATE(created_at) as date, SUM(total) as total, COUNT(*) as count")
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'total' => (float) $item->total,
                    'count' => (int) $item->count,
                ];
            });
        
        // Fill in missing dates with zero values for better chart display
        $startDate = now()->subDays(30);
        $endDate = now();
        $allDates = [];
        $currentDate = $startDate->copy();
        
        while ($currentDate->lte($endDate)) {
            $dateStr = $currentDate->format('Y-m-d');
            $existingData = $salesData->firstWhere('date', $dateStr);
            $allDates[] = [
                'date' => $dateStr,
                'total' => $existingData ? (float) $existingData['total'] : 0,
                'count' => $existingData ? (int) $existingData['count'] : 0,
            ];
            $currentDate->addDay();
        }
        
        $salesData = collect($allDates);

        return Inertia::render('vendor/Index', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'salesData' => $salesData,
            'vendor' => [
                'id' => $vendor->id,
                'kyc_status' => $vendor->kyc_status,
                'kyc_rejection_reason' => $vendor->kyc_rejection_reason,
            ],
        ]);
    }
}

