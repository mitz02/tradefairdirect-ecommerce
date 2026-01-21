<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuestOrderTrackingController extends Controller
{
    /**
     * Track order by token and email
     */
    public function track(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
        ]);

        $order = BuyerOrder::where('tracking_token', $validated['token'])
            ->where('guest_email', $validated['email'])
            ->whereNull('buyer_id') // Ensure it's a guest order
            ->first();

        if (!$order) {
            return Inertia::render('guest/orders/Track', [
                'error' => 'Order not found. Please verify your tracking token and email address.',
            ]);
        }

        // Load order details
        $order->load(['items.product', 'items.variation', 'vendor']);

        return Inertia::render('guest/orders/Track', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'total' => $order->total,
                'created_at' => $order->created_at,
                'shipping_address' => $order->shipping_address,
                'items' => $order->items->map(function ($item) {
                    return [
                        'product_name' => $item->product->name ?? 'N/A',
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'total' => $item->total,
                    ];
                }),
                'vendor' => [
                    'store_name' => $order->vendor->store_name ?? 'N/A',
                ],
            ],
            'tracking' => [
                'current_status' => $order->status,
                'status_history' => $this->getStatusHistory($order),
            ],
        ]);
    }

    /**
     * Track order by order number and email (alternative method)
     */
    public function trackByOrderNumber(Request $request)
    {
        $validated = $request->validate([
            'order_number' => 'required|string',
            'email' => 'required|email',
        ]);

        $order = BuyerOrder::where('order_number', $validated['order_number'])
            ->where('guest_email', $validated['email'])
            ->whereNull('buyer_id') // Ensure it's a guest order
            ->first();

        if (!$order) {
            return Inertia::render('guest/orders/Track', [
                'error' => 'Order not found. Please verify your order number and email address.',
            ]);
        }

        // Load order details
        $order->load(['items.product', 'items.variation', 'vendor']);

        return Inertia::render('guest/orders/Track', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'total' => $order->total,
                'created_at' => $order->created_at,
                'shipping_address' => $order->shipping_address,
                'items' => $order->items->map(function ($item) {
                    return [
                        'product_name' => $item->product->name ?? 'N/A',
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'total' => $item->total,
                    ];
                }),
                'vendor' => [
                    'store_name' => $order->vendor->store_name ?? 'N/A',
                ],
            ],
            'tracking' => [
                'current_status' => $order->status,
                'status_history' => $this->getStatusHistory($order),
            ],
        ]);
    }

    /**
     * Get status history for order tracking
     */
    protected function getStatusHistory(BuyerOrder $order): array
    {
        $statuses = [
            'pending' => ['label' => 'Order Placed', 'timestamp' => $order->created_at, 'completed' => true],
            'processing' => ['label' => 'Processing', 'timestamp' => null, 'completed' => in_array($order->status, ['processing', 'picked', 'in_transit', 'delivered', 'completed'])],
            'picked' => ['label' => 'Picked Up', 'timestamp' => null, 'completed' => in_array($order->status, ['picked', 'in_transit', 'delivered', 'completed'])],
            'in_transit' => ['label' => 'In Transit', 'timestamp' => null, 'completed' => in_array($order->status, ['in_transit', 'delivered', 'completed'])],
            'delivered' => ['label' => 'Delivered', 'timestamp' => $order->delivered_at, 'completed' => in_array($order->status, ['delivered', 'completed'])],
            'completed' => ['label' => 'Completed', 'timestamp' => null, 'completed' => $order->status === 'completed'],
        ];

        return array_values($statuses);
    }
}
