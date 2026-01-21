<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vendor;

class VendorPolicy
{
    /**
     * Determine if the user can view any vendors
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if the user can view a vendor
     */
    public function view(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin() || $user->id === $vendor->user_id;
    }

    /**
     * Determine if the user can create a vendor
     */
    public function create(User $user): bool
    {
        return !$user->vendor && !$user->isAdmin();
    }

    /**
     * Determine if the user can update a vendor
     */
    public function update(User $user, Vendor $vendor): bool
    {
        return $user->id === $vendor->user_id || $user->isAdmin();
    }

    /**
     * Determine if the user can delete a vendor
     */
    public function delete(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if the user can restore a vendor
     */
    public function restore(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if the user can permanently delete a vendor
     */
    public function forceDelete(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin();
    }
}
