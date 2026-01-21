<?php

namespace App\Services\Search;

use App\DTOs\SearchCriteria;
use App\Models\VendorProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ProductQueryBuilder
{
    /**
     * Build product query from search criteria
     */
    public function build(SearchCriteria $criteria): Builder
    {
        $query = VendorProduct::query()
            ->where('vendor_products.approval_status', 'approved')
            ->whereIn('vendor_products.status', ['active', 'published'])
            ->leftJoin('product_promotions', function ($join) {
                $join->on('vendor_products.id', '=', 'product_promotions.product_id')
                     ->where('product_promotions.status', 'active')
                     ->where('product_promotions.starts_at', '<=', now())
                     ->where('product_promotions.ends_at', '>=', now());
            })
            ->select('vendor_products.*')
            ->with(['vendor', 'categories.category', 'activePromotion', 'variations' => function ($q) {
                $q->where('status', 'active');
            }]);

        // Apply search term
        if ($criteria->searchTerm) {
            $query->where(function ($q) use ($criteria) {
                $q->where('vendor_products.name', 'like', '%' . $criteria->searchTerm . '%')
                  ->orWhere('vendor_products.description', 'like', '%' . $criteria->searchTerm . '%')
                  ->orWhere('vendor_products.sku', 'like', '%' . $criteria->searchTerm . '%');
            });
        }

        // Apply category filter
        if ($criteria->categoryId) {
            $query->whereHas('categories', function ($q) use ($criteria) {
                $q->where('category_id', $criteria->categoryId);
            });
        }

        // Apply price range
        if ($criteria->minPrice !== null) {
            $query->where(function ($q) use ($criteria) {
                $q->where('vendor_products.price', '>=', $criteria->minPrice)
                  ->orWhere('vendor_products.sale_price', '>=', $criteria->minPrice);
            });
        }
        if ($criteria->maxPrice !== null) {
            $query->where(function ($q) use ($criteria) {
                $q->where('vendor_products.price', '<=', $criteria->maxPrice)
                  ->orWhere('vendor_products.sale_price', '<=', $criteria->maxPrice);
            });
        }

        // Apply vendor filter
        if ($criteria->vendorId) {
            $query->where('vendor_products.vendor_id', $criteria->vendorId);
        }

        // Apply brand filter
        if ($criteria->brand) {
            $query->whereHas('vendor', function ($q) use ($criteria) {
                $q->where('store_name', 'like', '%' . $criteria->brand . '%');
            });
        }

        // Apply product type filter
        if ($criteria->productType) {
            $query->where('vendor_products.type', $criteria->productType);
        }

        // Apply featured filter
        if ($criteria->featured !== null) {
            $query->where('vendor_products.featured', $criteria->featured);
        }

        // Apply stock filter
        if ($criteria->inStock !== null) {
            $query->where(function ($q) {
                $q->where('vendor_products.stock_quantity', '>', 0)
                  ->orWhere('vendor_products.manage_stock', '=', false);
            });
        }

        // Apply discount filter
        if ($criteria->hasDiscount !== null) {
            $query->whereNotNull('vendor_products.sale_price')
                  ->whereColumn('vendor_products.sale_price', '<', 'vendor_products.price');
        }

        // Apply rating filter
        if ($criteria->minRating) {
            $query->whereHas('reviews', function ($q) use ($criteria) {
                $q->selectRaw('vendor_product_reviews.product_id, AVG(vendor_product_reviews.rating) as avg_rating')
                  ->where('vendor_product_reviews.is_approved', true)
                  ->groupBy('vendor_product_reviews.product_id')
                  ->havingRaw('AVG(vendor_product_reviews.rating) >= ?', [$criteria->minRating]);
            });
        }

        // Apply location-based soft ranking (not filtering)
        if ($criteria->location && !$criteria->locationStrict) {
            $this->applyLocationRanking($query, $criteria->location);
        }

        return $query;
    }

    /**
     * Apply location-based soft ranking (boosts products from matching locations)
     */
    protected function applyLocationRanking(Builder $query, string $location): void
    {
        // Add a location match score as a subquery
        // This boosts products from vendors in the specified location
        // Uses vendor business address or store description for location matching
        $locationPattern = '%' . strtolower($location) . '%';
        
        $query->addSelect([
            DB::raw("CASE 
                WHEN LOWER(vendors.kyc_business_address) LIKE ? 
                    OR LOWER(vendors.store_description) LIKE ?
                    OR LOWER(vendors.store_name) LIKE ?
                THEN 1 
                ELSE 0 
            END as location_match_score"),
        ])
        ->leftJoin('vendors', 'vendor_products.vendor_id', '=', 'vendors.id')
        ->addBinding([$locationPattern, $locationPattern, $locationPattern], 'select');

        // Note: Sorting by location_match_score will be handled in applySorting
    }

    /**
     * Apply sorting to query
     */
    public function applySorting(Builder $query, string $sortBy = 'newest', ?string $location = null): Builder
    {
        // Always prioritize promoted products first
        $promotedOrder = 'CASE WHEN product_promotions.id IS NOT NULL THEN 0 ELSE 1 END';

        // If location ranking was applied, prioritize location matches first
        if ($location) {
            $query->orderByRaw('location_match_score DESC');
        }

        switch ($sortBy) {
            case 'price_low':
                $query->orderByRaw($promotedOrder)
                      ->orderByRaw('COALESCE(vendor_products.sale_price, vendor_products.price) ASC');
                break;
            case 'price_high':
                $query->orderByRaw($promotedOrder)
                      ->orderByRaw('COALESCE(vendor_products.sale_price, vendor_products.price) DESC');
                break;
            case 'name_asc':
                $query->orderByRaw($promotedOrder)
                      ->orderBy('vendor_products.name', 'asc');
                break;
            case 'name_desc':
                $query->orderByRaw($promotedOrder)
                      ->orderBy('vendor_products.name', 'desc');
                break;
            case 'rating':
                $query->addSelect([
                    DB::raw('(SELECT COALESCE(AVG(rating), 0) FROM vendor_product_reviews WHERE vendor_product_reviews.product_id = vendor_products.id AND vendor_product_reviews.is_approved = 1) as avg_rating')
                ])
                ->orderByRaw($promotedOrder)
                ->orderByRaw('avg_rating DESC');
                break;
            case 'newest':
            default:
                $query->orderByRaw($promotedOrder)
                      ->latest('vendor_products.created_at');
                break;
        }

        return $query;
    }
}

