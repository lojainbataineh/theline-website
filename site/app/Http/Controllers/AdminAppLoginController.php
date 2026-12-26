<?php

namespace App\Http\Controllers;

use App\Models\AdminLoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Opens the web admin inside the dashboard app: a single-use link from POST /api/v1/admin/login-link starts a normal
 * web session for the owner it was made for. A used, expired or unknown link ends at the admin sign-in page, which
 * the app shows as "session expired" with a retry.
 */
class AdminAppLoginController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $secret = (string) $request->input('token', '');
        $user = strlen($secret) === 64 ? AdminLoginLink::redeem($secret) : null;

        if (! $user) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect('/admin/login');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect('/admin');
    }
}
