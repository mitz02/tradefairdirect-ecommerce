<?php

namespace App\Models\Buyer;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerRating extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'order_id',
        'vendor_id',
        'logistics_provider_id',
        'rating_type',
        'rating',
        'review',
        'media',
        'is_verified_purchase',
        'is_visible',
    ];

    protected $casts = [
        'rating' => 'integer',
        'media' => 'array',
        'is_verified_purchase' => 'boolean',
        'is_visible' => 'boolean',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(BuyerOrder::class, 'order_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function logisticsProvider(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'logistics_provider_id');
    }
}
