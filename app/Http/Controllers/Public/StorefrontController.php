<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Models\Vendor;
use App\Models\VendorBanner;
use App\Models\VendorProduct;
use App\Services\ProductRecommendationService;
use App\Services\Storefront\DummyProductService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    protected DummyProductService $dummyProductService;

    public function __construct(DummyProductService $dummyProductService)
    {
        $this->dummyProductService = $dummyProductService;
    }

    public function show(string $slug, Request $request): Response
    {
        $vendor = Vendor::where('store_slug', $slug)
            ->orWhere('id', $slug)
            ->with('user')
            ->firstOrFail();

        // Get vendor products
        $realProducts = VendorProduct::where('vendor_id', $vendor->id)
            ->where('status', 'active')
            ->where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->with(['categories.category', 'variations'])
            ->latest()
            ->get();

        // Use only real products from database (no dummy products)
        $allProducts = $realProducts->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'short_description' => $product->short_description,
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'sku' => $product->sku,
                'images' => $this->formatImages($product->images),
                'category' => $product->categories->first()?->category?->name ?? 'general',
                'average_rating' => (float) ($product->reviews()->where('is_approved', true)->avg('rating') ?? 4.5),
                'total_reviews' => $product->reviews()->where('is_approved', true)->count(),
                'stock_quantity' => $product->stock_quantity ?? 0,
                'featured' => $product->featured ?? false,
                'is_promoted' => $product->isPromoted(),
                'created_at' => $product->created_at->toISOString(),
            ];
        })->values()->toArray();

        // Handle vendor-specific search
        $searchQuery = $request->get('search', '');
        if (!empty($searchQuery)) {
            $allProducts = array_filter($allProducts, function ($product) use ($searchQuery) {
                $query = strtolower($searchQuery);
                $name = strtolower($product['name'] ?? '');
                $description = strtolower($product['description'] ?? '');
                return str_contains($name, $query) || str_contains($description, $query);
            });
        }

        // Resolve theme_settings for custom_sections
        $themeSettingsRaw = $vendor->theme_settings;
        if ($themeSettingsRaw && is_string($themeSettingsRaw)) {
            $themeSettingsRaw = json_decode($themeSettingsRaw, true);
        }
        $customSectionsConfig = isset($themeSettingsRaw['custom_sections']) && is_array($themeSettingsRaw['custom_sections'])
            ? $themeSettingsRaw['custom_sections'] : [];
        $sectionTitles = isset($themeSettingsRaw['sections']) && is_array($themeSettingsRaw['sections'])
            ? $themeSettingsRaw['sections'] : [];
        $allProductsTitle = $sectionTitles['all_products_title'] ?? 'All Products';
        $productsPerPage = (int) ($sectionTitles['products_per_page'] ?? 12);
        $productsPerPage = $productsPerPage >= 4 && $productsPerPage <= 48 ? $productsPerPage : 12;

        $productsById = $this->indexProductsById($allProducts);

        // Organize products into sections
        $latestProducts = $this->dummyProductService->getNewArrivals($allProducts);
        $featuredProducts = $this->dummyProductService->getFeaturedProducts($allProducts);
        $bestsellers = $this->dummyProductService->getBestsellers($allProducts);
        $newArrivals = $this->dummyProductService->getNewArrivals($allProducts);
        $productsByCategory = $this->dummyProductService->getProductsByCategory($allProducts);

        // Build custom sections: { title, subtitle, products } for each vendor-defined section
        $customSections = $this->buildCustomSections($customSectionsConfig, $productsById);

        // All Products section: always present, contains all vendor products
        $allProductsSection = [
            'title' => $allProductsTitle,
            'products' => array_values($allProducts),
        ];

        // Build storefront categories from admin-created ProductCategories (vendor-scoped)
        $storefrontCategories = $this->buildStorefrontCategories($vendor);

        // Paginate all products (use vendor-configured products_per_page)
        $perPage = $productsPerPage;
        $currentPage = max(1, (int) $request->get('page', 1));
        $total = count($allProducts);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min($currentPage, $lastPage);
        $offset = ($currentPage - 1) * $perPage;
        $paginatedProducts = array_slice($allProducts, $offset, $perPage);

        $products = [
            'data' => $paginatedProducts,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'per_page' => $perPage,
            'total' => $total,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $perPage, $total),
        ];

        // Get approved product reviews for testimonials
        $reviews = \App\Models\VendorProductReview::whereHas('product', function ($query) use ($vendor) {
                $query->where('vendor_id', $vendor->id);
            })
            ->where('is_approved', true)
            ->with(['buyer', 'product'])
            ->latest()
            ->limit(10)
                ->get();
        
        // Calculate average rating
        $averageRating = \App\Models\VendorProductReview::whereHas('product', function ($query) use ($vendor) {
                $query->where('vendor_id', $vendor->id);
            })
            ->where('is_approved', true)
            ->avg('rating') ?? 0;
        
        $totalReviews = \App\Models\VendorProductReview::whereHas('product', function ($query) use ($vendor) {
            $query->where('vendor_id', $vendor->id);
        })
            ->where('is_approved', true)
            ->count();

        // Get vendor stats
        $totalProducts = count($allProducts);
        $totalOrders = $vendor->buyerOrders()->where('status', '!=', 'cancelled')->count();
        
        // Get location for SEO
        $location = $vendor->kyc_business_address ?? 'Nigeria';
        
        // Generate banner slider images (online images)
        $bannerSlides = $this->generateBannerSlides($vendor);
        
        // Generate SEO metadata
        $seoData = $this->generateSeoData($vendor, $location, $totalProducts);
        
        // Generate structured data
        $structuredData = $this->generateStructuredData($vendor, $allProducts, $location, $averageRating, $totalReviews);

        // Process theme settings to include image URLs
        $themeSettings = $vendor->theme_settings;
        if ($themeSettings && is_string($themeSettings)) {
            $themeSettings = json_decode($themeSettings, true);
        }

        // Motif storefront: ensure hot_deals has defaults (first 3 products) when empty, so cards show
        $storeDesignForTheme = in_array($vendor->store_design ?? '', ['eco_fresh', 'featured_hero', 'motif'], true) ? $vendor->store_design : 'eco_fresh';
        if ($storeDesignForTheme === 'motif') {
            $themeSettings = is_array($themeSettings ?? null) ? $themeSettings : [];
            $hotDeals = $themeSettings['hot_deals'] ?? null;
            if (empty($hotDeals) || !is_array($hotDeals)) {
                $firstThree = $vendor->products()->orderBy('name')->take(3)->get();
                $themeSettings['hot_deals'] = $firstThree->map(function ($p) {
                    return [
                        'product_id' => $p->id,
                        'title' => '',
                        'button_text' => 'Shop Now',
                        'bg_color' => '#EF4444',
                    ];
                })->values()->toArray();
            }
        }

        if ($themeSettings && is_array($themeSettings)) {
            // Process Featured Hero theme images
            if (isset($themeSettings['hero']['image']) && is_string($themeSettings['hero']['image']) && !str_starts_with($themeSettings['hero']['image'], '/storage/') && !str_starts_with($themeSettings['hero']['image'], 'http')) {
                $themeSettings['hero']['image'] = '/storage/' . $themeSettings['hero']['image'];
            }
            
            if (isset($themeSettings['promotional_banners']) && is_array($themeSettings['promotional_banners'])) {
                foreach ($themeSettings['promotional_banners'] as &$banner) {
                    if (isset($banner['image']) && is_string($banner['image']) && !str_starts_with($banner['image'], '/storage/') && !str_starts_with($banner['image'], 'http')) {
                        $banner['image'] = '/storage/' . $banner['image'];
                    }
                }
            }

            // Process Eco Fresh theme images
            if (isset($themeSettings['hero']['image']) && is_string($themeSettings['hero']['image']) && !str_starts_with($themeSettings['hero']['image'], '/storage/') && !str_starts_with($themeSettings['hero']['image'], 'http')) {
                $themeSettings['hero']['image'] = '/storage/' . $themeSettings['hero']['image'];
            }
            
            if (isset($themeSettings['hero']['small_image']) && is_string($themeSettings['hero']['small_image']) && !str_starts_with($themeSettings['hero']['small_image'], '/storage/') && !str_starts_with($themeSettings['hero']['small_image'], 'http')) {
                $themeSettings['hero']['small_image'] = '/storage/' . $themeSettings['hero']['small_image'];
            }

            if (isset($themeSettings['featured_categories']['categories']) && is_array($themeSettings['featured_categories']['categories'])) {
                foreach ($themeSettings['featured_categories']['categories'] as &$category) {
                    if (isset($category['image']) && is_string($category['image']) && !str_starts_with($category['image'], '/storage/') && !str_starts_with($category['image'], 'http')) {
                        $category['image'] = '/storage/' . $category['image'];
                    }
                }
            }

            if (isset($themeSettings['promotional_banners']) && is_array($themeSettings['promotional_banners'])) {
                foreach ($themeSettings['promotional_banners'] as &$banner) {
                    if (isset($banner['image']) && is_string($banner['image']) && !str_starts_with($banner['image'], '/storage/') && !str_starts_with($banner['image'], 'http')) {
                        $banner['image'] = '/storage/' . $banner['image'];
                    }
                }
            }

            if (isset($themeSettings['promotional_banner_mid']['image']) && is_string($themeSettings['promotional_banner_mid']['image']) && !str_starts_with($themeSettings['promotional_banner_mid']['image'], '/storage/') && !str_starts_with($themeSettings['promotional_banner_mid']['image'], 'http')) {
                $themeSettings['promotional_banner_mid']['image'] = '/storage/' . $themeSettings['promotional_banner_mid']['image'];
            }

            if (isset($themeSettings['trending_section']['promotional_banner']['image']) && is_string($themeSettings['trending_section']['promotional_banner']['image']) && !str_starts_with($themeSettings['trending_section']['promotional_banner']['image'], '/storage/') && !str_starts_with($themeSettings['trending_section']['promotional_banner']['image'], 'http')) {
                $themeSettings['trending_section']['promotional_banner']['image'] = '/storage/' . $themeSettings['trending_section']['promotional_banner']['image'];
            }

            // Process Motif theme hero_slides and hot_deals images
            if (isset($themeSettings['hero_slides']) && is_array($themeSettings['hero_slides'])) {
                foreach ($themeSettings['hero_slides'] as &$slide) {
                    if (isset($slide['image']) && is_string($slide['image']) && !str_starts_with($slide['image'], '/storage/') && !str_starts_with($slide['image'], 'http')) {
                        $slide['image'] = '/storage/' . $slide['image'];
                    }
                    if (isset($slide['image_mobile']) && is_string($slide['image_mobile']) && !str_starts_with($slide['image_mobile'], '/storage/') && !str_starts_with($slide['image_mobile'], 'http')) {
                        $slide['image_mobile'] = '/storage/' . $slide['image_mobile'];
                    }
                }
            }
            if (isset($themeSettings['hot_deals']) && is_array($themeSettings['hot_deals'])) {
                foreach ($themeSettings['hot_deals'] as &$deal) {
                    // Product-based: resolve product_id to slug, name, image for storefront
                    if (!empty($deal['product_id'])) {
                        $product = $vendor->products()->find($deal['product_id']);
                        if ($product) {
                            $deal['product_slug'] = $product->slug;
                            $deal['product_name'] = $product->name;
                            $images = $product->images;
                            if (is_string($images)) {
                                $images = json_decode($images, true) ?: [];
                            }
                            $images = is_array($images) ? $images : [];
                            $firstImg = $images[0] ?? null;
                            $imgUrl = null;
                            if ($firstImg !== null) {
                                $imgUrl = is_array($firstImg) ? ($firstImg['url'] ?? $firstImg['path'] ?? null) : $firstImg;
                                if (is_string($imgUrl) && !str_starts_with($imgUrl, 'http') && !str_starts_with($imgUrl, '/')) {
                                    $imgUrl = '/storage/' . $imgUrl;
                                }
                            }
                            $deal['product_image'] = $imgUrl ?: null;
                        }
                    }
                    // Legacy: normalize stored image path
                    if (isset($deal['image']) && is_string($deal['image']) && !str_starts_with($deal['image'], '/storage/') && !str_starts_with($deal['image'], 'http')) {
                        $deal['image'] = '/storage/' . $deal['image'];
                    }
                }
            }
        }

        $allowedDesigns = ['eco_fresh', 'featured_hero', 'motif'];
        $storeDesign = in_array($vendor->store_design, $allowedDesigns, true) ? $vendor->store_design : 'eco_fresh';

        // Motif: load activated customizer hero banner if set
        $motifHeroBanner = null;
        if ($storeDesign === 'motif' && !empty($themeSettings['motif_hero_active_banner_id'])) {
            $bannerId = (int) $themeSettings['motif_hero_active_banner_id'];
            $banner = VendorBanner::where('id', $bannerId)
                ->where('vendor_id', $vendor->id)
                ->first();
            if ($banner) {
                $settings = $banner->settings ?? [];
                $config = $settings['banner_config'] ?? $settings;
                $motifHeroBanner = [
                    'id' => $banner->id,
                    'settings' => array_merge($settings, ['banner_config' => $config]),
                    'banner_config' => $config,
                ];
            }
        }

        // Motif: If no customizer banner is active, check for image-based MOTIF_HERO banners
        // and add them to hero_slides if they exist (vendor-uploaded banners take priority over theme_settings hero_slides)
        if ($storeDesign === 'motif' && $motifHeroBanner === null) {
            $motifSlot = \App\Models\BannerSlot::where('code', 'MOTIF_HERO')->first();
            if ($motifSlot) {
                // Get active/approved MOTIF_HERO banners with images (not customizer configs)
                $imageBanners = VendorBanner::where('vendor_id', $vendor->id)
                    ->where('banner_slot_id', $motifSlot->id)
                    ->where('status', 'approved')
                    ->where(function ($q) {
                        $q->whereNotNull('desktop_image')
                          ->orWhereNotNull('mobile_image');
                    })
                    ->orderByDesc('created_at')
                    ->get();

                if ($imageBanners->isNotEmpty()) {
                    // Convert vendor banners to hero_slides format
                    $bannerSlides = $imageBanners->map(function ($banner) {
                        return [
                            'image' => $banner->desktop_image ? '/storage/' . $banner->desktop_image : null,
                            'image_mobile' => $banner->mobile_image ? '/storage/' . $banner->mobile_image : ($banner->desktop_image ? '/storage/' . $banner->desktop_image : null),
                            'title_line1' => $banner->title ?? '',
                            'title_line2' => $banner->subtitle ?? '',
                            'discount' => $banner->discount ?? '',
                            'button_text' => $banner->button_text ?? '+ EXPLORE',
                            'link' => $banner->button_link ?? '#products',
                            'height_desktop' => 400,
                            'height_mobile' => 180,
                        ];
                    })->filter(function ($slide) {
                        // Only include slides that have at least one image
                        return !empty($slide['image']) || !empty($slide['image_mobile']);
                    })->values()->toArray();

                    // Vendor-uploaded banners take priority over theme_settings hero_slides
                    if (!empty($bannerSlides)) {
                        $themeSettings['hero_slides'] = $bannerSlides;
                    }
                }
            }
        }

        $cartCount = 0;
        if (auth()->check()) {
            $cartCount = auth()->user()->buyerCart()->count();
        } else {
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
        }

        // Sponsored products (platform-wide) for storefront visitors
        $sponsoredProducts = app(ProductRecommendationService::class)->getSponsoredProducts(8);

        $vendorPayload = [
            'id' => $vendor->id,
            'store_name' => $vendor->store_name,
            'store_slug' => $vendor->store_slug,
            'store_description' => $vendor->store_description,
            'store_logo' => $vendor->store_logo ? '/storage/' . $vendor->store_logo : null,
            'store_design' => $storeDesign,
            'accent_color' => $vendor->accent_color ?? '#F68B1E',
            'banner' => $vendor->banner ? '/storage/' . $vendor->banner : null,
            'is_verified' => $vendor->is_verified ?? false,
            'theme_settings' => $themeSettings,
        ];
        if ($motifHeroBanner !== null) {
            $vendorPayload['motif_hero_banner'] = $motifHeroBanner;
        }

        return Inertia::render('public/storefront/Show', [
            'vendor' => $vendorPayload,
            'all_products' => array_values($allProducts),
            'products' => $products,
            'reviews' => $reviews->map(function ($review) {
                return [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'title' => $review->title,
                    'comment' => $review->comment,
                    'buyer_name' => $review->buyer->name ?? 'Anonymous',
                    'product_name' => $review->product->name ?? '',
                    'created_at' => $review->created_at->format('M Y'),
                    'is_verified_purchase' => $review->is_verified_purchase,
                ];
            }),
            'stats' => [
                'average_rating' => round($averageRating, 1),
                'total_reviews' => $totalReviews,
                'total_products' => $totalProducts,
                'total_orders' => $totalOrders,
            ],
            'sections' => [
                'latest' => array_values($latestProducts),
                'featured' => array_values($featuredProducts),
                'bestsellers' => array_values($bestsellers),
                'new_arrivals' => array_values($newArrivals),
                'by_category' => $productsByCategory,
                'custom_sections' => $customSections,
                'all_products_section' => $allProductsSection,
                'products_per_page' => $productsPerPage,
                'titles' => $sectionTitles,
            ],
            'storefront_categories' => $storefrontCategories,
            'sidebar_categories' => $this->buildSidebarCategoriesFromSettings($vendor),
            'seo' => $seoData,
            'structured_data' => $structuredData,
            'location' => $location,
            'use_dummy_products' => false,
            'banner_slides' => $bannerSlides,
            'search_query' => $searchQuery,
            'cartCount' => $cartCount,
            'sponsoredProducts' => $sponsoredProducts,
        ]);
    }

    /**
     * Storefront category page: products in a single category, theme-specific layout.
     * Handles both admin-created categories and special "all-products" route.
     */
    public function category(string $slug, string $categorySlug, Request $request): Response
    {
        $vendor = Vendor::where('store_slug', $slug)
            ->orWhere('id', $slug)
            ->with('user')
            ->firstOrFail();

        // Handle "all-products" special route
        if ($categorySlug === 'all-products') {
            return $this->showAllProducts($vendor, $request);
        }

        // Check if this is a vendor-created custom category (by slug)
        $themeSettingsRaw = $vendor->theme_settings;
        if (is_string($themeSettingsRaw)) {
            $themeSettingsRaw = json_decode($themeSettingsRaw, true);
        }
        $sidebarCategories = isset($themeSettingsRaw['sidebar_categories']) && is_array($themeSettingsRaw['sidebar_categories'])
            ? $themeSettingsRaw['sidebar_categories']
            : [];
        
        $categoryConfig = null;
        foreach ($sidebarCategories as $c) {
            if (isset($c['slug']) && $c['slug'] === $categorySlug) {
                $categoryConfig = $c;
                break;
            }
        }
        
        // If found as vendor custom category, use custom category handler
        if ($categoryConfig) {
            return $this->showCustomCategory($vendor, $categoryConfig, $request, $themeSettingsRaw);
        }

        // Otherwise, treat as admin-created category
        $category = ProductCategory::where('slug', $categorySlug)
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->firstOrFail();

        $vendorId = $vendor->id;
        $productIds = \App\Models\VendorProductCategory::where('category_id', $category->id)
            ->where('vendor_id', $vendorId)
            ->pluck('product_id')
            ->toArray();

        if (empty($productIds)) {
            abort(404, 'Category has no products from this store.');
        }

        $realProducts = VendorProduct::whereIn('id', $productIds)
            ->where('vendor_id', $vendorId)
            ->where('status', 'active')
            ->where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->with(['categories.category', 'variations'])
            ->latest()
            ->get();

        $allProducts = $realProducts->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'short_description' => $product->short_description,
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'sku' => $product->sku,
                'images' => $this->formatImages($product->images),
                'category' => $product->categories->first()?->category?->name ?? 'general',
                'average_rating' => (float) ($product->reviews()->where('is_approved', true)->avg('rating') ?? 4.5),
                'total_reviews' => $product->reviews()->where('is_approved', true)->count(),
                'stock_quantity' => $product->stock_quantity ?? 0,
                'featured' => $product->featured ?? false,
                'is_promoted' => $product->isPromoted(),
                'created_at' => $product->created_at->toISOString(),
            ];
        })->values()->toArray();

        $themeSettingsRaw = $vendor->theme_settings;
        if (is_string($themeSettingsRaw)) {
            $themeSettingsRaw = json_decode($themeSettingsRaw, true);
        }
        $sectionTitles = isset($themeSettingsRaw['sections']) && is_array($themeSettingsRaw['sections'])
            ? $themeSettingsRaw['sections'] : [];
        $productsPerPage = (int) ($sectionTitles['products_per_page'] ?? 12);
        $productsPerPage = $productsPerPage >= 4 && $productsPerPage <= 48 ? $productsPerPage : 12;

        $total = count($allProducts);
        $currentPage = max(1, (int) $request->get('page', 1));
        $lastPage = max(1, (int) ceil($total / $productsPerPage));
        $currentPage = min($currentPage, $lastPage);
        $offset = ($currentPage - 1) * $productsPerPage;
        $paginatedProducts = array_slice($allProducts, $offset, $productsPerPage);

        $products = [
            'data' => $paginatedProducts,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'per_page' => $productsPerPage,
            'total' => $total,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $productsPerPage, $total),
        ];

        $storefrontCategories = $this->buildStorefrontCategories($vendor);
        $allowedDesigns = ['eco_fresh', 'featured_hero', 'motif'];
        $storeDesign = in_array($vendor->store_design, $allowedDesigns, true) ? $vendor->store_design : 'eco_fresh';
        $themeSettings = is_array($themeSettingsRaw) ? $themeSettingsRaw : [];

        $cartCount = 0;
        if (auth()->check()) {
            $cartCount = auth()->user()->buyerCart()->count();
        } else {
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
        }

        $categoryData = [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'image' => $category->image && !str_starts_with($category->image, 'http') && !str_starts_with($category->image, '/')
                ? '/storage/' . $category->image
                : $category->image,
            'icon' => $category->icon,
            'products_count' => count($productIds),
        ];

        return Inertia::render('public/storefront/CategoryShow', [
            'vendor' => [
                'id' => $vendor->id,
                'store_name' => $vendor->store_name,
                'store_slug' => $vendor->store_slug,
                'store_description' => $vendor->store_description,
                'store_logo' => $vendor->store_logo ? '/storage/' . $vendor->store_logo : null,
                'store_design' => $storeDesign,
                'accent_color' => $vendor->accent_color ?? '#F68B1E',
                'theme_settings' => $themeSettings,
            ],
            'category' => $categoryData,
            'category_custom' => false,
            'products' => $products,
            'all_products' => $allProducts,
            'sections' => [
                'products_per_page' => $productsPerPage,
                'titles' => $sectionTitles,
            ],
            'storefront_categories' => $storefrontCategories,
            'sidebar_categories' => $this->buildSidebarCategoriesFromSettings($vendor),
            'cartCount' => $cartCount,
        ]);
    }

    /**
     * Show custom category (vendor-created) - extracted for reuse.
     */
    protected function showCustomCategory(Vendor $vendor, array $categoryConfig, Request $request, array $themeSettingsRaw): Response
    {
        // Get product IDs from sidebar category
        $productIds = $categoryConfig['product_ids'] ?? [];
        
        // If category is linked to a section, also get products from the section
        if (isset($categoryConfig['section_id'])) {
            $customSections = isset($themeSettingsRaw['custom_sections']) && is_array($themeSettingsRaw['custom_sections'])
                ? $themeSettingsRaw['custom_sections']
                : [];
            
            // Find the section that matches this category
            foreach ($customSections as $section) {
                if (isset($section['id']) && $section['id'] === $categoryConfig['section_id']) {
                    // Merge products from section with products from category
                    $sectionProducts = isset($section['products']) && is_array($section['products'])
                        ? $section['products']
                        : [];
                    
                    // Combine and deduplicate product IDs
                    $productIds = array_unique(array_merge(
                        array_map('intval', $productIds),
                        array_map('intval', $sectionProducts)
                    ));
                    break;
                }
            }
        }
        
        $productIds = array_values(array_filter($productIds));
        
        // Allow categories with no products (they might be empty sections)
        // if (empty($productIds)) {
        //     abort(404, 'Category has no products.');
        // }

        $realProducts = collect([]);
        if (!empty($productIds)) {
            $realProducts = VendorProduct::whereIn('id', $productIds)
                ->where('vendor_id', $vendor->id)
                ->where('status', 'active')
                ->where('approval_status', 'approved')
                ->whereIn('status', ['active', 'published'])
                ->with(['categories.category', 'variations'])
                ->get();
            
            // Maintain order from productIds array
            $order = array_flip(array_map('intval', $productIds));
            $realProducts = $realProducts->sortBy(fn ($p) => $order[$p->id] ?? 999)->values();
        }

        $allProducts = $realProducts->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'short_description' => $product->short_description,
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'sku' => $product->sku,
                'images' => $this->formatImages($product->images),
                'category' => $product->categories->first()?->category?->name ?? 'general',
                'average_rating' => (float) ($product->reviews()->where('is_approved', true)->avg('rating') ?? 4.5),
                'total_reviews' => $product->reviews()->where('is_approved', true)->count(),
                'stock_quantity' => $product->stock_quantity ?? 0,
                'featured' => $product->featured ?? false,
                'is_promoted' => $product->isPromoted(),
                'created_at' => $product->created_at->toISOString(),
            ];
        })->values()->toArray();

        $sectionTitles = isset($themeSettingsRaw['sections']) && is_array($themeSettingsRaw['sections'])
            ? $themeSettingsRaw['sections'] : [];
        $productsPerPage = (int) ($sectionTitles['products_per_page'] ?? 12);
        $productsPerPage = $productsPerPage >= 4 && $productsPerPage <= 48 ? $productsPerPage : 12;

        $total = count($allProducts);
        $currentPage = max(1, (int) $request->get('page', 1));
        $lastPage = max(1, (int) ceil($total / $productsPerPage));
        $currentPage = min($currentPage, $lastPage);
        $offset = ($currentPage - 1) * $productsPerPage;
        $paginatedProducts = array_slice($allProducts, $offset, $productsPerPage);

        $products = [
            'data' => $paginatedProducts,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'per_page' => $productsPerPage,
            'total' => $total,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $productsPerPage, $total),
        ];

        $allowedDesigns = ['eco_fresh', 'featured_hero', 'motif'];
        $storeDesign = in_array($vendor->store_design, $allowedDesigns, true) ? $vendor->store_design : 'eco_fresh';
        $themeSettings = is_array($themeSettingsRaw) ? $themeSettingsRaw : [];

        $cartCount = 0;
        if (auth()->check()) {
            $cartCount = auth()->user()->buyerCart()->count();
        } else {
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
        }

        $categoryData = [
            'id' => $categoryConfig['id'] ?? null,
            'name' => $categoryConfig['name'] ?? 'Category',
            'slug' => $categoryConfig['slug'] ?? 'category',
            'image' => null,
            'icon' => $categoryConfig['icon'] ?? null,
            'products_count' => count($allProducts), // Use actual count of products found
            'custom' => true,
        ];

        $storefrontCategories = $this->buildStorefrontCategories($vendor);
        $sidebarCategoriesList = $this->buildSidebarCategoriesFromSettings($vendor);

        return Inertia::render('public/storefront/CategoryShow', [
            'vendor' => [
                'id' => $vendor->id,
                'store_name' => $vendor->store_name,
                'store_slug' => $vendor->store_slug,
                'store_description' => $vendor->store_description,
                'store_logo' => $vendor->store_logo ? '/storage/' . $vendor->store_logo : null,
                'store_design' => $storeDesign,
                'accent_color' => $vendor->accent_color ?? '#F68B1E',
                'theme_settings' => $themeSettings,
            ],
            'category' => $categoryData,
            'category_custom' => true,
            'products' => $products,
            'all_products' => $allProducts,
            'sections' => [
                'products_per_page' => $productsPerPage,
                'titles' => $sectionTitles,
            ],
            'storefront_categories' => $storefrontCategories,
            'sidebar_categories' => $sidebarCategoriesList,
            'cartCount' => $cartCount,
        ]);
    }

    /**
     * Custom (vendor-created) sidebar category page (by ID - kept for backward compatibility).
     */
    public function categoryCustom(string $slug, string $id, Request $request): Response
    {
        $vendor = Vendor::where('store_slug', $slug)
            ->orWhere('id', $slug)
            ->with('user')
            ->firstOrFail();

        $themeSettingsRaw = $vendor->theme_settings;
        if (is_string($themeSettingsRaw)) {
            $themeSettingsRaw = json_decode($themeSettingsRaw, true);
        }
        $sidebarCategories = isset($themeSettingsRaw['sidebar_categories']) && is_array($themeSettingsRaw['sidebar_categories'])
            ? $themeSettingsRaw['sidebar_categories']
            : [];
        $categoryConfig = null;
        foreach ($sidebarCategories as $c) {
            if (isset($c['id']) && (string) $c['id'] === (string) $id) {
                $categoryConfig = $c;
                break;
            }
        }
        if (!$categoryConfig) {
            abort(404, 'Category not found.');
        }

        return $this->showCustomCategory($vendor, $categoryConfig, $request, $themeSettingsRaw);
    }

    /**
     * Build sidebar categories from vendor theme_settings.sidebar_categories.
     * Only includes "All Products" and vendor-created sections (categories with section_id).
     * Excludes admin-created categories and default categories without section_id.
     * Link = /store/{slug}/category/{slug} (uses slug instead of ID).
     *
     * @return array<int, array{id: string, name: string, slug: string, icon: string|null, products_count: int, link: string}>
     */
    protected function buildSidebarCategoriesFromSettings(Vendor $vendor): array
    {
        $themeSettings = $vendor->theme_settings;
        if (is_string($themeSettings)) {
            $themeSettings = json_decode($themeSettings, true);
        }
        $list = isset($themeSettings['sidebar_categories']) && is_array($themeSettings['sidebar_categories'])
            ? $themeSettings['sidebar_categories']
            : [];
        
        // Get active sections
        $customSections = isset($themeSettings['custom_sections']) && is_array($themeSettings['custom_sections'])
            ? $themeSettings['custom_sections']
            : [];
        $activeSectionIds = [];
        foreach ($customSections as $section) {
            if (isset($section['active']) && $section['active'] !== false && isset($section['id'])) {
                $activeSectionIds[] = $section['id'];
            }
        }
        
        $storeSlug = $vendor->store_slug ?? 'store';
        $out = [];
        
        // Add "All Products" as first category (default section)
        $allProductsTitle = isset($themeSettings['sections']['all_products_title']) 
            ? $themeSettings['sections']['all_products_title'] 
            : 'All Products';
        $out[] = [
            'id' => 'all-products',
            'name' => $allProductsTitle,
            'slug' => 'all-products',
            'icon' => 'bi-grid-3x3-gap',
            'products_count' => 0, // Will be calculated if needed
            'link' => '/store/' . $storeSlug . '/category/all-products',
        ];
        
        // Only include categories that are linked to vendor-created sections (have section_id)
        // This excludes admin-created categories and default categories without section_id
        foreach ($list as $c) {
            // Skip categories that are not linked to sections (admin-created or default categories)
            if (!isset($c['section_id'])) {
                continue;
            }
            
            // Only include if the linked section is active
            if (!in_array($c['section_id'], $activeSectionIds)) {
                continue;
            }
            
            $id = $c['id'] ?? null;
            if ($id === null || $id === '') {
                continue;
            }
            
            $ids = $c['product_ids'] ?? [];
            $count = is_array($ids) ? count($ids) : 0;
            
            $out[] = [
                'id' => (string) $id,
                'name' => $c['name'] ?? 'Category',
                'slug' => $c['slug'] ?? 'category',
                'icon' => $c['icon'] ?? 'bi-bag',
                'products_count' => $count,
                'link' => '/store/' . $storeSlug . '/category/' . ($c['slug'] ?? 'category'),
            ];
        }
        return $out;
    }

    /**
     * Show all products page for a vendor storefront.
     */
    protected function showAllProducts(Vendor $vendor, Request $request): Response
    {
        $themeSettingsRaw = $vendor->theme_settings;
        if (is_string($themeSettingsRaw)) {
            $themeSettingsRaw = json_decode($themeSettingsRaw, true);
        }

        $allowedDesigns = ['eco_fresh', 'featured_hero', 'motif'];
        $storeDesign = in_array($vendor->store_design, $allowedDesigns, true) ? $vendor->store_design : 'eco_fresh';

        $realProducts = VendorProduct::where('vendor_id', $vendor->id)
            ->where('status', 'active')
            ->where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->with(['categories.category', 'variations'])
            ->latest()
            ->get();

        $allProducts = $realProducts->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'short_description' => $product->short_description,
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'sku' => $product->sku,
                'images' => $this->formatImages($product->images),
                'category' => $product->categories->first()?->category?->name ?? 'general',
                'average_rating' => (float) ($product->reviews()->where('is_approved', true)->avg('rating') ?? 4.5),
                'total_reviews' => $product->reviews()->where('is_approved', true)->count(),
                'stock_quantity' => $product->stock_quantity ?? 0,
                'featured' => $product->featured ?? false,
                'is_promoted' => $product->isPromoted(),
                'created_at' => $product->created_at->toISOString(),
            ];
        })->values()->toArray();

        $productsPerPage = isset($themeSettingsRaw['sections']['products_per_page']) 
            ? (int) $themeSettingsRaw['sections']['products_per_page'] 
            : 12;
        $productsPerPage = max(4, min(48, $productsPerPage));

        $currentPage = max(1, (int) $request->get('page', 1));
        $total = count($allProducts);
        $lastPage = max(1, (int) ceil($total / $productsPerPage));
        $currentPage = min($currentPage, $lastPage);
        $offset = ($currentPage - 1) * $productsPerPage;
        $paginatedProducts = array_slice($allProducts, $offset, $productsPerPage);

        $products = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedProducts,
            $total,
            $productsPerPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $allProductsTitle = isset($themeSettingsRaw['sections']['all_products_title']) 
            ? $themeSettingsRaw['sections']['all_products_title'] 
            : 'All Products';

        $categoryData = [
            'id' => 'all-products',
            'name' => $allProductsTitle,
            'slug' => 'all-products',
            'description' => 'Browse all products from ' . $vendor->store_name,
            'icon' => 'bi-grid-3x3-gap',
        ];

        // Process theme settings (same as in show method)
        $themeSettings = $themeSettingsRaw;
        if ($themeSettings && is_array($themeSettings)) {
            if (isset($themeSettings['hero']['image']) && is_string($themeSettings['hero']['image']) && !str_starts_with($themeSettings['hero']['image'], '/storage/') && !str_starts_with($themeSettings['hero']['image'], 'http')) {
                $themeSettings['hero']['image'] = '/storage/' . $themeSettings['hero']['image'];
            }
            if (isset($themeSettings['promotional_banners']) && is_array($themeSettings['promotional_banners'])) {
                foreach ($themeSettings['promotional_banners'] as &$banner) {
                    if (isset($banner['image']) && is_string($banner['image']) && !str_starts_with($banner['image'], '/storage/') && !str_starts_with($banner['image'], 'http')) {
                        $banner['image'] = '/storage/' . $banner['image'];
                    }
                }
            }
        }

        $storefrontCategories = $this->buildStorefrontCategories($vendor);

        $cartCount = 0;
        if (auth()->check()) {
            $cartCount = auth()->user()->buyerCart()->count();
        } else {
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
        }

        return Inertia::render('public/storefront/CategoryShow', [
            'vendor' => [
                'id' => $vendor->id,
                'store_name' => $vendor->store_name,
                'store_slug' => $vendor->store_slug,
                'store_description' => $vendor->store_description,
                'store_logo' => $vendor->store_logo ? '/storage/' . $vendor->store_logo : null,
                'store_design' => $storeDesign,
                'accent_color' => $vendor->accent_color ?? '#F68B1E',
                'theme_settings' => $themeSettings,
            ],
            'category' => $categoryData,
            'category_custom' => false,
            'products' => $products,
            'all_products' => $allProducts,
            'sections' => [
                'products_per_page' => $productsPerPage,
                'titles' => $themeSettingsRaw['sections'] ?? [],
            ],
            'storefront_categories' => $storefrontCategories,
            'sidebar_categories' => $this->buildSidebarCategoriesFromSettings($vendor),
            'cartCount' => $cartCount,
        ]);
    }

    /**
     * Index products by id (int or string) for quick lookup.
     *
     * @param array<int, array> $products
     * @return array<int|string, array>
     */
    protected function indexProductsById(array $products): array
    {
        $index = [];
        foreach ($products as $p) {
            $id = $p['id'] ?? null;
            if ($id !== null) {
                $index[$id] = $p;
                if (is_numeric($id)) {
                    $index[(int) $id] = $p;
                }
            }
        }
        return $index;
    }

    /**
     * Resolve a section's products: use vendor-selected IDs if any, else fallback.
     *
     * @param array<int> $ids
     * @param array<int, array> $allProducts
     * @param array<int|string, array> $productsById
     * @param callable $fallback
     * @return array<int, array>
     */
    protected function resolveSectionProducts(array $ids, array $allProducts, array $productsById, callable $fallback): array
    {
        if ($ids === []) {
            return array_values($fallback());
        }
        $resolved = [];
        foreach ($ids as $id) {
            $key = is_numeric($id) ? (int) $id : $id;
            if (isset($productsById[$key])) {
                $resolved[] = $productsById[$key];
            }
        }
        return $resolved;
    }

    /**
     * Build custom sections from config: each section has title, subtitle, products, card_style, etc.
     * Preserves card_style (classic|overlay|minimal) so the storefront can render the chosen card design.
     *
     * @param array<int, array{id?: string, title?: string, subtitle?: string, products?: array<int>, card_style?: string, active?: bool}> $config
     * @param array<int|string, array> $productsById
     * @return array<int, array{id: string|null, title: string, subtitle: string, products: array, icon: string, slug: string|null, active: bool, card_style: string}>
     */
    protected function buildCustomSections(array $config, array $productsById): array
    {
        $sections = [];
        foreach ($config as $item) {
            // Only include active sections
            if (isset($item['active']) && $item['active'] === false) {
                continue;
            }
            $title = $item['title'] ?? 'Section';
            $subtitle = $item['subtitle'] ?? '';
            $ids = $item['products'] ?? [];
            $products = [];
            foreach ($ids as $id) {
                $key = is_numeric($id) ? (int) $id : $id;
                if (isset($productsById[$key])) {
                    $products[] = $productsById[$key];
                }
            }
            $cardStyle = $item['card_style'] ?? 'classic';
            if (!in_array($cardStyle, ['classic', 'overlay', 'minimal'], true)) {
                $cardStyle = 'classic';
            }
            $sections[] = [
                'id' => $item['id'] ?? null,
                'title' => $title,
                'subtitle' => $subtitle,
                'products' => $products,
                'icon' => $item['icon'] ?? 'bi-stars',
                'slug' => $item['slug'] ?? null,
                'active' => $item['active'] ?? true,
                'card_style' => $cardStyle,
            ];
        }
        return $sections;
    }

    /**
     * Build storefront categories from admin-created ProductCategories (vendor-scoped).
     * Only categories with at least one product from this vendor are included.
     * Each category has id, name, slug, image, icon, products_count, link.
     *
     * @return array<int, array{id: int, name: string, slug: string, image: string|null, icon: string|null, products_count: int, link: string}>
     */
    protected function buildStorefrontCategories(Vendor $vendor): array
    {
        $vendorId = $vendor->id;
        $storeSlug = $vendor->store_slug ?? 'store';
        $categories = ProductCategory::where('is_active', true)
            ->whereNull('parent_id')
            ->whereHas('products', function ($q) use ($vendorId) {
                $q->whereHas('product', fn ($p) => $p->where('vendor_id', $vendorId));
            })
            ->withCount(['products' => function ($q) use ($vendorId) {
                $q->whereHas('product', fn ($p) => $p->where('vendor_id', $vendorId));
            }])
            ->orderBy('name')
            ->get();

        return $categories->filter(fn ($cat) => (int) $cat->products_count > 0)->values()->map(function ($cat) use ($storeSlug) {
            $image = $cat->image;
            if ($image && !str_starts_with($image, 'http') && !str_starts_with($image, '/')) {
                $image = '/storage/' . $image;
            }
            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'image' => $image,
                'icon' => $cat->icon,
                'products_count' => (int) $cat->products_count,
                'link' => '/store/' . $storeSlug . '/category/' . $cat->slug,
            ];
        })->values()->toArray();
    }

    /**
     * Generate banner slider images
     */
    protected function generateBannerSlides(Vendor $vendor): array
    {
        // If vendor has a custom banner, use it as first slide
        $slides = [];
        
        if ($vendor->banner) {
            $slides[] = [
                'image' => '/storage/' . $vendor->banner,
                'title' => 'Welcome to ' . $vendor->store_name,
                'subtitle' => $vendor->store_description ?? 'Quality Products, Great Prices',
                'link' => null,
            ];
        }
        
        // Add beautiful online banner images
        $onlineBanners = [
            [
                'image' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1920&h=1080&fit=crop',
                'title' => 'Shop the Latest Trends',
                'subtitle' => 'Discover amazing products at unbeatable prices',
                'link' => '#featured',
            ],
            [
                'image' => 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=1920&h=1080&fit=crop',
                'title' => 'Special Offers',
                'subtitle' => 'Up to 50% off on selected items',
                'link' => '#bestsellers',
            ],
            [
                'image' => 'https://images.unsplash.com/photo-1556742502-ec7c0e9f34b1?w=1920&h=1080&fit=crop',
                'title' => 'New Arrivals',
                'subtitle' => 'Check out our newest products',
                'link' => '#new-arrivals',
            ],
            [
                'image' => 'https://images.unsplash.com/photo-1556740758-90de374c12ad?w=1920&h=1080&fit=crop',
                'title' => 'Free Shipping',
                'subtitle' => 'On orders over ₦50,000',
                'link' => null,
            ],
        ];
        
        // Merge custom banner with online banners
        $slides = array_merge($slides, $onlineBanners);
        
        // Limit to 5 slides
        return array_slice($slides, 0, 5);
    }
    
    /**
     * Vendor-specific autocomplete search
     */
    public function autocomplete(Request $request, string $slug)
    {
        $vendor = Vendor::where('store_slug', $slug)
            ->orWhere('id', $slug)
            ->firstOrFail();
        
        $query = trim($request->get('q', ''));
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }
        
        $escapedQuery = str_replace(['%', '_'], ['\%', '\_'], $query);
        $lowerQuery = strtolower($escapedQuery);
        
        $products = VendorProduct::where('vendor_id', $vendor->id)
            ->where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->whereRaw('LOWER(name) LIKE ?', ['%' . $lowerQuery . '%'])
            ->with('vendor')
            ->limit(10)
            ->get()
            ->map(function ($product) use ($lowerQuery) {
                $name = $product->name;
                $lowerName = strtolower($name);
                
                $relevance = 0;
                if ($lowerName === $lowerQuery) {
                    $relevance = 100;
                } elseif (strpos($lowerName, $lowerQuery) === 0) {
                    $relevance = 50;
                } else {
                    $relevance = 10;
                }
                
                return [
                    'id' => $product->id,
                    'name' => $name,
                    'slug' => $product->slug,
                    'price' => $product->sale_price ?? $product->price,
                    'image' => $this->getFirstImage($product->images ?? []),
                    'vendor' => $product->vendor->store_name ?? 'N/A',
                    'relevance' => $relevance,
                ];
            })
            ->sortByDesc('relevance')
            ->values()
            ->map(function ($product) {
                unset($product['relevance']);
                return $product;
            });
        
        return response()->json($products);
    }
    
    /**
     * Get first image helper
     */
    private function getFirstImage($images)
    {
        if (empty($images)) {
            return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop';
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
        
        return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop';
    }

    /**
     * Format product images
     */
    protected function formatImages($images): array
    {
        if (empty($images)) {
            return ['https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop'];
        }

        if (is_string($images)) {
            $images = json_decode($images, true) ?: [];
        }

        if (!is_array($images)) {
            return ['https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop'];
        }

        return array_map(function ($image) {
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
            return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop';
        }, $images);
    }

    /**
     * Generate SEO metadata
     */
    protected function generateSeoData(Vendor $vendor, string $location, int $totalProducts): array
    {
        $storeName = $vendor->store_name;
        $description = $vendor->store_description ?? "Shop quality products from {$storeName} in {$location}. Browse our collection of {$totalProducts}+ products with fast delivery and excellent customer service.";
        
        $metaTitle = "{$storeName} - Online Store in {$location} | {$totalProducts}+ Products";
        $metaDescription = $description;
        
        if (strlen($metaDescription) > 160) {
            $metaDescription = substr($metaDescription, 0, 157) . '...';
        }

        $canonicalUrl = url("/storefront/{$vendor->store_slug}");

        return [
            'title' => $metaTitle,
            'description' => $metaDescription,
            'canonical' => $canonicalUrl,
            'keywords' => "{$storeName}, online store, {$location}, ecommerce, shopping, products, buy online",
            'og_title' => $metaTitle,
            'og_description' => $metaDescription,
            'og_image' => $vendor->store_logo ? url('/storage/' . $vendor->store_logo) : null,
            'og_url' => $canonicalUrl,
            'og_type' => 'website',
        ];
    }

    /**
     * Generate structured data (JSON-LD)
     */
    protected function generateStructuredData(Vendor $vendor, array $products, string $location, float $averageRating, int $totalReviews): array
    {
        $storeUrl = url("/storefront/{$vendor->store_slug}");
        $logoUrl = $vendor->store_logo ? url('/storage/' . $vendor->store_logo) : null;

        // LocalBusiness schema
        $localBusiness = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => $vendor->store_name,
            'description' => $vendor->store_description ?? "Online store in {$location}",
            'url' => $storeUrl,
            'logo' => $logoUrl,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $location,
                'addressCountry' => 'NG',
            ],
            'aggregateRating' => $totalReviews > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => round($averageRating, 1),
                'reviewCount' => $totalReviews,
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
        ];

        // Product schemas (first 10 products)
        $productSchemas = [];
        foreach (array_slice($products, 0, 10) as $product) {
            $productUrl = url("/products/{$product['slug']}");
            $imageUrl = is_array($product['images']) && !empty($product['images']) 
                ? (str_starts_with($product['images'][0], 'http') ? $product['images'][0] : url($product['images'][0]))
                : null;

            $productSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product['name'],
                'description' => $product['description'] ?? $product['short_description'] ?? '',
                'sku' => $product['sku'] ?? '',
                'url' => $productUrl,
                'image' => $imageUrl,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => $product['sale_price'] ?? $product['price'],
                    'priceCurrency' => 'NGN',
                    'availability' => ($product['stock_quantity'] ?? 0) > 0 
                        ? 'https://schema.org/InStock' 
                        : 'https://schema.org/OutOfStock',
                    'seller' => [
                        '@type' => 'Organization',
                        'name' => $vendor->store_name,
                    ],
                ],
            ];

            if (isset($product['average_rating']) && $product['average_rating'] > 0) {
                $productSchema['aggregateRating'] = [
                    '@type' => 'AggregateRating',
                    'ratingValue' => round($product['average_rating'], 1),
                    'reviewCount' => $product['total_reviews'] ?? 0,
                ];
            }

            $productSchemas[] = $productSchema;
        }

        // Breadcrumb schema
        $breadcrumb = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => url('/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $vendor->store_name,
                    'item' => $storeUrl,
                ],
            ],
        ];

        return [
            'local_business' => $localBusiness,
            'products' => $productSchemas,
            'breadcrumb' => $breadcrumb,
        ];
    }
}
