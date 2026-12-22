<?php

namespace App\Policies;

use App\Models\User;

class CategoryPolicy
{
    use OwnerOnly {
        delete as ownerDelete;
    }

    /**
     * A category that still holds products is hidden instead of deleted (its products would lose their section).
     */
    public function delete(User $user, mixed $category): bool
    {
        return $this->ownerDelete($user, $category)
            && ! $category->sectionProducts()->exists()
            && ! $category->products()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
