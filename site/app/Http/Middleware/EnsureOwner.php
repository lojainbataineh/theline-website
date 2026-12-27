<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin areas only the shop owner manages, the same as the web admin (OwnerOnly policies, owner-only pages):
 * the menu, tables and QR cards, customers, contact messages, reports and the settings. Staff get 403.
 */
class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isOwner(), 403, __('ops.owner_only'));

        return $next($request);
    }
}
