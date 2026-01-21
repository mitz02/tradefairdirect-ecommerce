<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorProduct;

class ProductPolicy
{
    /**
     * Determine if the user can view any products
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine if the user can view a product
     */
    public function view(User $user, VendorProduct $product): bool
    {
        return $product->status === 'published'
            || ($user->vendor && $user->vendor->id === $product->vendor_id)
            || $user->isAdmin();
    }

    /**
     * Determine if the user can create a product
     */
    public function create(User $user): bool
    {
        return $user->vendor && $user->vendor->status === 'active';
    }

    /**
     * Determine if the user can update a product
     */
    public function update(User $user, VendorProduct $product): bool
    {
        return ($user->vendor && $user->vendor->id === $product->vendor_id)
            || $user->isAdmin();
    }

    /**
     * Determine if the user can delete a product
     */
    public function delete(User $user, VendorProduct $product): bool
    {
        return ($user->vendor && $user->vendor->id === $product->vendor_id)
            || $user->isAdmin();
    }

    /**
     * Determine if the user can restore a product
     */
    public function restore(User $user, VendorProduct $product): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if the user can permanently delete a product
     */
    public function forceDelete(User $user, VendorProduct $product): bool
    {
        return $user->isAdmin();
    }
}
