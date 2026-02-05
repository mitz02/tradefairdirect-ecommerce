<?php

namespace App\Services\Search;

use App\DTOs\SearchCriteria;
use App\Services\AI\AiSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SearchCriteriaResolver
{
    protected AiSearchService $aiSearchService;
    protected bool $aiEnabled;

    public function __construct(AiSearchService $aiSearchService)
    {
        $this->aiSearchService = $aiSearchService;
        $this->aiEnabled = config('ai.search.enabled', false) && config('ai.enabled', false);
    }

    /**
     * Resolve search criteria from request
     * AI is completely optional and non-blocking
     */
    public function resolve(Request $request): SearchCriteria
    {
        $searchQuery = trim($request->get('search', ''));
        
        // If no search query, resolve from manual filters only
        if (empty($searchQuery)) {
            return $this->resolveFromManualFilters($request);
        }

        // Try AI parsing (non-blocking, silent on failure)
        $aiResult = null;
        if ($this->aiEnabled) {
            $aiResult = $this->tryAiParsing($searchQuery, $request);
        }

        // If AI succeeded with high confidence, use it
        if ($aiResult && $aiResult['confidence'] >= config('ai.search.confidence_threshold', 0.7)) {
            return $this->buildCriteriaFromAiResult($aiResult, $request);
        }

        // Fallback to pattern-based parsing or manual filters
        return $this->resolveFromManualFilters($request, $searchQuery);
    }

    /**
     * Attempt AI parsing (non-blocking, returns null on any failure)
     */
    protected function tryAiParsing(string $query, Request $request): ?array
    {
        try {
            $userId = auth()->check() ? auth()->id() : null;
            $userIp = $request->ip();
            
            return $this->aiSearchService->parseQuery($query, $userId, $userIp);
        } catch (\Exception $e) {
            // Silent failure - log but don't block
            if (config('ai.logging.log_failures', true)) {
                Log::channel('daily')->debug('AI search parsing failed silently', [
                    'query_hash' => hash('sha256', $query),
                    'error' => $e->getMessage(),
                ]);
            }
            return null;
        }
    }

    /**
     * Build SearchCriteria from AI result + manual filters
     */
    protected function buildCriteriaFromAiResult(array $aiResult, Request $request): SearchCriteria
    {
        // Calculate server-side confidence
        $confidence = $this->calculateConfidence($aiResult);

        // Resolve category ID if category name provided
        $categoryId = $this->resolveCategoryId($aiResult['category'] ?? null, $request->get('category'));

        // Validate and normalize price range
        $priceRange = $this->normalizePriceRange(
            $aiResult['min_price'] ?? null,
            $aiResult['max_price'] ?? null,
            $request->get('min_price'),
            $request->get('max_price')
        );

        // Resolve brand
        $brand = $this->resolveBrand($aiResult['brand'] ?? null, $request->get('brand'));

        return new SearchCriteria(
            searchTerm: $aiResult['search'] ?? $request->get('search'),
            categoryId: $categoryId,
            sectionSlug: $request->get('section'),
            minPrice: $priceRange['min'],
            maxPrice: $priceRange['max'],
            vendorId: $request->get('vendor_id'),
            brand: $brand,
            productType: $request->get('type'),
            featured: $request->has('featured') ? (bool) $request->get('featured') : null,
            sponsored: $request->has('sponsored') ? (bool) $request->get('sponsored') : null,
            inStock: $aiResult['in_stock'] ?? ($request->has('in_stock') ? (bool) $request->get('in_stock') : null),
            hasDiscount: $aiResult['has_discount'] ?? ($request->has('has_discount') ? (bool) $request->get('has_discount') : null),
            minRating: $aiResult['min_rating'] ?? $request->get('min_rating'),
            location: $aiResult['location'] ?? null,
            locationStrict: false, // Always soft ranking
            confidence: $confidence,
            source: 'ai',
        );
    }

    /**
     * Resolve from manual filters (fallback)
     */
    protected function resolveFromManualFilters(Request $request, ?string $searchQuery = null): SearchCriteria
    {
        $priceRange = $this->normalizePriceRange(
            $request->get('min_price'),
            $request->get('max_price')
        );

        $categoryParam = $request->get('category');
        $categoryId = null;
        if ($categoryParam !== null && $categoryParam !== '') {
            if (is_numeric($categoryParam)) {
                $categoryId = (int) $categoryParam;
            } else {
                $categoryId = \App\Models\ProductCategory::where('slug', $categoryParam)->value('id');
            }
        }

        $sectionSlug = $request->get('section');
        if (is_string($sectionSlug)) {
            $sectionSlug = trim($sectionSlug);
            if ($sectionSlug === '') {
                $sectionSlug = null;
            }
        } else {
            $sectionSlug = null;
        }

        return new SearchCriteria(
            searchTerm: $searchQuery ?? $request->get('search'),
            categoryId: $categoryId,
            sectionSlug: $sectionSlug,
            minPrice: $priceRange['min'],
            maxPrice: $priceRange['max'],
            vendorId: $request->get('vendor_id'),
            brand: $request->get('brand'),
            productType: $request->get('type'),
            featured: $request->has('featured') ? (bool) $request->get('featured') : null,
            sponsored: $request->has('sponsored') ? (bool) $request->get('sponsored') : null,
            inStock: $request->has('in_stock') ? (bool) $request->get('in_stock') : null,
            hasDiscount: $request->has('has_discount') ? (bool) $request->get('has_discount') : null,
            minRating: $request->get('min_rating'),
            location: null,
            locationStrict: false,
            confidence: 0.5,
            source: empty($searchQuery) ? 'manual' : 'fallback',
        );
    }

    /**
     * Calculate server-side confidence score
     */
    protected function calculateConfidence(array $aiResult): float
    {
        $score = 0.0;
        $maxScore = 0.0;

        // Search term presence (required)
        if (!empty($aiResult['search'])) {
            $score += 0.3;
        }
        $maxScore += 0.3;

        // Price range validity
        if (isset($aiResult['min_price']) || isset($aiResult['max_price'])) {
            $minPrice = $aiResult['min_price'] ?? 0;
            $maxPrice = $aiResult['max_price'] ?? PHP_FLOAT_MAX;
            
            if ($minPrice >= 0 && $maxPrice > $minPrice && $maxPrice < 100000000) {
                $score += 0.2;
            }
        }
        $maxScore += 0.2;

        // Category resolution success
        if (!empty($aiResult['category'])) {
            $categoryId = $this->resolveCategoryId($aiResult['category']);
            if ($categoryId !== null) {
                $score += 0.2;
            }
        }
        $maxScore += 0.2;

        // Brand resolution success
        if (!empty($aiResult['brand'])) {
            $brand = $this->resolveBrand($aiResult['brand']);
            if ($brand !== null) {
                $score += 0.15;
            }
        }
        $maxScore += 0.15;

        // Rating validity
        if (isset($aiResult['min_rating'])) {
            $rating = (int) $aiResult['min_rating'];
            if ($rating >= 1 && $rating <= 5) {
                $score += 0.15;
            }
        }
        $maxScore += 0.15;

        return $maxScore > 0 ? min(1.0, $score / $maxScore) : 0.0;
    }

    /**
     * Resolve category name to ID
     */
    protected function resolveCategoryId(?string $categoryName, ?int $manualCategoryId = null): ?int
    {
        if ($manualCategoryId) {
            return $manualCategoryId;
        }

        if (empty($categoryName)) {
            return null;
        }

        $category = \App\Models\ProductCategory::where('name', 'like', '%' . $categoryName . '%')
            ->orWhere('slug', 'like', '%' . $categoryName . '%')
            ->first();

        return $category?->id;
    }

    /**
     * Resolve brand name
     */
    protected function resolveBrand(?string $brandName, ?string $manualBrand = null): ?string
    {
        if ($manualBrand) {
            return $manualBrand;
        }

        if (empty($brandName)) {
            return null;
        }

        // Validate brand exists in vendors
        $exists = \App\Models\Vendor::where('store_name', 'like', '%' . $brandName . '%')
            ->where('status', 'active')
            ->exists();

        return $exists ? $brandName : null;
    }

    /**
     * Normalize and validate price range
     */
    protected function normalizePriceRange(
        ?float $minPrice1 = null,
        ?float $maxPrice1 = null,
        ?float $minPrice2 = null,
        ?float $maxPrice2 = null
    ): array {
        $minPrice = $minPrice1 ?? $minPrice2;
        $maxPrice = $maxPrice1 ?? $maxPrice2;

        // Validate min < max
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            $minPrice = null;
            $maxPrice = null;
        }

        // Ensure positive values
        if ($minPrice !== null && $minPrice < 0) {
            $minPrice = null;
        }
        if ($maxPrice !== null && $maxPrice < 0) {
            $maxPrice = null;
        }

        // Cap maximum at reasonable value
        if ($maxPrice !== null && $maxPrice > 100000000) {
            $maxPrice = null;
        }

        return [
            'min' => $minPrice,
            'max' => $maxPrice,
        ];
    }
}

