<?php

namespace App\Services;

use App\Models\ShippingSetting;

class MapboxShippingService
{
    protected ?ShippingSetting $settings = null;

    public function __construct()
    {
        $this->settings = ShippingSetting::get();
    }

    /**
     * Calculate straight-line distance between shop (admin shipping settings) and customer address.
     * Uses Haversine formula - no API calls.
     *
     * @return array{success: bool, distance_km?: float, duration_seconds?: int, error?: string}
     */
    public function calculateDistanceAndDuration(float $deliveryLat, float $deliveryLng): array
    {
        $originLat = (float) $this->settings->shop_latitude;
        $originLng = (float) $this->settings->shop_longitude;

        $distanceKm = $this->haversineDistanceKm($originLat, $originLng, $deliveryLat, $deliveryLng);

        return [
            'success' => true,
            'distance_km' => round($distanceKm, 2),
            'duration_seconds' => null,
        ];
    }

    /**
     * Calculate shipping fee from distance, weight, quantity and admin settings.
     * shipping_fee = base_fee + (distance_km * price_per_km) + (total_weight_kg * price_per_kg)
     * If distance <= free_delivery_radius -> 0
     *
     * @param float $distanceKm
     * @param float $totalWeightKg Total weight of cart in kg (sum of weight * quantity per item)
     * @return array{success: bool, shipping_fee?: float, distance_km?: float, estimated_delivery_time?: string, error?: string}
     */
    public function calculateShippingFee(float $distanceKm, float $totalWeightKg = 0): array
    {
        if (!$this->settings->shipping_enabled) {
            return ['success' => false, 'error' => 'Shipping is temporarily disabled.'];
        }

        $freeRadius = $this->settings->free_delivery_radius_km
            ? (float) $this->settings->free_delivery_radius_km
            : null;

        $shippingFee = 0.0;
        if ($freeRadius === null || $distanceKm > $freeRadius) {
            $baseFee = (float) $this->settings->base_shipping_fee;
            $pricePerKm = (float) $this->settings->price_per_km;
            $pricePerKg = (float) ($this->settings->price_per_kg ?? 100);
            $shippingFee = $baseFee + ($distanceKm * $pricePerKm) + ($totalWeightKg * $pricePerKg);
            $shippingFee = max(0, $shippingFee); // Ensure non-negative
        }

        $minDays = (int) $this->settings->estimated_delivery_days_min;
        $maxDays = (int) $this->settings->estimated_delivery_days_max;
        $estimatedDeliveryTime = $minDays === $maxDays
            ? "{$minDays} business day(s)"
            : "{$minDays}-{$maxDays} business days";

        return [
            'success' => true,
            'shipping_fee' => round($shippingFee, 2),
            'distance_km' => $distanceKm,
            'estimated_delivery_time' => $estimatedDeliveryTime,
        ];
    }

    /**
     * Full flow: calculate distance (Haversine) from shop to customer address, then shipping fee.
     * Use this at checkout confirmation.
     *
     * @param float $deliveryLat
     * @param float $deliveryLng
     * @param float $totalWeightKg Total weight of cart in kg (sum of weight * quantity per item)
     * @return array{success: bool, distance_km?: float, shipping_fee?: float, duration_seconds?: int, estimated_delivery_time?: string, error?: string}
     */
    public function calculateFromCoordinates(float $deliveryLat, float $deliveryLng, float $totalWeightKg = 0): array
    {
        $result = $this->calculateDistanceAndDuration($deliveryLat, $deliveryLng);
        if (!$result['success']) {
            return $result;
        }

        $feeResult = $this->calculateShippingFee($result['distance_km'], $totalWeightKg);
        if (!$feeResult['success']) {
            return $feeResult;
        }

        return [
            'success' => true,
            'distance_km' => $result['distance_km'],
            'shipping_fee' => $feeResult['shipping_fee'],
            'duration_seconds' => $result['duration_seconds'] ?? null,
            'estimated_delivery_time' => $feeResult['estimated_delivery_time'],
        ];
    }

    /**
     * Haversine formula: straight-line distance in km between two lat/lng points.
     */
    private function haversineDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Get shipping settings for frontend
     */
    public function getSettings(): array
    {
        return [
            'shop_latitude' => (float) $this->settings->shop_latitude,
            'shop_longitude' => (float) $this->settings->shop_longitude,
            'shipping_enabled' => $this->settings->shipping_enabled,
            'max_delivery_radius_km' => (float) $this->settings->max_delivery_radius_km,
            'free_delivery_radius_km' => $this->settings->free_delivery_radius_km
                ? (float) $this->settings->free_delivery_radius_km
                : null,
        ];
    }
}
