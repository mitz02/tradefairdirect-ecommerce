<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'monthly_price',
        'product_limit',
        'is_active',
        'sort_order',
        'features',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'product_limit' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'features' => 'array',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(VendorSubscription::class, 'package_id');
    }

    public function activeSubscriptions(): HasMany
    {
        return $this->hasMany(VendorSubscription::class, 'package_id')
            ->where('status', 'active')
            ->where('expires_at', '>', now());
    }
}
