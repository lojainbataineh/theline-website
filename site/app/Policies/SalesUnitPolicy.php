<?php

namespace App\Policies;

use App\Models\User;

class SalesUnitPolicy
{
    use OwnerOnly {
        delete as ownerDelete;
    }

    /**
     * A unit with orders is switched off instead, so its orders keep their table (printed QR codes stop working).
     */
    public function delete(User $user, mixed $unit): bool
    {
        return $this->ownerDelete($user, $unit) && ! $unit->orders()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
