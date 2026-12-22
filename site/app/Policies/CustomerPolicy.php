<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/**
 * Customers create their own accounts by signing in at checkout. The owner can look them up; their orders keep them.
 */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Customer $customer): bool
    {
        return false;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
