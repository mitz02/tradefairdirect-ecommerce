<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $query = BuyerOrder::with(['buyer', 'vendor']);

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('order_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('buyer', function ($buyerQuery) use ($request) {
                      $buyerQuery->where('name', 'like', '%' . $request->search . '%')
                                 ->orWhere('email', 'like', '%' . $request->search . '%');
                  });
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by vendor
        if ($request->has('vendor_id') && $request->vendor_id) {
            $query->where('vendor_id', $request->vendor_id);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->latest()->paginate(15);

        return Inertia::render('admin/orders/Index', [
            'orders' => $orders,
            'filters' => $request->only(['search', 'status', 'vendor_id', 'date_from', 'date_to']),
        ]);
    }

    public function show(BuyerOrder $order): Response
    {
        $order->load([
            'buyer',
            'vendor',
            'items.product',
            'items.variation',
        ]);

        return Inertia::render('admin/orders/Show', [
            'order' => $order,
        ]);
    }

    public function updateStatus(BuyerOrder $order, Request $request)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,processing,picked,shipped,delivered,completed,cancelled',
        ]);

        $updateData = ['status' => $validated['status']];
        
        // Set delivered_at when status changes to delivered or completed
        if (in_array($validated['status'], ['delivered', 'completed']) && !$order->delivered_at) {
            $updateData['delivered_at'] = now();
        }

        $order->update($updateData);

        // Notify buyer of status update so it reflects in their dashboard
        if ($order->buyer_id) {
            \App\Models\Buyer\BuyerNotification::create([
                'buyer_id' => $order->buyer_id,
                'type' => 'order_status_update',
                'title' => 'Order Status Updated',
                'message' => "Your order #{$order->order_number} status has been updated to " . str_replace('_', ' ', $validated['status']),
                'data' => ['order_id' => $order->id],
                'is_read' => false,
            ]);
        }

        // Notify vendor of status update so it reflects in their dashboard
        if ($order->vendor_id) {
            $vendor = $order->vendor;
            if ($vendor && $vendor->user_id) {
                \App\Models\VendorNotification::create([
                    'vendor_id' => $vendor->user_id,
                    'type' => 'order_status_update',
                    'title' => 'Order Status Updated',
                    'message' => "Order #{$order->order_number} status has been updated to " . str_replace('_', ' ', $validated['status']),
                    'data' => ['order_id' => $order->id],
                    'is_read' => false,
                ]);
            }
        }

        return back()->with('success', 'Order status updated successfully.');
    }
}
