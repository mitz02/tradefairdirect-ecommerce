<?php

namespace App\Services\Vendor;

use App\Models\Vendor;
use App\Models\VendorAnalytics;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class VendorAnalyticsService
{
    /**
     * Get vendor sales analytics
     */
    public function getSalesAnalytics(Vendor $vendor, $dateRange = '30'): array
    {
        $startDate = Carbon::now()->subDays($dateRange);

        $analytics = VendorAnalytics::where('vendor_id', $vendor->id)
            ->where('date', '>=', $startDate)
            ->orderBy('date')
            ->get();

        return [
            'sales' => $analytics->sum('purchases'),
            'revenue' => $analytics->sum('revenue'),
            'average_order_value' => $analytics->avg('revenue'),
            'chart_data' => $analytics->map(fn($a) => [
                'date' => $a->date->format('M d'),
                'revenue' => $a->revenue,
                'orders' => $a->purchases,
            ]),
        ];
    }

    /**
     * Get product performance analytics
     */
    public function getProductAnalytics(Vendor $vendor, $limit = 10): array
    {
        return $vendor->products()
            ->with('orders')
            ->withCount(['orders', 'images'])
            ->get()
            ->map(fn($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sales' => $product->orders_count,
                'revenue' => $product->orders->sum('total_price'),
                'views' => $product->views,
                'images' => $product->images_count,
            ])
            ->sortByDesc('sales')
            ->take($limit)
            ->values()
            ->toArray();
    }

    /**
     * Get customer analytics
     */
    public function getCustomerAnalytics(Vendor $vendor): array
    {
        $orders = $vendor->orders();

        return [
            'total_customers' => $orders->distinct('customer_id')->count(),
            'repeat_customers' => $orders->groupBy('customer_id')
                ->filter(fn($orders) => count($orders) > 1)
                ->count(),
            'average_customer_value' => $orders->avg('total_price'),
            'lifetime_value' => $orders->max('customer_id') ? 
                $orders->groupBy('customer_id')->map(fn($orders) => $orders->sum('total_price'))->avg() : 0,
        ];
    }

    /**
     * Get traffic analytics
     */
    public function getTrafficAnalytics(Vendor $vendor, $dateRange = '30'): array
    {
        $startDate = Carbon::now()->subDays($dateRange);

        $analytics = VendorAnalytics::where('vendor_id', $vendor->id)
            ->where('date', '>=', $startDate)
            ->get();

        return [
            'total_visits' => $analytics->sum('page_views'),
            'unique_visitors' => $analytics->sum('unique_visitors'),
            'returning_visitors' => $analytics->sum('returning_visitors'),
            'store_visits' => $analytics->sum('store_visits'),
            'traffic_sources' => $this->aggregateTrafficSources($analytics),
            'device_types' => $this->aggregateDeviceTypes($analytics),
        ];
    }

    /**
     * Record analytics event
     */
    public function recordAnalytic(Vendor $vendor, array $data): VendorAnalytics
    {
        $date = $data['date'] ?? today();

        // Find existing record for today
        $analytics = VendorAnalytics::firstOrCreate(
            ['vendor_id' => $vendor->id, 'date' => $date],
            ['page_views' => 0, 'product_views' => 0, 'purchases' => 0, 'revenue' => 0]
        );

        // Update with new data
        $analytics->update([
            'page_views' => $analytics->page_views + ($data['page_views'] ?? 0),
            'product_views' => $analytics->product_views + ($data['product_views'] ?? 0),
            'purchases' => $analytics->purchases + ($data['purchases'] ?? 0),
            'revenue' => $analytics->revenue + ($data['revenue'] ?? 0),
            'unique_visitors' => $analytics->unique_visitors + ($data['unique_visitors'] ?? 0),
            'returning_visitors' => $analytics->returning_visitors + ($data['returning_visitors'] ?? 0),
            'store_visits' => $analytics->store_visits + ($data['store_visits'] ?? 0),
        ]);

        return $analytics;
    }

    /**
     * Aggregate traffic sources
     */
    protected function aggregateTrafficSources($analytics): array
    {
        $sources = [];
        
        foreach ($analytics as $analytic) {
            if ($analytic->traffic_sources) {
                foreach ($analytic->traffic_sources as $source => $count) {
                    $sources[$source] = ($sources[$source] ?? 0) + $count;
                }
            }
        }

        return $sources;
    }

    /**
     * Aggregate device types
     */
    protected function aggregateDeviceTypes($analytics): array
    {
        $devices = [];
        
        foreach ($analytics as $analytic) {
            if ($analytic->device_types) {
                foreach ($analytic->device_types as $device => $count) {
                    $devices[$device] = ($devices[$device] ?? 0) + $count;
                }
            }
        }

        return $devices;
    }

    /**
     * Get overview dashboard data
     */
    public function getDashboardOverview(Vendor $vendor): array
    {
        $thirtyDaysAgo = Carbon::now()->subDays(30);
        
        $recentOrders = $vendor->orders()
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->get();

        $totalRevenue = $recentOrders->sum('total_price');
        $totalOrders = $recentOrders->count();
        $totalCustomers = $recentOrders->distinct('customer_id')->count();

        return [
            'total_products' => $vendor->products()->count(),
            'total_orders' => $totalOrders,
            'total_revenue' => $totalRevenue,
            'total_customers' => $totalCustomers,
            'average_order_value' => $totalOrders > 0 ? $totalRevenue / $totalOrders : 0,
            'store_followers' => $vendor->followers()->count(),
            'rating' => $vendor->rating,
            'pending_orders' => $vendor->orders()->where('order_status', 'pending')->count(),
        ];
    }
}
