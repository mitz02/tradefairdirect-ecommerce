<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorNotification;

/**
 * Policy for vendor notifications authorization
 */
class NotificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->vendor !== null;
    }

    public function view(User $user, VendorNotification $notification): bool
    {
        return $user->id === $notification->vendor->user_id;
    }

    public function update(User $user, VendorNotification $notification): bool
    {
        return $user->id === $notification->vendor->user_id;
    }

    public function delete(User $user, VendorNotification $notification): bool
    {
        return $user->id === $notification->vendor->user_id;
    }
}
