<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerOrderController extends Controller
{
    /**
     * Display a listing of buyer orders
     */
    public function index(Request $request): Response
    {
        $buyer = auth()->user();
        
        $query = $buyer->buyerOrders()
            ->with(['vendor', 'items.product', 'logisticsProvider'])
            ->latest();

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(15);

        return Inertia::render('buyer/orders/Index', [
            'orders' => $orders,
            'filters' => $request->only(['status']),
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
            'logisticsProvider',
        ]);

        // Check if logistics order exists
        $logisticsOrder = \App\Models\Logistics\LogisticsOrder::where('buyer_order_id', $buyerOrder->id)
            ->with('logisticsUser.user')
            ->first();

        // Get existing ratings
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
            'logistics' => $existingRatings->get('logistics'),
        ];
        
        // Add existing product reviews to order items
        if (isset($orderData['items'])) {
            foreach ($orderData['items'] as &$item) {
                if (isset($item['product_id'])) {
                    $item['existing_review'] = $existingProductReviews->get($item['product_id']);
                }
            }
        }

        return Inertia::render('buyer/orders/Show', [
            'order' => $orderData,
            'logisticsOrder' => $logisticsOrder,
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

        // Release logistics payment if logistics order exists
        $logisticsOrder = \App\Models\Logistics\LogisticsOrder::where('buyer_order_id', $buyerOrder->id)
            ->where('payment_status', 'paid')
            ->first();

        if ($logisticsOrder && $logisticsOrder->logistics_earnings > 0) {
            $logistics = $logisticsOrder->logisticsUser;
            
            // Move from pending to withdrawable
            $logistics->decrement('pending_balance', $logisticsOrder->logistics_earnings);
            $logistics->increment('withdrawable_balance', $logisticsOrder->logistics_earnings);
            $logistics->increment('wallet_balance', $logisticsOrder->logistics_earnings);
            
            // Update transaction status
            $transaction = \App\Models\Logistics\LogisticsWalletTransaction::where('logistics_order_id', $logisticsOrder->id)
                ->where('status', 'pending')
                ->first();
            
            if ($transaction) {
                $transaction->update([
                    'status' => 'completed',
                    'processed_at' => now(),
                    'balance_before' => $logistics->withdrawable_balance - $logisticsOrder->logistics_earnings,
                    'balance_after' => $logistics->withdrawable_balance,
                ]);
            }
            
            // Update logistics order payment status
            $logisticsOrder->update([
                'payment_status' => 'released',
                'completed_at' => now(),
            ]);
            
            // Create notification for logistics
            \App\Models\Logistics\LogisticsNotification::create([
                'logistics_user_id' => $logistics->id,
                'logistics_order_id' => $logisticsOrder->id,
                'type' => 'payment_released',
                'title' => 'Payment Released',
                'message' => 'Payment of ₦' . number_format($logisticsOrder->logistics_earnings, 2) . ' has been released for order #' . $logisticsOrder->order_number,
                'is_read' => false,
            ]);
        }

        // Create notification
        \App\Models\Buyer\BuyerNotification::create([
            'buyer_id' => $buyer->id,
            'type' => 'order_completed',
            'title' => 'Order Completed',
            'message' => "Order #{$buyerOrder->order_number} has been marked as completed.",
            'action_url' => "/buyer/orders/{$buyerOrder->id}",
        ]);

        return back()->with('success', 'Delivery confirmed successfully. Logistics payment has been released.');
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
                    ['status' => 'processing', 'timestamp' => null, 'completed' => in_array($buyerOrder->status, ['processing', 'picked', 'in_transit', 'delivered', 'completed'])],
                    ['status' => 'picked', 'timestamp' => null, 'completed' => in_array($buyerOrder->status, ['picked', 'in_transit', 'delivered', 'completed'])],
                    ['status' => 'in_transit', 'timestamp' => null, 'completed' => in_array($buyerOrder->status, ['in_transit', 'delivered', 'completed'])],
                    ['status' => 'delivered', 'timestamp' => $buyerOrder->delivered_at, 'completed' => in_array($buyerOrder->status, ['delivered', 'completed'])],
                    ['status' => 'completed', 'timestamp' => null, 'completed' => $buyerOrder->status === 'completed'],
                ],
            ],
        ]);
    }
}
