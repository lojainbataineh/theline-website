<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Categories are the owner's, in the web admin and in the dashboard app's API alike.
 */
class CategoryPolicy
{
    use OwnerOnly {
        delete as ownerDelete;
    }

    /**
     * A category that still holds products is hidden instead of deleted (its products would lose their section).
     * The reason is given, so the app and the web admin can show it.
     */
    public function delete(User $user, mixed $category): Response
    {
        if (! $this->ownerDelete($user, $category)) {
            return Response::deny(__('ops.owner_only'));
        }

        if ($category->sectionProducts()->exists() || $category->products()->exists()) {
            return Response::denyWithStatus(422, __('admin.category.has_products'));
        }

        return Response::allow();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
