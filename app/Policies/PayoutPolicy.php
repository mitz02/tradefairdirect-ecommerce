<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorPayout;

class PayoutPolicy
{
    /**
     * Determine if the user can view any payouts
     */
    public function viewAny(User $user): bool
    {
        return $user->vendor || $user->isAdmin();
    }

    /**
     * Determine if the user can view a payout
     */
    public function view(User $user, VendorPayout $payout): bool
    {
        return $user->id === $payout->vendor->user_id || $user->isAdmin();
    }

    /**
     * Determine if the user can create a payout
     */
    public function create(User $user): bool
    {
        return $user->vendor && $user->vendor->balance > 10;
    }

    /**
     * Determine if the user can update a payout
     */
    public function update(User $user, VendorPayout $payout): bool
    {
        return $user->isAdmin() && $payout->status === 'pending';
    }
}
