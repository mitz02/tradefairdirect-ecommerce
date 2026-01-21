<?php

namespace App\Services;

use App\Models\VendorCoupon;
use App\Models\Buyer\BuyerCart;
use Illuminate\Support\Collection;

class CouponService
{
    /**
     * Validate and get coupon discount
     * 
     * @param string $code
     * @param Collection $cartItems
     * @param float $subtotal
     * @return array ['valid' => bool, 'discount' => float, 'message' => string, 'coupon' => VendorCoupon|null]
     */
    public function validateCoupon(string $code, Collection $cartItems, float $subtotal): array
    {
        $coupon = VendorCoupon::where('code', strtoupper(trim($code)))
            ->where('is_active', true)
            ->first();

        if (!$coupon) {
            return [
                'valid' => false,
                'discount' => 0,
                'message' => 'Invalid coupon code.',
                'coupon' => null,
            ];
        }

        // Check if coupon is expired
        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            return [
                'valid' => false,
                'discount' => 0,
                'message' => 'This coupon has expired.',
                'coupon' => null,
            ];
        }

        // Check usage limit
        if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
            return [
                'valid' => false,
                'discount' => 0,
                'message' => 'This coupon has reached its usage limit.',
                'coupon' => null,
            ];
        }

        // Check minimum amount
        if ($coupon->minimum_amount && $subtotal < $coupon->minimum_amount) {
            return [
                'valid' => false,
                'discount' => 0,
                'message' => 'Minimum order amount of ' . number_format($coupon->minimum_amount, 2) . ' required for this coupon.',
                'coupon' => null,
            ];
        }

        // If coupon is vendor-specific, check if cart contains items from that vendor
        if ($coupon->vendor_id) {
            $vendorProductIds = $cartItems->pluck('product.vendor_id')->unique()->toArray();
            
            if (!in_array($coupon->vendor_id, $vendorProductIds)) {
                $vendorName = 'specific vendor';
                if ($coupon->vendor && $coupon->vendor->vendor) {
                    $vendorName = $coupon->vendor->vendor->store_name ?? $vendorName;
                }
                return [
                    'valid' => false,
                    'discount' => 0,
                    'message' => 'This coupon is only valid for products from ' . $vendorName . '.',
                    'coupon' => null,
                ];
            }

            // Calculate discount only for items from this vendor
            $vendorSubtotal = $cartItems->filter(function ($item) use ($coupon) {
                return $item->product->vendor_id == $coupon->vendor_id;
            })->sum(function ($item) {
                $price = $item->variation ? $item->variation->price : $item->product->price;
                return $price * $item->quantity;
            });

            $discount = $this->calculateDiscount($coupon, $vendorSubtotal);
        } else {
            // Platform-wide coupon (admin coupon) - applies to all items
            $discount = $this->calculateDiscount($coupon, $subtotal);
        }

        return [
            'valid' => true,
            'discount' => $discount,
            'message' => 'Coupon applied successfully!',
            'coupon' => $coupon,
        ];
    }

    /**
     * Calculate discount amount
     */
    private function calculateDiscount(VendorCoupon $coupon, float $amount): float
    {
        if ($coupon->discount_type === 'percentage') {
            $discount = ($amount * $coupon->value) / 100;
            
            // Apply maximum discount limit if set
            if ($coupon->maximum_discount && $discount > $coupon->maximum_discount) {
                $discount = $coupon->maximum_discount;
            }
        } else {
            // Fixed discount
            $discount = $coupon->value;
            
            // Don't allow discount to exceed the amount
            if ($discount > $amount) {
                $discount = $amount;
            }
        }

        return round($discount, 2);
    }

    /**
     * Apply coupon to order and increment usage
     */
    public function applyCouponToOrder(VendorCoupon $coupon): void
    {
        $coupon->increment('used_count');
    }
}

