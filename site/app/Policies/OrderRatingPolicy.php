<?php

namespace App\Policies;

use App\Models\OrderRating;
use App\Models\User;

/**
 * Ratings come from customers; the owner reads them. Nobody edits or deletes them.
 */
class OrderRatingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function view(User $user, OrderRating $rating): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, OrderRating $rating): bool
    {
        return false;
    }

    public function delete(User $user, OrderRating $rating): bool
    {
        return false;
    }
}
