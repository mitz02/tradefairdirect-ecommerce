<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminOrderVerificationController extends Controller
{
    /**
     * List orders waiting for verification
     */
    public function index(): Response
    {
        $orders = BuyerOrder::where('vendor_delivery_status', 'delivered_to_platform')
            ->where('vendor_delivery_status', '!=', 'verified')
            ->with(['buyer', 'vendor', 'items.product'])
            ->latest('vendor_delivered_at')
            ->paginate(15);

        return Inertia::render('admin/orders/Verification', [
            'orders' => $orders,
        ]);
    }

    /**
     * Show order details for verification
     */
    public function show($orderId): Response
    {
        $order = BuyerOrder::where('id', $orderId)
            ->where('vendor_delivery_status', 'delivered_to_platform')
            ->with(['buyer', 'vendor', 'items.product'])
            ->firstOrFail();

        return Inertia::render('admin/orders/Verify', [
            'order' => $order,
        ]);
    }

    /**
     * Verify order and approve for logistics
     */
    public function verify(Request $request, $orderId)
    {
        $order = BuyerOrder::where('id', $orderId)
            ->where('vendor_delivery_status', 'delivered_to_platform')
            ->firstOrFail();

        $validated = $request->validate([
            'status' => 'required|in:verified,rejected',
            'verification_notes' => 'nullable|string|max:1000',
        ]);

        $order->update([
            'vendor_delivery_status' => $validated['status'],
            'platform_verified_at' => $validated['status'] === 'verified' ? now() : null,
            'platform_verification_notes' => $validated['verification_notes'] ?? null,
            'verified_by' => auth()->id(),
        ]);

        if ($validated['status'] === 'verified') {
            // Notify buyer that order is ready for logistics
            \App\Models\Buyer\BuyerNotification::create([
                'buyer_id' => $order->buyer_id,
                'type' => 'order_verified',
                'title' => 'Order Verified',
                'message' => "Your order #{$order->order_number} has been verified and is ready for delivery.",
                'action_url' => "/buyer/orders/{$order->id}/select-logistics",
                'is_read' => false,
            ]);

            return redirect()->route('admin.orders.verification.index')
                ->with('success', 'Order verified successfully. Buyer can now select logistics.');
        } else {
            // Notify vendor that order was rejected
            \App\Models\VendorNotification::create([
                'vendor_id' => $order->vendor->user_id,
                'type' => 'order_rejected',
                'title' => 'Order Verification Rejected',
                'message' => "Order #{$order->order_number} verification was rejected. Please check the notes and resubmit.",
                'action_url' => "/vendor/orders/{$order->id}",
                'is_read' => false,
            ]);

            return redirect()->route('admin.orders.verification.index')
                ->with('success', 'Order verification rejected. Vendor has been notified.');
        }
    }
}
