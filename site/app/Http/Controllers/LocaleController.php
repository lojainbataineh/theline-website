<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Switches the language for the whole session and returns to the page the guest was on.
 */
class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        $request->session()->put('locale', $locale);

        return redirect()->to($this->safeReturnUrl($request->query('redirect') ?? url()->previous()));
    }

    /**
     * The platform's link (/storefront/locale/toggle?redirect=…), kept so old links keep working.
     */
    public function toggle(Request $request): RedirectResponse
    {
        $current = $request->session()->get('locale', config('app.locale'));
        $request->session()->put('locale', $current === 'en' ? 'ar' : 'en');

        return redirect()->to($this->safeReturnUrl($request->query('redirect') ?? url()->previous()));
    }

    /**
     * Only paths on this site; any other host goes to the home page.
     */
    private function safeReturnUrl(?string $url): string
    {
        $parts = parse_url((string) $url);

        if ($parts === false || (isset($parts['host']) && $parts['host'] !== request()->getHost())) {
            return route('home');
        }

        $path = '/'.ltrim($parts['path'] ?? '/', '/');

        if (in_array(strtolower($path), ['/storefront/locale/toggle'], true) || str_starts_with($path, '/locale/')) {
            return route('home');
        }

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '').(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}
