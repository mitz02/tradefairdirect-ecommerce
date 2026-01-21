<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ProductReturn;

/**
 * Policy for product returns authorization
 */
class ReturnPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->vendor !== null || $user->isAdmin();
    }

    public function view(User $user, ProductReturn $return): bool
    {
        return $user->id === $return->vendor->user_id 
            || $user->id === $return->customer_id 
            || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return true; // Any customer can create a return
    }

    public function update(User $user, ProductReturn $return): bool
    {
        return $user->id === $return->vendor->user_id || $user->isAdmin();
    }

    public function delete(User $user, ProductReturn $return): bool
    {
        return $user->isAdmin();
    }
}
