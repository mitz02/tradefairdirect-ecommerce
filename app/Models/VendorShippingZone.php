<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorShippingZone extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'name',
        'regions',
    ];

    protected $casts = [
        'regions' => 'array',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function methods(): HasMany
    {
        return $this->hasMany(VendorShippingMethod::class, 'zone_id');
    }
}

