<?php

namespace App\Policies;

use App\Models\User;

/**
 * Admin areas only the shop owner manages: the menu, sales units, settings, customers, messages and team accounts.
 */
trait OwnerOnly
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function view(User $user, mixed $record): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, mixed $record): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, mixed $record): bool
    {
        return $user->isOwner();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isOwner();
    }
}
