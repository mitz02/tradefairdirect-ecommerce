<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class VendorBanner extends Model
{
    protected $fillable = [
        'vendor_id',
        'banner_slot_id',
        'product_id',
        'title',
        'subtitle',
        'discount',
        'brand',
        'button_text',
        'button_link',
        'desktop_image',
        'mobile_image',
        'duration_days',
        'price',
        'starts_at',
        'ends_at',
        'status',
        'payment_status',
        'transaction_id',
        'payment_method',
        'admin_note',
        'settings',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'price' => 'decimal:2',
        'settings' => 'array',
    ];

    public function bannerSlot(): BelongsTo
    {
        return $this->belongsTo(BannerSlot::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }

    public function scopeActive($query)
    {
        $now = Carbon::now();
        return $query
            ->where('status', 'approved')
            ->where('payment_status', 'paid')
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }
}

