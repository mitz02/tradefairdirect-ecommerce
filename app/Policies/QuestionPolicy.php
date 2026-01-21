<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ProductQuestion;

/**
 * Policy for product questions authorization
 */
class QuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->vendor !== null;
    }

    public function view(User $user, ProductQuestion $question): bool
    {
        return $user->id === $question->vendor->user_id || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return true; // Any authenticated user can ask questions
    }

    public function update(User $user, ProductQuestion $question): bool
    {
        return $user->id === $question->vendor->user_id || $user->isAdmin();
    }

    public function delete(User $user, ProductQuestion $question): bool
    {
        return $user->id === $question->vendor->user_id || $user->isAdmin();
    }
}
