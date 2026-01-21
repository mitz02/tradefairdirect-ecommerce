<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorCoupon;

class CouponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->vendor !== null;
    }

    public function view(User $user, VendorCoupon $coupon): bool
    {
        return $user->vendor_id === $coupon->vendor_id;
    }

    public function create(User $user): bool
    {
        return $user->vendor !== null;
    }

    public function update(User $user, VendorCoupon $coupon): bool
    {
        return $user->vendor_id === $coupon->vendor_id;
    }

    public function delete(User $user, VendorCoupon $coupon): bool
    {
        return $user->vendor_id === $coupon->vendor_id;
    }
}
