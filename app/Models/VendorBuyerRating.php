<?php

namespace App\Models;

use App\Models\Buyer\BuyerOrder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorBuyerRating extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'buyer_id',
        'order_id',
        'rating',
        'review',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(BuyerOrder::class, 'order_id');
    }
}
