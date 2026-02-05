<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorOrder;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Use BuyerOrder as the main source, filtered by vendor_id
        $query = \App\Models\Buyer\BuyerOrder::where('vendor_id', $vendor->id)
            ->with(['buyer', 'items.product'])
            ->latest();
        
        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        // Filter by payment status
        if ($request->has('payment_status') && $request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }
        
        // Search by order number or customer name
        if ($request->has('search') && $request->search) {
            $query->where(function($q) use ($request) {
                $q->where('order_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('buyer', function($buyerQuery) use ($request) {
                      $buyerQuery->where('name', 'like', '%' . $request->search . '%')
                                 ->orWhere('email', 'like', '%' . $request->search . '%');
                  });
            });
        }
        
        $orders = $query->paginate(15);

        return Inertia::render('vendor/Orders', [
            'orders' => [
                'data' => $orders->items(),
                'links' => $orders->linkCollection()->toArray(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'from' => $orders->firstItem(),
                'to' => $orders->lastItem(),
            ],
            'filters' => $request->only(['status', 'payment_status', 'search']),
        ]);
    }

    public function show($orderId): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Use BuyerOrder
        $order = BuyerOrder::where('id', $orderId)
            ->where('vendor_id', $vendor->id)
            ->with(['buyer', 'items.product', 'items.variation', 'disputes'])
            ->firstOrFail();

        // Get existing vendor ratings for completed orders
        $existingBuyerRating = null;
        $existingProductRatings = collect();
        if ($order->status === 'completed') {
            $existingBuyerRating = \App\Models\VendorBuyerRating::where('vendor_id', $vendor->id)
                ->where('order_id', $order->id)
                ->first();
            $existingProductRatings = \App\Models\VendorOrderItemReview::where('vendor_id', $vendor->id)
                ->where('order_id', $order->id)
                ->get()
                ->keyBy('order_item_id');
        }

        $orderData = $order->toArray();
        $orderData['existing_buyer_rating'] = $existingBuyerRating;
        if (isset($orderData['items'])) {
            foreach ($orderData['items'] as &$item) {
                $item['existing_vendor_review'] = $existingProductRatings->get($item['id'] ?? null);
            }
        }

        return Inertia::render('vendor/orders/Show', [
            'order' => $orderData,
        ]);
    }

    public function updateStatus(Request $request, $orderId)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $order = BuyerOrder::where('id', $orderId)
            ->where('vendor_id', $vendor->id)
            ->firstOrFail();

        // Check if order has been paid
        if ($order->payment_status !== 'paid') {
            return back()->withErrors(['payment' => 'Cannot process order. Payment has not been completed.']);
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,processing,picked,shipped,delivered,completed,cancelled',
            'tracking_number' => 'nullable|string|max:255',
        ]);

        $updateData = ['status' => $validated['status']];
        
        // Set shipped_at when status changes to shipped
        if (in_array($validated['status'], ['shipped', 'picked']) && !$order->shipped_at) {
            $updateData['shipped_at'] = now();
        }
        
        // Set delivered_at when status changes to delivered
        if ($validated['status'] === 'delivered' && !$order->delivered_at) {
            $updateData['delivered_at'] = now();
        }
        
        if (isset($validated['tracking_number'])) {
            $updateData['tracking_number'] = $validated['tracking_number'];
        }

        $order->update($updateData);
        
        // Create notification for buyer
        \App\Models\Buyer\BuyerNotification::create([
            'buyer_id' => $order->buyer_id,
            'type' => 'order_status_update',
            'title' => 'Order Status Updated',
            'message' => "Your order #{$order->order_number} status has been updated to {$validated['status']}",
            'data' => ['order_id' => $order->id],
            'is_read' => false,
        ]);

        return back()->with('success', 'Order status updated successfully.');
    }
}

