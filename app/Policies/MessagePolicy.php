<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorMessage;

/**
 * Policy for vendor messages authorization
 */
class MessagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, VendorMessage $message): bool
    {
        return $user->id === $message->sender_id 
            || $user->id === $message->receiver_id 
            || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function reply(User $user, VendorMessage $message): bool
    {
        return $user->id === $message->sender_id 
            || $user->id === $message->receiver_id;
    }

    public function delete(User $user, VendorMessage $message): bool
    {
        return $user->id === $message->sender_id || $user->isAdmin();
    }
}
