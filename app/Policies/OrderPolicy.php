<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorOrder;

class OrderPolicy
{
    /**
     * Determine if the user can view any orders
     */
    public function viewAny(User $user): bool
    {
        return $user->vendor || $user->isAdmin();
    }

    /**
     * Determine if the user can view an order
     */
    public function view(User $user, VendorOrder $order): bool
    {
        return $user->id === $order->vendor->user_id || $user->id === $order->customer_id || $user->isAdmin();
    }

    /**
     * Determine if the user can update an order
     */
    public function update(User $user, VendorOrder $order): bool
    {
        return $user->id === $order->vendor->user_id || $user->isAdmin();
    }

    /**
     * Determine if the user can delete an order
     */
    public function delete(User $user, VendorOrder $order): bool
    {
        return $user->isAdmin();
    }
}
