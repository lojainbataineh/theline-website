<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reads the session but never writes it back. For endpoints that pages poll every few seconds (the customer's live
 * order status): a write on every poll would load the session table and could overwrite a change made by another
 * tab in between (protocol Step 8).
 */
class ReadOnlySession
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->hasSession()) {
            $request->session()->setHandler(new NullSessionHandler);
        }

        return $response;
    }
}
