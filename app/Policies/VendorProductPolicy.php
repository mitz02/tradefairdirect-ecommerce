<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorProduct;

class VendorProductPolicy
{
    /**
     * Determine whether the user can view any products.
     */
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users can view products list
    }

    /**
     * Determine whether the user can view a specific product.
     */
    public function view(User $user, VendorProduct $product): bool
    {
        return $product->status === 'published' 
            || $user->id === $product->vendor->user_id 
            || $user->isAdmin();
    }

    /**
     * Determine whether the user can create a product.
     */
    public function create(User $user): bool
    {
        return $user->vendor && $user->vendor->status === 'active';
    }

    /**
     * Determine whether the user can update the product.
     */
    public function update(User $user, VendorProduct $product): bool
    {
        return $user->id === $product->vendor->user_id || $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the product.
     */
    public function delete(User $user, VendorProduct $product): bool
    {
        return $user->id === $product->vendor->user_id || $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the product.
     */
    public function restore(User $user, VendorProduct $product): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the product.
     */
    public function forceDelete(User $user, VendorProduct $product): bool
    {
        return $user->isAdmin();
    }
}
