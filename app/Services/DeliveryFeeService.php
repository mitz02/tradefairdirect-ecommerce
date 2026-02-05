<?php

namespace App\Services;

use App\Models\VendorProduct;
use App\Models\Buyer\BuyerOrder;
use App\Models\AdminSetting;

class DeliveryFeeService
{
    /**
     * Calculate delivery fee based on product weight/size and distance
     */
    public function calculateDeliveryFee(BuyerOrder $order, float $distanceKm): float
    {
        $totalFee = 0;
        
        foreach ($order->items as $item) {
            $product = $item->product;
            
            if (!$product) {
                continue;
            }
            
            $itemFee = 0;
            
            // Calculate based on delivery_calculation_method
            switch ($product->delivery_calculation_method) {
                case 'weight':
                    $itemFee = $this->calculateByWeight($product, $item->quantity, $distanceKm);
                    break;
                case 'dimension':
                    $itemFee = $this->calculateByDimension($product, $item->quantity, $distanceKm);
                    break;
                case 'both':
                    $weightFee = $this->calculateByWeight($product, $item->quantity, $distanceKm);
                    $dimensionFee = $this->calculateByDimension($product, $item->quantity, $distanceKm);
                    $itemFee = max($weightFee, $dimensionFee); // Use the higher fee
                    break;
                default:
                    $itemFee = $this->calculateByWeight($product, $item->quantity, $distanceKm);
            }
            
            $totalFee += $itemFee;
        }
        
        return round($totalFee, 2);
    }

    /**
     * Calculate delivery fee based on weight
     */
    protected function calculateByWeight(VendorProduct $product, int $quantity, float $distanceKm): float
    {
        if (!$product->weight) {
            return 0; // No weight specified, no fee
        }
        
        // Convert weight to kg for calculation
        $weightKg = $this->convertToKg($product->weight, $product->weight_unit);
        
        // Get shipping cost per kg from admin settings
        $shippingSettings = AdminSetting::getValue('admin_settings_tax_shipping', [
            'shipping_cost_per_kg' => 500, // Default: ₦500 per kg
        ]);
        $baseFeePerKg = $shippingSettings['shipping_cost_per_kg'] ?? 500;
        
        // Distance multiplier: 10 NGN per km
        $distanceMultiplier = 10;
        
        // Calculate: (weight * base_fee) + (distance * multiplier)
        $fee = ($weightKg * $baseFeePerKg * $quantity) + ($distanceKm * $distanceMultiplier);
        
        return $fee;
    }

    /**
     * Calculate delivery fee based on dimensions
     */
    protected function calculateByDimension(VendorProduct $product, int $quantity, float $distanceKm): float
    {
        if (!$product->length || !$product->width || !$product->height) {
            return 0; // No dimensions specified
        }
        
        // Convert dimensions to cm for calculation
        $lengthCm = $this->convertToCm($product->length, $product->dimension_unit);
        $widthCm = $this->convertToCm($product->width, $product->dimension_unit);
        $heightCm = $this->convertToCm($product->height, $product->dimension_unit);
        
        // Calculate volume in cubic cm
        $volumeCm3 = $lengthCm * $widthCm * $heightCm;
        
        // Base fee: 0.1 NGN per cubic cm
        $baseFeePerCm3 = 0.1;
        
        // Distance multiplier: 10 NGN per km
        $distanceMultiplier = 10;
        
        // Calculate: (volume * base_fee) + (distance * multiplier)
        $fee = ($volumeCm3 * $baseFeePerCm3 * $quantity) + ($distanceKm * $distanceMultiplier);
        
        return $fee;
    }

    /**
     * Convert weight to kg
     */
    protected function convertToKg(float $weight, string $unit): float
    {
        return match($unit) {
            'kg' => $weight,
            'g' => $weight / 1000,
            'ml', 'l' => $weight / 1000, // Treating ml/l as grams for simplicity
            default => $weight,
        };
    }

    /**
     * Convert dimension to cm
     */
    protected function convertToCm(float $dimension, string $unit): float
    {
        return match($unit) {
            'cm' => $dimension,
            'm' => $dimension * 100,
            'in' => $dimension * 2.54,
            default => $dimension,
        };
    }
}

