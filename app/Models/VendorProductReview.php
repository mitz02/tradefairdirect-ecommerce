<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorProductReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'buyer_id',
        'order_id',
        'rating',
        'title',
        'comment',
        'is_approved',
        'is_verified_purchase',
        'images',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_approved' => 'boolean',
        'is_verified_purchase' => 'boolean',
        'images' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Buyer\BuyerOrder::class, 'order_id');
    }
}
