<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class HomepageSection extends Model
{
    public const SECTION_TYPE_PRODUCTS = 'products';
    public const SECTION_TYPE_ADVERT = 'advert_banner';

    public const ADVERT_LAYOUT_ONE_COLUMN = 'one_column';
    public const ADVERT_LAYOUT_TWO_COLUMN = 'two_column';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'is_active',
        'sort_order',
        'layout',        // 'featured' (slider) | 'trending' (grid) – for products sections
        'section_type',  // 'products' | 'advert_banner'
        'advert_layout',  // 'one_column' | 'two_column' (when section_type = advert_banner)
        'icon',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(VendorProduct::class, 'homepage_section_products', 'homepage_section_id', 'product_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * Banners assigned to this section (for advert_banner sections).
     * Pivot position: 'single' (one_column) | 'left' | 'right' (two_column).
     */
    public function sectionBanners(): BelongsToMany
    {
        return $this->belongsToMany(VendorBanner::class, 'homepage_section_banners', 'homepage_section_id', 'vendor_banner_id')
            ->withPivot('position', 'sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }
}
