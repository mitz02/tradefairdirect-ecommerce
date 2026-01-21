<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BannerSlot extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'desktop_width_min',
        'desktop_width_max',
        'desktop_height_min',
        'desktop_height_max',
        'mobile_width_min',
        'mobile_width_max',
        'mobile_height_min',
        'mobile_height_max',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function pricings(): HasMany
    {
        return $this->hasMany(BannerSlotPricing::class);
    }

    public function vendorBanners(): HasMany
    {
        return $this->hasMany(VendorBanner::class);
    }
}

