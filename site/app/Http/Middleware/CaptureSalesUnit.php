<?php

namespace App\Http\Middleware;

use App\Shop\TableSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * QR links carry ?table=…&source=qr on any page. Scanning one starts (or restarts) the 30-minute table session and
 * asks the people count again; a value that matches no active sales unit is ignored.
 */
class CaptureSalesUnit
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->filled('table') && is_string($request->query('table'))) {
            if (TableSession::start($request->query('table'), (string) $request->query('source'))) {
                $request->session()->forget('qr_popup_seen');
            }
        }

        return $next($request);
    }
}
