<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\VendorProduct;
use App\Models\VendorProductReview;
use App\Services\ProductRecommendationService;
use App\Services\Search\SearchCriteriaResolver;
use App\Services\Search\ProductQueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    protected SearchCriteriaResolver $criteriaResolver;
    protected ProductQueryBuilder $queryBuilder;
    protected ProductRecommendationService $recommendationService;

    public function __construct(
        SearchCriteriaResolver $criteriaResolver,
        ProductQueryBuilder $queryBuilder,
        ProductRecommendationService $recommendationService
    ) {
        $this->criteriaResolver = $criteriaResolver;
        $this->queryBuilder = $queryBuilder;
        $this->recommendationService = $recommendationService;
    }

    /**
     * Get product recommendations (for user or popular).
     */
    public function recommendations(Request $request)
    {
        $limit = min(24, max(4, (int) $request->get('limit', 12)));
        $productId = $request->filled('product_id') ? (int) $request->get('product_id') : null;
        $buyerId = auth()->check() ? auth()->id() : null;

        if ($productId) {
            $products = $this->recommendationService->forProduct($productId, $limit);
        } else {
            $products = $this->recommendationService->forUser($buyerId, null, $limit);
        }

        return response()->json(['products' => $products->values()->all()]);
    }

    /**
     * List all products with filters
     */
    public function index(Request $request): Response
    {
        // Resolve search criteria (AI-agnostic abstraction)
        $criteria = $this->criteriaResolver->resolve($request);

        // Build query from criteria
        $query = $this->queryBuilder->build($criteria);

        // Apply sorting
        $sortBy = $request->get('sort', 'newest');
        $query = $this->queryBuilder->applySorting($query, $sortBy, $criteria->location);

        $productsPaginated = $query->paginate($request->get('per_page', 24))->withQueryString();
        
        $products = [
            'data' => $productsPaginated->getCollection()->map(function ($product) {
                $priceData = $this->getProductPriceData($product);
                
                // Get active flash sale for this product (using same pattern as BuyerCartController)
                $flashSaleData = null;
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
                
                // Get rating data
                $averageRating = \App\Models\VendorProductReview::where('product_id', $product->id)
                    ->where('is_approved', true)
                    ->avg('rating') ?? 0;
                $totalReviews = \App\Models\VendorProductReview::where('product_id', $product->id)
                    ->where('is_approved', true)
                    ->count();

                $productData = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'type' => $product->type,
                    'short_description' => $product->short_description,
                    'description' => $product->description,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'price_display' => $priceData['display'],
                    'price_min' => $priceData['min'],
                    'price_max' => $priceData['max'],
                    'original_price_min' => $priceData['original_min'] ?? $product->price,
                    'original_price_max' => $priceData['original_max'] ?? $product->price,
                    'images' => $product->images ?? [],
                    'vendor' => [
                        'id' => $product->vendor->id ?? null,
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                    'stock_quantity' => $product->stock_quantity,
                    'featured' => $product->featured ?? false,
                    'is_top_product' => $product->is_top_product ?? false,
                    'is_promoted' => $product->isPromoted(),
                    'is_sponsored' => $product->relationLoaded('activeSponsored') && $product->activeSponsored !== null,
                    'sponsored_id' => $product->relationLoaded('activeSponsored') && $product->activeSponsored ? $product->activeSponsored->id : null,
                    'is_virtual' => $product->type === 'virtual',
                    'is_digital' => $product->is_digital ?? false,
                    'created_at' => $product->created_at,
                    'flash_sale' => $flashSaleData,
                    'average_rating' => round($averageRating, 1),
                    'total_reviews' => $totalReviews,
                ];
                
                // Add variations data for variable products
                if ($product->type === 'variable' && $product->variations && $product->variations->count() > 0) {
                    $productData['variations'] = $product->variations->map(function ($variation) {
                        return [
                            'id' => $variation->id,
                            'attributes' => $variation->attributes ?? [],
                            'price' => $variation->price,
                            'sale_price' => $variation->sale_price,
                            'stock_quantity' => $variation->stock_quantity,
                            'sku' => $variation->sku,
                        ];
                    });
                }
                
                return $productData;
            }),
            'links' => $productsPaginated->linkCollection()->toArray(),
            'meta' => [
                'current_page' => $productsPaginated->currentPage(),
                'last_page' => $productsPaginated->lastPage(),
                'per_page' => $productsPaginated->perPage(),
                'total' => $productsPaginated->total(),
                'from' => $productsPaginated->firstItem(),
                'to' => $productsPaginated->lastItem(),
            ],
        ];

        

        // Get categories for filter
        $categories = \App\Models\ProductCategory::where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => function ($query) {
                $query->where('is_active', true);
            }])
            ->withCount('products')
            ->orderBy('name')
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'products_count' => $category->products_count,
                    'subcategories' => $category->children->map(function ($sub) {
                        return [
                            'id' => $sub->id,
                            'name' => $sub->name,
                            'slug' => $sub->slug,
                        ];
                    }),
                ];
            });

        // Get vendors for filter
        $vendors = \App\Models\Vendor::where('status', 'active')
            ->withCount('products')
            ->orderBy('store_name')
            ->get()
            ->map(function ($vendor) {
                return [
                    'id' => $vendor->id,
                    'store_name' => $vendor->store_name,
                ];
            });

        // Get cart count and favorites count if user is authenticated
        $cartCount = 0;
        $favoriteCount = 0;
        $favoriteIds = [];
        $compareIds = [];

        if (auth()->check()) {
            $cartCount = auth()->user()->buyerCart()->count();
            $favoriteCount = auth()->user()->buyerFavorites()->count();
            $favoriteIds = auth()->user()->buyerFavorites()->pluck('product_id')->toArray();
            $compareIds = auth()->user()->buyerCompares()->pluck('product_id')->toArray();
        } else {
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
        }

        // Get price range for filter
        $priceRange = [
            'min' => VendorProduct::visibleToBuyers()->min('price') ?? 0,
            'max' => VendorProduct::visibleToBuyers()->max('price') ?? 1000000,
        ];

        // Get unique brands (vendors) for filter
        $brands = \App\Models\Vendor::where('status', 'active')
            ->whereHas('products', function ($q) {
                $q->visibleToBuyers();
            })
            ->select('store_name')
            ->distinct()
            ->orderBy('store_name')
            ->pluck('store_name')
            ->toArray();

        // Include search metadata
        $filters = $criteria->toArray();
        $filters['sort'] = $sortBy;
        $filters['per_page'] = $request->get('per_page', 24);
        if ($criteria->source === 'ai') {
            $filters['ai_parsed'] = true;
            $filters['ai_confidence'] = $criteria->confidence;
        }

        // Get Products Page Hero Banners
        $productsPageBanners = collect([]);
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('vendor_banners') && \Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
                // Products Hero Banner Slot 1 = large banner sliders on products page
                $productsSlot = \App\Models\BannerSlot::where('code', 'PRODUCTS_HERO_BANNER_1')
                    ->where('is_active', true)
                    ->first();
                
                if ($productsSlot) {
                    // Approved banners only: admin-created (vendor_id null) or vendor-created and approved
                    $productsPageBanners = \App\Models\VendorBanner::with('bannerSlot')
                        ->active()
                        ->where('banner_slot_id', $productsSlot->id)
                        ->orderByRaw('CASE WHEN starts_at IS NOT NULL THEN starts_at ELSE created_at END DESC')
                        ->orderBy('created_at', 'desc')
                        ->get()
                        ->map(function ($banner) {
                            $slot = $banner->bannerSlot;
                            $settings = $banner->settings ?? [];
                            $config = $settings['banner_config'] ?? $settings['hero_banner_config'] ?? null;
                            $hasCustomizer = $config && is_array($config) && isset($config['textElements']);
                            $desktopImg = null;
                            $mobileImg = null;
                            if ($hasCustomizer && !empty($config['background_image'])) {
                                $p = $config['background_image'];
                                $desktopImg = str_starts_with($p, 'http') || str_starts_with($p, '/') ? $p : '/storage/' . $p;
                            }
                            if ($banner->desktop_image) {
                                $desktopImg = $desktopImg ?: '/storage/' . $banner->desktop_image;
                            }
                            if ($hasCustomizer && !empty($config['background_image_mobile'])) {
                                $p = $config['background_image_mobile'];
                                $mobileImg = str_starts_with($p, 'http') || str_starts_with($p, '/') ? $p : '/storage/' . $p;
                            }
                            if ($banner->mobile_image) {
                                $mobileImg = $mobileImg ?: '/storage/' . $banner->mobile_image;
                            }
                            $dw = (int) ($slot->desktop_width_max ?? $slot->desktop_width_min ?? 1400);
                            $dh = (int) ($slot->desktop_height_max ?? $slot->desktop_height_min ?? 288);
                            $mw = (int) ($slot->mobile_width_max ?? $slot->mobile_width_min ?? 400);
                            $mh = (int) ($slot->mobile_height_max ?? $slot->mobile_height_min ?? 240);
                            return [
                                'id' => $banner->id,
                                'desktop_image' => $desktopImg,
                                'mobile_image' => $mobileImg,
                                'title' => $banner->title,
                                'subtitle' => $banner->subtitle,
                                'discount' => $banner->discount,
                                'brand' => $banner->brand,
                                'button_text' => $banner->button_text,
                                'button_link' => $banner->button_link,
                                'settings' => $settings,
                                'banner_config' => $hasCustomizer ? $config : null,
                                'backgroundColor' => $config['background_color'] ?? null,
                                'backgroundColorMobile' => $config['background_color_mobile'] ?? null,
                                'slot_desktop_width' => $dw,
                                'slot_desktop_height' => $dh,
                                'slot_mobile_width' => $mw,
                                'slot_mobile_height' => $mh,
                            ];
                        });
                }
            }
        } catch (\Exception $e) {
            \Log::warning('Error fetching products page banners: ' . $e->getMessage());
        }

        return Inertia::render('public/products/Index', [
            'products' => $products,
            'categories' => $categories,
            'vendors' => $vendors,
            'brands' => $brands,
            'priceRange' => $priceRange,
            'filters' => $filters,
            'cartCount' => $cartCount,
            'favoriteCount' => $favoriteCount,
            'favoriteIds' => $favoriteIds,
            'compareIds' => $compareIds,
            'productsPageBanners' => $productsPageBanners,
        ]);
    }

    /**
     * Quick view API endpoint - returns JSON product data
     */
    public function quickView(string $slug, Request $request)
    {
        $product = VendorProduct::where('slug', $slug)
            ->visibleToBuyers()
            ->with([
                'vendor.user',
                'variations' => function ($query) {
                    $query->where('status', 'active');
                },
                'attributes' => function ($query) {
                    $query->where('used_for_variations', true);
                },
            ])
            ->firstOrFail();

        // Check flash sale
        $flashSaleProduct = \App\Models\FlashSaleProduct::where('product_id', $product->id)
            ->where('approval_status', 'approved')
            ->whereHas('flashSale', function($query) {
                $query->where('status', 'active');
            })
            ->whereRaw('quantity_sold < quantity_allocated')
            ->where('end_time', '>', now())
            ->first();

        $flashSaleData = null;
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
                \Log::warning("Error processing flash sale data for product {$product->id}: " . $e->getMessage());
            }
        }

        // Variations by attributes
        $attributeOptions = [];
        if ($product->type === 'variable' && $product->variations->isNotEmpty()) {
            $allAttributes = [];

            foreach ($product->variations as $variation) {
                if ($variation->attributes) {
                    foreach ($variation->attributes as $attrName => $attrValue) {
                        if (!isset($allAttributes[$attrName])) {
                            $allAttributes[$attrName] = [];
                        }
                        if (!in_array($attrValue, $allAttributes[$attrName])) {
                            $allAttributes[$attrName][] = $attrValue;
                        }
                    }
                }
            }

            // Return simple key-value pairs for quick view
            $attributeOptions = $allAttributes;
        }

        // Check if in cart/favorites
        $inCart = false;
        $isFavorite = false;
        if (auth()->check()) {
            $user = auth()->user();
            $inCart = $user->buyerCart()->where('product_id', $product->id)->exists();
            $isFavorite = $user->buyerFavorites()->where('product_id', $product->id)->exists();
        }

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'short_description' => $product->short_description,
                'price' => $product->price,
                'sale_price' => $product->sale_price,
                'stock_quantity' => $product->stock_quantity,
                'sku' => $product->sku,
                'images' => $product->images ?? [],
                'type' => $product->type,
                'is_virtual' => $product->type === 'virtual',
                'is_digital' => $product->is_digital ?? false,
                'flash_sale' => $flashSaleData,
                'variations' => $product->variations->map(function ($variation) {
                    return [
                        'id' => $variation->id,
                        'attributes' => $variation->attributes ?? [],
                        'price' => $variation->price,
                        'sale_price' => $variation->sale_price,
                        'stock_quantity' => $variation->stock_quantity,
                        'sku' => $variation->sku,
                        'image' => $variation->image,
                        'status' => $variation->status,
                    ];
                }),
                'attributes' => $attributeOptions,
                'vendor' => $product->vendor ? [
                    'id' => $product->vendor->id ?? null,
                    'store_name' => $product->vendor->store_name ?? 'N/A',
                    'store_slug' => $product->vendor->store_slug ?? null,
                    'address' => $product->vendor->user?->address ?? null,
                ] : [
                    'id' => null,
                    'store_name' => 'N/A',
                    'store_slug' => null,
                    'address' => null,
                ],
                'average_rating' => \App\Models\VendorProductReview::where('product_id', $product->id)
                    ->where('is_approved', true)
                    ->avg('rating') ?? 0,
                'total_reviews' => \App\Models\VendorProductReview::where('product_id', $product->id)
                    ->where('is_approved', true)
                    ->count(),
            ],
            'inCart' => $inCart,
            'isFavorite' => $isFavorite,
        ]);
    }

    /**
     * Autocomplete search for products
     */
    public function autocomplete(Request $request)
    {
        $query = trim($request->get('q', ''));
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }
        
        // Simple search for autocomplete - no need for full criteria resolver
        $searchTerm = $query;
        
        // Escape special characters for LIKE query
        $escapedQuery = str_replace(['%', '_'], ['\%', '\_'], $searchTerm);
        $lowerQuery = strtolower($escapedQuery);
        
        // Search by product name OR vendor store name (standard ecommerce autocomplete)
        $products = VendorProduct::where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->where(function ($q) use ($lowerQuery) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . $lowerQuery . '%'])
                    ->orWhereHas('vendor', function ($vq) use ($lowerQuery) {
                        $vq->whereRaw('LOWER(store_name) LIKE ?', ['%' . $lowerQuery . '%']);
                    });
            })
            ->with('vendor')
            ->get()
            ->map(function ($product) use ($lowerQuery) {
                $name = $product->name;
                $lowerName = strtolower($name);
                $storeName = strtolower($product->vendor?->store_name ?? '');
                $nameMatches = str_contains($lowerName, $lowerQuery);
                $vendorMatches = str_contains($storeName, $lowerQuery);
                
                $relevance = 0;
                if ($nameMatches) {
                    if ($lowerName === $lowerQuery) {
                        $relevance = 100;
                    } elseif (strpos($lowerName, $lowerQuery) === 0) {
                        $relevance = 50;
                    } else {
                        $relevance = 30;
                    }
                } elseif ($vendorMatches) {
                    $relevance = 15;
                }
                
                return [
                    'id' => $product->id,
                    'name' => $name,
                    'slug' => $product->slug,
                    'price' => $product->sale_price ?? $product->price,
                    'image' => $this->getFirstImage($product->images ?? []),
                    'vendor' => $product->vendor?->store_name ?? 'N/A',
                    'relevance' => $relevance,
                ];
            })
            ->filter(fn ($p) => $p['relevance'] > 0)
            ->sortByDesc('relevance')
            ->take(12)
            ->values()
            ->map(function ($product) {
                // Remove relevance from final output
                unset($product['relevance']);
                return $product;
            });
        
        return response()->json($products);
    }
    
    /**
     * Get first image from product images
     */
    private function getFirstImage($images)
    {
        if (empty($images)) {
            return '/placeholder-product.jpg';
        }
        
        $firstImage = is_array($images) ? $images[0] : $images;
        
        if (is_string($firstImage)) {
            if (str_starts_with($firstImage, 'http') || str_starts_with($firstImage, '/storage/')) {
                return $firstImage;
            }
            return '/storage/' . $firstImage;
        }
        
        if (is_array($firstImage) && isset($firstImage['url'])) {
            $url = $firstImage['url'];
            if (str_starts_with($url, 'http') || str_starts_with($url, '/storage/')) {
                return $url;
            }
            return '/storage/' . $url;
        }
        
        return '/placeholder-product.jpg';
    }

    /**
     * Get product price data based on product type
     */
    private function getProductPriceData($product)
    {
        if ($product->type === 'variable' && $product->variations && $product->variations->count() > 0) {
            $salePrices = $product->variations->map(function ($variation) {
                return $variation->sale_price ?? $variation->price;
            })->filter()->sort()->values();
            
            $originalPrices = $product->variations->map(function ($variation) {
                return $variation->price;
            })->filter()->sort()->values();
            
            if ($salePrices->count() > 0) {
                $minPrice = $salePrices->first();
                $maxPrice = $salePrices->last();
                $minOriginalPrice = $originalPrices->first();
                $maxOriginalPrice = $originalPrices->last();
                
                if ($minPrice == $maxPrice) {
                    return [
                        'display' => 'single',
                        'min' => $minPrice,
                        'max' => $maxPrice,
                        'original_min' => $minOriginalPrice,
                        'original_max' => $maxOriginalPrice,
                    ];
                }
                
                return [
                    'display' => 'range',
                    'min' => $minPrice,
                    'max' => $maxPrice,
                    'original_min' => $minOriginalPrice,
                    'original_max' => $maxOriginalPrice,
                ];
            }
        }
        
        return [
            'display' => 'single',
            'min' => $product->sale_price ?? $product->price,
            'max' => $product->sale_price ?? $product->price,
            'original_min' => $product->price,
            'original_max' => $product->price,
        ];
    }

    /**
     * Show product detail page
     */
    public function show(string $slug, Request $request): Response
    {
        $product = VendorProduct::where('slug', $slug)
            ->visibleToBuyers()
            ->with([
                'vendor.user',
                'categories.category',
                'activeSponsored',
                'variations' => function ($query) {
                    $query->where('status', 'active');
                },
                'attributes' => function ($query) {
                    $query->where('used_for_variations', true);
                },
                'reviews.buyer',
                'tags',
            ])
            ->firstOrFail();

        // Check if product is on flash sale (using same pattern as BuyerCartController)
        $flashSaleProduct = \App\Models\FlashSaleProduct::where('product_id', $product->id)
            ->where('approval_status', 'approved')
            ->whereHas('flashSale', function($query) {
                $query->where('status', 'active');
            })
            ->whereRaw('quantity_sold < quantity_allocated')
            ->where('end_time', '>', now())
            ->first();

        // Related products: use recommendation service (includes sponsored at top, similar products)
        $relatedProducts = $this->recommendationService->forProduct($product->id, 12, true)
            ->map(function ($p) {
                return [
                    'id' => $p['id'],
                    'name' => $p['name'],
                    'slug' => $p['slug'],
                    'price' => $p['price_min'] ?? null,
                    'sale_price' => null,
                    'price_display' => $p['price_display'] ?? 'single',
                    'price_min' => $p['price_min'] ?? null,
                    'price_max' => $p['price_max'] ?? null,
                    'image' => $p['image'] ?? null,
                    'images' => $p['images'] ?? [],
                    'vendor' => $p['vendor'] ?? ['store_name' => 'N/A'],
                    'is_sponsored' => $p['is_sponsored'] ?? false,
                    'sponsored_id' => $p['sponsored_id'] ?? null,
                ];
            })
            ->values()
            ->all();

        // Reviews
        $reviewsQuery = VendorProductReview::where('product_id', $product->id)
            ->where('is_approved', true)
            ->with('buyer')
            ->latest();

        $averageRating = VendorProductReview::where('product_id', $product->id)
            ->where('is_approved', true)
            ->avg('rating') ?? 0;

        $reviews = $reviewsQuery->paginate(10);
        $totalReviews = VendorProductReview::where('product_id', $product->id)
            ->where('is_approved', true)
            ->count();

        // Vendor rating (from BuyerRating - buyers rating the vendor/store)
        $vendorAverageRating = 0;
        $vendorTotalRatings = 0;
        if ($product->vendor_id) {
            $vendorAverageRating = \App\Models\Buyer\BuyerRating::where('vendor_id', $product->vendor_id)
                ->where('rating_type', 'vendor')
                ->avg('rating') ?? 0;
            $vendorTotalRatings = \App\Models\Buyer\BuyerRating::where('vendor_id', $product->vendor_id)
                ->where('rating_type', 'vendor')
                ->count();
        }

        // Calculate rating distribution from ALL reviews (not just paginated)
        $ratingDistribution = [
            5 => VendorProductReview::where('product_id', $product->id)
                ->where('is_approved', true)
                ->where('rating', 5)
                ->count(),
            4 => VendorProductReview::where('product_id', $product->id)
                ->where('is_approved', true)
                ->where('rating', 4)
                ->count(),
            3 => VendorProductReview::where('product_id', $product->id)
                ->where('is_approved', true)
                ->where('rating', 3)
                ->count(),
            2 => VendorProductReview::where('product_id', $product->id)
                ->where('is_approved', true)
                ->where('rating', 2)
                ->count(),
            1 => VendorProductReview::where('product_id', $product->id)
                ->where('is_approved', true)
                ->where('rating', 1)
                ->count(),
        ];

        // User-related info
        $inCart = false;
        $isFavorite = false;
        $inCompare = false;
        $cartQuantity = 0;
        $cartCount = 0;
        $favoriteCount = 0;
        $favoriteIds = [];
        $compareIds = [];

        if (auth()->check()) {
            $user = auth()->user();

            $cartItem = $user->buyerCart()
                ->where('product_id', $product->id)
                ->first();
            $inCart = $cartItem !== null;
            $cartQuantity = $cartItem ? $cartItem->quantity : 0;
            $cartCount = $user->buyerCart()->count();

            $isFavorite = $user->buyerFavorites()
                ->where('product_id', $product->id)
                ->exists();
            $favoriteCount = $user->buyerFavorites()->count();
            $favoriteIds = $user->buyerFavorites()->pluck('product_id')->toArray();

            $inCompare = $user->buyerCompares()
                ->where('product_id', $product->id)
                ->exists();
            $compareIds = $user->buyerCompares()->pluck('product_id')->toArray();
        } else {
            // Check guest cart
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
            
            foreach ($guestCart as $item) {
                if (isset($item['product_id']) && $item['product_id'] == $product->id) {
                    $inCart = true;
                    $cartQuantity = $item['quantity'] ?? 1;
                    break;
                }
            }
        }

        // Variations by attributes
        $attributeOptions = [];

        if ($product->type === 'variable' && $product->variations->isNotEmpty()) {
            $allAttributes = [];

            foreach ($product->variations as $variation) {
                if ($variation->attributes) {
                    foreach ($variation->attributes as $attrName => $attrValue) {
                        $allAttributes[$attrName][] = $attrValue;
                    }
                }
            }

            foreach ($allAttributes as $attrName => $values) {
                $allAttributes[$attrName] = array_unique($values);
            }

            foreach ($product->attributes as $attr) {
                $attributeOptions[$attr->name] = [
                    'name' => $attr->name,
                    'type' => $attr->type,
                    'options' => $attr->options ?? [],
                    'available_values' => $allAttributes[$attr->name] ?? [],
                ];
            }

            if (empty($attributeOptions)) {
                foreach ($allAttributes as $attrName => $values) {
                    $attributeOptions[$attrName] = [
                        'name' => $attrName,
                        'type' => 'select',
                        'options' => [],
                        'available_values' => $values,
                    ];
                }
            }
        }

        // Track product view (async, non-blocking)
        if (auth()->check()) {
            try {
                $buyer = auth()->user();
                $today = now()->startOfDay();
                
                // Check if already viewed today, if not create new, if yes update timestamp
                $history = \App\Models\Buyer\BuyerProductHistory::where('buyer_id', $buyer->id)
                    ->where('product_id', $product->id)
                    ->where('viewed_at', '>=', $today)
                    ->first();
                
                if ($history) {
                    $history->update(['viewed_at' => now()]);
                } else {
                    \App\Models\Buyer\BuyerProductHistory::create([
                        'buyer_id' => $buyer->id,
                        'product_id' => $product->id,
                        'viewed_at' => now(),
                    ]);
                }
            } catch (\Exception $e) {
                // Silently fail - don't break the page if tracking fails
            }
        }

        // Prepare flash sale data (using same pattern as BuyerCartController)
        $flashSaleData = null;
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

        return Inertia::render('public/product/Show', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'short_description' => $product->short_description,
                'price' => $product->price,
                'sale_price' => $product->sale_price,
                'stock_quantity' => $product->stock_quantity,
                'sku' => $product->sku,
                'images' => $product->images ?? [],
                'type' => $product->type,
                'is_virtual' => $product->type === 'virtual',
                'is_digital' => $product->is_digital ?? false,
                'is_sponsored' => $product->relationLoaded('activeSponsored') && $product->activeSponsored !== null,
                'allow_reviews' => $product->allow_reviews ?? true,
                'flash_sale' => $flashSaleData,
                'variations' => $product->variations->map(function ($variation) {
                    return [
                        'id' => $variation->id,
                        'attributes' => $variation->attributes ?? [],
                        'price' => $variation->price,
                        'sale_price' => $variation->sale_price,
                        'stock_quantity' => $variation->stock_quantity,
                        'sku' => $variation->sku,
                        'image' => $variation->image,
                        'status' => $variation->status,
                    ];
                }),
                'attributes' => $attributeOptions,
                'vendor' => $product->vendor ? [
                    'id' => $product->vendor->id ?? null,
                    'store_name' => $product->vendor->store_name ?? 'N/A',
                    'store_slug' => $product->vendor->store_slug ?? null,
                    'user' => [
                        'id' => $product->vendor->user->id ?? null,
                        'name' => $product->vendor->user->name ?? 'N/A',
                    ],
                ] : null,
                'categories' => $product->categories->map(function ($cat) {
                    return [
                        'id' => $cat->category_id,
                        'name' => $cat->category->name ?? 'N/A',
                    ];
                }),
                'tags' => $product->tags,
            ],
            'relatedProducts' => $relatedProducts,
            'reviews' => [
                'data' => collect($reviews->items())->map(function ($review) {
                    $buyer = $review->relationLoaded('buyer') ? $review->buyer : null;
                    return [
                        'id' => $review->id ?? null,
                        'rating' => (int) ($review->rating ?? 5),
                        'title' => $review->title ?? null,
                        'comment' => $review->comment ?? null,
                        'is_approved' => (bool) ($review->is_approved ?? false),
                        'is_verified_purchase' => (bool) ($review->is_verified_purchase ?? false),
                        'created_at' => $review->created_at ? $review->created_at->toISOString() : now()->toISOString(),
                        'images' => is_array($review->images ?? null) ? $review->images : [],
                        'buyer' => $buyer ? [
                            'id' => $buyer->id ?? null,
                            'name' => $buyer->name ?? 'Anonymous',
                        ] : ['id' => null, 'name' => 'Anonymous'],
                    ];
                }),
                'links' => $reviews->linkCollection()->toArray(),
                'meta' => [
                    'current_page' => $reviews->currentPage(),
                    'last_page' => $reviews->lastPage(),
                    'per_page' => $reviews->perPage(),
                    'total' => $reviews->total(),
                ],
            ],
            'averageRating' => round($averageRating, 1),
            'totalReviews' => $totalReviews,
            'ratingDistribution' => $ratingDistribution,
            'vendorAverageRating' => round($vendorAverageRating, 1),
            'vendorTotalRatings' => $vendorTotalRatings,
            'inCart' => $inCart,
            'cartQuantity' => $cartQuantity,
            'isFavorite' => $isFavorite,
            'inCompare' => $inCompare,
            'cartCount' => $cartCount,
            'favoriteCount' => $favoriteCount,
            'favoriteIds' => $favoriteIds,
            'compareIds' => $compareIds,
        ]);
    }
}
