<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The loyalty rule, the rewards and manual point changes: an owner with the "manage loyalty" permission only
 * (User::canManageLoyalty). Staff and owners without it get 403.
 */
class EnsureLoyaltyManager
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canManageLoyalty(), 403, __('loyalty.admin.no_permission'));

        return $next($request);
    }
}
