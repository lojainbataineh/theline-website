<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

/**
 * Messages come from the contact form; the owner reads them and marks them as read.
 */
class ContactMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function view(User $user, ContactMessage $message): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, ContactMessage $message): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, ContactMessage $message): bool
    {
        return $user->isOwner();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isOwner();
    }
}
