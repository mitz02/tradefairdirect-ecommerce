<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;

class AdminReportController extends Controller
{
    public function sales(Request $request): Response
    {
        $period = $request->get('period', 'month'); // day, week, month, year, custom

        $query = BuyerOrder::where('payment_status', 'paid');

        // Handle custom date range
        if ($period === 'custom' && $request->has('start_date') && $request->has('end_date')) {
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');
            $query->whereBetween('created_at', [$startDate, $endDate]);
        } else {
            // Handle predefined periods
            $query->when($period === 'day', fn ($q) => $q->whereDate('created_at', now()))
                ->when($period === 'week', fn ($q) => $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]))
                ->when($period === 'month', fn ($q) => $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year))
                ->when($period === 'year', fn ($q) => $q->whereYear('created_at', now()->year));
        }

        $salesData = $query->selectRaw("date(created_at) as date, SUM(total) as total, COUNT(*) as count")
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return Inertia::render('admin/reports/Sales', [
            'salesData' => $salesData,
            'period' => $period,
        ]);
    }

    public function vendors(Request $request): Response
    {
        $vendors = Vendor::with('user')
            ->withCount('orders')
            ->withSum('orders', 'total')
            ->orderByDesc('orders_sum_total')
            ->paginate(15);

        return Inertia::render('admin/reports/Vendors', [
            'vendors' => $vendors,
        ]);
    }

    public function products(Request $request): Response
    {
        $products = DB::table('buyer_order_items')
            ->join('vendor_products', 'buyer_order_items.product_id', '=', 'vendor_products.id')
            ->join('buyer_orders', 'buyer_order_items.order_id', '=', 'buyer_orders.id')
            ->where('buyer_orders.payment_status', 'paid')
            ->select('vendor_products.id', 'vendor_products.name', DB::raw('SUM(buyer_order_items.quantity) as total_sold'), DB::raw('SUM(buyer_order_items.total_price) as total_revenue'))
            ->groupBy('vendor_products.id', 'vendor_products.name')
            ->orderByDesc('total_sold')
            ->paginate(15);

        return Inertia::render('admin/reports/Products', [
            'products' => $products,
        ]);
    }

    public function buyers(Request $request): Response
    {
        $buyers = User::whereIn('role', ['buyer', 'customer'])
            ->withCount('buyerOrders')
            ->withSum('buyerOrders', 'total')
            ->orderByDesc('buyer_orders_sum_total')
            ->paginate(15);

        return Inertia::render('admin/reports/Buyers', [
            'buyers' => $buyers,
        ]);
    }

    public function export(Request $request)
    {
        // Export logic - can use Laravel Excel or simple CSV
        // This is a placeholder
        return response()->json(['message' => 'Export functionality to be implemented']);
    }
}
