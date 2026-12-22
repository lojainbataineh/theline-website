<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Owner and staff work the orders. Orders come only from checkout and are never edited or deleted: they move on by
 * status (Order::moveTo) and CliQ review (Order::confirmPayment / rejectPayment), which keep a history.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Order $order): bool
    {
        return $user->isStaff();
    }

    public function work(User $user, Order $order): bool
    {
        return $user->isStaff();
    }

    public function export(User $user): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Order $order): bool
    {
        return false;
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
