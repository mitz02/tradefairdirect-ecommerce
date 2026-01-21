<?php

namespace App\Models\Buyer;

use App\Models\VendorProduct;
use App\Models\VendorProductVariation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerCart extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'product_id',
        'variation_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(VendorProductVariation::class, 'variation_id');
    }
}
