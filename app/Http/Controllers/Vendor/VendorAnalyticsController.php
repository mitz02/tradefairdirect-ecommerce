<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class VendorAnalyticsController extends Controller
{
    public function salesReports(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get date range (default: last 30 days)
        $dateRange = (int) $request->get('range', '30');
        $startDate = Carbon::now()->subDays($dateRange)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        // Database-agnostic date extraction (SQLite vs MySQL/PostgreSQL)
        $driver = DB::connection()->getDriverName();
        $dateExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m-%d', created_at)"
            : 'DATE(created_at)';

        // Get sales data for charts (daily sales)
        $rawSalesData = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $startDate)
            ->where('created_at', '<=', $endDate)
            ->selectRaw("{$dateExpr} as date, SUM(total) as total, COUNT(*) as count")
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        // Fill in missing dates with zero for continuous chart
        $salesData = collect();
        for ($d = $startDate->copy(); $d->lte($endDate); $d->addDay()) {
            $dateStr = $d->format('Y-m-d');
            $row = $rawSalesData->get($dateStr);
            $salesData->push([
                'date' => $dateStr,
                'total' => (float) ($row->total ?? 0),
                'count' => (int) ($row->count ?? 0),
            ]);
        }

        // Calculate statistics
        $totalRevenue = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $startDate)
            ->sum('total');

        $previousPeriodStart = Carbon::now()->subDays($dateRange * 2)->startOfDay();
        $previousPeriodEnd = $startDate->copy()->subSecond();
        $previousRevenue = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $previousPeriodStart)
            ->where('created_at', '<=', $previousPeriodEnd)
            ->sum('total');

        $revenueChange = $previousRevenue > 0 
            ? (($totalRevenue - $previousRevenue) / $previousRevenue) * 100 
            : 0;

        $totalSales = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $startDate)
            ->count();

        $previousSales = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $previousPeriodStart)
            ->where('created_at', '<=', $previousPeriodEnd)
            ->count();

        $salesChange = $previousSales > 0 
            ? (($totalSales - $previousSales) / $previousSales) * 100 
            : 0;

        $averageOrderValue = $totalSales > 0 ? $totalRevenue / $totalSales : 0;
        
        $previousAvgOrderValue = $previousSales > 0 ? $previousRevenue / $previousSales : 0;
        $avgOrderValueChange = $previousAvgOrderValue > 0 
            ? (($averageOrderValue - $previousAvgOrderValue) / $previousAvgOrderValue) * 100 
            : 0;

        // Get recent sales (filtered by date range, paid only)
        $recentSales = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $startDate)
            ->where('created_at', '<=', $endDate)
            ->with(['buyer', 'items'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($order) {
                $firstItem = $order->items->first();
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customerName' => $order->getCustomerName() ?? 'Guest',
                    'productName' => $firstItem ? $firstItem->product_name : 'Multiple Products',
                    'amount' => (float) $order->total,
                    'date' => $order->created_at->format('Y-m-d H:i'),
                    'status' => in_array($order->status, ['completed', 'delivered']) ? 'completed' : 
                               ($order->status === 'cancelled' ? 'cancelled' : 'pending'),
                ];
            });

        return Inertia::render('vendor/analytics/SalesReports', [
            'salesData' => $salesData,
            'stats' => [
                'totalRevenue' => (float) $totalRevenue,
                'revenueChange' => round($revenueChange, 1),
                'totalSales' => $totalSales,
                'salesChange' => round($salesChange, 1),
                'averageOrderValue' => (float) $averageOrderValue,
                'avgOrderValueChange' => round($avgOrderValueChange, 1),
            ],
            'recentSales' => $recentSales,
            'dateRange' => $dateRange,
        ]);
    }

    public function topProducts(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get date range (default: all time)
        $dateRange = $request->get('range', 'all');
        $query = DB::table('buyer_order_items')
            ->join('buyer_orders', 'buyer_order_items.order_id', '=', 'buyer_orders.id')
            ->join('vendor_products', 'buyer_order_items.product_id', '=', 'vendor_products.id')
            ->leftJoin('vendor_product_categories', 'vendor_products.id', '=', 'vendor_product_categories.product_id')
            ->leftJoin('product_categories', 'vendor_product_categories.category_id', '=', 'product_categories.id')
            ->where('buyer_orders.vendor_id', $vendor->id)
            ->where('buyer_orders.payment_status', 'paid');

        if ($dateRange !== 'all') {
            $startDate = Carbon::now()->subDays($dateRange);
            $query->where('buyer_orders.created_at', '>=', $startDate);
        }

        $topProducts = $query
            ->select(
                'vendor_products.id',
                'vendor_products.name',
                'vendor_products.stock_quantity',
                DB::raw('SUM(buyer_order_items.quantity) as units_sold'),
                DB::raw('SUM(buyer_order_items.total_price) as revenue'),
                DB::raw('MAX(product_categories.name) as category')
            )
            ->groupBy('vendor_products.id', 'vendor_products.name', 'vendor_products.stock_quantity')
            ->orderBy('units_sold', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category ?? 'Uncategorized',
                    'unitsSold' => (int) $product->units_sold,
                    'revenue' => (float) $product->revenue,
                    'stock' => (int) $product->stock_quantity,
                ];
            });

        return Inertia::render('vendor/analytics/TopProducts', [
            'topProducts' => $topProducts,
            'dateRange' => $dateRange,
        ]);
    }

    public function customerInsights(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get date range (default: last 90 days)
        $dateRange = $request->get('range', '90');
        $startDate = Carbon::now()->subDays($dateRange);
        
        // Total unique customers
        $totalCustomers = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->select('buyer_id')
            ->distinct()
            ->count('buyer_id');

        // New customers in last 30 days (first-time buyers in this period)
        $newCustomersLastMonth = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->select('buyer_id')
            ->distinct()
            ->count('buyer_id');

        // Previous month new customers
        $previousMonthStart = Carbon::now()->subDays(60);
        $previousMonthEnd = Carbon::now()->subDays(30);
        $previousNewCustomers = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->whereBetween('created_at', [$previousMonthStart, $previousMonthEnd])
            ->select('buyer_id')
            ->distinct()
            ->count('buyer_id');

        $newCustomersChange = $previousNewCustomers > 0 
            ? (($newCustomersLastMonth - $previousNewCustomers) / $previousNewCustomers) * 100 
            : 0;

        // Average order frequency per customer
        $orderFrequency = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', Carbon::now()->subDays(90))
            ->selectRaw('buyer_id, COUNT(*) as order_count')
            ->groupBy('buyer_id')
            ->get()
            ->avg('order_count') ?? 0;

        // Repeat customers (customers with more than 1 order)
        $repeatCustomers = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $startDate)
            ->selectRaw('buyer_id, COUNT(*) as order_count')
            ->groupBy('buyer_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        // Customer lifetime value (average total spent per customer)
        $customerLTV = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->selectRaw('buyer_id, SUM(total) as total_spent')
            ->groupBy('buyer_id')
            ->get()
            ->avg('total_spent') ?? 0;

        // Demographics data (simplified - you can expand this)
        // New customers = total customers who have only made 1 order
        $newCustomersCount = max(0, $totalCustomers - $repeatCustomers);
        $demographicsData = [
            'labels' => ['New Customers', 'Repeat Customers'],
            'values' => [
                $newCustomersCount,
                $repeatCustomers
            ]
        ];

        // Customer lifetime value distribution
        $clvDistribution = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->selectRaw('buyer_id, SUM(total) as total_spent')
            ->groupBy('buyer_id')
            ->get()
            ->map(function ($customer) {
                $spent = (float) $customer->total_spent;
                if ($spent < 100) return '0-100';
                if ($spent < 500) return '100-500';
                if ($spent < 1000) return '500-1000';
                return '1000+';
            })
            ->countBy()
            ->toArray();

        return Inertia::render('vendor/analytics/CustomerInsights', [
            'insights' => [
                'totalCustomers' => $totalCustomers,
                'newCustomersLastMonth' => $newCustomersLastMonth,
                'newCustomersChange' => round($newCustomersChange, 1),
                'averageOrderFrequency' => round($orderFrequency, 1),
                'repeatCustomers' => $repeatCustomers,
                'customerLTV' => (float) $customerLTV,
            ],
            'demographicsData' => $demographicsData,
            'clvDistribution' => $clvDistribution,
            'dateRange' => $dateRange,
        ]);
    }

    public function commissionReports(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get date range (default: last 30 days)
        $dateRange = $request->get('range', '30');
        $startDate = Carbon::now()->subDays($dateRange);
        
        // Get earnings/commissions
        $reports = $vendor->earnings()
            ->where('created_at', '>=', $startDate)
            ->with(['buyerOrder.buyer'])
            ->latest()
            ->get()
            ->map(function ($earning) {
                return [
                    'id' => 'CR' . str_pad($earning->id, 3, '0', STR_PAD_LEFT),
                    'type' => $earning->type === 'commission' ? 'commission' : 'subscription',
                    'date' => $earning->created_at->format('Y-m-d'),
                    'description' => $earning->description ?? ($earning->type === 'commission' 
                        ? 'Sales Commission - ' . $earning->created_at->format('M Y')
                        : 'Subscription Fee - ' . $earning->created_at->format('M Y')),
                    'amount' => (float) $earning->amount,
                    'commission_rate' => $earning->commission_rate ? (float) $earning->commission_rate : null,
                    'commission_amount' => $earning->commission_amount ? (float) $earning->commission_amount : null,
                    'status' => $earning->status === 'paid' ? 'paid' : 
                               ($earning->status === 'cancelled' ? 'cancelled' : 'due'),
                    'order_number' => $earning->buyerOrder->order_number ?? null,
                ];
            });

        // Calculate totals
        $totalCommissions = $vendor->earnings()
            ->where('type', 'commission')
            ->where('status', 'paid')
            ->where('created_at', '>=', $startDate)
            ->sum('amount');

        $totalSubscriptions = abs($vendor->earnings()
            ->where('type', 'subscription')
            ->where('created_at', '>=', $startDate)
            ->sum('amount'));

        $pendingCommissions = $vendor->earnings()
            ->where('type', 'commission')
            ->where('status', 'pending')
            ->where('created_at', '>=', $startDate)
            ->sum('amount');

        return Inertia::render('vendor/analytics/CommissionSubscriptionReports', [
            'reports' => $reports,
            'summary' => [
                'totalCommissions' => (float) $totalCommissions,
                'totalSubscriptions' => (float) $totalSubscriptions,
                'pendingCommissions' => (float) $pendingCommissions,
            ],
            'dateRange' => $dateRange,
        ]);
    }
}

