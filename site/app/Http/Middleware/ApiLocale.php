<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Labels in API answers are Arabic unless the app asks for English with "Accept-Language: en".
 */
class ApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $language = strtolower(substr((string) $request->header('Accept-Language'), 0, 2));

        App::setLocale($language === 'en' ? 'en' : 'ar');

        return $next($request);
    }
}
