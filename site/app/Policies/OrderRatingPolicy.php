<?php

namespace App\Policies;

use App\Models\OrderRating;
use App\Models\User;

/**
 * Ratings come from customers; the owner reads them and approves or hides them (moderate). Nobody edits a customer's
 * words or deletes a rating.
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

    public function moderate(User $user, OrderRating $rating): bool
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
