<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use App\Models\VendorOrder;
use App\Models\VendorReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BuyerOrderController extends Controller
{
    /**
     * Display a listing of buyer orders
     */
    public function index(Request $request)
    {
        $buyer = auth()->user();
        
        $query = $buyer->buyerOrders()
            ->with(['vendor', 'items.product'])
            ->latest();

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        if ($request->wantsJson()) {
            $limit = (int) $request->get('limit', 20);
            $orders = $query->limit($limit)->get();
            return response()->json(['orders' => $orders]);
        }

        $orders = $query->paginate(15);
        $walletBalance = $buyer->wallet_balance ?? 0;

        return Inertia::render('buyer/orders/Index', [
            'orders' => $orders,
            'filters' => $request->only(['status']),
            'walletBalance' => (float) $walletBalance,
        ]);
    }

    /**
     * Display the specified order
     */
    public function show($order): Response
    {
        $buyer = auth()->user();
        $buyerOrder = BuyerOrder::findOrFail($order);
        
        if ($buyerOrder->buyer_id !== $buyer->id) {
            abort(403);
        }

        $buyerOrder->load([
            'vendor.user',
            'items.product',
            'items.variation',
            'messages',
            'ratings',
            'disputes',
            'returnRequests',
        ]);

        // Get existing ratings (vendor only - logistics removed)
        $existingRatings = $buyerOrder->ratings()
            ->where('buyer_id', $buyer->id)
            ->get()
            ->keyBy('rating_type');

        // Get existing product reviews for this order
        $existingProductReviews = \App\Models\VendorProductReview::where('order_id', $buyerOrder->id)
            ->where('buyer_id', $buyer->id)
            ->get()
            ->keyBy('product_id');

        // Prepare order data with ratings info
        $orderData = $buyerOrder->toArray();
        $orderData['existing_ratings'] = [
            'vendor' => $existingRatings->get('vendor'),
        ];
        
        // Add existing product reviews to order items
        if (isset($orderData['items'])) {
            foreach ($orderData['items'] as &$item) {
                if (isset($item['product_id'])) {
                    $item['existing_review'] = $existingProductReviews->get($item['product_id']);
                }
            }
        }

        $walletBalance = $buyer->wallet_balance ?? 0;

        return Inertia::render('buyer/orders/Show', [
            'order' => $orderData,
            'walletBalance' => (float) $walletBalance,
        ]);
    }

    /**
     * Confirm delivery
     */
    public function confirmDelivery($order)
    {
        $buyer = auth()->user();
        $buyerOrder = BuyerOrder::findOrFail($order);
        
        if ($buyerOrder->buyer_id !== $buyer->id) {
            abort(403);
        }

        // Check if order has been paid
        if ($buyerOrder->payment_status !== 'paid') {
            return back()->withErrors(['payment' => 'Cannot confirm delivery. Payment has not been completed.']);
        }

        if ($buyerOrder->status !== 'delivered') {
            return back()->withErrors(['order' => 'Order is not yet delivered.']);
        }

        $buyerOrder->update([
            'status' => 'completed',
        ]);

        // Create notification
        \App\Models\Buyer\BuyerNotification::create([
            'buyer_id' => $buyer->id,
            'type' => 'order_completed',
            'title' => 'Order Completed',
            'message' => "Order #{$buyerOrder->order_number} has been marked as completed.",
            'action_url' => "/buyer/orders/{$buyerOrder->id}",
        ]);

        return back()->with('success', 'Delivery confirmed successfully.');
    }

    /**
     * Track order
     */
    public function track($order)
    {
        $buyer = auth()->user();
        $buyerOrder = BuyerOrder::findOrFail($order);
        
        if ($buyerOrder->buyer_id !== $buyer->id) {
            abort(403);
        }

    /**
     * Create a return/refund request for a delivered order
     */
    public function storeReturnRequest($order, Request $request)
    {
        $buyer = auth()->user();
        $buyerOrder = BuyerOrder::findOrFail($order);

        if ($buyerOrder->buyer_id !== $buyer->id) {
            abort(403);
        }

        if (!in_array($buyerOrder->status, ['delivered', 'completed'])) {
            return back()->withErrors(['order' => 'Return requests can only be made for delivered or completed orders.']);
        }

        if ($buyerOrder->payment_status !== 'paid') {
            return back()->withErrors(['payment' => 'Order must be paid to request a return.']);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:2000',
            'amount' => 'required|numeric|min:0|max:' . (float) $buyerOrder->total,
        ]);

        $vendorOrder = VendorOrder::where('buyer_order_id', $buyerOrder->id)->first();
        if (!$vendorOrder) {
            return back()->withErrors(['order' => 'Vendor order not found.']);
        }

        // Check for existing pending return
        $existing = $buyerOrder->returnRequests()->whereIn('status', ['pending', 'approved'])->exists();
        if ($existing) {
            return back()->withErrors(['return' => 'You already have a pending return request for this order.']);
        }

        $requestNumber = 'RET-' . strtoupper(Str::random(10));
        $customerName = $buyerOrder->getCustomerName() ?? $buyer->name ?? 'Customer';

        VendorReturnRequest::create([
            'vendor_id' => $buyerOrder->vendor_id,
            'order_id' => $vendorOrder->id,
            'buyer_id' => $buyer->id,
            'buyer_order_id' => $buyerOrder->id,
            'request_number' => $requestNumber,
            'customer_name' => $customerName,
            'reason' => $validated['reason'],
            'amount' => $validated['amount'],
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        \App\Models\Buyer\BuyerNotification::create([
            'buyer_id' => $buyer->id,
            'type' => 'return_request_created',
            'title' => 'Return Request Submitted',
            'message' => "Your return request #{$requestNumber} has been submitted and is under review.",
            'action_url' => "/buyer/orders/{$buyerOrder->id}",
        ]);

        return back()->with('success', 'Return request submitted successfully.');
    }

    /**
     * Track order
     */
    public function track($order)
    {
        $buyer = auth()->user();
        $buyerOrder = BuyerOrder::findOrFail($order);

        if ($buyerOrder->buyer_id !== $buyer->id) {
            abort(403);
        }

        return response()->json([
            'order' => $buyerOrder->only(['id', 'order_number', 'status', 'created_at']),
            'tracking' => [
                'current_status' => $buyerOrder->status,
                'status_history' => [
                    ['status' => 'pending', 'timestamp' => $buyerOrder->created_at, 'completed' => true],
                    ['status' => 'processing', 'timestamp' => null, 'completed' => in_array($buyerOrder->status, ['processing', 'picked', 'shipped', 'delivered', 'completed'])],
                    ['status' => 'picked', 'timestamp' => null, 'completed' => in_array($buyerOrder->status, ['picked', 'shipped', 'delivered', 'completed'])],
                    ['status' => 'shipped', 'timestamp' => null, 'completed' => in_array($buyerOrder->status, ['shipped', 'delivered', 'completed'])],
                    ['status' => 'delivered', 'timestamp' => $buyerOrder->delivered_at, 'completed' => in_array($buyerOrder->status, ['delivered', 'completed'])],
                    ['status' => 'completed', 'timestamp' => null, 'completed' => $buyerOrder->status === 'completed'],
                ],
            ],
        ]);
    }
}
