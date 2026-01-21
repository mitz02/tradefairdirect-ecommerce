<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorProductVariation extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'attributes', // JSON object
        'price',
        'sale_price',
        'stock_quantity',
        'sku',
        'image',
        'status', // 'active' or 'inactive'
    ];

    protected $casts = [
        'attributes' => 'array',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }
}

