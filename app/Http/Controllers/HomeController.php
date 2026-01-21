<?php

namespace App\Http\Controllers;

use App\Models\VendorProduct;
use App\Models\FlashSale;
use App\Models\FlashSaleProduct;
use App\Models\HomepageBanner;
use App\Models\BannerSlot;
use App\Models\VendorBanner;
use App\Models\ProductCategory;
use App\Models\VendorJob;
use App\Models\Logistics\LogisticsUser;
use App\Models\Buyer\BuyerCart;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        // Base query for approved and active products
        // Only show products that are approved by admin and have active/published status
        $baseQuery = VendorProduct::where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->whereHas('vendor'); // Ensure vendor exists

        // Get featured products (approved and active only)
        $featuredProducts = (clone $baseQuery)
            ->where('featured', true)
            ->with(['vendor', 'categories.category', 'variations' => function ($query) {
                $query->where('status', 'active');
            }])
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(function ($product) {
                $priceData = $this->getProductPriceData($product);
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'type' => $product->type,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'price_display' => $priceData['display'],
                    'price_min' => $priceData['min'],
                    'price_max' => $priceData['max'],
                    'images' => $product->images ?? [],
                    'vendor' => [
                        'id' => $product->vendor->id ?? null,
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                    'stock_quantity' => $product->stock_quantity,
                    'is_top_product' => $product->is_top_product ?? false,
                    'is_virtual' => $product->type === 'virtual',
                ];
            });

        // Get top products (approved and active only)
        $topProducts = (clone $baseQuery)
            ->where('is_top_product', true)
            ->with(['vendor', 'categories.category', 'variations' => function ($query) {
                $query->where('status', 'active');
            }])
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(function ($product) {
                $priceData = $this->getProductPriceData($product);
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'type' => $product->type,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'price_display' => $priceData['display'],
                    'price_min' => $priceData['min'],
                    'price_max' => $priceData['max'],
                    'images' => $product->images ?? [],
                    'vendor' => [
                        'id' => $product->vendor->id ?? null,
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                    'stock_quantity' => $product->stock_quantity,
                    'featured' => $product->featured ?? false,
                    'is_virtual' => $product->type === 'virtual',
                ];
            });

        // Get latest products (most recent approved and active products)
        $latestProducts = (clone $baseQuery)
            ->with(['vendor', 'categories.category', 'variations' => function ($query) {
                $query->where('status', 'active');
            }])
            ->orderBy('created_at', 'desc')
            ->limit(24)
            ->get()
            ->map(function ($product) {
                $priceData = $this->getProductPriceData($product);
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'type' => $product->type,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'price_display' => $priceData['display'],
                    'price_min' => $priceData['min'],
                    'price_max' => $priceData['max'],
                    'images' => $product->images ?? [],
                    'vendor' => [
                        'id' => $product->vendor->id ?? null,
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                    'stock_quantity' => $product->stock_quantity,
                    'is_virtual' => $product->type === 'virtual',
                    'created_at' => $product->created_at,
                ];
            });
        
        // Get categories with subcategories (parent categories only for sidebar)
        $categories = ProductCategory::where('is_active', true)
            ->whereNull('parent_id') // Only parent categories for sidebar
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
                    'description' => $category->description,
                    'image' => $category->image ? asset('storage/' . $category->image) : null,
                    'subcategories' => $category->children->map(function ($sub) {
                        return [
                            'id' => $sub->id,
                            'name' => $sub->name,
                            'slug' => $sub->slug,
                            'image' => $sub->image ? asset('storage/' . $sub->image) : null,
                        ];
                    }),
                ];
            });

        // Get active homepage banners
        $banners = HomepageBanner::where('is_active', true)
            ->orderBy('order')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($banner) {
                return [
                    'id' => $banner->id,
                    'title' => $banner->title,
                    'description' => $banner->description,
                    'image' => $banner->image ? asset('storage/' . $banner->image) : null,
                    'link' => $banner->link,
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
            // Get guest cart count from cookie
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
        }

        // Get approved and active jobs
        $jobs = VendorJob::where('status', 'open')
            ->where('approval_status', 'approved')
            ->where(function($q) {
                $q->where('is_paid', false)
                  ->orWhere(function($subQ) {
                      $subQ->where('is_paid', true)
                           ->where('payment_status', true);
                  });
            })
            ->with(['vendor.user'])
            ->withCount('applications')
            ->latest()
            ->limit(12)
            ->get()
            ->map(function ($job) {
                return [
                    'id' => $job->id,
                    'title' => $job->title,
                    'department' => $job->department,
                    'description' => $job->description,
                    'vendor' => [
                        'id' => $job->vendor->id ?? null,
                        'store_name' => $job->vendor->store_name ?? 'N/A',
                    ],
                    'applicants_count' => $job->applications_count ?? 0,
                    'created_at' => $job->created_at,
                ];
            });

        // Get the single flash sale instance
        $flashSale = FlashSale::getInstance();
        
        $flashSales = [];
        
        // Check if flash sale can be shown on frontend (status = active, has title, has approved products)
        if ($flashSale->canShowOnFrontend()) {
            // Get all approved flash sale products with their products (exclude expired)
            $flashSaleProducts = FlashSaleProduct::where('flash_sale_id', $flashSale->id)
                ->where('approval_status', 'approved')
                ->where('end_time', '>', now()) // Exclude expired flash sales
                ->whereHas('product', function($query) {
                    $query->where('approval_status', 'approved')
                          ->whereIn('status', ['active', 'published']);
                })
                ->whereRaw('quantity_sold < quantity_allocated')
                ->with(['product.vendor'])
                ->latest()
                ->get();
            
            // Format products
            $products = $flashSaleProducts->map(function ($flashSaleProduct) {
                $product = $flashSaleProduct->product;
                if (!$product) return null;
                
                // Format images
                $images = [];
                if ($product->images && is_array($product->images)) {
                    $images = array_map(function ($image) {
                        if (is_string($image)) {
                            return str_starts_with($image, 'http') || str_starts_with($image, '/') 
                                ? $image 
                                : '/storage/' . $image;
                        }
                        if (is_array($image) && isset($image['url'])) {
                            $url = $image['url'];
                            return str_starts_with($url, 'http') || str_starts_with($url, '/') 
                                ? $url 
                                : '/storage/' . $url;
                        }
                        return $image;
                    }, $product->images);
                }
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'type' => $product->type,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'flash_sale_price' => $flashSaleProduct->flash_sale_price,
                    'original_price' => $flashSaleProduct->original_price,
                    'discount_percentage' => $flashSaleProduct->discount_percentage,
                    'price_display' => 'single',
                    'price_min' => $flashSaleProduct->flash_sale_price,
                    'price_max' => $flashSaleProduct->flash_sale_price,
                    'images' => $images,
                    'vendor' => [
                        'id' => $product->vendor->id ?? null,
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                    'stock_quantity' => $product->stock_quantity,
                    'quantity_remaining' => $flashSaleProduct->getRemainingQuantity(),
                    'is_virtual' => $product->type === 'virtual',
                ];
            })->filter()->values();
            
            if ($products->count() > 0) {
                $flashSales = [[
                    'id' => $flashSale->id,
                    'title' => $flashSale->title,
                    'products' => $products->toArray(),
                ]];
            }
        }

        return Inertia::render('home/index', [
            'featuredProducts' => $featuredProducts,
            'topProducts' => $topProducts,
            'latestProducts' => $latestProducts,
            'categories' => $categories,
            'banners' => $banners,
            'jobs' => $jobs,
            'flashSales' => $flashSales,
            'cartCount' => $cartCount,
            'favoriteCount' => $favoriteCount,
            'favoriteIds' => $favoriteIds,
            'compareIds' => $compareIds,
        ]);
    }

    /**
     * Get product price data based on product type
     */
    private function getProductPriceData($product)
    {
        // For variable products, calculate price range from variations
        if ($product->type === 'variable' && $product->variations && $product->variations->count() > 0) {
            $prices = $product->variations->map(function ($variation) {
                return $variation->sale_price ?? $variation->price;
            })->filter()->sort()->values();
            
            if ($prices->count() > 0) {
                $minPrice = $prices->first();
                $maxPrice = $prices->last();
                
                if ($minPrice == $maxPrice) {
                    return [
                        'display' => 'single',
                        'min' => $minPrice,
                        'max' => $maxPrice,
                    ];
                }
                
                return [
                    'display' => 'range',
                    'min' => $minPrice,
                    'max' => $maxPrice,
                ];
            }
        }
        
        // For simple and virtual products, use product price
        return [
            'display' => 'single',
            'min' => $product->sale_price ?? $product->price,
            'max' => $product->sale_price ?? $product->price,
        ];
    }

    /**
     * Homepage 2 - New fancy design
     */
    public function homepage2(Request $request): Response
    {
        // Get cart count if user is authenticated
        $cartCount = 0;
        $favoriteCount = 0;
        $compareCount = 0;
        if (auth()->check()) {
            $cartCount = auth()->user()->buyerCart()->count();
            $favoriteCount = auth()->user()->buyerFavorites()->count();
            $compareCount = auth()->user()->buyerCompares()->count();
        } else {
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
        }

        // Get categories with subcategories (parent categories only for sidebar)
        $categories = ProductCategory::where('is_active', true)
            ->whereNull('parent_id') // Only parent categories for sidebar
            ->with(['children' => function ($query) {
                $query->where('is_active', true)->orderBy('name');
            }])
            ->withCount('products')
            ->orderBy('name')
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'icon' => $category->icon,
                    'image' => $category->image ? asset('storage/' . $category->image) : null,
                    'subcategories' => $category->children->map(function ($sub) {
                        return [
                            'id' => $sub->id,
                            'name' => $sub->name,
                            'slug' => $sub->slug,
                            'icon' => $sub->icon,
                        ];
                    }),
                ];
            });

        // Get department categories for Shop by Department section
        $departmentCategories = collect([]);
        try {
            if (Schema::hasTable('department_categories')) {
                $departmentCategories = \App\Models\DepartmentCategory::where('is_enabled', true)
                    ->with(['subcategories' => function ($query) {
                        $query->where('is_enabled', true);
                    }])
                    ->orderBy('sort_order')
                    ->get()
                    ->map(function ($category) {
                        return [
                            'id' => $category->id,
                            'name' => $category->name,
                            'slug' => $category->slug,
                            'icon' => $category->icon,
                            'subcategories' => $category->subcategories->map(function ($sub) {
                                return [
                                    'id' => $sub->id,
                                    'name' => $sub->name,
                                    'slug' => $sub->slug,
                                ];
                            }),
                        ];
                    });
            }
        } catch (\Exception $e) {
            // Table doesn't exist yet, return empty collection
            $departmentCategories = collect([]);
        }

        // Get products for selected category (if category slug is provided)
        $categoryProducts = collect([]);
        if ($request->has('category') && $request->category) {
            $categorySlug = $request->category;
            $category = ProductCategory::where('slug', $categorySlug)
                ->where('is_active', true)
                ->first();
            
            if ($category) {
                // Get all category IDs (parent + children)
                $categoryIds = [$category->id];
                if ($category->children) {
                    $categoryIds = array_merge($categoryIds, $category->children->pluck('id')->toArray());
                }
                
                // Fetch products in this category
                $categoryProducts = VendorProduct::where('approval_status', 'approved')
                    ->whereIn('status', ['active', 'published'])
                    ->whereHas('categories', function ($q) use ($categoryIds) {
                        $q->whereIn('category_id', $categoryIds);
                    })
                    ->with(['vendor', 'categories.category', 'variations' => function ($query) {
                        $query->where('status', 'active');
                    }])
                    ->orderBy('created_at', 'desc')
                    ->limit(24)
                    ->get()
                    ->map(function ($product) {
                        $priceData = $this->getProductPriceData($product);
                        
                        // Get first image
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
                        
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'slug' => $product->slug,
                            'type' => $product->type,
                            'price' => $priceData['min'] ?? $product->price,
                            'oldPrice' => $product->price,
                            'price_display' => $priceData['display'],
                            'price_min' => $priceData['min'],
                            'price_max' => $priceData['max'],
                            'image' => $firstImage ?: '/placeholder-product.jpg',
                            'images' => $product->images ?? [],
                            'vendor' => [
                                'id' => $product->vendor->id ?? null,
                                'store_name' => $product->vendor->store_name ?? 'N/A',
                            ],
                            'stock_quantity' => $product->stock_quantity,
                            'rating' => 4.0, // Default rating, can be calculated from reviews
                            'reviews' => 0, // Can be calculated from reviews
                        ];
                    });
            }
        }

        $heroSlides = collect();
        $heroSideBanners = collect();
        try {
            if (Schema::hasTable('vendor_banners') && Schema::hasTable('banner_slots')) {
                // Get active banner slots only
                $slotCodes = BannerSlot::where('is_active', true)->pluck('id', 'code');
                $mainSlotId = $slotCodes['HERO_MAIN_SLIDER'] ?? null;
                $sideTopSlotId = $slotCodes['HERO_SIDE_TOP'] ?? null;
                $sideBottomSlotId = $slotCodes['HERO_SIDE_BOTTOM'] ?? null;

                if ($mainSlotId) {
                    // Fetch approved and paid vendor banners for the main hero slider
                    // Order by starts_at (if set) or created_at, so banners that just started appear first
                    $heroSlides = VendorBanner::with('bannerSlot')
                        ->active() // This scope checks: status='approved', payment_status='paid', and valid date ranges
                        ->where('banner_slot_id', $mainSlotId)
                        ->orderByRaw('CASE WHEN starts_at IS NOT NULL THEN starts_at ELSE created_at END DESC')
                        ->orderBy('created_at', 'desc') // Secondary sort by creation date
                        ->get()
                        ->map(function ($banner, $index) {
                            // Alternate text positions: left, right, center
                            $positions = ['left', 'right', 'center'];
                            $textPosition = $positions[$index % count($positions)];
                            
                            // Define animation patterns for each slide
                            $animationPatterns = [
                                [
                                    'title' => 'slide-left',
                                    'discount' => 'slide-right',
                                    'subtitle' => 'slide-bottom',
                                    'button' => 'slide-bottom',
                                ],
                                [
                                    'title' => 'slide-right',
                                    'discount' => 'slide-left',
                                    'subtitle' => 'slide-top',
                                    'button' => 'slide-top',
                                ],
                                [
                                    'title' => 'slide-top',
                                    'discount' => 'slide-bottom',
                                    'subtitle' => 'fade-in',
                                    'button' => 'slide-left',
                                ],
                            ];
                            $animations = $animationPatterns[$index % count($animationPatterns)];
                            
                            return [
                                'image' => $banner->desktop_image ? asset('storage/' . $banner->desktop_image) : null,
                                'image_mobile' => $banner->mobile_image ? asset('storage/' . $banner->mobile_image) : null,
                                'title' => $banner->title,
                                'subtitle' => $banner->subtitle,
                                'discount' => $banner->discount,
                                'brand' => $banner->brand,
                                'buttonText' => $banner->button_text,
                                'buttonLink' => $banner->button_link,
                                'buttonBg' => '#F97316',
                                'buttonTextColor' => '#FFFFFF',
                                'textPosition' => $textPosition,
                                'textAlign' => $textPosition,
                                'animations' => $animations,
                            ];
                        })
                        ->values();
                }

                // Get side banners (only one active banner per slot)
                $sideTopBanner = $sideTopSlotId
                    ? VendorBanner::active()
                        ->where('banner_slot_id', $sideTopSlotId)
                        ->orderByRaw('CASE WHEN starts_at IS NOT NULL THEN starts_at ELSE created_at END DESC')
                        ->orderBy('created_at', 'desc')
                        ->first()
                    : null;
                $sideBottomBanner = $sideBottomSlotId
                    ? VendorBanner::active()
                        ->where('banner_slot_id', $sideBottomSlotId)
                        ->orderByRaw('CASE WHEN starts_at IS NOT NULL THEN starts_at ELSE created_at END DESC')
                        ->orderBy('created_at', 'desc')
                        ->first()
                    : null;

                $heroSideBanners = collect([$sideTopBanner, $sideBottomBanner])
                    ->filter()
                    ->map(function ($banner) {
                        return [
                            'image' => $banner->desktop_image ? asset('storage/' . $banner->desktop_image) : null,
                            'title' => $banner->title,
                            'description' => $banner->subtitle,
                            'buttonText' => $banner->button_text,
                            'buttonLink' => $banner->button_link,
                        ];
                    })
                    ->values();
            }
        } catch (\Exception $e) {
            // Skip banner loading if tables are missing
        }

        // Cart items for cart drawer (buyer or guest)
        $cartItems = collect([]);
        $cartSubtotal = 0;
        try {
            if (auth()->check()) {
                $buyer = auth()->user();
                $cartItems = $buyer->buyerCart()
                    ->with(['product.vendor', 'variation'])
                    ->get()
                    ->map(function ($item) {
                        $price = $item->variation ? $item->variation->price : ($item->product->sale_price ?: $item->product->price);
                        return [
                            'id' => $item->id,
                            'quantity' => (int) $item->quantity,
                            'unit_price' => (float) $price,
                            'total_price' => (float) ($price * $item->quantity),
                            'product' => [
                                'id' => $item->product->id ?? null,
                                'name' => $item->product->name ?? 'N/A',
                                'images' => $item->product->images ?? [],
                                'vendor' => [
                                    'store_name' => $item->product->vendor->store_name ?? 'N/A',
                                ],
                            ],
                            'variation' => $item->variation ? [
                                'id' => $item->variation->id,
                                'price' => (float) $item->variation->price,
                                'sale_price' => (float) ($item->variation->sale_price ?? 0),
                                'sku' => $item->variation->sku,
                                'image' => $item->variation->image,
                            ] : null,
                        ];
                    });
                $cartSubtotal = (float) $cartItems->sum('total_price');
            } else {
                $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
                if (is_array($guestCart)) {
                    foreach ($guestCart as $item) {
                        if (!isset($item['product_id'])) continue;
                        $product = VendorProduct::with(['vendor.user', 'variations' => function ($query) {
                            $query->where('status', 'active');
                        }])->find($item['product_id']);
                        if (!$product) continue;
                        $variation = null;
                        if (isset($item['variation_id'])) {
                            $variation = $product->variations->firstWhere('id', $item['variation_id']);
                        }
                        $price = $variation ? $variation->price : ($product->sale_price ?: $product->price);
                        $qty = $item['quantity'] ?? 1;
                        $cartItems[] = [
                            'id' => uniqid('guest_'),
                            'quantity' => (int) $qty,
                            'unit_price' => (float) $price,
                            'total_price' => (float) ($price * $qty),
                            'product' => [
                                'id' => $product->id,
                                'name' => $product->name,
                                'images' => $product->images ?? [],
                                'vendor' => [
                                    'store_name' => $product->vendor->store_name ?? 'N/A',
                                ],
                            ],
                            'variation' => $variation ? [
                                'id' => $variation->id,
                                'price' => (float) $variation->price,
                                'sale_price' => (float) ($variation->sale_price ?? 0),
                                'sku' => $variation->sku,
                                'image' => $variation->image,
                            ] : null,
                        ];
                        $cartSubtotal += (float) ($price * $qty);
                    }
                    $cartItems = collect($cartItems);
                }
            }
        } catch (\Exception $e) {
            $cartItems = collect([]);
            $cartSubtotal = 0;
        }

        // Jobs preview for header dropdown
        $jobsPreview = collect([]);
        try {
            if (Schema::hasTable('vendor_jobs')) {
                $jobsPreview = VendorJob::where('status', 'open')
                    ->where('approval_status', 'approved')
                    ->where(function($q) {
                        $q->where('is_paid', false)
                          ->orWhere(function($subQ) {
                              $subQ->where('is_paid', true)
                                   ->where('payment_status', true);
                          });
                    })
                    ->with(['vendor.user'])
                    ->latest()
                    ->limit(6)
                    ->get()
                    ->map(function ($job) {
                        $vendor = $job->vendor;
                        $storeLogo = null;
                        
                        // Format vendor logo URL
                        if ($vendor && $vendor->store_logo) {
                            $logo = $vendor->store_logo;
                            if (str_starts_with($logo, 'http') || str_starts_with($logo, '/')) {
                                $storeLogo = $logo;
                            } else {
                                $storeLogo = '/storage/' . $logo;
                            }
                        }
                        
                        // Format salary based on salary_type
                        $salaryDisplay = 'Negotiable';
                        $salaryType = $job->salary_type ?? 'negotiable';
                        $currency = $job->salary_currency ?? 'NGN';
                        $currencySymbol = $currency === 'NGN' ? '₦' : ($currency === 'USD' ? '$' : ($currency === 'GBP' ? '£' : ($currency === 'EUR' ? '€' : $currency)));
                        
                        if ($salaryType === 'fixed' && $job->salary_amount) {
                            $salaryDisplay = $currencySymbol . number_format($job->salary_amount, 0);
                        } elseif ($salaryType === 'range') {
                            if ($job->salary_min && $job->salary_max) {
                                if ($job->salary_min == $job->salary_max) {
                                    $salaryDisplay = $currencySymbol . number_format($job->salary_min, 0);
                                } else {
                                    $salaryDisplay = $currencySymbol . number_format($job->salary_min, 0) . ' - ' . $currencySymbol . number_format($job->salary_max, 0);
                                }
                            } elseif ($job->salary_min) {
                                $salaryDisplay = $currencySymbol . number_format($job->salary_min, 0) . '+';
                            } elseif ($job->salary_max) {
                                $salaryDisplay = 'Up to ' . $currencySymbol . number_format($job->salary_max, 0);
                            }
                        }
                        
                        return [
                            'id' => $job->id,
                            'title' => $job->title,
                            'department' => $job->department,
                            'location' => $job->location,
                            'posting_price' => (float) ($job->posting_price ?? 0),
                            'salary_type' => $salaryType,
                            'salary_amount' => $job->salary_amount ? (float) $job->salary_amount : null,
                            'salary_min' => $job->salary_min ? (float) $job->salary_min : null,
                            'salary_max' => $job->salary_max ? (float) $job->salary_max : null,
                            'salary_currency' => $currency,
                            'salary_display' => $salaryDisplay,
                            'vendor' => [
                                'store_name' => $vendor->store_name ?? ($vendor->user->name ?? 'N/A'),
                                'store_logo' => $storeLogo,
                            ],
                        ];
                    });
            }
        } catch (\Exception $e) {
            $jobsPreview = collect([]);
        }

        // Logistics agents preview for header dropdown
        $logisticsAgentsPreview = collect([]);
        try {
            if (Schema::hasTable('logistics_users')) {
                $logisticsAgentsPreview = LogisticsUser::where('status', 'approved')
                    ->with('user')
                    ->orderByDesc('average_rating')
                    ->orderByDesc('success_rate')
                    ->limit(6)
                    ->get()
                    ->map(function ($agent) {
                        return [
                            'id' => $agent->id,
                            'name' => $agent->user->name ?? 'N/A',
                            'delivery_coverage' => $agent->delivery_coverage ?? 'lagos_only',
                            'average_rating' => (float) ($agent->average_rating ?? 0),
                            'success_rate' => (float) ($agent->success_rate ?? 0),
                            'is_online' => (bool) ($agent->is_online ?? false),
                            'accepting_orders' => (bool) ($agent->accepting_orders ?? false),
                        ];
                    });
            }
        } catch (\Exception $e) {
            $logisticsAgentsPreview = collect([]);
        }

        // Get flash sales data - show ALL approved flash sale products
        $flashSale = FlashSale::getInstance();
        $flashSales = [];
        
        if ($flashSale->canShowOnFrontend()) {
            // Get ALL approved flash sale products (no limit) - exclude expired
            $flashSaleProducts = FlashSaleProduct::where('flash_sale_id', $flashSale->id)
                ->where('approval_status', 'approved')
                ->where('end_time', '>', now()) // Exclude expired flash sales
                ->whereHas('product', function($query) {
                    $query->where('approval_status', 'approved')
                          ->whereIn('status', ['active', 'published']);
                })
                ->whereRaw('quantity_sold < quantity_allocated')
                ->with(['product.vendor', 'product.variations' => function($query) {
                    $query->where('status', 'active');
                }])
                ->latest()
                ->get();
            
            $products = $flashSaleProducts->map(function ($flashSaleProduct) {
                $product = $flashSaleProduct->product;
                if (!$product) return null;
                
                $images = [];
                if ($product->images && is_array($product->images)) {
                    $images = array_map(function ($image) {
                        if (is_string($image)) {
                            return str_starts_with($image, 'http') || str_starts_with($image, '/') 
                                ? $image 
                                : '/storage/' . $image;
                        }
                        if (is_array($image) && isset($image['url'])) {
                            $url = $image['url'];
                            return str_starts_with($url, 'http') || str_starts_with($url, '/') 
                                ? $url 
                                : '/storage/' . $url;
                        }
                        return $image;
                    }, $product->images);
                }
                
                // Get product type
                $productType = $product->type ?? 'simple';
                
                // For variable products, get price range info
                $priceMin = $flashSaleProduct->flash_sale_price;
                $priceMax = $flashSaleProduct->flash_sale_price;
                $priceDisplay = 'single';
                
                if ($productType === 'variable' && $product->variations && $product->variations->count() > 0) {
                    $activeVariations = $product->variations->where('status', 'active');
                    if ($activeVariations->count() > 0) {
                        $variationPrices = $activeVariations->map(function ($variation) {
                            return $variation->sale_price ?? $variation->price;
                        })->filter()->sort()->values();
                        
                        if ($variationPrices->count() > 0) {
                            $priceMin = $variationPrices->first();
                            $priceMax = $variationPrices->last();
                            if ($priceMin != $priceMax) {
                                $priceDisplay = 'range';
                            }
                        }
                    }
                }
                
                // Get end time timestamp for countdown - MUST be unique per product
                $endTimeTimestamp = null;
                if ($flashSaleProduct->end_time) {
                    try {
                        $endTime = \Carbon\Carbon::parse($flashSaleProduct->end_time);
                        $endTimeTimestamp = $endTime->timestamp * 1000; // Convert to milliseconds for JavaScript
                    } catch (\Exception $e) {
                        \Log::warning("Invalid end_time for flash sale product {$flashSaleProduct->id}: " . $e->getMessage());
                        $endTimeTimestamp = null;
                    }
                }
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'type' => $productType,
                    'flash_sale_price' => $flashSaleProduct->flash_sale_price,
                    'original_price' => $flashSaleProduct->original_price,
                    'discount_percentage' => $flashSaleProduct->discount_percentage,
                    'price_min' => $priceMin,
                    'price_max' => $priceMax,
                    'price_display' => $priceDisplay,
                    'images' => $images,
                    'quantity_remaining' => $flashSaleProduct->getRemainingQuantity(),
                    'quantity_allocated' => $flashSaleProduct->quantity_allocated,
                    'quantity_sold' => $flashSaleProduct->quantity_sold,
                    'end_time_timestamp' => $endTimeTimestamp,
                    'start_time' => $flashSaleProduct->start_time ? \Carbon\Carbon::parse($flashSaleProduct->start_time)->toIso8601String() : null,
                    'end_time' => $flashSaleProduct->end_time ? \Carbon\Carbon::parse($flashSaleProduct->end_time)->toIso8601String() : null,
                ];
            })->filter()->values();
            
            if ($products->count() > 0) {
                // Set end time to 24 hours from now (or use flash sale end_time if available)
                $endTime = now()->addHours(24);
                
                $flashSales = [[
                    'id' => $flashSale->id,
                    'title' => $flashSale->title,
                    'products' => $products->toArray(),
                    'end_time' => $endTime->toIso8601String(),
                    'end_time_timestamp' => $endTime->timestamp * 1000, // Milliseconds for JS
                ]];
            }
        }

        return Inertia::render('home/HomePage2', [
            'categoryProducts' => $categoryProducts,
            'selectedCategorySlug' => $request->category ?? null,
            'cartCount' => $cartCount,
            'favoriteCount' => $favoriteCount,
            'compareCount' => $compareCount,
            'categories' => $categories,
            'departmentCategories' => $departmentCategories,
            'heroSlides' => $heroSlides,
            'heroSideBanners' => $heroSideBanners,
            'jobsPreview' => $jobsPreview,
            'logisticsAgentsPreview' => $logisticsAgentsPreview,
            'cartItems' => $cartItems,
            'cartSubtotal' => $cartSubtotal,
            'flashSales' => $flashSales,
        ]);
    }
}
