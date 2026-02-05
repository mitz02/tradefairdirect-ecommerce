<?php

namespace App\Http\Controllers;

use App\Models\VendorProduct;
use App\Services\MapboxShippingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ShippingController extends Controller
{
    /**
     * Calculate shipping fee from delivery coordinates and cart (public - for guest checkout).
     * Uses: distance (Haversine), cart weight per vendor (quantity × product weight), admin settings.
     * Cart is read from guest_cart cookie. Groups by vendor and sums shipping (matches checkout flow).
     */
    public function calculate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];

        $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
        if (empty($guestCart)) {
            return response()->json([
                'success' => true,
                'distance_km' => 0,
                'shipping_fee' => 0,
                'estimated_delivery_time' => null,
            ]);
        }

        $productsWithoutWeight = $this->getGuestCartProductsWithoutWeight($guestCart);
        if (!empty($productsWithoutWeight)) {
            return response()->json([
                'success' => false,
                'error' => 'Shipping cannot be calculated. The following product(s) do not have a weight set: ' . implode(', ', $productsWithoutWeight) . '. Please ask the vendor to add weight to these products, or remove them from your cart.',
            ], 422);
        }

        // Group cart items by vendor and sum shipping per vendor (matches GuestCheckoutController)
        $itemsByVendor = $this->groupGuestCartByVendor($guestCart);
        $service = new MapboxShippingService();
        $totalShipping = 0.0;
        $distanceKm = 0.0;
        $estimatedDeliveryTime = null;

        foreach ($itemsByVendor as $vendorId => $items) {
            $totalWeightKg = $this->getItemsTotalWeightKg($items);
            $result = $service->calculateFromCoordinates($lat, $lng, $totalWeightKg);
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'] ?? 'Unable to calculate shipping',
                    'outside_radius' => $result['outside_radius'] ?? false,
                ], 422);
            }
            $totalShipping += $result['shipping_fee'];
            $distanceKm = $result['distance_km'];
            $estimatedDeliveryTime = $result['estimated_delivery_time'];
        }

        return response()->json([
            'success' => true,
            'distance_km' => round($distanceKm, 2),
            'shipping_fee' => round($totalShipping, 2),
            'estimated_delivery_time' => $estimatedDeliveryTime,
        ]);
    }

    /**
     * Group guest cart items by vendor_id.
     *
     * @return array<int, array{product: VendorProduct, quantity: int}>
     */
    protected function groupGuestCartByVendor(array $guestCart): array
    {
        $byVendor = [];
        foreach ($guestCart as $item) {
            if (!isset($item['product_id'])) {
                continue;
            }
            $product = VendorProduct::find($item['product_id']);
            if (!$product) {
                continue;
            }
            $vendorId = $product->vendor_id;
            if (!isset($byVendor[$vendorId])) {
                $byVendor[$vendorId] = [];
            }
            $byVendor[$vendorId][] = [
                'product' => $product,
                'quantity' => (int) ($item['quantity'] ?? 1),
            ];
        }
        return $byVendor;
    }

    /**
     * Get total weight in kg from items array (product weight × quantity).
     *
     * @param array<int, array{product: VendorProduct, quantity: int}> $items
     */
    protected function getItemsTotalWeightKg(array $items): float
    {
        $totalKg = 0.0;
        foreach ($items as $row) {
            $product = $row['product'] ?? null;
            $quantity = $row['quantity'] ?? 1;
            if (!$product || !$product->weight) {
                continue;
            }
            $weightKg = $this->convertToKg((float) $product->weight, $product->weight_unit ?? 'kg');
            $totalKg += $weightKg * $quantity;
        }
        return round($totalKg, 2);
    }

    protected function convertToKg(float $weight, string $unit): float
    {
        return match (strtolower($unit)) {
            'kg' => $weight,
            'g' => $weight / 1000,
            default => $weight,
        };
    }

    /**
     * Get product names from guest cart that have no weight set.
     *
     * @return array<string>
     */
    protected function getGuestCartProductsWithoutWeight(array $guestCart): array
    {
        $names = [];
        foreach ($guestCart as $item) {
            if (!isset($item['product_id'])) {
                continue;
            }
            $product = VendorProduct::find($item['product_id']);
            if (!$product) {
                continue;
            }
            if (!is_numeric($product->weight) || (float) $product->weight < 0) {
                $names[] = $product->name;
            }
        }
        return array_unique($names);
    }
}
