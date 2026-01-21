<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;
use App\Models\FlashSaleProduct;
use App\Models\VendorProduct;
use App\Models\AdminJobSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Mail;

class VendorFlashSaleController extends Controller
{
    /**
     * Calculate discount percentage
     */
    private function calculateDiscountPercentage($originalPrice, $flashSalePrice): float
    {
        if ($originalPrice <= 0) {
            return 0;
        }
        return round((($originalPrice - $flashSalePrice) / $originalPrice) * 100, 2);
    }

    /**
     * Display a listing of vendor's flash sale products
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        $query = FlashSaleProduct::whereHas('product', function($q) use ($vendor) {
                $q->where('vendor_id', $vendor->id);
            })
            ->where('end_time', '>', now()) // Exclude expired flash sales
            ->with(['product', 'flashSale', 'approvedBy']);

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('approval_status', $request->status);
        }

        $flashSaleProducts = $query->latest()->paginate(15);

        return Inertia::render('vendor/flash-sales/Index', [
            'flashSaleProducts' => $flashSaleProducts,
            'filters' => $request->only(['status']),
        ]);
    }

    /**
     * Show the form for creating a new flash sale product
     */
    public function create(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Get the single flash sale instance
        $flashSale = FlashSale::getInstance();

        // Get vendor's active products that are in stock and don't have pending/approved flash sale products
        // Include all product types: simple, variable, and virtual
        $products = VendorProduct::where('vendor_id', $vendor->id)
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->where(function($query) {
                // For simple products: must have stock_quantity > 0
                // For variable products: must have at least one variation with stock > 0
                // For virtual products: no stock requirement
                $query->where(function($q) {
                    $q->where('type', 'simple')
                      ->where('stock_quantity', '>', 0);
                })
                ->orWhere(function($q) {
                    $q->where('type', 'variable')
                      ->whereHas('variations', function($varQuery) {
                          $varQuery->where('stock_quantity', '>', 0)
                                   ->where('status', 'active');
                      });
                })
                ->orWhere('type', 'virtual');
            })
            ->whereDoesntHave('flashSaleProducts', function($query) use ($flashSale) {
                $query->where('flash_sale_id', $flashSale->id)
                      ->whereIn('approval_status', ['pending', 'approved']);
            })
            ->with(['vendor', 'variations'])
            ->latest()
            ->get()
            ->map(function ($product) {
                // Calculate total stock for variable products
                $totalStock = $product->stock_quantity;
                if ($product->type === 'variable' && $product->variations) {
                    $totalStock = $product->variations
                        ->where('status', 'active')
                        ->sum('stock_quantity');
                }

                // Get product image URL
                $imageUrl = '/placeholder-product.jpg';
                if ($product->images && count($product->images) > 0) {
                    $firstImage = $product->images[0];
                    if (is_string($firstImage)) {
                        // If already a full URL or starts with /storage/, use as is
                        if (str_starts_with($firstImage, 'http') || str_starts_with($firstImage, '/storage/')) {
                            $imageUrl = $firstImage;
                        } else {
                            // Otherwise, prepend /storage/
                            $imageUrl = '/storage/' . ltrim($firstImage, '/');
                        }
                    } elseif (is_array($firstImage) && isset($firstImage['url'])) {
                        $url = $firstImage['url'];
                        if (str_starts_with($url, 'http') || str_starts_with($url, '/storage/')) {
                            $imageUrl = $url;
                        } else {
                            $imageUrl = '/storage/' . ltrim($url, '/');
                        }
                    }
                }

                // Calculate price for variable products from variations
                $price = $product->price;
                $salePrice = $product->sale_price ?? $product->price;
                $priceMin = null;
                $priceMax = null;
                $priceDisplay = 'single';
                $variations = [];

                if ($product->type === 'variable' && $product->variations && $product->variations->count() > 0) {
                    // Get all active variations with their prices
                    $activeVariations = $product->variations->filter(function ($variation) {
                        return $variation->status === 'active';
                    });

                    if ($activeVariations->count() > 0) {
                        // Get prices from variations (use sale_price if available, otherwise price)
                        $prices = collect($activeVariations)->map(function ($variation) {
                            return $variation->sale_price ?? $variation->price;
                        })->filter()->sort()->values();

                        if ($prices->count() > 0) {
                            $priceMin = $prices->first();
                            $priceMax = $prices->last();
                            
                            if ($priceMin == $priceMax) {
                                $priceDisplay = 'single';
                                $price = $priceMin;
                                $salePrice = $priceMin;
                            } else {
                                $priceDisplay = 'range';
                                $price = $priceMin; // Use min price as base
                                $salePrice = $priceMin; // Use min sale price as base
                            }
                        }

                        // Include variations data for frontend
                        $variations = collect($activeVariations)->map(function ($variation) {
                            return [
                                'id' => $variation->id,
                                'price' => $variation->price,
                                'sale_price' => $variation->sale_price ?? $variation->price,
                                'stock_quantity' => $variation->stock_quantity,
                                'attributes' => $variation->attributes,
                            ];
                        })->values()->toArray();
                    }
                }

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'type' => $product->type, // 'simple', 'variable', or 'virtual'
                    'price' => $price,
                    'sale_price' => $salePrice,
                    'price_min' => $priceMin ?? $price,
                    'price_max' => $priceMax ?? $price,
                    'price_display' => $priceDisplay,
                    'stock_quantity' => $totalStock,
                    'image' => $imageUrl,
                    'variations' => $variations,
                ];
            });

        // Get minimum discount percentage from settings
        $minDiscount = AdminJobSetting::getSettings()->flash_sale_min_discount_percentage ?? 10;

        return Inertia::render('vendor/flash-sales/Create', [
            'products' => $products,
            'minDiscountPercentage' => $minDiscount,
            'flashSale' => $flashSale,
        ]);
    }

    /**
     * Store a newly created flash sale product request
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Get the single flash sale instance
        $flashSale = FlashSale::getInstance();

        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
            'flash_sale_price' => 'required|numeric|min:0.01',
            'quantity_allocated' => 'required|integer|min:1',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
        ]);

        // Verify product belongs to vendor
        $product = VendorProduct::where('id', $validated['product_id'])
            ->where('vendor_id', $vendor->id)
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->with('variations')
            ->firstOrFail();

        // Check if product already has a pending/approved flash sale product
        $existingFlashSaleProduct = FlashSaleProduct::where('flash_sale_id', $flashSale->id)
            ->where('product_id', $product->id)
            ->whereIn('approval_status', ['pending', 'approved'])
            ->first();

        if ($existingFlashSaleProduct) {
            return back()->withErrors(['product_id' => 'This product already has a pending or approved flash sale.']);
        }

        // Check stock availability
        // For variable products, check sum of variations' stock
        // For simple/virtual products, check parent stock_quantity
        $availableStock = $product->stock_quantity;
        if ($product->type === 'variable') {
            $availableStock = $product->variations()
                ->where('status', 'active')
                ->sum('stock_quantity');
        }
        
        if ($product->type !== 'virtual' && $validated['quantity_allocated'] > $availableStock) {
            return back()->withErrors(['quantity_allocated' => "Quantity allocated cannot exceed available stock ({$availableStock})."]);
        }

        // Get current product price
        // For variable products, use the minimum price from active variations
        // For simple/virtual products, use the product's sale_price or price
        $originalPrice = $product->sale_price ?? $product->price;
        
        if ($product->type === 'variable' && $product->variations && $product->variations->count() > 0) {
            $activeVariations = $product->variations()
                ->where('status', 'active')
                ->get();
            
            if ($activeVariations->count() > 0) {
                // Get the minimum price from variations (use sale_price if available, otherwise price)
                $variationPrices = $activeVariations->map(function ($variation) {
                    return $variation->sale_price ?? $variation->price;
                })->filter()->sort()->values();
                
                if ($variationPrices->count() > 0) {
                    $originalPrice = $variationPrices->first(); // Use minimum price
                }
            }
        }

        // Calculate discount percentage
        $discountPercentage = $this->calculateDiscountPercentage($originalPrice, $validated['flash_sale_price']);

        // Get minimum discount percentage from settings
        $minDiscount = AdminJobSetting::getSettings()->flash_sale_min_discount_percentage ?? 10;

        // Validate minimum discount
        if ($discountPercentage < $minDiscount) {
            return back()->withErrors([
                'flash_sale_price' => "Flash sale price must provide at least {$minDiscount}% discount. Current discount: {$discountPercentage}%"
            ]);
        }

        // Validate flash sale price is less than original price
        if ($validated['flash_sale_price'] >= $originalPrice) {
            return back()->withErrors(['flash_sale_price' => 'Flash sale price must be less than the original price.']);
        }

        // Create flash sale product request (pending status)
        $flashSaleProduct = FlashSaleProduct::create([
            'flash_sale_id' => $flashSale->id,
            'product_id' => $product->id,
            'flash_sale_price' => $validated['flash_sale_price'],
            'original_price' => $originalPrice,
            'discount_percentage' => $discountPercentage,
            'quantity_allocated' => $validated['quantity_allocated'],
            'quantity_sold' => 0,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'approval_status' => 'pending',
        ]);

        // Create notification for vendor
        \App\Models\VendorNotification::create([
            'vendor_id' => $user->id,
            'type' => 'flash_sale_product_submitted',
            'title' => 'Flash Sale Product Submitted',
            'message' => "Your flash sale product request for {$product->name} has been submitted and is pending admin approval.",
            'data' => ['flash_sale_product_id' => $flashSaleProduct->id, 'product_id' => $product->id],
            'is_read' => false,
        ]);

        return redirect()->route('vendor.flash-sales.index')
            ->with('success', 'Flash sale product request submitted successfully. It will be reviewed by admin.');
    }

    /**
     * Display the specified flash sale product
     */
    public function show($flashSaleProduct): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Verify flash sale product belongs to vendor
        $flashSaleProduct = FlashSaleProduct::whereHas('product', function($q) use ($vendor) {
                $q->where('vendor_id', $vendor->id);
            })
            ->with(['product', 'flashSale', 'approvedBy'])
            ->findOrFail($flashSaleProduct);

        return Inertia::render('vendor/flash-sales/Show', [
            'flashSale' => $flashSaleProduct,
        ]);
    }

    /**
     * Show the form for editing the specified flash sale product
     */
    public function edit($flashSaleProduct): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Verify flash sale product belongs to vendor
        $flashSaleProduct = FlashSaleProduct::whereHas('product', function($q) use ($vendor) {
                $q->where('vendor_id', $vendor->id);
            })
            ->with(['product', 'flashSale'])
            ->findOrFail($flashSaleProduct);

        // Only allow editing if status is pending
        if ($flashSaleProduct->approval_status !== 'pending') {
            return redirect()->route('vendor.flash-sales.show', $flashSaleProduct->id)
                ->with('error', 'Only pending flash sale requests can be edited.');
        }

        // Get minimum discount percentage from settings
        $minDiscount = AdminJobSetting::getSettings()->flash_sale_min_discount_percentage ?? 10;

        return Inertia::render('vendor/flash-sales/Edit', [
            'flashSale' => $flashSaleProduct,
            'minDiscountPercentage' => $minDiscount,
        ]);
    }

    /**
     * Update the specified flash sale product
     */
    public function update(Request $request, $flashSaleProduct)
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Verify flash sale product belongs to vendor
        $flashSaleProduct = FlashSaleProduct::whereHas('product', function($q) use ($vendor) {
                $q->where('vendor_id', $vendor->id);
            })
            ->with('product')
            ->findOrFail($flashSaleProduct);

        // Only allow updating if status is pending
        if ($flashSaleProduct->approval_status !== 'pending') {
            return back()->withErrors(['status' => 'Only pending flash sale requests can be updated.']);
        }

        $validated = $request->validate([
            'flash_sale_price' => 'required|numeric|min:0.01',
            'quantity_allocated' => 'required|integer|min:1',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
        ]);

        // Check stock availability
        $product = $flashSaleProduct->product;
        $availableStock = $product->stock_quantity;
        if ($product->type === 'variable') {
            $availableStock = $product->variations()
                ->where('status', 'active')
                ->sum('stock_quantity');
        }
        
        if ($product->type !== 'virtual' && $validated['quantity_allocated'] > $availableStock) {
            return back()->withErrors(['quantity_allocated' => "Quantity allocated cannot exceed available stock ({$availableStock})."]);
        }

        // Get current product price
        $originalPrice = $product->sale_price ?? $product->price;
        
        if ($product->type === 'variable' && $product->variations && $product->variations->count() > 0) {
            $activeVariations = $product->variations()
                ->where('status', 'active')
                ->get();
            
            if ($activeVariations->count() > 0) {
                $variationPrices = $activeVariations->map(function ($variation) {
                    return $variation->sale_price ?? $variation->price;
                })->filter()->sort()->values();
                
                if ($variationPrices->count() > 0) {
                    $originalPrice = $variationPrices->first();
                }
            }
        }

        // Calculate discount percentage
        $discountPercentage = $this->calculateDiscountPercentage($originalPrice, $validated['flash_sale_price']);

        // Get minimum discount percentage from settings
        $minDiscount = AdminJobSetting::getSettings()->flash_sale_min_discount_percentage ?? 10;

        // Validate minimum discount
        if ($discountPercentage < $minDiscount) {
            return back()->withErrors([
                'flash_sale_price' => "Flash sale price must provide at least {$minDiscount}% discount. Current discount: {$discountPercentage}%"
            ]);
        }

        // Validate flash sale price is less than original price
        if ($validated['flash_sale_price'] >= $originalPrice) {
            return back()->withErrors(['flash_sale_price' => 'Flash sale price must be less than the original price.']);
        }

        // Update flash sale product
        $flashSaleProduct->update([
            'flash_sale_price' => $validated['flash_sale_price'],
            'original_price' => $originalPrice,
            'discount_percentage' => $discountPercentage,
            'quantity_allocated' => $validated['quantity_allocated'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
        ]);

        return redirect()->route('vendor.flash-sales.show', $flashSaleProduct->id)
            ->with('success', 'Flash sale product request updated successfully.');
    }

    /**
     * Remove the specified flash sale product
     */
    public function destroy($flashSaleProduct)
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Verify flash sale product belongs to vendor
        $flashSaleProduct = FlashSaleProduct::whereHas('product', function($q) use ($vendor) {
                $q->where('vendor_id', $vendor->id);
            })
            ->findOrFail($flashSaleProduct);

        $flashSaleProduct->delete();

        return redirect()->route('vendor.flash-sales.index')
            ->with('success', 'Flash sale product deleted successfully.');
    }
}
