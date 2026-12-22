<?php

namespace App\Http\Controllers\Ops;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Sign-in for the shop team. Accounts are created with `php artisan shop:staff`.
 */
class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::user()?->isStaff()) {
            return redirect()->route('ops.board');
        }

        return view('ops.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'ops-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('ops.login_throttled', ['s' => RateLimiter::availableIn($key)])]);
        }

        if (! Auth::attempt($credentials + [fn (Builder $query) => $query->whereNotNull('role')], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('ops.login_failed')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('ops.board'));
    }

    /**
     * Local builds only (the route exists only there): sign in as the seeded dev team account without typing its
     * password, so nobody types or reads a password while building (CLAUDE.md work rules).
     */
    public function devLogin(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);

        $user = User::where('email', config('shop.dev_staff.email'))->whereNotNull('role')->firstOrFail();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('ops.board');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('ops.login');
    }
}
