<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\ShippingSetting;
use App\Models\VendorProduct;
use App\Services\ProductRecommendationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Cookie;

class GuestCartController extends Controller
{
    /**
     * Display the guest cart
     */
    public function index(): Response
    {
        $guestCart = json_decode(request()->cookie('guest_cart', '[]'), true);
        $cartItems = [];
        $subtotal = 0;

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

            $price = $variation ? $variation->price : ($product->sale_price ?: $product->price);
            $quantity = $item['quantity'] ?? 1;

            $vendor = $product->vendor;
            $vendorUser = $vendor?->user;

            // Ensure vendor is always an object with consistent structure
            $vendorData = [
                'id' => $vendor?->id ?? null,
                'store_name' => $vendor?->store_name ?? 'N/A',
                'store_slug' => $vendor?->store_slug ?? null,
                // Some storefronts reference vendor/user address; provide a safe fallback to avoid runtime errors
                'address' => $vendorUser?->address ?? null,
            ];

            $cartItems[] = [
                'id' => uniqid('guest_'),
                'product_id' => $product->id,
                'variation_id' => $variation?->id,
                'quantity' => $quantity,
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'sku' => $product->sku,
                    'images' => $product->images ?? [],
                    'vendor' => $vendor ? $vendorData : $vendorData,
                ],
                'variation' => $variation ? [
                    'id' => $variation->id,
                    'price' => $variation->price,
                    'sale_price' => $variation->sale_price,
                    'sku' => $variation->sku,
                    'image' => $variation->image,
                ] : null,
                'unit_price' => $price,
                'total_price' => $price * $quantity,
            ];

            $subtotal += $price * $quantity;
        }

        $productsWithoutWeight = [];
        foreach ($guestCart as $item) {
            if (!isset($item['product_id'])) {
                continue;
            }
            $product = VendorProduct::find($item['product_id']);
            if (!$product) {
                continue;
            }
            if (!is_numeric($product->weight) || (float) $product->weight < 0) {
                $productsWithoutWeight[] = $product->name;
            }
        }
        $productsWithoutWeight = array_unique($productsWithoutWeight);

        // Get sponsored products first (for "You might also like" - sponsored at top)
        $recommendationService = app(ProductRecommendationService::class);
        $sponsoredProducts = $recommendationService->getSponsoredProducts(8);

        // Get featured products for "show more products" section (if we need more)
        $featuredProducts = VendorProduct::where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->whereHas('vendor')
            ->with(['vendor', 'variations' => function ($query) {
                $query->where('status', 'active');
            }])
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(function ($product) {
                $price = $product->sale_price ?: $product->price;
                $images = $product->images ?? [];
                $firstImage = null;
                if (!empty($images)) {
                    $firstImage = is_array($images[0]) 
                        ? ($images[0]['url'] ?? $images[0] ?? null)
                        : $images[0];
                    if ($firstImage && !str_starts_with($firstImage, 'http') && !str_starts_with($firstImage, '/')) {
                        $firstImage = '/storage/' . $firstImage;
                    }
                }
                
                $vendor = $product->vendor;
                $vendorUser = $vendor?->user;

                // Ensure vendor is always an object, never null or undefined
                $vendorData = [
                    'id' => $vendor?->id ?? null,
                    'store_name' => $vendor?->store_name ?? 'N/A',
                    'store_slug' => $vendor?->store_slug ?? null,
                    'address' => $vendorUser?->address ?? null,
                ];

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $price,
                    'sale_price' => $product->sale_price,
                    'image' => $firstImage ?: '/placeholder-product.jpg',
                    'images' => $images,
                    'vendor' => $vendor ? $vendorData : $vendorData,
                ];
            });

        $shippingSettings = ShippingSetting::get();

        return Inertia::render('guest/cart/Index', [
            'cartItems' => $cartItems,
            'subtotal' => $subtotal,
            'tax_percentage' => (float) ($shippingSettings->tax_percentage ?? 7.5),
            'isGuest' => true,
            'sponsoredProducts' => $sponsoredProducts,
            'featuredProducts' => $featuredProducts,
            'productsWithoutWeight' => $productsWithoutWeight,
        ]);
    }

    /**
     * Add item to guest cart (cookie)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
            'variation_id' => 'nullable|exists:vendor_product_variations,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
        
        // Check if item already exists
        $found = false;
        foreach ($guestCart as &$item) {
            if ($item['product_id'] == $validated['product_id'] && 
                ($item['variation_id'] ?? null) == ($validated['variation_id'] ?? null)) {
                $item['quantity'] = ($item['quantity'] ?? 1) + $validated['quantity'];
                $found = true;
                break;
            }
        }

        if (!$found) {
            $guestCart[] = [
                'product_id' => $validated['product_id'],
                'variation_id' => $validated['variation_id'] ?? null,
                'quantity' => $validated['quantity'],
            ];
        }

        $cartCount = count($guestCart);
        $cookie = cookie('guest_cart', json_encode($guestCart), 60 * 24 * 30); // 30 days

        // Return back with success message and cookie
        return back()->cookie($cookie)->with([
            'success' => 'Item added to cart.',
            'cartCount' => $cartCount,
        ]);
    }

    /**
     * Update guest cart item quantity
     */
    public function update(Request $request, $index)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
        
        if (isset($guestCart[$index])) {
            $guestCart[$index]['quantity'] = $validated['quantity'];
        }

        $cookie = cookie('guest_cart', json_encode($guestCart), 60 * 24 * 30);

        return back()->cookie($cookie)->with('success', 'Cart updated.');
    }

    /**
     * Remove item from guest cart
     */
    public function destroy(Request $request, $index)
    {
        $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
        
        if (isset($guestCart[$index])) {
            unset($guestCart[$index]);
            $guestCart = array_values($guestCart); // Re-index array
        }

        $cookie = cookie('guest_cart', json_encode($guestCart), 60 * 24 * 30);

        return back()->cookie($cookie)->with('success', 'Item removed from cart.');
    }

    /**
     * Clear guest cart
     */
    public function clear()
    {
        $cookie = cookie()->forget('guest_cart');
        return back()->cookie($cookie)->with('success', 'Cart cleared.');
    }

    /**
     * Get guest cart count
     */
    public function count(Request $request)
    {
        $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
        $count = count($guestCart);
        
        return response()->json(['count' => $count]);
    }
}

