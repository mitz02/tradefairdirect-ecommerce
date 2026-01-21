<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use App\Models\Logistics\LogisticsOrder;
use App\Models\Logistics\LogisticsNotification;
use App\Models\Logistics\LogisticsWalletTransaction;
use App\Services\Logistics\LogisticsSmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsOrderController extends Controller
{
    protected LogisticsSmsService $smsService;

    public function __construct(LogisticsSmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    /**
     * Display orders list
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $query = $logisticsUser->orders()
            ->with(['buyerOrder.buyer', 'vehicle'])
            ->latest();

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(15);

        return Inertia::render('logistics/orders/Index', [
            'orders' => $orders,
            'filters' => $request->only(['status']),
        ]);
    }

    /**
     * Display available orders (new orders assigned to this logistics agent)
     */
    public function available(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        // Get new orders assigned to this logistics agent
        $availableOrders = LogisticsOrder::where('logistics_user_id', $logisticsUser->id)
            ->where('status', 'new')
            ->with(['buyerOrder.buyer', 'buyerOrder.vendor', 'buyerOrder.items'])
            ->latest()
            ->paginate(15);

        // Get logistics user's vehicles for selection
        $vehicles = $logisticsUser->vehicles()
            ->where('status', 'approved')
            ->get();

        return Inertia::render('logistics/orders/Available', [
            'orders' => $availableOrders,
            'vehicles' => $vehicles,
        ]);
    }

    /**
     * Show order details
     */
    public function show($order): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;
        
        $logisticsOrder = LogisticsOrder::with([
            'buyerOrder.buyer',
            'buyerOrder.vendor',
            'buyerOrder.items',
            'vehicle',
            'logisticsUser.user',
        ])->findOrFail($order);

        // Ensure order belongs to this logistics user (if assigned)
        if ($logisticsOrder->logistics_user_id && $logisticsOrder->logistics_user_id !== $logisticsUser->id) {
            abort(403, 'This order is not assigned to you.');
        }

        return Inertia::render('logistics/orders/Show', [
            'order' => $logisticsOrder,
        ]);
    }

    /**
     * Accept order
     */
    public function accept(Request $request, $order)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        if (!$logisticsUser) {
            return back()->withErrors(['error' => 'Logistics profile not found.']);
        }

        $validated = $request->validate([
            'vehicle_id' => 'required|exists:logistics_vehicles,id',
        ]);

        // Verify the vehicle belongs to this logistics user and is approved
        $vehicle = \App\Models\Logistics\LogisticsVehicle::where('id', $validated['vehicle_id'])
            ->where('logistics_user_id', $logisticsUser->id)
            ->where('status', 'approved')
            ->first();

        if (!$vehicle) {
            return back()->withErrors(['vehicle_id' => 'Selected vehicle is not available or not approved.']);
        }

        $logisticsOrder = LogisticsOrder::findOrFail($order);

        if ($logisticsOrder->status !== 'new') {
            return back()->withErrors(['error' => 'This order is no longer available.']);
        }

        // Check if buyer order has been paid
        if ($logisticsOrder->buyerOrder && $logisticsOrder->buyerOrder->payment_status !== 'paid') {
            return back()->withErrors(['error' => 'Cannot accept order. Buyer has not completed payment yet.']);
        }

        // Check if order is assigned to this logistics user
        if ($logisticsOrder->logistics_user_id && $logisticsOrder->logistics_user_id !== $logisticsUser->id) {
            return back()->withErrors(['error' => 'This order is not assigned to you.']);
        }

        // Check if logistics user is online and accepting orders (make this a warning, not blocking)
        if (!$logisticsUser->is_online || !$logisticsUser->accepting_orders) {
            // Still allow acceptance but log it
            \Log::warning("Logistics user {$logisticsUser->id} accepted order while offline or not accepting orders");
        }

        try {
            DB::transaction(function () use ($logisticsOrder, $logisticsUser, $validated) {
                $logisticsOrder->update([
                    'logistics_user_id' => $logisticsUser->id, // Ensure it's set
                    'vehicle_id' => $validated['vehicle_id'],
                    'status' => 'accepted',
                    'accepted_at' => now(),
                ]);

                // Create notification
                LogisticsNotification::create([
                    'logistics_user_id' => $logisticsUser->id,
                    'logistics_order_id' => $logisticsOrder->id,
                    'type' => 'order_accepted',
                    'title' => 'Order Accepted',
                    'message' => "You have accepted order #{$logisticsOrder->order_number}",
                    'action_url' => route('logistics.orders.show', $logisticsOrder->id),
                ]);

                // Send SMS notification (wrap in try-catch to not fail if SMS fails)
                try {
                    $this->smsService->sendSms(
                        $logisticsUser->phone,
                        "Order #{$logisticsOrder->order_number} accepted. Please proceed to pickup location."
                    );
                } catch (\Exception $smsException) {
                    \Log::warning('SMS sending failed: ' . $smsException->getMessage());
                }
            });

            return redirect()->route('logistics.orders.show', $logisticsOrder->id)
                ->with('success', 'Order accepted successfully!');
        } catch (\Exception $e) {
            \Log::error('Order acceptance error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return back()->withErrors(['error' => 'Failed to accept order: ' . $e->getMessage()]);
        }
    }

    /**
     * Reject order
     */
    public function reject(Request $request, $order)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $logisticsOrder = LogisticsOrder::findOrFail($order);

        if ($logisticsOrder->status !== 'new') {
            return back()->withErrors(['error' => 'This order cannot be rejected.']);
        }

        $logisticsOrder->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'rejected_at' => now(),
        ]);

        return back()->with('success', 'Order rejected.');
    }

    /**
     * Negotiate price
     */
    public function negotiatePrice(Request $request, $order)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'proposed_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $logisticsOrder = LogisticsOrder::findOrFail($order);

        if ($logisticsOrder->logistics_user_id !== $logisticsUser->id) {
            abort(403);
        }

        // Update negotiation notes (in real app, this would trigger a notification to buyer)
        $logisticsOrder->update([
            'negotiation_notes' => $validated['notes'],
            'negotiated_price' => $validated['proposed_price'],
        ]);

        return back()->with('success', 'Price negotiation sent to buyer.');
    }

    /**
     * Update order status
     */
    public function updateStatus(Request $request, $order)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'status' => 'required|string|in:picked,in_transit,delivered,completed',
        ]);

        $logisticsOrder = LogisticsOrder::findOrFail($order);

        if ($logisticsOrder->logistics_user_id !== $logisticsUser->id) {
            abort(403);
        }

        // Check if buyer order has been paid
        if ($logisticsOrder->buyerOrder && $logisticsOrder->buyerOrder->payment_status !== 'paid') {
            return back()->withErrors(['error' => 'Cannot update order status. Buyer has not completed payment yet.']);
        }

        // Map logistics status to BuyerOrder status
        $buyerOrderStatusMap = [
            'picked' => 'picked',
            'in_transit' => 'in_transit',
            'delivered' => 'delivered',
            'completed' => 'completed',
        ];

        // Map logistics status to LogisticsOrder status and updates
        $logisticsStatusMap = [
            'picked' => ['status' => 'picked_up', 'picked_up_at' => now()],
            'in_transit' => ['status' => 'in_transit', 'in_transit_at' => now()],
            'delivered' => ['status' => 'delivered', 'delivered_at' => now()],
            'completed' => ['status' => 'completed', 'completed_at' => now()],
        ];

        DB::transaction(function () use ($logisticsOrder, $validated, $logisticsStatusMap, $buyerOrderStatusMap) {
            // Update LogisticsOrder status
            $logisticsOrder->update($logisticsStatusMap[$validated['status']] ?? []);

            // Update related BuyerOrder status
            if ($logisticsOrder->buyerOrder) {
                $buyerOrderUpdate = ['status' => $buyerOrderStatusMap[$validated['status']] ?? $validated['status']];
                
                // Set delivered_at when status changes to delivered
                if ($validated['status'] === 'delivered' && !$logisticsOrder->buyerOrder->delivered_at) {
                    $buyerOrderUpdate['delivered_at'] = now();
                }
                
                $logisticsOrder->buyerOrder->update($buyerOrderUpdate);
            }
        });

        // Create notification
        LogisticsNotification::create([
            'logistics_user_id' => $logisticsUser->id,
            'logistics_order_id' => $logisticsOrder->id,
            'type' => 'status_updated',
            'title' => 'Status Updated',
            'message' => "Order #{$logisticsOrder->order_number} status updated to: {$validated['status']}",
            'action_url' => route('logistics.orders.show', $logisticsOrder->id),
        ]);

        return back()->with('success', 'Order status updated successfully.');
    }

    /**
     * Complete order
     */
    public function complete(Request $request, $order)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'delivery_proof_image' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'delivery_notes' => 'nullable|string|max:500',
        ]);

        $logisticsOrder = LogisticsOrder::findOrFail($order);

        if ($logisticsOrder->logistics_user_id !== $logisticsUser->id) {
            abort(403);
        }

        if (!in_array($logisticsOrder->status, ['in_transit', 'near_delivery', 'delivered'])) {
            return back()->withErrors(['error' => 'Order cannot be completed from current status.']);
        }

        try {
            return DB::transaction(function () use ($logisticsOrder, $logisticsUser, $validated) {
                // Upload delivery proof if provided
                $deliveryProofPath = null;
                if ($request->hasFile('delivery_proof_image')) {
                    $deliveryProofPath = $request->file('delivery_proof_image')->store('logistics/delivery-proofs', 'public');
                }

                // Update LogisticsOrder status to completed
                $logisticsOrder->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'delivery_proof_image' => $deliveryProofPath,
                    'delivery_notes' => $validated['delivery_notes'] ?? null,
                ]);

                // Update related BuyerOrder status to completed
                if ($logisticsOrder->buyerOrder) {
                    $logisticsOrder->buyerOrder->update([
                        'status' => 'completed',
                        'delivered_at' => now(),
                    ]);
                }

                // Move earnings from pending to withdrawable after 24 hours (or immediately based on business logic)
                $logisticsUser->increment('completed_deliveries');
                $logisticsUser->increment('total_deliveries');
                
                // Calculate success rate
                $successRate = ($logisticsUser->completed_deliveries / max($logisticsUser->total_deliveries, 1)) * 100;
                $logisticsUser->update(['success_rate' => $successRate]);

                // Create wallet transaction (pending until order is confirmed by buyer)
                if ($logisticsOrder->logistics_earnings > 0) {
                    LogisticsWalletTransaction::create([
                        'logistics_user_id' => $logisticsUser->id,
                        'logistics_order_id' => $logisticsOrder->id,
                        'type' => 'earning',
                        'status' => 'pending',
                        'amount' => $logisticsOrder->logistics_earnings,
                        'balance_before' => $logisticsUser->pending_balance,
                        'balance_after' => $logisticsUser->pending_balance + $logisticsOrder->logistics_earnings,
                        'description' => "Earning from order #{$logisticsOrder->order_number}",
                    ]);

                    $logisticsUser->increment('pending_balance', $logisticsOrder->logistics_earnings);
                }

                // Create notification
                LogisticsNotification::create([
                    'logistics_user_id' => $logisticsUser->id,
                    'logistics_order_id' => $logisticsOrder->id,
                    'type' => 'order_delivered',
                    'title' => 'Order Delivered',
                    'message' => "Order #{$logisticsOrder->order_number} marked as delivered. Waiting for buyer confirmation.",
                    'action_url' => route('logistics.orders.show', $logisticsOrder->id),
                ]);

                return back()->with('success', 'Order marked as delivered! Waiting for buyer confirmation.');
            });
        } catch (\Exception $e) {
            \Log::error('Order completion error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to complete order. Please try again.']);
        }
    }
}
