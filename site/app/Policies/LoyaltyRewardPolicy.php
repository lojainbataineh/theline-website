<?php

namespace App\Policies;

use App\Models\LoyaltyReward;
use App\Models\User;

/**
 * Rewards are managed only by an owner with the "manage loyalty" permission. A reward that was used on an order is
 * stopped, never deleted, so old invoices keep their story.
 */
class LoyaltyRewardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageLoyalty();
    }

    public function view(User $user, LoyaltyReward $reward): bool
    {
        return $user->canManageLoyalty();
    }

    public function create(User $user): bool
    {
        return $user->canManageLoyalty();
    }

    public function update(User $user, LoyaltyReward $reward): bool
    {
        return $user->canManageLoyalty();
    }

    public function reorder(User $user): bool
    {
        return $user->canManageLoyalty();
    }

    public function delete(User $user, LoyaltyReward $reward): bool
    {
        return $user->canManageLoyalty() && ! $reward->orders()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
