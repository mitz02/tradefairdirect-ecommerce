<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingSetting extends Model
{
    protected $fillable = [
        'shop_name',
        'shop_address',
        'shop_latitude',
        'shop_longitude',
        'base_shipping_fee',
        'price_per_km',
        'price_per_kg',
        'max_delivery_radius_km',
        'free_delivery_radius_km',
        'shipping_enabled',
        'estimated_delivery_days_min',
        'estimated_delivery_days_max',
        'tax_percentage',
    ];

    protected $casts = [
        'shop_latitude' => 'decimal:8',
        'shop_longitude' => 'decimal:8',
        'base_shipping_fee' => 'decimal:2',
        'price_per_km' => 'decimal:2',
        'price_per_kg' => 'decimal:2',
        'max_delivery_radius_km' => 'decimal:2',
        'free_delivery_radius_km' => 'decimal:2',
        'shipping_enabled' => 'boolean',
        'tax_percentage' => 'decimal:2',
    ];

    /**
     * Get the singleton shipping settings instance
     */
    public static function get(): self
    {
        $setting = self::first();
        if (!$setting) {
            $setting = self::create([
                'shop_name' => 'iMart Shop',
                'shop_address' => 'Lagos, Nigeria',
                'shop_latitude' => 6.4666,
                'shop_longitude' => 3.2533,
                'base_shipping_fee' => 500,
                'price_per_km' => 50,
                'max_delivery_radius_km' => 100,
                'shipping_enabled' => true,
                'estimated_delivery_days_min' => 1,
                'estimated_delivery_days_max' => 5,
                'tax_percentage' => 7.5,
            ]);
        }
        return $setting;
    }
}
