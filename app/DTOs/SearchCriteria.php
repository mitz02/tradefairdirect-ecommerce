<?php

namespace App\DTOs;

class SearchCriteria
{
    public function __construct(
        public readonly ?string $searchTerm = null,
        public readonly ?int $categoryId = null,
        public readonly ?string $sectionSlug = null,
        public readonly ?float $minPrice = null,
        public readonly ?float $maxPrice = null,
        public readonly ?int $vendorId = null,
        public readonly ?string $brand = null,
        public readonly ?string $productType = null,
        public readonly ?bool $featured = null,
        public readonly ?bool $sponsored = null,
        public readonly ?bool $inStock = null,
        public readonly ?bool $hasDiscount = null,
        public readonly ?int $minRating = null,
        public readonly ?string $location = null,
        public readonly bool $locationStrict = false,
        public readonly float $confidence = 0.0,
        public readonly string $source = 'manual', // 'manual', 'ai', 'fallback'
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'search' => $this->searchTerm,
            'category' => $this->categoryId,
            'section' => $this->sectionSlug,
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'vendor_id' => $this->vendorId,
            'brand' => $this->brand,
            'type' => $this->productType,
            'featured' => $this->featured,
            'in_stock' => $this->inStock,
            'has_discount' => $this->hasDiscount,
            'min_rating' => $this->minRating,
            'location' => $this->location,
            'location_strict' => $this->locationStrict,
        ], fn($value) => $value !== null && $value !== false);
    }

    public function hasFilters(): bool
    {
        return $this->categoryId !== null
            || $this->sectionSlug !== null
            || $this->minPrice !== null
            || $this->maxPrice !== null
            || $this->vendorId !== null
            || $this->brand !== null
            || $this->productType !== null
            || $this->featured !== null
            || $this->sponsored !== null
            || $this->inStock !== null
            || $this->hasDiscount !== null
            || $this->minRating !== null;
    }
}

