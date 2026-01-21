<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BannerSlotPricing extends Model
{
    protected $fillable = [
        'banner_slot_id',
        'duration_days',
        'price',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function bannerSlot(): BelongsTo
    {
        return $this->belongsTo(BannerSlot::class);
    }
}

