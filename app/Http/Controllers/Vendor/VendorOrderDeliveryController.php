<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorOrderDeliveryController extends Controller
{
    /**
     * Show orders that need to be delivered to platform
     */
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            abort(403);
        }

        $orders = BuyerOrder::where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->where('vendor_delivery_status', '!=', 'verified')
            ->with(['buyer', 'items.product'])
            ->latest()
            ->paginate(15);

        return Inertia::render('vendor/orders/Delivery', [
            'orders' => $orders,
        ]);
    }

    /**
     * Mark order as delivered to platform
     */
    public function markDelivered(Request $request, $orderId)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            abort(403);
        }

        $order = BuyerOrder::where('id', $orderId)
            ->where('vendor_id', $vendor->id)
            ->where('payment_status', 'paid')
            ->firstOrFail();

        $validated = $request->validate([
            'delivery_notes' => 'nullable|string|max:1000',
        ]);

        $order->update([
            'vendor_delivery_status' => 'delivered_to_platform',
            'vendor_delivered_at' => now(),
            'vendor_delivery_notes' => $validated['delivery_notes'] ?? null,
        ]);

        // Notify admin
        \App\Models\AdminNotification::create([
            'admin_id' => 1, // Or get from settings
            'type' => 'vendor_delivery',
            'title' => 'Vendor Delivery Received',
            'message' => "Vendor has delivered order #{$order->order_number} to platform. Please verify.",
            'action_url' => "/admin/orders/{$order->id}/verify",
            'is_read' => false,
        ]);

        return back()->with('success', 'Order marked as delivered. Waiting for platform verification.');
    }
}
