<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Team accounts are the owner's. Nobody deletes themselves or the last owner, so the shop is never locked out.
 */
class UserPolicy
{
    use OwnerOnly {
        delete as ownerDelete;
    }

    public function delete(User $user, mixed $account): bool
    {
        return $this->ownerDelete($user, $account)
            && ! $account->is($user)
            && ! ($account->role === UserRole::Owner && User::where('role', UserRole::Owner)->count() <= 1);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
