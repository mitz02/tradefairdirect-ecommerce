<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerCart;
use App\Models\Buyer\BuyerOrder;
use App\Models\Buyer\BuyerOrderItem;
use App\Services\CouponService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BuyerCartController extends Controller
{
    /**
     * Display the cart
     */
    public function index(): Response
    {
        $buyer = auth()->user();
        
        $cartItems = $buyer->buyerCart()
            ->with(['product.vendor', 'variation'])
            ->get()
            ->map(function ($item) {
                $product = $item->product;
                
                // Get active flash sale for this product
                $flashSaleData = null;
                if ($product) {
                    $flashSaleProduct = \App\Models\FlashSaleProduct::where('product_id', $product->id)
                        ->where('approval_status', 'approved')
                        ->whereHas('flashSale', function($query) {
                            $query->where('status', 'active');
                        })
                        ->whereRaw('quantity_sold < quantity_allocated')
                        ->where('end_time', '>', now())
                        ->first();
                    
                    if ($flashSaleProduct && $flashSaleProduct->canShowOnFrontend() && $flashSaleProduct->end_time) {
                        try {
                            $flashSaleData = [
                                'id' => $flashSaleProduct->id,
                                'flash_sale_price' => $flashSaleProduct->flash_sale_price,
                                'original_price' => $flashSaleProduct->original_price,
                                'discount_percentage' => $flashSaleProduct->discount_percentage,
                                'quantity_allocated' => $flashSaleProduct->quantity_allocated,
                                'quantity_sold' => $flashSaleProduct->quantity_sold,
                                'quantity_remaining' => $flashSaleProduct->getRemainingQuantity(),
                                'start_time' => $flashSaleProduct->start_time ? $flashSaleProduct->start_time->toISOString() : null,
                                'end_time' => $flashSaleProduct->end_time->toISOString(),
                                'end_time_timestamp' => $flashSaleProduct->end_time->timestamp * 1000,
                            ];
                        } catch (\Exception $e) {
                            // Skip flash sale data if there's an error with date conversion
                            \Log::warning("Error processing flash sale data for product {$product->id}: " . $e->getMessage());
                            $flashSaleData = null;
                        }
                    }
                }
                
                // Get rating data
                $averageRating = \App\Models\VendorProductReview::where('product_id', $product->id)
                    ->where('is_approved', true)
                    ->avg('rating') ?? 0;
                $totalReviews = \App\Models\VendorProductReview::where('product_id', $product->id)
                    ->where('is_approved', true)
                    ->count();
                
                // Add flash sale data and ratings to product
                $productArray = $item->product->toArray();
                if ($flashSaleData) {
                    $productArray['flash_sale'] = $flashSaleData;
                }
                $productArray['average_rating'] = round($averageRating, 1);
                $productArray['total_reviews'] = $totalReviews;
                
                return array_merge($item->toArray(), [
                    'product' => $productArray,
                ]);
            });

        $subtotal = $cartItems->sum(function ($item) {
            $price = $item['variation'] ? ($item['variation']['price'] ?? 0) : ($item['product']['price'] ?? 0);
            return $price * $item['quantity'];
        });

        $addresses = $buyer->buyerAddresses()->get();
        $shippingSettings = \App\Models\ShippingSetting::get();
        $selectedAddressId = session('selected_address_id');
        if ($selectedAddressId) {
            request()->session()->forget('selected_address_id');
        }

        $rawCartItems = $buyer->buyerCart()->with(['product'])->get();
        $productsWithoutWeight = $this->getCartProductsWithoutWeight($rawCartItems);

        return Inertia::render('buyer/cart/Index', [
            'cartItems' => $cartItems->values(),
            'subtotal' => $subtotal,
            'addresses' => $addresses,
            'tax_percentage' => (float) ($shippingSettings->tax_percentage ?? 7.5),
            'selectedAddressId' => $selectedAddressId,
            'productsWithoutWeight' => $productsWithoutWeight,
        ]);
    }

    /**
     * Validate coupon code
     */
    public function validateCoupon(Request $request)
    {
        $buyer = auth()->user();
        
        $validated = $request->validate([
            'code' => 'required|string|max:50',
        ]);

        $cartItems = $buyer->buyerCart()
            ->with(['product.vendor', 'variation'])
            ->get();

        $subtotal = $cartItems->sum(function ($item) {
            $price = $item->variation ? $item->variation->price : $item->product->price;
            return $price * $item->quantity;
        });

        $couponService = new CouponService();
        $result = $couponService->validateCoupon($validated['code'], $cartItems, $subtotal);

        return response()->json($result);
    }

    /**
     * Add item to cart
     */
    public function store(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
            'variation_id' => 'nullable|exists:vendor_product_variations,id',
            'quantity' => 'required|integer|min:1',
        ]);

        // Verify product is approved and visible to buyers
        $product = \App\Models\VendorProduct::where('id', $validated['product_id'])
            ->visibleToBuyers()
            ->first();

        if (!$product) {
            return back()->withErrors(['product' => 'This product is not available for purchase.']);
        }

        // Check if item already exists in cart
        $existingCartItem = BuyerCart::where('buyer_id', $buyer->id)
            ->where('product_id', $validated['product_id'])
            ->where('variation_id', $validated['variation_id'] ?? null)
            ->first();

        if ($existingCartItem) {
            $existingCartItem->increment('quantity', $validated['quantity']);
        } else {
            BuyerCart::create([
                'buyer_id' => $buyer->id,
                'product_id' => $validated['product_id'],
                'variation_id' => $validated['variation_id'] ?? null,
                'quantity' => $validated['quantity'],
            ]);
        }

        $cartCount = $buyer->buyerCart()->count();

        // If this is an Inertia request, return back with data
        if ($request->header('X-Inertia')) {
            return back()->with([
                'success' => 'Item added to cart.',
                'cartCount' => $cartCount,
            ]);
        }

        // For non-Inertia requests (API), return JSON
        return response()->json([
            'success' => true,
            'message' => 'Item added to cart.',
            'cartCount' => $cartCount,
        ]);
    }

    /**
     * Update cart item quantity
     */
    public function update(Request $request, $cart)
    {
        $buyer = auth()->user();
        $cartItem = BuyerCart::where('id', $cart)
            ->where('buyer_id', $buyer->id)
            ->firstOrFail();

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cartItem->update(['quantity' => $validated['quantity']]);

        // Return updated cart data
        $cartItems = $buyer->buyerCart()
            ->with(['product.vendor', 'variation'])
            ->get();

        $subtotal = $cartItems->sum(function ($item) {
            $price = $item->variation ? $item->variation->price : $item->product->price;
            return $price * $item->quantity;
        });

        $addresses = $buyer->buyerAddresses()->get();

        return redirect()->route('buyer.cart.index')->with('success', 'Cart updated.');
    }

    /**
     * Remove item from cart
     */
    public function destroy($cart)
    {
        $buyer = auth()->user();
        $cartItem = BuyerCart::where('id', $cart)
            ->where('buyer_id', $buyer->id)
            ->firstOrFail();

        $cartItem->delete();

        return redirect()->route('buyer.cart.index')->with('success', 'Item removed from cart.');
    }

    /**
     * Clear entire cart
     */
    public function clear()
    {
        $buyer = auth()->user();
        $buyer->buyerCart()->delete();

        return redirect()->route('buyer.cart.index')->with('success', 'Cart cleared.');
    }

    /**
     * Calculate shipping cost from delivery coordinates using Haversine distance + admin shipping rules.
     * Uses total weight (quantity × product weight) per vendor and sums shipping for all vendor groups.
     */
    public function calculateShipping(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $cartItems = $buyer->buyerCart()
            ->with(['product.vendor', 'product', 'variation'])
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['success' => true, 'shipping_cost' => 0, 'distance_km' => 0, 'estimated_delivery_time' => null]);
        }

        $productsWithoutWeight = $this->getCartProductsWithoutWeight($cartItems);
        if (!empty($productsWithoutWeight)) {
            return response()->json([
                'success' => false,
                'error' => 'Shipping cannot be calculated. The following product(s) do not have a weight set: ' . implode(', ', $productsWithoutWeight) . '. Please ask the vendor to add weight to these products, or remove them from your cart.',
            ], 422);
        }

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];
        $service = new \App\Services\MapboxShippingService();

        // Group by vendor and sum shipping (each vendor's order has its own shipping based on that vendor's items' weight)
        $itemsByVendor = $cartItems->groupBy(fn ($item) => $item->product->vendor_id);
        $totalShipping = 0.0;
        $distanceKm = null;
        $estimatedDeliveryTime = null;

        foreach ($itemsByVendor as $vendorId => $items) {
            $totalWeightKg = $this->getCartItemsTotalWeightKg($items);
            $result = $service->calculateFromCoordinates($lat, $lng, $totalWeightKg);
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'] ?? 'Unable to calculate shipping',
                    'outside_radius' => $result['outside_radius'] ?? false,
                ], 422);
            }
            $totalShipping += $result['shipping_fee'];
            $distanceKm = $result['distance_km'];
            $estimatedDeliveryTime = $result['estimated_delivery_time'];
        }

        return response()->json([
            'success' => true,
            'shipping_cost' => round($totalShipping, 2),
            'distance_km' => $distanceKm,
            'estimated_delivery_time' => $estimatedDeliveryTime,
        ]);
    }

    /**
     * Get total weight in kg from a collection of cart items (product weight × quantity).
     */
    private function getCartItemsTotalWeightKg($items): float
    {
        $totalKg = 0.0;
        foreach ($items as $item) {
            $product = $item->product;
            if (!$product || !$product->weight) {
                continue;
            }
            $weightKg = $this->convertWeightToKg((float) $product->weight, $product->weight_unit ?? 'kg');
            $totalKg += $weightKg * $item->quantity;
        }
        return round($totalKg, 2);
    }

    private function convertWeightToKg(float $weight, string $unit): float
    {
        return match (strtolower($unit)) {
            'kg' => $weight,
            'g' => $weight / 1000,
            default => $weight,
        };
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
        
        // Get shipping cost per kg from admin settings
        $shippingSettings = \App\Models\AdminSetting::getValue('admin_settings_tax_shipping', [
            'shipping_cost_per_kg' => 500, // Default: ₦500 per kg
        ]);
        $baseFeePerKg = $shippingSettings['shipping_cost_per_kg'] ?? 500;
        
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
     * Checkout - Create order from cart
     */
    public function checkout(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'shipping_address_id' => 'required|exists:buyer_addresses,id',
            'payment_method' => 'required|string',
            'coupon_code' => 'nullable|string|max:50',
        ]);

        // If payment method is card or stripe, redirect to payment initialization
        if ($validated['payment_method'] === 'card' || $validated['payment_method'] === 'stripe') {
            $paymentMethod = $validated['payment_method'] === 'card' ? 'flutterwave' : 'stripe';
            
            // Build query parameters
            $params = [
                'shipping_address_id' => $validated['shipping_address_id'],
                'payment_method' => $paymentMethod,
            ];
            
            if (!empty($validated['coupon_code'])) {
                $params['coupon_code'] = $validated['coupon_code'];
            }
            
            return redirect()->route('buyer.payment.initialize', $params);
        }

        $cartItems = $buyer->buyerCart()->with(['product.vendor', 'product', 'variation'])->get();

        if ($cartItems->isEmpty()) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }

        $productsWithoutWeight = $this->getCartProductsWithoutWeight($cartItems);
        if (!empty($productsWithoutWeight)) {
            return back()->withErrors(['cart' => 'Shipping cannot be calculated. The following product(s) do not have a weight set: ' . implode(', ', $productsWithoutWeight) . '. Please ask the vendor to add weight to these products, or remove them from your cart.']);
        }

        // Group items by vendor (vendor_id in products table points to users table)
        $itemsByVendor = $cartItems->groupBy(function ($item) {
            return $item->product->vendor_id; // This is user_id of vendor
        });

        $orders = [];

        foreach ($itemsByVendor as $vendorUserId => $items) {
            // Get vendor user and then vendor model
            $vendorUser = \App\Models\User::with('vendor')->find($vendorUserId);
            if (!$vendorUser) {
                return back()->withErrors(['cart' => 'One or more products have invalid vendor information.']);
            }
            
            // Get or create vendor record
            $vendor = $vendorUser->vendor;
            if (!$vendor) {
                // Create vendor record if it doesn't exist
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
                $couponResult = $couponService->validateCoupon($validated['coupon_code'], $cartItems, $subtotal);
                
                if ($couponResult['valid']) {
                    // Check if coupon applies to this vendor's products
                    if ($couponResult['coupon']->vendor_id === null || $couponResult['coupon']->vendor_id == $vendorUserId) {
                        $couponDiscount = $couponResult['coupon']->vendor_id === null 
                            ? $couponResult['discount'] 
                            : $couponResult['discount'];
                        $couponId = $couponResult['coupon']->id;
                    }
                }
            }

            $shippingSettings = \App\Models\ShippingSetting::get();
            $taxRate = (float) ($shippingSettings->tax_percentage ?? 7.5) / 100;
            $tax = ($subtotal - $couponDiscount) * $taxRate;
            
            // Calculate shipping: Haversine distance + total weight (quantity × product weight)
            $shippingCost = 0;
            $distanceKm = null;
            $estimatedDeliveryTime = null;
            $deliveryLat = $address->latitude ?? null;
            $deliveryLng = $address->longitude ?? null;
            $totalWeightKg = $this->getCartItemsTotalWeightKg($items);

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
                // Fallback when address has no coordinates: use default distance
                $distanceKm = 10.0;
                $mapboxService = new \App\Services\MapboxShippingService();
                $feeResult = $mapboxService->calculateShippingFee($distanceKm, $totalWeightKg);
                if ($feeResult['success']) {
                    $shippingCost = $feeResult['shipping_fee'];
                    $estimatedDeliveryTime = $feeResult['estimated_delivery_time'] ?? null;
                }
            }

            $total = ($subtotal - $couponDiscount) + $tax + $shippingCost;

            // Generate order number
            $orderNumber = 'ORD-' . strtoupper(Str::random(10));

            // Create order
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
                'payment_method' => $validated['payment_method'],
                'vendor_delivery_status' => 'pending', // Vendor must deliver to platform first
            ]);

            // Create order items
            foreach ($items as $cartItem) {
                $price = $cartItem->variation ? $cartItem->variation->price : $cartItem->product->price;
                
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

        // Apply coupon usage (increment used_count) if coupon was used
        if (!empty($validated['coupon_code'])) {
            $couponService = new CouponService();
            $couponResult = $couponService->validateCoupon($validated['coupon_code'], $cartItems, $subtotal);
            if ($couponResult['valid'] && $couponResult['coupon']) {
                $couponService->applyCouponToOrder($couponResult['coupon']);
            }
        }

        // Clear cart
        $buyer->buyerCart()->delete();

        // Create notification
        \App\Models\Buyer\BuyerNotification::create([
            'buyer_id' => $buyer->id,
            'type' => 'order_created',
            'title' => 'Order Placed',
            'message' => 'Your order has been placed successfully.',
            'action_url' => '/buyer/orders/' . $orders[0]->id,
        ]);

        // Redirect to order details
        return redirect()->route('buyer.orders.show', $orders[0]->id)
            ->with('success', 'Order placed successfully!');
    }
}
