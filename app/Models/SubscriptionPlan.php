<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'period',
        'features',
        'product_limit',
        'advanced_analytics',
        'priority_support',
        'dedicated_manager',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'features' => 'array',
        'advanced_analytics' => 'boolean',
        'priority_support' => 'boolean',
        'dedicated_manager' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(VendorSubscription::class, 'subscription_plan_id');
    }

    public function getFeaturesArrayAttribute()
    {
        if (is_array($this->features)) {
            return $this->features;
        }
        
        // Build features array from boolean fields
        $features = [];
        if ($this->product_limit) {
            $features[] = [
                'name' => $this->product_limit === null ? 'Unlimited Product Listings' : "{$this->product_limit} Product Listings",
                'included' => true
            ];
        } else {
            $features[] = ['name' => 'Unlimited Product Listings', 'included' => true];
        }
        
        $features[] = [
            'name' => $this->advanced_analytics ? 'Advanced Analytics' : 'Basic Analytics',
            'included' => true
        ];
        
        $features[] = [
            'name' => $this->priority_support ? 'Priority Support' : 'Standard Support',
            'included' => true
        ];
        
        $features[] = [
            'name' => 'Dedicated Account Manager',
            'included' => $this->dedicated_manager
        ];
        
        return $features;
    }
}
