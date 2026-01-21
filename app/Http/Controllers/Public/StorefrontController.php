<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\VendorProduct;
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

        // If vendor has few products, supplement with dummy products
        $useDummyProducts = $realProducts->count() < 10;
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
        })->toArray();

        if ($useDummyProducts) {
            $dummyProducts = $this->dummyProductService->generateDummyProducts($vendor, 20);
            $allProducts = array_merge($allProducts, $dummyProducts);
        }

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

        // Organize products into sections
        $featuredProducts = $this->dummyProductService->getFeaturedProducts($allProducts);
        $bestsellers = $this->dummyProductService->getBestsellers($allProducts);
        $newArrivals = $this->dummyProductService->getNewArrivals($allProducts);
        $productsByCategory = $this->dummyProductService->getProductsByCategory($allProducts);

        // Paginate all products
        $perPage = (int) $request->get('per_page', 20);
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
        }

        return Inertia::render('public/storefront/Show', [
            'vendor' => [
                'id' => $vendor->id,
                'store_name' => $vendor->store_name,
                'store_slug' => $vendor->store_slug,
                'store_description' => $vendor->store_description,
                'store_logo' => $vendor->store_logo ? '/storage/' . $vendor->store_logo : null,
                'store_design' => $vendor->store_design ?? 'classic_grid',
                'accent_color' => $vendor->accent_color ?? '#F68B1E',
                'banner' => $vendor->banner ? '/storage/' . $vendor->banner : null,
                'is_verified' => $vendor->is_verified ?? false,
                'theme_settings' => $themeSettings,
            ],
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
                'featured' => array_values($featuredProducts),
                'bestsellers' => array_values($bestsellers),
                'new_arrivals' => array_values($newArrivals),
                'by_category' => $productsByCategory,
            ],
            'seo' => $seoData,
            'structured_data' => $structuredData,
            'location' => $location,
            'use_dummy_products' => $useDummyProducts,
            'banner_slides' => $bannerSlides,
            'search_query' => $searchQuery,
        ]);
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
