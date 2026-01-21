<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorProductAttribute extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'type', // 'select', 'color', 'image', 'text'
        'options', // JSON array
        'used_for_variations',
        'visible',
    ];

    protected $casts = [
        'options' => 'array',
        'used_for_variations' => 'boolean',
        'visible' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }
}

