<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'name',
        'slug',
        'description',
        'short_description',
        'type', // 'simple', 'variable', or 'virtual'
        'price',
        'sale_price',
        'stock_quantity',
        'sku',
        'status', // 'draft', 'pending', 'active', 'inactive'
        'approval_status', // 'pending', 'approved', 'rejected'
        'rejection_reason',
        'approved_by',
        'approved_at',
        'featured',
        'is_top_product',
        'allow_reviews',
        'images',
        'meta_title',
        'meta_description',
        // Weight and dimensions
        'weight',
        'weight_unit',
        'length',
        'width',
        'height',
        'dimension_unit',
        'delivery_calculation_method',
        // Digital product fields
        'is_digital',
        'digital_file_path',
        'digital_file_name',
        'digital_file_size',
        'digital_file_mime_type',
        'download_limit',
        'download_count',
    ];

    protected $casts = [
        'images' => 'array',
        'featured' => 'boolean',
        'is_top_product' => 'boolean',
        'allow_reviews' => 'boolean',
        'is_digital' => 'boolean',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'weight' => 'decimal:2',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(VendorProductCategory::class, 'product_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(VendorOrderItem::class, 'product_id');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(VendorProductTag::class, 'product_id');
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(VendorProductAttribute::class, 'product_id');
    }

    public function variations(): HasMany
    {
        return $this->hasMany(VendorProductVariation::class, 'product_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(VendorProductReview::class, 'product_id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(ProductPromotion::class, 'product_id');
    }

    public function sponsoredProducts(): HasMany
    {
        return $this->hasMany(SponsoredProduct::class, 'product_id');
    }

    public function activeSponsored(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SponsoredProduct::class, 'product_id')
            ->where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->where(function ($q) {
                $q->where('approval_status', 'approved')
                    ->orWhereNull('approval_status')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('created_by')->whereNull('vendor_id');
                    });
            });
    }

    public function activePromotion()
    {
        return $this->hasOne(ProductPromotion::class, 'product_id')
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now());
    }

    public function flashSales(): HasMany
    {
        return $this->hasMany(FlashSale::class, 'product_id');
    }

    /**
     * Get flash sale products (admin-created flash sales) for this product
     */
    public function flashSaleProducts()
    {
        return $this->hasMany(FlashSaleProduct::class, 'product_id');
    }

    /**
     * Get admin-created flash sales for this product (through flash_sale_products)
     */
    public function adminFlashSales()
    {
        return $this->hasMany(FlashSaleProduct::class, 'product_id')
            ->with('flashSale')
            ->whereHas('flashSale', function($query) {
                $query->where('created_by_type', 'admin');
            });
    }

    public function activeFlashSale()
    {
        return $this->hasOne(FlashSale::class, 'product_id')
            ->where('status', 'active')
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->whereRaw('quantity_sold < quantity_allocated');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /**
     * Get full URL for the first product image. Handles string path, array with url/path, or full URL.
     */
    public function getFirstImageUrl(): ?string
    {
        $images = $this->images;
        if (!$images) {
            return null;
        }
        if (is_string($images)) {
            $images = @json_decode($images, true) ?: [];
        }
        if (!is_array($images) || count($images) === 0) {
            return null;
        }
        $first = $images[0];
        $path = null;
        if (is_string($first)) {
            $path = $first;
        } elseif (is_array($first)) {
            $path = $first['url'] ?? $first['path'] ?? $first['src'] ?? ($first[0] ?? null);
        }
        if ($path === null || $path === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $path = ltrim($path, '/');
        if (str_starts_with($path, 'storage/')) {
            return asset($path);
        }
        return asset('storage/' . $path);
    }

    /**
     * Get formatted dimensions string
     */
    public function getFormattedDimensionsAttribute(): ?string
    {
        if (!$this->length || !$this->width || !$this->height) {
            return null;
        }
        return "{$this->length}{$this->dimension_unit}x{$this->width}{$this->dimension_unit}x{$this->height}{$this->dimension_unit}";
    }

    /**
     * Check if product is currently promoted
     */
    public function isPromoted(): bool
    {
        return $this->activePromotion()->exists();
    }

    /**
     * Scope to get only approved products
     */
    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    /**
     * Scope to get pending products
     */
    public function scopePending($query)
    {
        return $query->where('approval_status', 'pending');
    }

    /**
     * Scope to get rejected products
     */
    public function scopeRejected($query)
    {
        return $query->where('approval_status', 'rejected');
    }

    /**
     * Scope to get products visible to buyers (approved and active)
     */
    public function scopeVisibleToBuyers($query)
    {
        return $query->where('approval_status', 'approved')
                     ->whereIn('status', ['active', 'published']);
    }
}

