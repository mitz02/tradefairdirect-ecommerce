<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use App\Models\Logistics\LogisticsOrder;
use App\Models\Logistics\LogisticsUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerLogisticsController extends Controller
{
    /**
     * Show logistics selection page for an order
     */
    public function selectLogistics(Request $request, $orderId): Response|RedirectResponse
    {
        $buyer = auth()->user();
        
        $order = BuyerOrder::where('buyer_id', $buyer->id)
            ->with(['items.product', 'vendor'])
            ->findOrFail($orderId);

        // Check if order has been verified by platform (vendor delivery requirement)
        if ($order->vendor_delivery_status !== 'verified') {
            return redirect()->route('buyer.orders.show', $order->id)
                ->with('info', 'Your order is being processed. Logistics selection will be available once the vendor delivers the items to our platform and they are verified.');
        }

        // Check if logistics already selected
        $existingLogisticsOrder = LogisticsOrder::where('buyer_order_id', $order->id)->first();
        
        if ($existingLogisticsOrder && $existingLogisticsOrder->logistics_user_id) {
            return redirect()->route('buyer.orders.show', $order->id)
                ->with('info', 'Logistics already selected for this order.');
        }

        // Get available logistics users (show all approved)
        // Note: Removed strict filters for is_online, accepting_orders, and government_id_file
        // to show more logistics agents. We'll sort by availability instead.
        $query = LogisticsUser::where('status', 'approved')
            ->with(['user', 'vehicles', 'ratings']);

        // Apply filters
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->has('min_rating') && $request->min_rating) {
            $query->where('average_rating', '>=', $request->min_rating);
        }

        if ($request->has('vehicle_type') && $request->vehicle_type) {
            $query->whereHas('vehicles', function ($q) use ($request) {
                $q->where('vehicle_type', $request->vehicle_type)
                  ->where('status', 'approved');
            });
        }

        if ($request->has('delivery_coverage') && $request->delivery_coverage) {
            $query->where('delivery_coverage', $request->delivery_coverage);
        }

        // Calculate distance if location provided
        $logistics = $query->get()->map(function ($logistic) use ($order) {
            // Calculate estimated distance (simplified - in production use Google Maps API)
            $distance = $this->calculateDistance(
                $order->shipping_address['city'] ?? 'Lagos',
                'Lagos' // Default pickup location
            );

            // Calculate availability score (higher = more available)
            $availabilityScore = 0;
            if ($logistic->is_online) $availabilityScore += 10;
            if ($logistic->accepting_orders) $availabilityScore += 5;
            if ($logistic->vehicles->where('status', 'approved')->count() > 0) $availabilityScore += 3;

            return [
                'id' => $logistic->id,
                'user_id' => $logistic->user_id,
                'name' => $logistic->user->name ?? 'N/A',
                'phone' => $logistic->phone,
                'email' => $logistic->email,
                'profile_photo' => $logistic->profile_photo,
                'average_rating' => (float) ($logistic->average_rating ?? 0),
                'total_deliveries' => (int) ($logistic->total_deliveries ?? 0),
                'completed_deliveries' => (int) ($logistic->completed_deliveries ?? 0),
                'success_rate' => (float) ($logistic->success_rate ?? 0),
                'delivery_coverage' => $logistic->delivery_coverage ?? 'lagos_only',
                'is_online' => (bool) ($logistic->is_online ?? false),
                'accepting_orders' => (bool) ($logistic->accepting_orders ?? false),
                'status' => $logistic->status,
                'has_kyc' => !empty($logistic->government_id_file),
                'availability_score' => $availabilityScore,
                'vehicles' => $logistic->vehicles->where('status', 'approved')->map(function ($vehicle) {
                    return [
                        'id' => $vehicle->id,
                        'vehicle_type' => $vehicle->vehicle_type,
                        'plate_number' => $vehicle->plate_number,
                        'make' => $vehicle->make,
                        'model' => $vehicle->model,
                        'max_weight_kg' => $vehicle->max_weight_kg,
                    ];
                }),
                'estimated_distance_km' => $distance,
                'estimated_price' => $this->calculateEstimatedPrice($distance, $order),
            ];
        });

        // Sort by availability (online + accepting orders first), then by rating, then by distance
        $logistics = $logistics->sortBy([
            ['availability_score', 'desc'],
            ['average_rating', 'desc'],
            ['estimated_distance_km', 'asc'],
        ])->values();

        return Inertia::render('buyer/logistics/Select', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'total' => $order->total,
                'shipping_address' => $order->shipping_address,
                'items' => $order->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'total_price' => $item->total_price,
                        'product_data' => $item->product_data,
                    ];
                }),
            ],
            'logistics' => $logistics,
            'filters' => [
                'search' => $request->search ?? '',
                'min_rating' => $request->min_rating ?? null,
                'vehicle_type' => $request->vehicle_type ?? '',
                'delivery_coverage' => $request->delivery_coverage ?? '',
            ],
        ]);
    }

    /**
     * Show logistics details
     */
    public function showLogistics($orderId, $logisticsId): Response
    {
        $buyer = auth()->user();
        
        $order = BuyerOrder::where('buyer_id', $buyer->id)->findOrFail($orderId);
        $logistics = LogisticsUser::with(['user', 'vehicles', 'ratings.buyer'])
            ->findOrFail($logisticsId);

        // Get recent reviews
        $recentRatings = $logistics->ratings()
            ->with('buyer')
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('buyer/logistics/Show', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'total' => $order->total,
                'shipping_address' => $order->shipping_address,
            ],
            'logistics' => [
                'id' => $logistics->id,
                'user_id' => $logistics->user_id,
                'name' => $logistics->user->name,
                'phone' => $logistics->phone,
                'email' => $logistics->email,
                'profile_photo' => $logistics->profile_photo,
                'average_rating' => $logistics->average_rating,
                'total_deliveries' => $logistics->total_deliveries,
                'completed_deliveries' => $logistics->completed_deliveries,
                'cancelled_deliveries' => $logistics->cancelled_deliveries,
                'success_rate' => $logistics->success_rate,
                'delivery_coverage' => $logistics->delivery_coverage,
                'is_online' => $logistics->is_online,
                'vehicles' => $logistics->vehicles->where('status', 'approved')->map(function ($vehicle) {
                    return [
                        'id' => $vehicle->id,
                        'vehicle_type' => $vehicle->vehicle_type,
                        'plate_number' => $vehicle->plate_number,
                        'make' => $vehicle->make,
                        'model' => $vehicle->model,
                        'year' => $vehicle->year,
                        'color' => $vehicle->color,
                        'max_weight_kg' => $vehicle->max_weight_kg,
                        'photos' => $vehicle->photos,
                    ];
                }),
                'recent_ratings' => $recentRatings->map(function ($rating) {
                    return [
                        'id' => $rating->id,
                        'rating' => $rating->rating,
                        'review' => $rating->review,
                        'buyer_name' => $rating->buyer->name ?? 'Anonymous',
                        'created_at' => $rating->created_at,
                    ];
                }),
            ],
            'estimated_distance' => $this->calculateDistance(
                $order->shipping_address['city'] ?? 'Lagos',
                'Lagos'
            ),
            'estimated_price' => $this->calculateEstimatedPrice(
                $this->calculateDistance($order->shipping_address['city'] ?? 'Lagos', 'Lagos'),
                $order
            ),
        ]);
    }

    /**
     * Negotiate price with logistics
     */
    public function negotiatePrice(Request $request, $orderId, $logisticsId)
    {
        $buyer = auth()->user();
        
        $order = BuyerOrder::where('buyer_id', $buyer->id)->findOrFail($orderId);
        $logistics = LogisticsUser::findOrFail($logisticsId);

        $validated = $request->validate([
            'proposed_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        // Create or update logistics order with negotiation
        $logisticsOrder = LogisticsOrder::firstOrCreate(
            ['buyer_order_id' => $order->id],
            [
                'logistics_user_id' => $logistics->id,
                'order_number' => 'LOG-' . strtoupper(\Illuminate\Support\Str::random(10)),
                'status' => 'new',
                'pickup_location' => [
                    'city' => 'Lagos', // Default - should come from vendor address
                    'address' => 'Vendor Address',
                ],
                'delivery_location' => $order->shipping_address,
                'negotiated_price' => $validated['proposed_price'],
                'negotiation_notes' => $validated['notes'],
                'payment_status' => 'pending',
            ]
        );

        // Update if exists
        if ($logisticsOrder->wasRecentlyCreated === false) {
            $logisticsOrder->update([
                'logistics_user_id' => $logistics->id,
                'negotiated_price' => $validated['proposed_price'],
                'negotiation_notes' => $validated['notes'],
            ]);
        }

        // Create notification for logistics user
        \App\Models\Logistics\LogisticsNotification::create([
            'logistics_user_id' => $logistics->id,
            'logistics_order_id' => $logisticsOrder->id,
            'type' => 'price_negotiation',
            'title' => 'Price Negotiation Request',
            'message' => "Buyer proposed price: ₦" . number_format($validated['proposed_price'], 2),
            'is_read' => false,
        ]);

        return back()->with('success', 'Price negotiation sent to logistics agent.');
    }

    /**
     * Select logistics and proceed to payment
     */
    public function selectAndPay(Request $request, $orderId, $logisticsId)
    {
        $buyer = auth()->user();
        
        $order = BuyerOrder::where('buyer_id', $buyer->id)->findOrFail($orderId);
        $logistics = LogisticsUser::findOrFail($logisticsId);

        $validated = $request->validate([
            'vehicle_id' => 'nullable|exists:logistics_vehicles,id',
            'agreed_price' => 'required|numeric|min:0',
        ]);

        // Create or update logistics order with status 'new' (logistics agent needs to accept)
        $logisticsOrder = LogisticsOrder::firstOrCreate(
            ['buyer_order_id' => $order->id],
            [
                'logistics_user_id' => $logistics->id,
                'vehicle_id' => $validated['vehicle_id'] ?? null,
                'order_number' => 'LOG-' . strtoupper(\Illuminate\Support\Str::random(10)),
                'status' => 'new', // Logistics agent needs to accept
                'pickup_location' => [
                    'city' => 'Lagos',
                    'address' => 'Vendor Address',
                ],
                'delivery_location' => $order->shipping_address,
                'negotiated_price' => $validated['agreed_price'],
                'price_agreed_at' => now(),
                'payment_status' => 'pending',
            ]
        );

        if ($logisticsOrder->wasRecentlyCreated === false) {
            $logisticsOrder->update([
                'logistics_user_id' => $logistics->id,
                'vehicle_id' => $validated['vehicle_id'] ?? null,
                'negotiated_price' => $validated['agreed_price'],
                'price_agreed_at' => now(),
                'status' => 'new', // Reset to new if updating
            ]);
        }

        // Update buyer order with logistics provider
        $order->update([
            'logistics_provider_id' => $logistics->user_id,
        ]);

        // Create notification for logistics agent
        \App\Models\Logistics\LogisticsNotification::create([
            'logistics_user_id' => $logistics->id,
            'logistics_order_id' => $logisticsOrder->id,
            'type' => 'new_order',
            'title' => 'New Order Assigned',
            'message' => "You have been assigned order #{$logisticsOrder->order_number}. Please accept to proceed.",
            'is_read' => false,
        ]);

        // Calculate platform fee (10% of logistics price)
        $platformFee = $validated['agreed_price'] * 0.10;
        $logisticsEarnings = $validated['agreed_price'] - $platformFee;

        $logisticsOrder->update([
            'platform_fee' => $platformFee,
            'logistics_earnings' => $logisticsEarnings,
        ]);

        // Redirect to payment page
        return redirect()->route('buyer.logistics.payment', [
            'orderId' => $order->id,
            'logisticsOrderId' => $logisticsOrder->id,
        ]);
    }

    /**
     * Show payment page
     */
    public function payment($orderId, $logisticsOrderId): Response|RedirectResponse
    {
        $buyer = auth()->user();
        
        $order = BuyerOrder::where('buyer_id', $buyer->id)->findOrFail($orderId);
        $logisticsOrder = LogisticsOrder::where('buyer_order_id', $order->id)
            ->with('logisticsUser.user')
            ->findOrFail($logisticsOrderId);

        if ($logisticsOrder->payment_status === 'paid') {
            return redirect()->route('buyer.orders.show', $order->id)
                ->with('info', 'Logistics payment already completed.');
        }

        return Inertia::render('buyer/logistics/Payment', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
            ],
            'logisticsOrder' => [
                'id' => $logisticsOrder->id,
                'order_number' => $logisticsOrder->order_number,
                'negotiated_price' => $logisticsOrder->negotiated_price,
                'platform_fee' => $logisticsOrder->platform_fee,
                'logistics_earnings' => $logisticsOrder->logistics_earnings,
                'total' => $logisticsOrder->negotiated_price,
                'logistics_name' => $logisticsOrder->logisticsUser->user->name ?? 'N/A',
            ],
        ]);
    }

    /**
     * Process payment
     */
    public function processPayment(Request $request, $orderId, $logisticsOrderId)
    {
        $buyer = auth()->user();
        
        $order = BuyerOrder::where('buyer_id', $buyer->id)->findOrFail($orderId);
        $logisticsOrder = LogisticsOrder::where('buyer_order_id', $order->id)
            ->findOrFail($logisticsOrderId);

        $validated = $request->validate([
            'payment_method' => 'required|string|in:wallet,bank_transfer,card',
        ]);

        // Process payment based on method
        if ($validated['payment_method'] === 'wallet') {
            if ($buyer->wallet_balance < $logisticsOrder->negotiated_price) {
                return back()->withErrors(['payment' => 'Insufficient wallet balance.']);
            }
            
            // Deduct from buyer wallet
            $buyer->decrement('wallet_balance', $logisticsOrder->negotiated_price);
        }

        // Update payment status
        $logisticsOrder->update([
            'payment_status' => 'paid',
        ]);

        // Credit to logistics wallet as pending
        $logistics = $logisticsOrder->logisticsUser;
        $balanceBefore = $logistics->pending_balance;
        $logistics->increment('pending_balance', $logisticsOrder->logistics_earnings);
        $balanceAfter = $logistics->pending_balance;

        // Create wallet transaction
        \App\Models\Logistics\LogisticsWalletTransaction::create([
            'logistics_user_id' => $logistics->id,
            'logistics_order_id' => $logisticsOrder->id,
            'type' => 'earning',
            'amount' => $logisticsOrder->logistics_earnings,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'status' => 'pending',
            'description' => 'Payment for order #' . $logisticsOrder->order_number,
        ]);

        // Create notification
        \App\Models\Logistics\LogisticsNotification::create([
            'logistics_user_id' => $logistics->id,
            'logistics_order_id' => $logisticsOrder->id,
            'type' => 'payment_received',
            'title' => 'Payment Received',
            'message' => 'Payment of ₦' . number_format($logisticsOrder->logistics_earnings, 2) . ' received for order #' . $logisticsOrder->order_number,
            'is_read' => false,
        ]);

        return redirect()->route('buyer.orders.show', $order->id)
            ->with('success', 'Logistics payment completed successfully!');
    }

    /**
     * Calculate estimated distance (simplified - use Google Maps API in production)
     */
    private function calculateDistance($from, $to): float
    {
        // Simplified calculation - in production use Google Maps Distance Matrix API
        return rand(5, 50); // Random distance between 5-50km for demo
    }

    /**
     * Calculate estimated price based on distance and order weight
     */
    private function calculateEstimatedPrice(float $distance, BuyerOrder $order): float
    {
        // Base price per km
        $basePricePerKm = 50;
        
        // Calculate based on distance
        $estimatedPrice = $distance * $basePricePerKm;
        
        // Add weight factor (simplified)
        $totalWeight = $order->items->sum(function ($item) {
            return ($item->product_data['weight'] ?? 1) * $item->quantity;
        });
        
        if ($totalWeight > 10) {
            $estimatedPrice += ($totalWeight - 10) * 20; // Extra charge for heavy items
        }
        
        return round($estimatedPrice, 2);
    }
}

