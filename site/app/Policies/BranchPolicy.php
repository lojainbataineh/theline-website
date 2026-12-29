<?php

namespace App\Policies;

/**
 * Branches are managed by the shop owner, like the rest of the site's content.
 */
class BranchPolicy
{
    use OwnerOnly;
}
