<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Switches the web admin between Arabic and English for the signed-in team member.
 */
class LanguageController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $locale = ($request->user()->locale ?? 'ar') === 'ar' ? 'en' : 'ar';

        $request->user()->update(['locale' => $locale]);
        $request->session()->put(SetAdminLocale::SESSION_KEY, $locale);

        return redirect()->back(fallback: '/admin');
    }
}
