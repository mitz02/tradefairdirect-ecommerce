<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorShippingMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'zone_id',
        'name',
        'type', // 'flat_rate', 'free_shipping', 'local_pickup'
        'cost',
        'min_order',
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'min_order' => 'decimal:2',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(VendorShippingZone::class, 'zone_id');
    }
}

