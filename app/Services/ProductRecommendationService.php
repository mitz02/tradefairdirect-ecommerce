<?php

namespace App\Services;

use App\Models\Buyer\BuyerCart;
use App\Models\Buyer\BuyerOrderItem;
use App\Models\Buyer\BuyerProductHistory;
use App\Models\SponsoredProduct;
use App\Models\VendorProduct;
use Illuminate\Support\Collection;

class ProductRecommendationService
{
    /**
     * Get recommendations for guests based on cart product IDs (from cookie) + popular products.
     */
    public function forGuest(array $cartProductIds = [], ?int $excludeProductId = null, int $limit = 12): Collection
    {
        $excludeIds = array_filter(array_merge($excludeProductId ? [$excludeProductId] : [], $cartProductIds));
        $result = collect();

        if (!empty($cartProductIds)) {
            $products = VendorProduct::visibleToBuyers()
                ->whereIn('id', $cartProductIds)
                ->with('categories')
                ->get();
            $categoryIds = $products->flatMap(fn ($p) => $p->categories->pluck('category_id'))->unique()->filter()->toArray();

            if (!empty($categoryIds)) {
                $similar = VendorProduct::visibleToBuyers()
                    ->whereNotIn('id', $excludeIds)
                    ->whereHas('categories', fn ($q) => $q->whereIn('category_id', $categoryIds))
                    ->with(['vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')])
                    ->latest('created_at')
                    ->limit((int) ceil($limit * 0.5))
                    ->get()
                    ->map(fn ($p) => $this->formatProduct($p));
                $result = $result->concat($similar)->unique('id');
            }
        }

        $needed = max(0, $limit - $result->count());
        if ($needed > 0) {
            $popular = $this->popular(array_merge($excludeIds, $result->pluck('id')->toArray()), $needed);
            $result = $result->concat($popular)->unique('id')->take($limit);
        }
        return $result;
    }

    /**
     * Get personalized recommendations for a user (or popular products for guests).
     * Uses: browsing history, cart, favorites, order history.
     */
    public function forUser(?int $buyerId, ?int $excludeProductId = null, int $limit = 12): Collection
    {
        $excludeIds = $excludeProductId ? [$excludeProductId] : [];

        $combined = collect();

        if ($buyerId) {
            // Strategy 1: Products similar to recently viewed (category-based)
            $fromHistory = $this->fromBrowsingHistory($buyerId, $excludeIds, (int) ceil($limit * 0.4));
            $excludeIds = array_merge($excludeIds, $fromHistory->pluck('id')->toArray());

            // Strategy 2: Products similar to cart items (category-based)
            $fromCart = $this->fromCart($buyerId, $excludeIds, (int) ceil($limit * 0.3));
            $excludeIds = array_merge($excludeIds, $fromCart->pluck('id')->toArray());

            // Strategy 3: Frequently bought together (order co-occurrence)
            $fromOrders = $this->fromOrderHistory($buyerId, $excludeIds, (int) ceil($limit * 0.3));
            $excludeIds = array_merge($excludeIds, $fromOrders->pluck('id')->toArray());

            // Strategy 4: Products from same vendor as favorites
            $fromFavorites = $this->fromFavorites($buyerId, $excludeIds, (int) ceil($limit * 0.2));

            $combined = $fromHistory
                ->concat($fromCart)
                ->concat($fromOrders)
                ->concat($fromFavorites)
                ->unique('id')
                ->take($limit);

            if ($combined->count() >= $limit) {
                return $combined;
            }
        }

        // Fallback: popular products (most viewed, most ordered)
        $needed = max(0, $limit - $combined->count());
        if ($needed > 0) {
            $popular = $this->popular(array_merge($excludeIds, $combined->pluck('id')->toArray()), $needed);
            $combined = $combined->concat($popular)->unique('id')->take($limit);
        }
        return $combined;
    }

    /**
     * Get products similar to a given product (same category, same vendor).
     */
    public function forProduct(int $productId, int $limit = 8, bool $includeSponsored = true): Collection
    {
        $product = VendorProduct::visibleToBuyers()
            ->with(['categories', 'vendor'])
            ->find($productId);

        if (!$product) {
            return collect();
        }

        $categoryIds = $product->categories->pluck('category_id')->filter()->toArray();
        $vendorId = $product->vendor_id;

        // Same category, different product
        $similarQuery = VendorProduct::visibleToBuyers()
            ->where('id', '!=', $productId)
            ->with(['vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')]);

        if (!empty($categoryIds)) {
            $similarQuery->whereHas('categories', fn ($q) => $q->whereIn('category_id', $categoryIds));
        }

        $similar = $similarQuery
            ->when($vendorId, fn ($q) => $q->orderByRaw("CASE WHEN vendor_id = " . (int) $vendorId . " THEN 0 ELSE 1 END"))
            ->latest('created_at')
            ->limit($limit * 2) // Over-fetch to allow mixing with sponsored
            ->get();

        $result = collect();
        $seenIds = [$productId];

        // Optionally prepend sponsored products (up to 4)
        if ($includeSponsored) {
            $sponsored = $this->getSponsoredProducts(4, $productId);
            foreach ($sponsored as $sp) {
                $result->push($sp);
                $seenIds[] = $sp['id'];
            }
        }

        foreach ($similar as $p) {
            if (in_array($p->id, $seenIds) || $result->count() >= $limit) {
                continue;
            }
            $result->push($this->formatProduct($p));
            $seenIds[] = $p->id;
        }

        return $result->take($limit);
    }

    /**
     * Get popular products (most viewed + most ordered).
     */
    public function popular(array $excludeIds = [], int $limit = 12): Collection
    {
        $excludeIds = array_filter($excludeIds);

        // Products with most views (from buyer_product_histories)
        $viewedProductIds = \DB::table('buyer_product_histories')
            ->select('product_id', \DB::raw('COUNT(*) as view_count'))
            ->where('viewed_at', '>=', now()->subDays(30))
            ->groupBy('product_id')
            ->orderByDesc('view_count')
            ->limit(50)
            ->pluck('product_id')
            ->toArray();

        // Products with most orders (from buyer_order_items)
        $orderedProductIds = \DB::table('buyer_order_items')
            ->join('buyer_orders', 'buyer_order_items.order_id', '=', 'buyer_orders.id')
            ->select('buyer_order_items.product_id', \DB::raw('SUM(buyer_order_items.quantity) as order_count'))
            ->where('buyer_orders.created_at', '>=', now()->subDays(60))
            ->whereNotIn('buyer_orders.status', ['cancelled'])
            ->groupBy('buyer_order_items.product_id')
            ->orderByDesc('order_count')
            ->limit(50)
            ->pluck('product_id')
            ->toArray();

        $combinedIds = array_unique(array_merge($viewedProductIds, $orderedProductIds));
        $combinedIds = array_diff($combinedIds, $excludeIds);
        $combinedIds = array_values($combinedIds);

        if (empty($combinedIds)) {
            return VendorProduct::visibleToBuyers()
                ->whereNotIn('id', $excludeIds)
                ->with(['vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')])
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn ($p) => $this->formatProduct($p));
        }

        $order = implode(',', array_map('intval', $combinedIds));
        return VendorProduct::visibleToBuyers()
            ->whereIn('id', $combinedIds)
            ->with(['vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')])
            ->orderByRaw("FIELD(id, {$order})")
            ->limit($limit)
            ->get()
            ->map(fn ($p) => $this->formatProduct($p));
    }

    protected function fromBrowsingHistory(int $buyerId, array $excludeIds, int $limit): Collection
    {
        $viewedIds = BuyerProductHistory::where('buyer_id', $buyerId)
            ->where('viewed_at', '>=', now()->subDays(14))
            ->orderByDesc('viewed_at')
            ->limit(20)
            ->pluck('product_id')
            ->unique()
            ->filter(fn ($id) => !in_array($id, $excludeIds))
            ->values()
            ->toArray();

        if (empty($viewedIds)) {
            return collect();
        }

        $products = VendorProduct::visibleToBuyers()
            ->whereIn('id', $viewedIds)
            ->with(['categories', 'vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')])
            ->get();

        $categoryIds = $products->flatMap(fn ($p) => $p->categories->pluck('category_id'))->unique()->filter()->toArray();

        if (empty($categoryIds)) {
            return collect();
        }

        return VendorProduct::visibleToBuyers()
            ->whereNotIn('id', array_merge($excludeIds, $viewedIds))
            ->whereHas('categories', fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->with(['vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')])
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(fn ($p) => $this->formatProduct($p));
    }

    protected function fromCart(int $buyerId, array $excludeIds, int $limit): Collection
    {
        $cartProductIds = BuyerCart::where('buyer_id', $buyerId)
            ->pluck('product_id')
            ->unique()
            ->filter(fn ($id) => !in_array($id, $excludeIds))
            ->values()
            ->toArray();

        if (empty($cartProductIds)) {
            return collect();
        }

        $products = VendorProduct::visibleToBuyers()
            ->whereIn('id', $cartProductIds)
            ->with('categories')
            ->get();

        $categoryIds = $products->flatMap(fn ($p) => $p->categories->pluck('category_id'))->unique()->filter()->toArray();

        if (empty($categoryIds)) {
            return collect();
        }

        return VendorProduct::visibleToBuyers()
            ->whereNotIn('id', array_merge($excludeIds, $cartProductIds))
            ->whereHas('categories', fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->with(['vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')])
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(fn ($p) => $this->formatProduct($p));
    }

    protected function fromOrderHistory(int $buyerId, array $excludeIds, int $limit): Collection
    {
        $orderIds = \DB::table('buyer_orders')
            ->where('buyer_id', $buyerId)
            ->whereNotIn('status', ['cancelled'])
            ->where('created_at', '>=', now()->subDays(90))
            ->pluck('id');

        if ($orderIds->isEmpty()) {
            return collect();
        }

        $purchasedProductIds = BuyerOrderItem::whereIn('order_id', $orderIds)
            ->pluck('product_id')
            ->unique()
            ->filter(fn ($id) => !in_array($id, $excludeIds))
            ->values()
            ->toArray();

        if (empty($purchasedProductIds)) {
            return collect();
        }

        $products = VendorProduct::visibleToBuyers()
            ->whereIn('id', $purchasedProductIds)
            ->with('categories')
            ->get();

        $categoryIds = $products->flatMap(fn ($p) => $p->categories->pluck('category_id'))->unique()->filter()->toArray();

        if (empty($categoryIds)) {
            return collect();
        }

        return VendorProduct::visibleToBuyers()
            ->whereNotIn('id', array_merge($excludeIds, $purchasedProductIds))
            ->whereHas('categories', fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->with(['vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')])
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(fn ($p) => $this->formatProduct($p));
    }

    protected function fromFavorites(int $buyerId, array $excludeIds, int $limit): Collection
    {
        $favoriteProductIds = \DB::table('buyer_favorites')
            ->where('buyer_id', $buyerId)
            ->pluck('product_id')
            ->unique()
            ->filter(fn ($id) => !in_array($id, $excludeIds))
            ->values()
            ->toArray();

        if (empty($favoriteProductIds)) {
            return collect();
        }

        $products = VendorProduct::visibleToBuyers()
            ->whereIn('id', $favoriteProductIds)
            ->with('vendor')
            ->get();

        $vendorIds = $products->pluck('vendor_id')->unique()->filter()->toArray();

        if (empty($vendorIds)) {
            return collect();
        }

        return VendorProduct::visibleToBuyers()
            ->whereNotIn('id', array_merge($excludeIds, $favoriteProductIds))
            ->whereIn('vendor_id', $vendorIds)
            ->with(['vendor', 'activeSponsored', 'variations' => fn ($q) => $q->where('status', 'active')])
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(fn ($p) => $this->formatProduct($p));
    }

    /**
     * Get formatted sponsored products for display.
     */
    public function getSponsoredProducts(int $limit = 12, ?int $excludeProductId = null): array
    {
        $query = SponsoredProduct::currentlyActive()
            ->orderBy('position')
            ->orderBy('created_at', 'desc')
            ->with(['product.vendor', 'product.variations' => fn ($q) => $q->where('status', 'active')])
            ->limit($limit * 2);

        if ($excludeProductId) {
            $query->where('product_id', '!=', $excludeProductId);
        }

        $sponsoredRecords = $query->get();
        $result = [];

        foreach ($sponsoredRecords as $sp) {
            $product = $sp->product;
            if (!$product || $product->approval_status !== 'approved' || !in_array($product->status, ['active', 'published'])) {
                continue;
            }
            if (count($result) >= $limit) {
                break;
            }
            $result[] = $this->formatSponsoredProduct($sp);
        }

        return $result;
    }

    protected function formatProduct(VendorProduct $product): array
    {
        $priceData = $this->getProductPriceData($product);
        $firstImage = $product->getFirstImageUrl();
        if ($firstImage && !str_starts_with($firstImage, 'http') && !str_starts_with($firstImage, '/')) {
            $firstImage = '/storage/' . $firstImage;
        }

        $data = [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'price_display' => $priceData['display'],
            'price_min' => $priceData['min'],
            'price_max' => $priceData['max'],
            'image' => $firstImage ?: '/placeholder-product.jpg',
            'images' => $product->images ?? [],
            'vendor' => [
                'id' => $product->vendor->id ?? null,
                'store_name' => $product->vendor->store_name ?? 'N/A',
            ],
            'is_sponsored' => false,
        ];

        if ($product->relationLoaded('activeSponsored') && $product->activeSponsored) {
            $data['is_sponsored'] = true;
            $data['sponsored_id'] = $product->activeSponsored->id;
        }

        return $data;
    }

    protected function formatSponsoredProduct(SponsoredProduct $sp): array
    {
        $product = $sp->product;
        $priceData = $this->getProductPriceData($product);
        $firstImage = $product->getFirstImageUrl();
        if ($firstImage && !str_starts_with($firstImage, 'http') && !str_starts_with($firstImage, '/')) {
            $firstImage = '/storage/' . $firstImage;
        }

        return [
            'id' => $product->id,
            'sponsored_id' => $sp->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'price_display' => $priceData['display'],
            'price_min' => $priceData['min'],
            'price_max' => $priceData['max'],
            'image' => $firstImage ?: '/placeholder-product.jpg',
            'images' => $product->images ?? [],
            'vendor' => [
                'id' => $product->vendor->id ?? null,
                'store_name' => $product->vendor->store_name ?? 'N/A',
            ],
            'is_sponsored' => true,
        ];
    }

    protected function getProductPriceData($product): array
    {
        if ($product->type === 'variable' && $product->variations && $product->variations->count() > 0) {
            $prices = $product->variations->map(fn ($v) => $v->sale_price ?? $v->price)->filter()->sort()->values();
            if ($prices->count() > 0) {
                return [
                    'display' => $prices->first() == $prices->last() ? 'single' : 'range',
                    'min' => $prices->first(),
                    'max' => $prices->last(),
                ];
            }
        }
        $price = $product->sale_price ?? $product->price;
        return ['display' => 'single', 'min' => $price, 'max' => $price];
    }
}
