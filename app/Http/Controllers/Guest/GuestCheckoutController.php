<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\GuestSession;
use App\Models\VendorProduct;
use App\Services\ProductRecommendationService;
use App\Models\Buyer\BuyerOrder;
use App\Models\Buyer\BuyerOrderItem;
use App\Models\ShippingSetting;
use App\Services\CouponService;
use App\Services\DeliveryFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class GuestCheckoutController extends Controller
{
    /**
     * Show checkout page (address form)
     */
    public function index(): HttpResponse
    {
        $guestCart = json_decode(request()->cookie('guest_cart', '[]'), true);
        
        if (empty($guestCart)) {
            return redirect()->route('guest.cart.index')
                ->with('error', 'Your cart is empty.');
        }

        // Get or create guest session
        $guestSession = GuestSession::getOrCreateSession(request());

        // Calculate cart totals
        $cartItems = [];
        $subtotal = 0;

        foreach ($guestCart as $item) {
            if (!isset($item['product_id'])) {
                continue;
            }

            $product = VendorProduct::with(['vendor', 'variations' => function ($query) {
                $query->where('status', 'active');
            }])->find($item['product_id']);

            if (!$product) {
                continue;
            }

            $variation = null;
            if (isset($item['variation_id'])) {
                $variation = $product->variations->firstWhere('id', $item['variation_id']);
            }

            $price = $variation ? ($variation->sale_price ?: $variation->price) : ($product->sale_price ?: $product->price);
            $quantity = $item['quantity'] ?? 1;

            $cartItems[] = [
                'product_id' => $product->id,
                'variation_id' => $variation?->id,
                'quantity' => $quantity,
                'product' => $product,
                'variation' => $variation,
                'unit_price' => $price,
                'total_price' => $price * $quantity,
            ];

            $subtotal += $price * $quantity;
        }

        $productsWithoutWeight = [];
        foreach ($cartItems as $item) {
            $product = $item['product'] ?? null;
            if (!$product) {
                continue;
            }
            if (!is_numeric($product->weight) || (float) $product->weight < 0) {
                $productsWithoutWeight[] = $product->name;
            }
        }
        $productsWithoutWeight = array_unique($productsWithoutWeight);

        // Set guest token cookie - cookies are handled by middleware, but we set it here for consistency
        // The middleware InitializeGuestSession will also handle setting the cookie if needed
        $tokenCookie = cookie('guest_token', $guestSession->guest_token, 60 * 24 * 30);

        $shippingSettings = ShippingSetting::get();

        // Sponsored products for "You might also like" during checkout
        $recommendationService = app(ProductRecommendationService::class);
        $sponsoredProducts = $recommendationService->getSponsoredProducts(6);

        // Create Inertia response
        $inertiaResponse = Inertia::render('guest/checkout/Index', [
            'cartItems' => $cartItems,
            'sponsoredProducts' => $sponsoredProducts,
            'subtotal' => $subtotal,
            'tax_percentage' => (float) ($shippingSettings->tax_percentage ?? 7.5),
            'productsWithoutWeight' => $productsWithoutWeight,
            'guestSession' => [
                'id' => $guestSession->id,
                'guest_token' => $guestSession->guest_token,
                'email' => $guestSession->email,
                'phone' => $guestSession->phone,
            ],
        ]);
        
        // Convert Inertia response to HTTP response and attach cookie
        // Inertia responses need to be converted properly to support cookies
        $httpResponse = $inertiaResponse->toResponse(request());
        $httpResponse->headers->setCookie($tokenCookie);
        
        return $httpResponse;
    }

    /**
     * Process checkout - create orders
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255', // No uniqueness check - email can be duplicate
            'phone' => 'required|string|max:20',
            'shipping_address' => 'required|array',
            'shipping_address.first_name' => 'required|string|max:255', // Full name stored in first_name
            'shipping_address.street_address' => 'required|string|max:500',
            'shipping_address.closest_bus_stop' => 'required|string|max:255',
            'shipping_address.address_line_1' => 'nullable|string|max:500', // From map/location, derived if empty
            'shipping_address.address_line_2' => 'nullable|string|max:500',
            'shipping_address.city' => 'required|string|max:255',
            'shipping_address.state' => 'required|string|max:255',
            'shipping_address.country' => 'required|string|max:255',
            'shipping_address.latitude' => 'required|numeric|between:-90,90',
            'shipping_address.longitude' => 'required|numeric|between:-180,180',
            'billing_address' => 'nullable|array',
            'payment_method' => 'required|string|in:stripe,flutterwave',
            'coupon_code' => 'nullable|string|max:50',
        ]);

        // Get or create guest session
        $guestSession = GuestSession::getOrCreateSession($request);
        
        // Full name is stored in first_name field
        $fullName = trim($validated['shipping_address']['first_name'] ?? '');
        
        // Update guest session with contact info
        $guestSession->updateContactInfo(
            $validated['email'],
            $validated['phone'],
            $fullName ?: null
        );

        // Get cart items
        $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
        
        if (empty($guestCart)) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }

        // Load products
        $cartItems = [];
        foreach ($guestCart as $item) {
            if (!isset($item['product_id'])) {
                continue;
            }

            $product = VendorProduct::with(['vendor.user', 'variations' => function ($query) {
                $query->where('status', 'active');
            }])->find($item['product_id']);

            if (!$product) {
                continue;
            }

            $variation = null;
            if (isset($item['variation_id'])) {
                $variation = $product->variations->firstWhere('id', $item['variation_id']);
            }

            $cartItems[] = (object)[
                'product_id' => $product->id,
                'variation_id' => $variation?->id,
                'quantity' => $item['quantity'] ?? 1,
                'product' => $product,
                'variation' => $variation,
            ];
        }

        if (empty($cartItems)) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }

        $productsWithoutWeight = [];
        foreach ($cartItems as $item) {
            $product = $item->product ?? null;
            if (!$product) {
                continue;
            }
            if (!is_numeric($product->weight) || (float) $product->weight < 0) {
                $productsWithoutWeight[] = $product->name;
            }
        }
        $productsWithoutWeight = array_unique($productsWithoutWeight);
        if (!empty($productsWithoutWeight)) {
            return back()->withErrors(['cart' => 'Shipping cannot be calculated. The following product(s) do not have a weight set: ' . implode(', ', $productsWithoutWeight) . '. Please ask the vendor to add weight to these products, or remove them from your cart.']);
        }

        // Group items by vendor
        $itemsByVendor = collect($cartItems)->groupBy(function ($item) {
            return $item->product->vendor_id;
        });

        $orders = [];
        $allSubtotal = 0;

        foreach ($itemsByVendor as $vendorId => $items) {
            // Get vendor (product->vendor_id references vendors.id)
            $vendor = \App\Models\Vendor::find($vendorId);
            if (!$vendor) {
                continue;
            }

            // Calculate totals
            $subtotal = collect($items)->sum(function ($item) {
                $price = $item->variation 
                    ? ($item->variation->sale_price ?: $item->variation->price)
                    : ($item->product->sale_price ?: $item->product->price);
                return $price * $item->quantity;
            });

            $allSubtotal += $subtotal;

            // Apply coupon if provided
            $couponDiscount = 0;
            $couponId = null;
            if (!empty($validated['coupon_code'])) {
                $couponService = new CouponService();
                $couponResult = $couponService->validateCoupon($validated['coupon_code'], collect($cartItems), $subtotal);
                
                if ($couponResult['valid'] && $couponResult['coupon']) {
                    if ($couponResult['coupon']->vendor_id === null || $couponResult['coupon']->vendor_id == $vendor->id) {
                        $couponDiscount = $couponResult['discount'];
                        $couponId = $couponResult['coupon']->id;
                    }
                }
            }

            $shippingSettings = ShippingSetting::get();
            $taxRate = (float) ($shippingSettings->tax_percentage ?? 7.5) / 100;
            $tax = ($subtotal - $couponDiscount) * $taxRate;

            $totalWeightKg = 0;
            foreach ($items as $cartItem) {
                $product = $cartItem->product;
                if ($product && $product->weight) {
                    $weightKg = $this->convertWeightToKg((float) $product->weight, $product->weight_unit ?? 'kg');
                    $totalWeightKg += $weightKg * $cartItem->quantity;
                }
            }
            $totalWeightKg = round($totalWeightKg, 2);

            // Calculate shipping: distance + weight + admin rules
            $mapboxService = new \App\Services\MapboxShippingService();
            $shippingResult = $mapboxService->calculateFromCoordinates(
                (float) $validated['shipping_address']['latitude'],
                (float) $validated['shipping_address']['longitude'],
                $totalWeightKg
            );
            if (!$shippingResult['success']) {
                return back()->withErrors(['shipping' => $shippingResult['error'] ?? 'Delivery address is outside our service area.']);
            }
            $shippingCost = $shippingResult['shipping_fee'];
            $distanceKm = $shippingResult['distance_km'];
            $estimatedDeliveryTime = $shippingResult['estimated_delivery_time'] ?? null;
            
            $total = ($subtotal - $couponDiscount) + $tax + $shippingCost;

            // Generate order number
            $orderNumber = 'ORD-' . strtoupper(Str::random(10));

            // Generate tracking token for guest order
            $trackingToken = BuyerOrder::generateTrackingToken();

            // Create order - for guest orders, buyer_id should be null
            $orderData = [
                'guest_token' => $guestSession->guest_token,
                'guest_email' => $validated['email'],
                'guest_phone' => $validated['phone'],
                'guest_name' => trim($validated['shipping_address']['first_name'] ?? ''),
                'tracking_token' => $trackingToken,
                'vendor_id' => $vendor->id,
                'order_number' => $orderNumber,
                'shipping_address' => [
                    'first_name' => $validated['shipping_address']['first_name'],
                    'last_name' => $validated['shipping_address']['first_name'], // Use first_name as full name
                    'street_address' => $validated['shipping_address']['street_address'],
                    'closest_bus_stop' => $validated['shipping_address']['closest_bus_stop'],
                    'address_line_1' => $validated['shipping_address']['street_address'] . ', ' . $validated['shipping_address']['closest_bus_stop'] . ', ' . ($validated['shipping_address']['address_line_1'] ?? $validated['shipping_address']['city'] . ', ' . $validated['shipping_address']['state']),
                    'address_line_2' => $validated['shipping_address']['address_line_2'] ?? null,
                    'city' => $validated['shipping_address']['city'],
                    'state' => $validated['shipping_address']['state'],
                    'country' => $validated['shipping_address']['country'],
                ],
                'delivery_lat' => (float) $validated['shipping_address']['latitude'],
                'delivery_lng' => (float) $validated['shipping_address']['longitude'],
                'distance_km' => $distanceKm,
                'estimated_delivery_time' => $estimatedDeliveryTime,
                'billing_address' => $validated['billing_address'] ? [
                    'first_name' => $validated['billing_address']['first_name'],
                    'last_name' => $validated['billing_address']['first_name'], // Use first_name as full name
                    'address_line_1' => $validated['billing_address']['address_line_1'] ?? '',
                    'address_line_2' => $validated['billing_address']['address_line_2'] ?? null,
                    'city' => $validated['billing_address']['city'] ?? '',
                    'state' => $validated['billing_address']['state'] ?? '',
                    'country' => $validated['billing_address']['country'] ?? 'Nigeria',
                ] : [
                    'first_name' => $validated['shipping_address']['first_name'],
                    'last_name' => $validated['shipping_address']['first_name'], // Use first_name as full name
                    'address_line_1' => $validated['shipping_address']['street_address'] . ', ' . $validated['shipping_address']['closest_bus_stop'] . ', ' . ($validated['shipping_address']['address_line_1'] ?? $validated['shipping_address']['city'] . ', ' . $validated['shipping_address']['state']),
                    'address_line_2' => null,
                    'city' => $validated['shipping_address']['city'],
                    'state' => $validated['shipping_address']['state'],
                    'country' => $validated['shipping_address']['country'],
                ],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'coupon_id' => $couponId,
                'coupon_discount' => $couponDiscount,
                'discount' => $couponDiscount,
                'total' => $total,
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
            
            // For SQLite, we need to explicitly insert NULL for buyer_id
            // Use DB::insert to ensure NULL is properly handled
            try {
                // Try with Eloquent first (should work after migration)
                $order = BuyerOrder::create(array_merge($orderData, ['buyer_id' => null]));
            } catch (\Illuminate\Database\QueryException $e) {
                // If still failing, use raw DB insert for SQLite compatibility
                if (str_contains($e->getMessage(), 'NOT NULL constraint failed') || 
                    str_contains($e->getMessage(), 'buyer_id')) {
                    
                    // Insert using DB facade with explicit NULL
                    $orderId = DB::table('buyer_orders')->insertGetId(array_merge($orderData, [
                        'buyer_id' => null,
                    ]));
                    
                    // Retrieve the created order
                    $order = BuyerOrder::find($orderId);
                    
                    if (!$order) {
                        throw new \Exception('Failed to create guest order');
                    }
                } else {
                    throw $e;
                }
            }

            // Create order items
            foreach ($items as $cartItem) {
                $price = $cartItem->variation 
                    ? ($cartItem->variation->sale_price ?: $cartItem->variation->price)
                    : ($cartItem->product->sale_price ?: $cartItem->product->price);
                
                BuyerOrderItem::create([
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

        // Apply coupon usage
        if (!empty($validated['coupon_code']) && $couponId) {
            $couponService = new CouponService();
            $coupon = \App\Models\VendorCoupon::find($couponId);
            if ($coupon) {
                $couponService->applyCouponToOrder($coupon);
            }
        }

        // All payment methods require payment gateway (Flutterwave or Stripe)
        $paymentMethod = $validated['payment_method'];
        
        $params = [
            'order_ids' => implode(',', array_map(fn($o) => $o->id, $orders)),
            'payment_method' => $paymentMethod,
            'guest_token' => $guestSession->guest_token,
        ];
        
        if (!empty($validated['coupon_code'])) {
            $params['coupon_code'] = $validated['coupon_code'];
        }
        
        return redirect()->route('guest.payment.initialize', $params);
    }


    protected function convertWeightToKg(float $weight, string $unit): float
    {
        return match (strtolower($unit)) {
            'kg' => $weight,
            'g' => $weight / 1000,
            default => $weight,
        };
    }

    /**
     * Clear guest cart
     */
    protected function clearGuestCart(Request $request): void
    {
        $cookie = cookie()->forget('guest_cart');
        cookie()->queue($cookie);
    }

    /**
     * Show checkout success page
     */
    public function success(): Response
    {
        $orders = session('orders', []);
        
        // Ensure orders are properly serialized for Inertia
        $serializedOrders = collect($orders)->map(function ($order) {
            if (is_object($order) && method_exists($order, 'toArray')) {
                return $order->toArray();
            }
            if (is_array($order)) {
                return $order;
            }
            return (array) $order;
        })->toArray();
        
        return Inertia::render('guest/checkout/Success', [
            'orders' => $serializedOrders,
        ]);
    }

    /**
     * Send order confirmation email to guest
     */
    protected function sendOrderConfirmationEmail(BuyerOrder $order): void
    {
        try {
            $trackingUrl = route('guest.orders.track', [
                'token' => $order->tracking_token,
                'email' => $order->guest_email
            ]);

            $message = "Dear {$order->guest_name},\n\n";
            $message .= "Thank you for your order!\n\n";
            $message .= "Order Number: {$order->order_number}\n";
            $message .= "Total Amount: " . number_format($order->total, 2) . "\n\n";
            $message .= "Track your order: {$trackingUrl}\n\n";
            $message .= "You can also track using:\n";
            $message .= "- Order Number: {$order->order_number}\n";
            $message .= "- Email: {$order->guest_email}\n\n";
            $message .= "Thank you for shopping with us!\n\n";
            $message .= "Best regards,\n";
            $message .= config('app.name');
            
            \Illuminate\Support\Facades\Mail::raw($message, function ($mail) use ($order) {
                $mail->to($order->guest_email)
                    ->subject("Order Confirmation - #{$order->order_number}");
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send guest order confirmation email', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
