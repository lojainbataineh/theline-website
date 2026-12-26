<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The web admin inside the dashboard app (docs/API.md, "Admin panel (owner)"). The app's WebView adds
 * "TheLineDashboard" to its user agent; for those requests only, a signed-in session ends after 15 minutes without
 * use and the page goes back to the login page. Pages that refresh themselves (wire:poll on the orders table and
 * dashboard) are not use. A normal computer browser is not affected.
 *
 * The mark in the user agent only switches stricter rules on; sending it gains nothing.
 */
class AdminAppSession
{
    public const AGENT = 'TheLineDashboard';

    public const IDLE_SECONDS = 15 * 60;

    public const ACTIVE_AT = 'admin_app.active_at';

    public const EXPIRED = 'admin_app.expired';

    public static function isApp(Request $request): bool
    {
        return str_contains((string) $request->userAgent(), self::AGENT);
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::isApp($request) || ! $request->hasSession()) {
            return $next($request);
        }

        $session = $request->session();
        $guard = Filament::getPanel('admin')->auth();
        $activeAt = $session->get(self::ACTIVE_AT);

        if ($guard->check() && $activeAt !== null && now()->getTimestamp() - (int) $activeAt > self::IDLE_SECONDS) {
            $guard->logout();
            $session->invalidate();
            $session->regenerateToken();
            $session->flash(self::EXPIRED, true);

            // Livewire follows the redirect too (a poll or a click after the pause), so the page lands on login.
            return redirect()->to(Filament::getPanel('admin')->getLoginUrl());
        }

        if (self::isUse($request)) {
            $session->put(self::ACTIVE_AT, now()->getTimestamp());
        }

        return $next($request);
    }

    /**
     * A page load, or a Livewire request that changes a field or calls an action. Livewire tags a wire:poll call
     * with `metadata.type = poll`; a request with only those is the page refreshing itself.
     */
    private static function isUse(Request $request): bool
    {
        if (! $request->hasHeader('X-Livewire')) {
            return true;
        }

        foreach ((array) $request->input('components', []) as $component) {
            if (! empty($component['updates'])) {
                return true;
            }

            foreach ((array) ($component['calls'] ?? []) as $call) {
                if (($call['metadata']['type'] ?? null) !== 'poll') {
                    return true;
                }
            }
        }

        return false;
    }
}
