<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorCoupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'code',
        'discount_type', // 'percentage' or 'fixed'
        'value',
        'minimum_amount',
        'maximum_discount',
        'usage_limit',
        'used_count',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'minimum_amount' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    /**
     * Check if coupon is platform-wide (admin coupon)
     */
    public function isPlatformWide(): bool
    {
        return $this->vendor_id === null;
    }

    /**
     * Check if coupon is vendor-specific
     */
    public function isVendorSpecific(): bool
    {
        return $this->vendor_id !== null;
    }
}

