<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\User;
use App\Models\Logistics\LogisticsUser;
use App\Models\Logistics\LogisticsVehicle;
use App\Models\Buyer\BuyerOrder;
use App\Models\VendorProduct;
use App\Models\Buyer\BuyerJobApplication;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        // Get date filter parameters
        $dateFilter = $request->get('date_filter', 'week'); // today, yesterday, week, custom
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        // Calculate date range based on filter
        $dateRange = $this->getDateRange($dateFilter, $startDate, $endDate);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        // Summary Metrics
        $adminId = auth('admin')->id();
        $stats = [
            'total_vendors' => Vendor::count(),
            'total_buyers' => User::whereIn('role', ['buyer', 'customer'])->count(),
            'total_logistics' => LogisticsUser::count(),
            'total_orders' => BuyerOrder::count(),
            'total_products' => VendorProduct::count(),
            'total_revenue' => (float) BuyerOrder::where('payment_status', 'paid')
                ->sum('total'),
            'pending_vehicles_count' => LogisticsVehicle::where('status', 'pending')->count(),
            'pending_vendor_kyc_count' => Vendor::whereIn('kyc_status', ['pending', 'submitted'])->count(),
            'pending_logistics_kyc_count' => LogisticsUser::where('status', 'pending')->count(),
            'pending_products_count' => VendorProduct::where('approval_status', 'pending')->count(),
            'pending_jobs_count' => \App\Models\VendorJob::where('approval_status', 'pending')->count(),
            'unread_notifications' => \App\Models\AdminNotification::where(function($query) use ($adminId) {
                $query->where('admin_id', $adminId)
                      ->orWhereNull('admin_id');
            })->where('is_read', false)->count(),
        ];

        // Recent Activities
        $recentActivities = [
            'vendor_registrations' => Vendor::with('user')
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($vendor) {
                    return [
                        'id' => $vendor->id,
                        'store_name' => $vendor->store_name,
                        'user_name' => $vendor->user->name ?? 'N/A',
                        'created_at' => $vendor->created_at->diffForHumans(),
                    ];
                }),
            'buyer_registrations' => User::whereIn('role', ['buyer', 'customer'])
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($user) {
                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'created_at' => $user->created_at->diffForHumans(),
                    ];
                }),
            'recent_orders' => BuyerOrder::with(['buyer', 'vendor'])
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($order) {
                    return [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'buyer_name' => $order->buyer->name ?? 'N/A',
                        'vendor_name' => $order->vendor->store_name ?? 'N/A',
                        'total' => $order->total,
                        'status' => $order->status,
                        'created_at' => $order->created_at->diffForHumans(),
                    ];
                }),
            'pending_job_applications' => BuyerJobApplication::where('status', 'pending')
                ->with(['buyer', 'job.vendor'])
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($application) {
                    return [
                        'id' => $application->id,
                        'buyer_name' => $application->buyer->name ?? 'N/A',
                        'job_title' => $application->job->title ?? 'N/A',
                        'vendor_name' => $application->job->vendor->store_name ?? 'N/A',
                        'created_at' => $application->created_at->diffForHumans(),
                    ];
                }),
            'pending_products' => VendorProduct::where('approval_status', 'pending')
                ->with('vendor')
                ->latest()
                ->take(10)
                ->get()
                ->map(function ($product) {
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'vendor_name' => $product->vendor->store_name ?? 'N/A',
                        'status' => $product->status,
                        'approval_status' => $product->approval_status,
                        'created_at' => $product->created_at->diffForHumans(),
                    ];
                }),
            'pending_vehicles' => LogisticsVehicle::where('status', 'pending')
                ->with(['logisticsUser.user'])
                ->latest()
                ->take(10)
                ->get()
                ->map(function ($vehicle) {
                    return [
                        'id' => $vehicle->id,
                        'vehicle_type' => $vehicle->vehicle_type,
                        'plate_number' => $vehicle->plate_number,
                        'make' => $vehicle->make,
                        'model' => $vehicle->model,
                        'logistics_user_name' => $vehicle->logisticsUser->user->name ?? 'N/A',
                        'logistics_user_id' => $vehicle->logistics_user_id,
                        'photos' => $vehicle->photos,
                        'created_at' => $vehicle->created_at->diffForHumans(),
                    ];
                }),
        ];

        // Sales Chart Data
        $salesData = BuyerOrder::where('payment_status', 'paid')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw("date(created_at) as date, SUM(total) as total, COUNT(*) as count")
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'total' => (float) $item->total,
                    'count' => (int) $item->count,
                ];
            });

        // Top Selling Products
        $topProducts = DB::table('buyer_order_items')
            ->join('buyer_orders', 'buyer_order_items.order_id', '=', 'buyer_orders.id')
            ->join('vendor_products', 'buyer_order_items.product_id', '=', 'vendor_products.id')
            ->where('buyer_orders.payment_status', 'paid')
            ->whereBetween('buyer_orders.created_at', [$startDate, $endDate])
            ->select('vendor_products.id', 'vendor_products.name', DB::raw('SUM(buyer_order_items.quantity) as total_sold'), DB::raw('SUM(buyer_order_items.total_price) as total_revenue'))
            ->groupBy('vendor_products.id', 'vendor_products.name')
            ->orderByDesc('total_sold')
            ->take(10)
            ->get();

        // Top Vendors by Revenue
        $topVendors = DB::table('buyer_orders')
            ->join('vendors', 'buyer_orders.vendor_id', '=', 'vendors.id')
            ->where('buyer_orders.payment_status', 'paid')
            ->whereBetween('buyer_orders.created_at', [$startDate, $endDate])
            ->select('vendors.id', 'vendors.store_name', DB::raw('SUM(buyer_orders.total) as total_revenue'), DB::raw('COUNT(buyer_orders.id) as total_orders'))
            ->groupBy('vendors.id', 'vendors.store_name')
            ->orderByDesc('total_revenue')
            ->take(10)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'store_name' => $item->store_name,
                    'total_revenue' => (float) $item->total_revenue,
                    'total_orders' => (int) $item->total_orders,
                ];
            });

        // Logistics Performance Metrics
        $logisticsMetrics = LogisticsUser::select(
            DB::raw('COUNT(*) as total_logistics'),
            DB::raw('SUM(completed_deliveries) as total_completed'),
            DB::raw('AVG(average_rating) as avg_rating'),
            DB::raw('AVG(success_rate) as avg_success_rate')
        )->first();

        // Revenue chart data based on filter
        $revenueChartData = $this->getRevenueChartData($dateFilter, $startDate, $endDate);

        // Monthly data for charts (last 12 months) - for default view
        $monthlyData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthlyData[] = [
                'month' => $month->format('M'),
                'revenue' => (float) BuyerOrder::where('payment_status', 'paid')
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->sum('total'),
                'orders' => BuyerOrder::whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->count(),
            ];
        }

        // Calculate order status counts
        $pendingOrders = BuyerOrder::where('status', 'pending')->count();
        $completedOrders = BuyerOrder::where('status', 'completed')->count();

        return Inertia::render('admin/dashboard/Index', [
            'stats' => array_merge($stats, [
                'pending_orders' => $pendingOrders,
                'completed_orders' => $completedOrders,
            ]),
            'recentActivities' => $recentActivities,
            'salesData' => $salesData,
            'topProducts' => $topProducts,
            'topVendors' => $topVendors,
            'logisticsMetrics' => $logisticsMetrics,
            'monthlyData' => $monthlyData,
            'revenueChartData' => $revenueChartData,
            'admin' => auth('admin')->user(),
            'dateFilter' => $dateFilter,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
        ]);
    }

    /**
     * Get revenue chart data based on filter
     */
    private function getRevenueChartData(string $filter, $startDate, $endDate): array
    {
        $query = BuyerOrder::where('payment_status', 'paid');

        switch ($filter) {
            case 'today':
                $startOfDay = now()->startOfDay();
                $endOfDay = now()->endOfDay();
                // Group by hours - SQLite compatible
                $dbDriver = \DB::connection()->getDriverName();
                
                if ($dbDriver === 'sqlite') {
                    // SQLite uses strftime
                    $results = $query->whereBetween('created_at', [$startOfDay, $endOfDay])
                        ->selectRaw("CAST(strftime('%H', created_at) AS INTEGER) as period, COALESCE(SUM(total), 0) as revenue, COUNT(*) as orders")
                        ->groupBy(\DB::raw("strftime('%H', created_at)"))
                        ->orderBy('period')
                        ->get()
                        ->map(function ($item) {
                            return [
                                'label' => str_pad((string)$item->period, 2, '0', STR_PAD_LEFT) . ':00',
                                'revenue' => (float) ($item->revenue ?? 0),
                                'orders' => (int) ($item->orders ?? 0),
                            ];
                        })->toArray();
                } else {
                    // MySQL/PostgreSQL uses HOUR() or EXTRACT()
                    $results = $query->whereBetween('created_at', [$startOfDay, $endOfDay])
                        ->selectRaw("HOUR(created_at) as period, COALESCE(SUM(total), 0) as revenue, COUNT(*) as orders")
                        ->groupBy(\DB::raw('HOUR(created_at)'))
                        ->orderBy('period')
                        ->get()
                        ->map(function ($item) {
                            return [
                                'label' => str_pad((string)$item->period, 2, '0', STR_PAD_LEFT) . ':00',
                                'revenue' => (float) ($item->revenue ?? 0),
                                'orders' => (int) ($item->orders ?? 0),
                            ];
                        })->toArray();
                }
                
                // Return empty array if no data, otherwise return results
                return $results;

            case 'week':
                $query->whereBetween('created_at', [now()->subWeek()->startOfDay(), now()->endOfDay()]);
                // Group by days
                return $query->selectRaw("date(created_at) as period, SUM(total) as revenue, COUNT(*) as orders")
                    ->groupBy('period')
                    ->orderBy('period')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'label' => \Carbon\Carbon::parse($item->period)->format('M d'),
                            'revenue' => (float) $item->revenue,
                            'orders' => (int) $item->orders,
                        ];
                    })->toArray();

            case 'month':
                $query->whereBetween('created_at', [now()->subMonth()->startOfDay(), now()->endOfDay()]);
                // Group by days
                return $query->selectRaw("date(created_at) as period, SUM(total) as revenue, COUNT(*) as orders")
                    ->groupBy('period')
                    ->orderBy('period')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'label' => \Carbon\Carbon::parse($item->period)->format('M d'),
                            'revenue' => (float) $item->revenue,
                            'orders' => (int) $item->orders,
                        ];
                    })->toArray();

            case 'custom':
                if ($startDate && $endDate) {
                    $query->whereBetween('created_at', [$startDate, $endDate]);
                    // Group by days
                    return $query->selectRaw("date(created_at) as period, SUM(total) as revenue, COUNT(*) as orders")
                        ->groupBy('period')
                        ->orderBy('period')
                        ->get()
                        ->map(function ($item) {
                            return [
                                'label' => \Carbon\Carbon::parse($item->period)->format('M d'),
                                'revenue' => (float) $item->revenue,
                                'orders' => (int) $item->orders,
                            ];
                        })->toArray();
                }
                // Fallback to week
                return $this->getRevenueChartData('week', null, null);

            default:
                // Default to week
                return $this->getRevenueChartData('week', null, null);
        }
    }

    /**
     * Get date range based on filter type
     */
    private function getDateRange(string $filter, ?string $startDate = null, ?string $endDate = null): array
    {
        $now = now();

        switch ($filter) {
            case 'today':
                return [
                    'start' => $now->copy()->startOfDay(),
                    'end' => $now->copy()->endOfDay(),
                ];

            case 'yesterday':
                return [
                    'start' => $now->copy()->subDay()->startOfDay(),
                    'end' => $now->copy()->subDay()->endOfDay(),
                ];

            case 'week':
                return [
                    'start' => $now->copy()->subDays(7)->startOfDay(),
                    'end' => $now->copy()->endOfDay(),
                ];

            case 'month':
                return [
                    'start' => $now->copy()->subMonth()->startOfDay(),
                    'end' => $now->copy()->endOfDay(),
                ];

            case 'custom':
                if ($startDate && $endDate) {
                    return [
                        'start' => \Carbon\Carbon::parse($startDate)->startOfDay(),
                        'end' => \Carbon\Carbon::parse($endDate)->endOfDay(),
                    ];
                }
                // Fallback to week if custom dates not provided
                return [
                    'start' => $now->copy()->subDays(7)->startOfDay(),
                    'end' => $now->copy()->endOfDay(),
                ];

            default:
                return [
                    'start' => $now->copy()->subDays(7)->startOfDay(),
                    'end' => $now->copy()->endOfDay(),
                ];
        }
    }
}
