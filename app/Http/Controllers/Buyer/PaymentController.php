<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use App\Services\CouponService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;

class PaymentController extends Controller
{
    private $publicKey;
    private $secretKey;
    private $encryptionKey;

    public function __construct()
    {
        // Flutterwave keys from dynamic settings
        $this->publicKey = PaymentGatewayService::getFlutterwavePublicKey();
        $this->secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
        $this->encryptionKey = PaymentGatewayService::getFlutterwaveEncryptionKey();
        
        // Set Stripe API key from dynamic settings
        Stripe::setApiKey(PaymentGatewayService::getStripeSecretKey());
    }

    /**
     * Initialize payment (Flutterwave or Stripe)
     */
    public function initialize(Request $request)
    {
        $buyer = auth()->user();

        // Accept both GET (query params) and POST (form data)
        // For GET requests, merge query params into request for validation
        if ($request->isMethod('get')) {
            $request->merge($request->query());
        }
        
        $validated = $request->validate([
            'shipping_address_id' => 'required|exists:buyer_addresses,id',
            'coupon_code' => 'nullable|string|max:50',
            'payment_method' => 'nullable|string|in:card,stripe,flutterwave',
        ]);
        
        $paymentMethod = $validated['payment_method'] ?? $request->input('payment_method', 'card');
        
        // Map 'card' to 'flutterwave' for backward compatibility
        if ($paymentMethod === 'card') {
            $paymentMethod = 'flutterwave';
        }
        
        // If payment method is stripe, use Stripe payment
        if ($paymentMethod === 'stripe') {
            return $this->initializeStripe($request, $validated);
        }
        
        // Default to Flutterwave for 'flutterwave' or any other value

        $cartItems = $buyer->buyerCart()->with(['product.vendor', 'product', 'variation'])->get();

        if ($cartItems->isEmpty()) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }

        $productsWithoutWeight = $this->getCartProductsWithoutWeight($cartItems);
        if (!empty($productsWithoutWeight)) {
            return back()->withErrors(['cart' => 'Shipping cannot be calculated. The following product(s) do not have a weight set: ' . implode(', ', $productsWithoutWeight) . '. Please ask the vendor to add weight to these products, or remove them from your cart.']);
        }

        // Group items by vendor
        $itemsByVendor = $cartItems->groupBy(function ($item) {
            return $item->product->vendor_id;
        });

        $orders = [];
        $totalAmount = 0;
        $cartSubtotal = $cartItems->sum(function ($item) {
            $price = $item->variation ? $item->variation->price : $item->product->price;
            return $price * $item->quantity;
        });

        foreach ($itemsByVendor as $vendorUserId => $items) {
            $vendorUser = \App\Models\User::with('vendor')->find($vendorUserId);
            if (!$vendorUser) {
                return back()->withErrors(['cart' => 'One or more products have invalid vendor information.']);
            }
            
            $vendor = $vendorUser->vendor;
            if (!$vendor) {
                $vendor = \App\Models\Vendor::create([
                    'user_id' => $vendorUserId,
                    'store_name' => $vendorUser->store_name ?? 'Store',
                    'store_description' => $vendorUser->store_description,
                    'store_logo' => $vendorUser->store_logo,
                    'status' => 'active',
                ]);
            }
            
            $address = $buyer->buyerAddresses()->findOrFail($validated['shipping_address_id']);

            // Calculate totals
            $subtotal = $items->sum(function ($item) {
                $price = $item->variation ? $item->variation->price : $item->product->price;
                return $price * $item->quantity;
            });

            // Apply coupon if provided
            $couponDiscount = 0;
            $couponId = null;
            if (!empty($validated['coupon_code'])) {
                $couponService = new CouponService();
                // For vendor-specific coupons, calculate discount only for this vendor's items
                // For platform-wide coupons, calculate proportionally
                $couponResult = $couponService->validateCoupon($validated['coupon_code'], $cartItems, $cartSubtotal);
                
                if ($couponResult['valid']) {
                    // Check if coupon applies to this vendor's products
                    if ($couponResult['coupon']->vendor_id === null) {
                        // Platform-wide coupon - apply proportionally to this vendor's subtotal
                        $proportion = $subtotal / $cartSubtotal;
                        $couponDiscount = $couponResult['discount'] * $proportion;
                        $couponId = $couponResult['coupon']->id;
                    } elseif ($couponResult['coupon']->vendor_id == $vendorUserId) {
                        // Vendor-specific coupon - apply full discount to this vendor's items
                        $couponDiscount = $couponResult['discount'];
                        $couponId = $couponResult['coupon']->id;
                    }
                }
            }

            $shippingSettings = \App\Models\ShippingSetting::get();
            $taxRate = (float) ($shippingSettings->tax_percentage ?? 7.5) / 100;
            $tax = ($subtotal - $couponDiscount) * $taxRate;

            // Shipping: Haversine distance + total weight (quantity × product weight)
            $shippingCost = 0;
            $distanceKm = null;
            $estimatedDeliveryTime = null;
            $deliveryLat = $address->latitude ?? null;
            $deliveryLng = $address->longitude ?? null;
            $totalWeightKg = $this->getItemsTotalWeightKg($items);

            if ($address && $deliveryLat !== null && $deliveryLng !== null) {
                $mapboxService = new \App\Services\MapboxShippingService();
                $result = $mapboxService->calculateFromCoordinates((float) $deliveryLat, (float) $deliveryLng, $totalWeightKg);
                if ($result['success']) {
                    $shippingCost = $result['shipping_fee'];
                    $distanceKm = $result['distance_km'];
                    $estimatedDeliveryTime = $result['estimated_delivery_time'];
                } else {
                    return back()->withErrors(['shipping' => $result['error'] ?? 'Delivery address is outside our service area.']);
                }
            } elseif ($address) {
                $distanceKm = $this->calculateDistance($address);
                $mapboxService = new \App\Services\MapboxShippingService();
                $feeResult = $mapboxService->calculateShippingFee($distanceKm, $totalWeightKg);
                if ($feeResult['success']) {
                    $shippingCost = $feeResult['shipping_fee'];
                    $estimatedDeliveryTime = $feeResult['estimated_delivery_time'] ?? null;
                }
            }

            $total = ($subtotal - $couponDiscount) + $tax + $shippingCost;
            $totalAmount += $total;

            // Generate order number
            $orderNumber = 'ORD-' . strtoupper(Str::random(10));

            // Create order with pending payment
            $order = BuyerOrder::create([
                'buyer_id' => $buyer->id,
                'vendor_id' => $vendor->id,
                'order_number' => $orderNumber,
                'shipping_address' => [
                    'first_name' => $address->first_name,
                    'last_name' => $address->last_name,
                    'phone' => $address->phone,
                    'email' => $address->email,
                    'address_line_1' => $address->address_line_1,
                    'address_line_2' => $address->address_line_2,
                    'closest_bus_stop' => $address->closest_bus_stop,
                    'city' => $address->city,
                    'state' => $address->state,
                    'country' => $address->country,
                ],
                'delivery_lat' => $deliveryLat,
                'delivery_lng' => $deliveryLng,
                'distance_km' => $distanceKm,
                'estimated_delivery_time' => $estimatedDeliveryTime,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'coupon_id' => $couponId,
                'coupon_discount' => $couponDiscount,
                'total' => $total,
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => $paymentMethod === 'stripe' ? 'stripe' : 'flutterwave',
                'vendor_delivery_status' => 'pending', // Vendor must deliver to platform first
            ]);

            // Create order items
            foreach ($items as $cartItem) {
                $price = $cartItem->variation ? $cartItem->variation->price : $cartItem->product->price;
                
                \App\Models\Buyer\BuyerOrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'variation_id' => $cartItem->variation_id,
                    'product_name' => $cartItem->product->name,
                    'product_sku' => $cartItem->variation ? $cartItem->variation->sku : $cartItem->product->sku,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $price,
                    'total_price' => $price * $cartItem->quantity,
                    'product_data' => $cartItem->product->toArray(),
                ]);
            }

            $orders[] = $order;
        }

        // Apply coupon usage (increment used_count) if coupon was used
        if (!empty($validated['coupon_code'])) {
            $couponService = new CouponService();
            $couponResult = $couponService->validateCoupon($validated['coupon_code'], $cartItems, $cartSubtotal);
            if ($couponResult['valid'] && $couponResult['coupon']) {
                $couponService->applyCouponToOrder($couponResult['coupon']);
            }
        }

        // Check if Flutterwave keys are configured
        if (empty($this->secretKey) || empty($this->publicKey)) {
            \Log::error('Flutterwave keys not configured for cart payment', [
                'secret_key_set' => !empty($this->secretKey),
                'public_key_set' => !empty($this->publicKey),
            ]);
            return back()->withErrors(['payment' => 'Flutterwave payment is not configured. Please ensure FLUTTERWAVE_SECRET_KEY and FLUTTERWAVE_PUBLISHABLE_KEY are set in your .env file and run: php artisan config:clear']);
        }

        // Generate unique transaction reference
        $txRef = 'TXN-' . strtoupper(Str::random(12)) . '-' . time();

        // Prepare payment data
        $paymentData = [
            'tx_ref' => $txRef,
            'amount' => round($totalAmount, 2),
            'currency' => 'NGN',
            'payment_options' => 'card,banktransfer,ussd',
            'redirect_url' => url(route('buyer.payment.callback')),
            'customer' => [
                'email' => $buyer->email,
                'phonenumber' => $address->phone ?? $buyer->phone ?? '08000000000',
                'name' => $buyer->name,
            ],
            'customizations' => [
                'title' => 'Jumia Nigeria',
                'description' => 'Order Payment',
                'logo' => asset('images/logo.png'),
            ],
            'meta' => [
                'order_ids' => array_map(fn($order) => $order->id, $orders),
                'buyer_id' => $buyer->id,
            ],
        ];

        // Initialize Flutterwave payment using API
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->secretKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.flutterwave.com/v3/payments', $paymentData);
            
            $result = $response->json();
            
            if ($response->successful() && isset($result['status']) && $result['status'] === 'success' && isset($result['data']['link'])) {
                // Store transaction reference in orders
                foreach ($orders as $order) {
                    $order->update(['transaction_id' => $txRef]);
                }

                return Inertia::render('buyer/payment/Checkout', [
                    'paymentUrl' => $result['data']['link'],
                    'orders' => $orders,
                    'totalAmount' => $totalAmount,
                ]);
            } else {
                // Delete created orders if payment initialization fails
                foreach ($orders as $order) {
                    $order->items()->delete();
                    $order->delete();
                }
                
                // Extract error message from various possible response structures
                $errorMessage = 'Failed to initialize payment. Please try again.';
                
                if (isset($result['message'])) {
                    $errorMessage = $result['message'];
                } elseif (isset($result['data']['message'])) {
                    $errorMessage = $result['data']['message'];
                } elseif (isset($result['data']['processor_response'])) {
                    $errorMessage = $result['data']['processor_response'];
                }
                
                \Log::error('Flutterwave cart payment initialization failed', [
                    'status_code' => $response->status(),
                    'response' => $result,
                    'request_data' => [
                        'tx_ref' => $paymentData['tx_ref'],
                        'amount' => $paymentData['amount'],
                        'currency' => $paymentData['currency'],
                    ]
                ]);
                
                return back()->withErrors(['payment' => $errorMessage]);
            }
        } catch (\Exception $e) {
            // Delete created orders if payment initialization fails
            foreach ($orders as $order) {
                $order->items()->delete();
                $order->delete();
            }
            
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Handle Flutterwave payment callback
     */
    public function callback(Request $request)
    {
        $txRef = $request->query('tx_ref');
        $transactionId = $request->query('transaction_id');
        $status = $request->query('status');

        if (!$txRef) {
            return redirect()->route('buyer.cart.index')
                ->withErrors(['payment' => 'Invalid payment reference.']);
        }

        // Find orders by transaction reference
        $orders = BuyerOrder::where('transaction_id', $txRef)->get();

        if ($orders->isEmpty()) {
            return redirect()->route('buyer.cart.index')
                ->withErrors(['payment' => 'Order not found.']);
        }

        // If status is cancelled, redirect back
        if ($status === 'cancelled') {
            return redirect()->route('buyer.cart.index')
                ->withErrors(['payment' => 'Payment was cancelled.']);
        }

        // Verify transaction with Flutterwave API
        try {
            // First, get transaction ID if provided
            if ($transactionId) {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->secretKey,
                    'Content-Type' => 'application/json',
                ])->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");
            } else {
                // Verify by reference
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->secretKey,
                    'Content-Type' => 'application/json',
                ])->get("https://api.flutterwave.com/v3/transactions/verify-by-reference?tx_ref={$txRef}");
            }
            
            $result = $response->json();
            
            if ($response->successful() && isset($result['status']) && $result['status'] === 'success' && isset($result['data']['status']) && $result['data']['status'] === 'successful') {
                // Payment successful
                $buyer = $orders[0]->buyer;
                
                // Update all orders
                foreach ($orders as $order) {
                    $order->update([
                        'payment_status' => 'paid',
                        'status' => 'processing',
                        'transaction_id' => $result['data']['id'] ?? $txRef,
                    ]);
                    
                }

                // Clear cart if buyer is authenticated
                if (auth()->check() && auth()->user()->id === $buyer->id) {
                    $buyer->buyerCart()->delete();
                }

                // Create notification
                \App\Models\Buyer\BuyerNotification::create([
                    'buyer_id' => $buyer->id,
                    'type' => 'order_created',
                    'title' => 'Payment Successful',
                    'message' => 'Your payment was successful. Order #' . $orders[0]->order_number . ' has been placed.',
                    'action_url' => '/buyer/orders/' . $orders[0]->id,
                ]);

                // If user is authenticated, redirect to order details
                if (auth()->check() && auth()->user()->id === $buyer->id) {
                    return redirect()->route('buyer.orders.show', $orders[0]->id)
                        ->with('success', 'Payment successful! Your order has been placed.');
                } else {
                    // Redirect to login with message
                    return redirect()->route('buyer.login')
                        ->with('success', 'Payment successful! Please login to view your order.');
                }
            } else {
                // Payment failed
                foreach ($orders as $order) {
                    $order->update([
                        'payment_status' => 'pending',
                        'status' => 'pending',
                    ]);
                }

                return redirect()->route('buyer.cart.index')
                    ->withErrors(['payment' => 'Payment was not successful. Please try again.']);
            }
        } catch (\Exception $e) {
            return redirect()->route('buyer.cart.index')
                ->withErrors(['payment' => 'Payment verification failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Handle Flutterwave webhook
     */
    public function webhook(Request $request)
    {
        // Verify webhook signature (optional but recommended)
        $secretHash = $request->header('verif-hash');
        
        // Get webhook data
        $data = $request->all();
        
        // Log webhook for debugging
        \Log::info('Flutterwave Webhook', $data);
        
        if (isset($data['data']['tx_ref'])) {
            $txRef = $data['data']['tx_ref'];
            $status = $data['data']['status'] ?? null;
            
            // Find orders by transaction reference
            $orders = BuyerOrder::where('transaction_id', $txRef)->get();
            
            if ($orders->isNotEmpty() && $status === 'successful') {
                // Update orders
                foreach ($orders as $order) {
                    if ($order->payment_status !== 'paid') {
                        $order->update([
                            'payment_status' => 'paid',
                            'status' => 'processing',
                            'transaction_id' => $data['data']['id'] ?? $txRef,
                        ]);
                        
                        
                        // Clear cart if buyer exists
                        if ($order->buyer) {
                            $order->buyer->buyerCart()->delete();
                        }
                        
                        // Create notification
                        \App\Models\Buyer\BuyerNotification::create([
                            'buyer_id' => $order->buyer_id,
                            'type' => 'order_created',
                            'title' => 'Payment Successful',
                            'message' => 'Your payment was successful. Order #' . $order->order_number . ' has been placed.',
                            'action_url' => '/buyer/orders/' . $order->id,
                        ]);
                    }
                }
            }
        }
        
        return response()->json(['status' => 'success'], 200);
    }

    /**
     * Initialize Stripe payment
     */
    private function initializeStripe(Request $request, array $validated)
    {
        // Check if Stripe keys are configured
        $stripeSecretKey = PaymentGatewayService::getStripeSecretKey();
        $stripePublishableKey = PaymentGatewayService::getStripePublishableKey();
        
        if (empty($stripeSecretKey) || empty($stripePublishableKey)) {
            return back()->withErrors(['payment' => 'Stripe payment is not configured. Please configure Stripe keys in Admin Settings > Payment Settings.']);
        }
        
        $buyer = auth()->user();

        $cartItems = $buyer->buyerCart()->with(['product.vendor', 'product', 'variation'])->get();

        if ($cartItems->isEmpty()) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }

        $productsWithoutWeight = $this->getCartProductsWithoutWeight($cartItems);
        if (!empty($productsWithoutWeight)) {
            return back()->withErrors(['cart' => 'Shipping cannot be calculated. The following product(s) do not have a weight set: ' . implode(', ', $productsWithoutWeight) . '. Please ask the vendor to add weight to these products, or remove them from your cart.']);
        }

        // Group items by vendor
        $itemsByVendor = $cartItems->groupBy(function ($item) {
            return $item->product->vendor_id;
        });

        $orders = [];
        $totalAmount = 0;
        $cartSubtotal = $cartItems->sum(function ($item) {
            $price = $item->variation ? $item->variation->price : $item->product->price;
            return $price * $item->quantity;
        });

        foreach ($itemsByVendor as $vendorUserId => $items) {
            $vendorUser = \App\Models\User::with('vendor')->find($vendorUserId);
            if (!$vendorUser) {
                return back()->withErrors(['cart' => 'One or more products have invalid vendor information.']);
            }
            
            $vendor = $vendorUser->vendor;
            if (!$vendor) {
                $vendor = \App\Models\Vendor::create([
                    'user_id' => $vendorUserId,
                    'store_name' => $vendorUser->store_name ?? 'Store',
                    'store_description' => $vendorUser->store_description,
                    'store_logo' => $vendorUser->store_logo,
                    'status' => 'active',
                ]);
            }
            
            $address = $buyer->buyerAddresses()->findOrFail($validated['shipping_address_id']);

            // Calculate totals
            $subtotal = $items->sum(function ($item) {
                $price = $item->variation ? $item->variation->price : $item->product->price;
                return $price * $item->quantity;
            });

            // Apply coupon if provided
            $couponDiscount = 0;
            $couponId = null;
            if (!empty($validated['coupon_code'])) {
                $couponService = new CouponService();
                $couponResult = $couponService->validateCoupon($validated['coupon_code'], $cartItems, $cartSubtotal);
                
                if ($couponResult['valid']) {
                    if ($couponResult['coupon']->vendor_id === null) {
                        $proportion = $subtotal / $cartSubtotal;
                        $couponDiscount = $couponResult['discount'] * $proportion;
                        $couponId = $couponResult['coupon']->id;
                    } elseif ($couponResult['coupon']->vendor_id == $vendorUserId) {
                        $couponDiscount = $couponResult['discount'];
                        $couponId = $couponResult['coupon']->id;
                    }
                }
            }

            $shippingSettings = \App\Models\ShippingSetting::get();
            $taxRate = (float) ($shippingSettings->tax_percentage ?? 7.5) / 100;
            $tax = ($subtotal - $couponDiscount) * $taxRate;

            // Shipping: Haversine distance + total weight (quantity × product weight)
            $shippingCost = 0;
            $distanceKm = null;
            $estimatedDeliveryTime = null;
            $deliveryLat = $address->latitude ?? null;
            $deliveryLng = $address->longitude ?? null;
            $totalWeightKg = $this->getItemsTotalWeightKg($items);

            if ($address && $deliveryLat !== null && $deliveryLng !== null) {
                $mapboxService = new \App\Services\MapboxShippingService();
                $result = $mapboxService->calculateFromCoordinates((float) $deliveryLat, (float) $deliveryLng, $totalWeightKg);
                if ($result['success']) {
                    $shippingCost = $result['shipping_fee'];
                    $distanceKm = $result['distance_km'];
                    $estimatedDeliveryTime = $result['estimated_delivery_time'];
                } else {
                    return back()->withErrors(['shipping' => $result['error'] ?? 'Delivery address is outside our service area.']);
                }
            } elseif ($address) {
                $distanceKm = $this->calculateDistance($address);
                $mapboxService = new \App\Services\MapboxShippingService();
                $feeResult = $mapboxService->calculateShippingFee($distanceKm, $totalWeightKg);
                if ($feeResult['success']) {
                    $shippingCost = $feeResult['shipping_fee'];
                    $estimatedDeliveryTime = $feeResult['estimated_delivery_time'] ?? null;
                }
            }

            $total = ($subtotal - $couponDiscount) + $tax + $shippingCost;
            $totalAmount += $total;

            // Generate order number
            $orderNumber = 'ORD-' . strtoupper(Str::random(10));

            // Create order with pending payment
            $order = BuyerOrder::create([
                'buyer_id' => $buyer->id,
                'vendor_id' => $vendor->id,
                'order_number' => $orderNumber,
                'shipping_address' => [
                    'first_name' => $address->first_name,
                    'last_name' => $address->last_name,
                    'phone' => $address->phone,
                    'email' => $address->email,
                    'address_line_1' => $address->address_line_1,
                    'address_line_2' => $address->address_line_2,
                    'closest_bus_stop' => $address->closest_bus_stop,
                    'city' => $address->city,
                    'state' => $address->state,
                    'country' => $address->country,
                ],
                'delivery_lat' => $deliveryLat,
                'delivery_lng' => $deliveryLng,
                'distance_km' => $distanceKm,
                'estimated_delivery_time' => $estimatedDeliveryTime,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'coupon_id' => $couponId,
                'coupon_discount' => $couponDiscount,
                'total' => $total,
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => 'stripe',
            ]);

            // Create order items
            foreach ($items as $cartItem) {
                $price = $cartItem->variation ? $cartItem->variation->price : $cartItem->product->price;
                
                \App\Models\Buyer\BuyerOrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'variation_id' => $cartItem->variation_id,
                    'product_name' => $cartItem->product->name,
                    'product_sku' => $cartItem->variation ? $cartItem->variation->sku : $cartItem->product->sku,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $price,
                    'total_price' => $price * $cartItem->quantity,
                    'product_data' => $cartItem->product->toArray(),
                ]);
            }

            $orders[] = $order;
        }

        // Apply coupon usage if coupon was used
        if (!empty($validated['coupon_code'])) {
            $couponService = new CouponService();
            $couponResult = $couponService->validateCoupon($validated['coupon_code'], $cartItems, $cartSubtotal);
            if ($couponResult['valid'] && $couponResult['coupon']) {
                $couponService->applyCouponToOrder($couponResult['coupon']);
            }
        }

        // Generate unique transaction reference
        $txRef = 'STRIPE-' . strtoupper(Str::random(12)) . '-' . time();

        // Store transaction reference in orders
        foreach ($orders as $order) {
            $order->update(['transaction_id' => $txRef]);
        }

        // Convert NGN to USD for Stripe payment
        // Note: Stripe requires USD payments, so we convert from NGN
        $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
        $totalInUSD = $totalAmount / $exchangeRate;
        $totalInCents = round($totalInUSD * 100); // Convert to cents (USD smallest unit)
        
        // Stripe minimum charge is $0.50 USD (50 cents)
        if ($totalInCents < 50) {
            // Delete created orders if amount is too small
            foreach ($orders as $order) {
                $order->items()->delete();
                $order->delete();
            }
            
            return back()->withErrors(['payment' => 'Payment amount is too small. Minimum charge is $0.50 USD.']);
        }

        try {
            // Create Stripe Checkout Session
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd', // Stripe payments in USD
                        'product_data' => [
                            'name' => 'Order Payment - ' . $orders[0]->order_number,
                            'description' => 'Total: ' . number_format($totalAmount, 2) . ' NGN (≈ $' . number_format($totalInUSD, 2) . ' USD at rate 1 USD = ' . $exchangeRate . ' NGN)',
                        ],
                        'unit_amount' => $totalInCents,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('buyer.payment.stripe.callback') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('buyer.cart.index') . '?canceled=true',
                'customer_email' => $buyer->email,
                'metadata' => [
                    'order_ids' => implode(',', array_map(fn($order) => $order->id, $orders)),
                    'buyer_id' => $buyer->id,
                    'transaction_ref' => $txRef,
                ],
            ]);

            if ($session && $session->url) {
                return redirect($session->url);
            } else {
                throw new \Exception('Failed to create Stripe checkout session.');
            }
        } catch (ApiErrorException $e) {
            // Delete created orders if payment initialization fails
            foreach ($orders as $order) {
                $order->items()->delete();
                $order->delete();
            }
            
            return back()->withErrors(['payment' => 'Failed to initialize Stripe payment: ' . $e->getMessage()]);
        } catch (\Exception $e) {
            // Delete created orders if payment initialization fails
            foreach ($orders as $order) {
                $order->items()->delete();
                $order->delete();
            }
            
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Handle Stripe payment callback
     */
    public function stripeCallback(Request $request)
    {
        $sessionId = $request->query('session_id');

        if (!$sessionId) {
            return redirect()->route('buyer.cart.index')
                ->withErrors(['payment' => 'Invalid payment session.']);
        }

        try {
            $session = Session::retrieve($sessionId);

            if ($session->payment_status === 'paid') {
                // Get order IDs from metadata
                $orderIds = explode(',', $session->metadata->order_ids ?? '');
                $orders = BuyerOrder::whereIn('id', $orderIds)->get();

                if ($orders->isEmpty()) {
                    return redirect()->route('buyer.cart.index')
                        ->withErrors(['payment' => 'Order not found.']);
                }

                $buyer = $orders[0]->buyer;

                // Update all orders
                foreach ($orders as $order) {
                    $order->update([
                        'payment_status' => 'paid',
                        'status' => 'processing',
                        'transaction_id' => $session->id,
                    ]);
                    
                }

                // Clear cart
                if (auth()->check() && auth()->user()->id === $buyer->id) {
                    $buyer->buyerCart()->delete();
                }

                // Create notification
                \App\Models\Buyer\BuyerNotification::create([
                    'buyer_id' => $buyer->id,
                    'type' => 'order_created',
                    'title' => 'Payment Successful',
                    'message' => 'Your payment was successful. Order #' . $orders[0]->order_number . ' has been placed.',
                    'action_url' => '/buyer/orders/' . $orders[0]->id,
                ]);

                // Redirect to order details
                if (auth()->check() && auth()->user()->id === $buyer->id) {
                    return redirect()->route('buyer.orders.show', $orders[0]->id)
                        ->with('success', 'Payment successful! Your order has been placed.');
                } else {
                    return redirect()->route('buyer.login')
                        ->with('success', 'Payment successful! Please login to view your order.');
                }
            } else {
                return redirect()->route('buyer.cart.index')
                    ->withErrors(['payment' => 'Payment was not successful. Please try again.']);
            }
        } catch (\Exception $e) {
            return redirect()->route('buyer.cart.index')
                ->withErrors(['payment' => 'Payment verification failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Calculate distance from address (placeholder)
     */
    private function calculateDistance($address): float
    {
        // TODO: Implement actual distance calculation using Google Maps API
        // For now, return a default distance
        return 10.0; // 10km default
    }

    /**
     * Pay for an existing order
     */
    public function payOrder(Request $request, $orderId)
    {
        $buyer = auth()->user();
        $order = BuyerOrder::with('buyer')
            ->where('buyer_id', $buyer->id)
            ->findOrFail($orderId);

        // Check if order is already paid
        if ($order->payment_status === 'paid') {
            return back()->with('info', 'This order has already been paid.');
        }

        $validated = $request->validate([
            'payment_method' => 'required|string|in:wallet,card,stripe,flutterwave',
        ]);

        $paymentMethod = $validated['payment_method'];
        
        // Map 'card' to 'flutterwave' for backward compatibility
        if ($paymentMethod === 'card') {
            $paymentMethod = 'flutterwave';
        }

        // Handle wallet payment
        if ($paymentMethod === 'wallet') {
            if ($buyer->wallet_balance < $order->total) {
                return redirect()->back()
                    ->with('error', 'Insufficient wallet balance. Your balance: ₦' . number_format($buyer->wallet_balance, 2) . '. Order total: ₦' . number_format($order->total, 2));
            }

            // Generate unique reference
            $reference = 'WLT-' . strtoupper(Str::random(12));

            // Deduct from wallet
            $buyer->decrement('wallet_balance', $order->total);

            // Create wallet transaction
            \App\Models\Buyer\BuyerWalletTransaction::create([
                'buyer_id' => $buyer->id,
                'order_id' => $order->id,
                'type' => 'purchase',
                'amount' => $order->total,
                'balance_after' => $buyer->wallet_balance,
                'reference' => $reference,
                'payment_method' => 'wallet',
                'description' => 'Payment for order #' . $order->order_number,
                'status' => 'completed',
            ]);

            // Update order
            $order->update([
                'payment_status' => 'paid',
                'payment_method' => 'wallet',
                'status' => 'processing',
            ]);

            // Create notification
            \App\Models\Buyer\BuyerNotification::create([
                'buyer_id' => $buyer->id,
                'type' => 'payment_successful',
                'title' => 'Payment Successful',
                'message' => 'Your payment for order #' . $order->order_number . ' was successful.',
                'action_url' => '/buyer/orders/' . $order->id,
                'is_read' => false,
            ]);

            return redirect()->route('buyer.orders.show', $order->id)
                ->with('success', 'Payment successful! Your order is now being processed.');
        }

        // Handle card/stripe/flutterwave payment
        // For now, redirect to payment initialization
        if ($paymentMethod === 'stripe') {
            return $this->initializeStripeForOrder($request, $order);
        }

        // Default to Flutterwave
        return $this->initializeFlutterwaveForOrder($request, $order);
    }

    /**
     * Initialize Stripe payment for existing order
     */
    private function initializeStripeForOrder(Request $request, BuyerOrder $order)
    {
        // Check if Stripe keys are configured (from dynamic settings)
        $stripeSecretKey = PaymentGatewayService::getStripeSecretKey();
        $stripePublishableKey = PaymentGatewayService::getStripePublishableKey();
        
        if (empty($stripeSecretKey) || empty($stripePublishableKey)) {
            \Log::error('Stripe keys not configured', [
                'secret_key_set' => !empty($stripeSecretKey),
                'publishable_key_set' => !empty($stripePublishableKey),
                'order_id' => $order->id
            ]);
            return back()->withErrors(['payment' => 'Stripe payment is not configured. Please configure Stripe keys in Admin Settings > Payment Settings.']);
        }
        
        // Set Stripe API key
        Stripe::setApiKey($stripeSecretKey);
        
        // Generate unique transaction reference
        $txRef = 'STRIPE-ORDER-' . $order->id . '-' . strtoupper(Str::random(12)) . '-' . time();
        
        // Store transaction reference in order
        $order->update(['transaction_id' => $txRef]);
        
        // Convert NGN to USD for Stripe payment
        // Note: Stripe requires USD payments, so we convert from NGN
        $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
        $totalInUSD = $order->total / $exchangeRate;
        $totalInCents = round($totalInUSD * 100); // Convert to cents (USD smallest unit)
        
        // Stripe minimum charge is $0.50 USD (50 cents)
        if ($totalInCents < 50) {
            return back()->withErrors(['payment' => 'Payment amount is too small. Minimum charge is $0.50 USD.']);
        }
        
        try {
            // Create Stripe Checkout Session
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd', // Stripe payments in USD
                        'product_data' => [
                            'name' => 'Order Payment - ' . $order->order_number,
                            'description' => 'Total: ' . number_format($order->total, 2) . ' NGN (≈ $' . number_format($totalInUSD, 2) . ' USD at rate 1 USD = ' . $exchangeRate . ' NGN)',
                        ],
                        'unit_amount' => $totalInCents,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('buyer.payment.order.callback', ['order' => $order->id]) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('buyer.orders.show', $order->id),
                'customer_email' => $order->buyer->email,
                'metadata' => [
                    'order_id' => $order->id,
                    'buyer_id' => $order->buyer_id,
                    'transaction_ref' => $txRef,
                ],
            ]);

            if ($session && $session->url) {
                // For Inertia.js, we need to return a response that tells the frontend to redirect externally
                // We'll use a special Inertia response with a redirect URL
                return Inertia::render('buyer/payment/StripeRedirect', [
                    'redirectUrl' => $session->url,
                    'orderId' => $order->id,
                ]);
            } else {
                throw new \Exception('Failed to create Stripe checkout session.');
            }
        } catch (ApiErrorException $e) {
            \Log::error('Stripe payment initialization error: ' . $e->getMessage());
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        } catch (\Exception $e) {
            \Log::error('Stripe payment initialization error: ' . $e->getMessage());
            return back()->withErrors(['payment' => 'Payment initialization failed. Please try again.']);
        }
    }

    /**
     * Initialize Flutterwave payment for existing order
     */
    private function initializeFlutterwaveForOrder(Request $request, BuyerOrder $order)
    {
        // Check if Flutterwave keys are configured
        if (empty($this->secretKey) || empty($this->publicKey)) {
            \Log::error('Flutterwave keys not configured', [
                'secret_key_set' => !empty($this->secretKey),
                'public_key_set' => !empty($this->publicKey),
                'order_id' => $order->id
            ]);
            return back()->withErrors(['payment' => 'Flutterwave payment is not configured. Please ensure FLUTTERWAVE_SECRET_KEY and FLUTTERWAVE_PUBLISHABLE_KEY are set in your .env file and run: php artisan config:clear']);
        }
        
        // Validate order total
        if ($order->total <= 0) {
            \Log::error('Invalid order total for Flutterwave payment', [
                'order_id' => $order->id,
                'total' => $order->total
            ]);
            return back()->withErrors(['payment' => 'Invalid order amount. Please contact support.']);
        }
        
        // Ensure buyer relationship is loaded
        if (!$order->relationLoaded('buyer')) {
            $order->load('buyer');
        }
        
        $buyer = $order->buyer ?? auth()->user();
        
        if (!$buyer) {
            \Log::error('Buyer not found for order payment', [
                'order_id' => $order->id,
                'buyer_id' => $order->buyer_id
            ]);
            return back()->withErrors(['payment' => 'Buyer information not found. Please try again.']);
        }
        
        // Generate unique transaction reference
        $txRef = 'ORDER-' . $order->id . '-' . time() . '-' . strtoupper(Str::random(6));
        
        // Get customer phone from shipping address or buyer
        $customerPhone = '08000000000';
        if (isset($order->shipping_address['phone']) && !empty($order->shipping_address['phone'])) {
            $customerPhone = $order->shipping_address['phone'];
        } elseif (!empty($buyer->phone)) {
            $customerPhone = $buyer->phone;
        }
        
        // Prepare Flutterwave payment data - matching cart payment format exactly
        $paymentData = [
            'tx_ref' => $txRef,
            'amount' => round($order->total, 2),
            'currency' => 'NGN',
            'payment_options' => 'card,banktransfer,ussd',
            'redirect_url' => url(route('buyer.payment.order.callback', ['order' => $order->id])),
            'customer' => [
                'email' => $buyer->email,
                'phonenumber' => $customerPhone,
                'name' => $buyer->name ?? 'Customer',
            ],
            'customizations' => [
                'title' => 'Order Payment',
                'description' => 'Payment for order #' . $order->order_number,
                'logo' => asset('images/logo.png'),
            ],
            'meta' => [
                'order_id' => $order->id,
                'buyer_id' => $buyer->id,
            ],
        ];

        try {
            // Store transaction reference in order before API call
            $order->update(['transaction_id' => $txRef]);
            
            \Log::info('Flutterwave payment initialization - Starting request', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'amount' => $paymentData['amount'],
                'tx_ref' => $txRef,
                'customer_email' => $buyer->email,
                'redirect_url' => $paymentData['redirect_url'],
                'request_data' => array_merge($paymentData, ['customer' => ['email' => $buyer->email, 'name' => $buyer->name ?? 'Customer', 'phonenumber' => '***']]),
            ]);
            
            // Make API request to Flutterwave - using same format as cart payment
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->secretKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.flutterwave.com/v3/payments', $paymentData);
            
            $statusCode = $response->status();
            $result = $response->json() ?? [];
            
            \Log::info('Flutterwave payment initialization - API response received', [
                'order_id' => $order->id,
                'status_code' => $statusCode,
                'response_status' => $result['status'] ?? 'not_set',
                'has_data' => isset($result['data']),
                'has_link' => isset($result['data']['link']),
            ]);
            
            // Check HTTP status code first
            if ($statusCode >= 200 && $statusCode < 300) {
                // Check Flutterwave response status
                if (isset($result['status']) && $result['status'] === 'success') {
                    // Check if payment link exists
                    if (isset($result['data']['link']) && !empty($result['data']['link'])) {
                        \Log::info('Flutterwave payment initialization - Success', [
                            'order_id' => $order->id,
                            'payment_url' => $result['data']['link'],
                        ]);
                        
                        // Return Inertia render with payment URL
                        return Inertia::render('buyer/payment/Checkout', [
                            'paymentUrl' => $result['data']['link'],
                            'orders' => [$order],
                            'totalAmount' => $order->total,
                        ]);
                    } else {
                        // Success status but no payment link
                        $errorMsg = 'Payment link not received from Flutterwave. Please try again.';
                        \Log::error('Flutterwave payment - Missing payment link', [
                            'order_id' => $order->id,
                            'response' => $result,
                        ]);
                        return back()->withErrors(['payment' => $errorMsg]);
                    }
                } else {
                    // Flutterwave returned error status
                    $errorMsg = $this->extractFlutterwaveErrorMessage($result);
                    \Log::error('Flutterwave payment - Error status in response', [
                        'order_id' => $order->id,
                        'response' => $result,
                        'error_message' => $errorMsg,
                    ]);
                    return back()->withErrors(['payment' => $errorMsg]);
                }
            } else {
                // HTTP error (4xx, 5xx)
                $errorMsg = $this->extractFlutterwaveErrorMessage($result, $statusCode);
                \Log::error('Flutterwave payment - HTTP error', [
                    'order_id' => $order->id,
                    'status_code' => $statusCode,
                    'response' => $result,
                    'response_body' => $response->body(),
                    'error_message' => $errorMsg,
                    'request_data' => [
                        'tx_ref' => $paymentData['tx_ref'],
                        'amount' => $paymentData['amount'],
                        'currency' => $paymentData['currency'],
                        'redirect_url' => $paymentData['redirect_url'],
                    ],
                ]);
                
                // For 403 errors, provide more specific guidance
                if ($statusCode === 403) {
                    $errorMsg = 'Flutterwave API access denied. This could be due to: 1) Invalid API keys, 2) Account restrictions, or 3) Missing required permissions. Please verify your Flutterwave account settings and API key permissions.';
                }
                
                return back()->withErrors(['payment' => $errorMsg]);
            }
            
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            \Log::error('Flutterwave payment - Connection error', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            return back()->withErrors(['payment' => 'Unable to connect to payment gateway. Please check your internet connection and try again.']);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            \Log::error('Flutterwave payment - Request error', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'response' => $e->response?->json(),
            ]);
            $errorMsg = $this->extractFlutterwaveErrorMessage($e->response?->json() ?? []);
            return back()->withErrors(['payment' => $errorMsg]);
        } catch (\Exception $e) {
            \Log::error('Flutterwave payment - Unexpected error', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Extract error message from Flutterwave API response
     */
    private function extractFlutterwaveErrorMessage(?array $result = null, ?int $statusCode = null): string
    {
        // Default error message
        $errorMessage = 'Failed to initialize payment. Please try again.';
        
        // Ensure result is an array
        $result = $result ?? [];
        
        // Check for error message in various response structures
        if (isset($result['message']) && !empty($result['message'])) {
            $errorMessage = $result['message'];
        } elseif (isset($result['data']['message']) && !empty($result['data']['message'])) {
            $errorMessage = $result['data']['message'];
        } elseif (isset($result['data']['processor_response']) && !empty($result['data']['processor_response'])) {
            $errorMessage = $result['data']['processor_response'];
        } elseif (isset($result['data']['status']) && $result['data']['status'] !== 'successful') {
            $errorMessage = 'Payment initialization failed: ' . ($result['data']['status'] ?? 'Unknown error');
        }
        
        // Handle specific HTTP status codes
        if ($statusCode !== null) {
            switch ($statusCode) {
                case 401:
                    $errorMessage = 'Invalid Flutterwave API credentials. Please check your secret key in .env file.';
                    break;
                case 400:
                    if ($errorMessage === 'Failed to initialize payment. Please try again.') {
                        $errorMessage = 'Invalid payment request. Please check your order details.';
                    }
                    break;
                case 403:
                    $errorMessage = 'Access denied. Please check your Flutterwave account permissions.';
                    break;
                case 404:
                    $errorMessage = 'Payment endpoint not found. Please contact support.';
                    break;
                case 500:
                case 502:
                case 503:
                    $errorMessage = 'Payment gateway is temporarily unavailable. Please try again later.';
                    break;
            }
        }
        
        return $errorMessage;
    }

    /**
     * Handle payment callback for order
     */
    public function orderPaymentCallback(Request $request, $orderId)
    {
        $buyer = auth()->user();
        $order = BuyerOrder::where('buyer_id', $buyer->id)
            ->findOrFail($orderId);

        // Check if already paid
        if ($order->payment_status === 'paid') {
            return redirect()->route('buyer.orders.show', $order->id)
                ->with('info', 'This order has already been paid.');
        }

        // Handle Stripe callback
        $sessionId = $request->query('session_id') ?? $request->input('session_id');
        
        if ($sessionId) {
            try {
                $session = Session::retrieve($sessionId);
                
                // Verify the order ID matches
                if (isset($session->metadata->order_id) && $session->metadata->order_id != $order->id) {
                    return redirect()->route('buyer.orders.show', $order->id)
                        ->withErrors(['payment' => 'Payment session does not match this order.']);
                }
                
                if ($session->payment_status === 'paid') {
                    $order->update([
                        'payment_status' => 'paid',
                        'payment_method' => 'stripe',
                        'transaction_id' => $session->id,
                        'status' => 'processing',
                    ]);


                    \App\Models\Buyer\BuyerNotification::create([
                        'buyer_id' => $buyer->id,
                        'type' => 'payment_successful',
                        'title' => 'Payment Successful',
                        'message' => 'Your payment for order #' . $order->order_number . ' was successful.',
                        'action_url' => '/buyer/orders/' . $order->id,
                        'is_read' => false,
                    ]);

                    return redirect()->route('buyer.orders.show', $order->id)
                        ->with('success', 'Payment successful! Your order is now being processed.');
                } else {
                    return redirect()->route('buyer.orders.show', $order->id)
                        ->withErrors(['payment' => 'Payment was not successful. Please try again.']);
                }
            } catch (\Exception $e) {
                \Log::error('Stripe order payment callback error: ' . $e->getMessage());
                return redirect()->route('buyer.orders.show', $order->id)
                    ->withErrors(['payment' => 'Payment verification failed: ' . $e->getMessage()]);
            }
        }

        // Handle Flutterwave callback
        $txRef = $request->query('tx_ref') ?? $request->input('tx_ref');
        $transactionId = $request->query('transaction_id') ?? $request->input('transaction_id');
        $status = $request->query('status') ?? $request->input('status');
        
        if ($txRef || $transactionId) {
            // Verify transaction with Flutterwave API
            try {
                if ($transactionId) {
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $this->secretKey,
                    ])->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");
                } else {
                    // Verify by reference
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $this->secretKey,
                    ])->get("https://api.flutterwave.com/v3/transactions/verify-by-reference?tx_ref={$txRef}");
                }
                
                $result = $response->json();
                
                if ($response->successful() && isset($result['status']) && $result['status'] === 'success' && isset($result['data']['status']) && $result['data']['status'] === 'successful') {
                    $data = $result['data'];
                    
                    // Verify amount matches
                    if (abs($data['amount'] - $order->total) < 0.01) {
                        $order->update([
                            'payment_status' => 'paid',
                            'payment_method' => 'flutterwave',
                            'transaction_id' => $data['tx_ref'] ?? $txRef,
                            'status' => 'processing',
                        ]);


                        \App\Models\Buyer\BuyerNotification::create([
                            'buyer_id' => $buyer->id,
                            'type' => 'payment_successful',
                            'title' => 'Payment Successful',
                            'message' => 'Your payment for order #' . $order->order_number . ' was successful.',
                            'action_url' => '/buyer/orders/' . $order->id,
                            'is_read' => false,
                        ]);

                        return redirect()->route('buyer.orders.show', $order->id)
                            ->with('success', 'Payment successful! Your order is now being processed.');
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Flutterwave callback verification error: ' . $e->getMessage());
            }
        }

        return redirect()->route('buyer.orders.show', $order->id)
            ->withErrors(['payment' => 'Payment verification failed. Please contact support if payment was deducted.']);
    }

    /**
     * Calculate delivery fee by weight
     */
    private function calculateFeeByWeight($product, int $quantity, float $distanceKm): float
    {
        if (!$product->weight) {
            return 0;
        }
        
        // Convert weight to kg
        $weightKg = $product->weight;
        if ($product->weight_unit === 'g') {
            $weightKg = $product->weight / 1000;
        } elseif (in_array($product->weight_unit, ['ml', 'l'])) {
            $weightKg = $product->weight / 1000; // Treating ml/l as grams
        }
        
        // Base fee per kg: 50 NGN per kg
        $baseFeePerKg = 50;
        
        // Distance multiplier: 10 NGN per km
        $distanceMultiplier = 10;
        
        // Calculate: (weight * base_fee) + (distance * multiplier)
        $fee = ($weightKg * $baseFeePerKg * $quantity) + ($distanceKm * $distanceMultiplier);
        
        return $fee;
    }

    /**
     * Calculate delivery fee by dimension
     */
    private function calculateFeeByDimension($product, int $quantity, float $distanceKm): float
    {
        if (!$product->length || !$product->width || !$product->height) {
            return 0;
        }
        
        // Convert dimensions to cm
        $lengthCm = $product->length;
        $widthCm = $product->width;
        $heightCm = $product->height;
        
        if ($product->dimension_unit === 'm') {
            $lengthCm = $product->length * 100;
            $widthCm = $product->width * 100;
            $heightCm = $product->height * 100;
        } elseif ($product->dimension_unit === 'in') {
            $lengthCm = $product->length * 2.54;
            $widthCm = $product->width * 2.54;
            $heightCm = $product->height * 2.54;
        }
        
        // Calculate volume in cubic cm
        $volumeCm3 = $lengthCm * $widthCm * $heightCm;
        
        // Base fee: 0.1 NGN per cubic cm
        $baseFeePerCm3 = 0.1;
        
        // Distance multiplier: 10 NGN per km
        $distanceMultiplier = 10;
        
        // Calculate: (volume * base_fee) + (distance * multiplier)
        $fee = ($volumeCm3 * $baseFeePerCm3 * $quantity) + ($distanceKm * $distanceMultiplier);
        
        return $fee;
    }

    /**
     * Get product names that have no weight set (for shipping validation).
     *
     * @return array<string>
     */
    private function getCartProductsWithoutWeight($cartItems): array
    {
        $names = [];
        foreach ($cartItems as $item) {
            $product = $item->product ?? null;
            if (!$product) {
                continue;
            }
            if (!is_numeric($product->weight) || (float) $product->weight < 0) {
                $names[] = $product->name;
            }
        }
        return array_unique($names);
    }

    /**
     * Get total weight in kg from cart items (product weight × quantity).
     */
    private function getItemsTotalWeightKg($items): float
    {
        $totalKg = 0.0;
        foreach ($items as $item) {
            $product = $item->product ?? null;
            if (!$product || !$product->weight) {
                continue;
            }
            $weightKg = match (strtolower($product->weight_unit ?? 'kg')) {
                'kg' => (float) $product->weight,
                'g' => (float) $product->weight / 1000,
                default => (float) $product->weight,
            };
            $totalKg += $weightKg * $item->quantity;
        }
        return round($totalKg, 2);
    }
}
