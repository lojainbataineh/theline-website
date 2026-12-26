<?php

namespace App\Filament\Pages\Auth;

use App\Http\Middleware\AdminAppSession;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Filament's login page with the shop's rules. Everywhere: wrong attempts are limited per IP (Filament: 5 a
 * minute) and per email (5 wrong in 15 minutes), always with the same message whether or not the email exists.
 * Inside the dashboard app (AdminAppSession::isApp): no "remember me", the browser is asked not to fill in or save
 * the password, and a session ended for 15 minutes without use says so.
 */
class Login extends BaseLogin
{
    public const MAX_WRONG = 5;

    public const WRONG_WINDOW_SECONDS = 15 * 60;

    /** Set on mount: the request was the app's WebView. Livewire keeps it for the form's later requests. */
    #[Locked]
    public bool $inApp = false;

    public function mount(): void
    {
        $this->inApp = AdminAppSession::isApp(request());

        parent::mount();

        if (session()->pull(AdminAppSession::EXPIRED)) {
            Notification::make()
                ->title(__('admin.login.idle_title'))
                ->body(__('admin.login.idle_body'))
                ->warning()
                ->persistent()
                ->send();
        }
    }

    public function authenticate(): ?LoginResponse
    {
        if ($this->isSubmittingMultiFactorChallenge()) {
            return parent::authenticate();
        }

        $key = $this->wrongAttemptsKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_WRONG)) {
            $this->throttled(RateLimiter::availableIn($key));

            return null;
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            RateLimiter::hit($key, self::WRONG_WINDOW_SECONDS);

            throw $exception;
        }

        if ($response !== null) {
            RateLimiter::clear($key);
        }

        return $response;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(array_values(array_filter([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->inApp ? null : $this->getRememberFormComponent(),
        ])));
    }

    protected function getEmailFormComponent(): Component
    {
        $email = parent::getEmailFormComponent();

        return $this->inApp ? $email->autocomplete('off')->extraInputAttributes(['autocapitalize' => 'none', 'spellcheck' => 'false']) : $email;
    }

    protected function getPasswordFormComponent(): Component
    {
        $password = parent::getPasswordFormComponent()->revealable();

        // "off" alone is ignored for passwords by most browsers; "new-password" stops them offering a saved one.
        return $this->inApp ? $password->autocomplete('new-password')->extraInputAttributes(['data-lpignore' => 'true']) : $password;
    }

    /**
     * Per email (as typed) and IP, so guessing one account's password stops while others still sign in. The key
     * is a hash: no email is stored.
     */
    private function wrongAttemptsKey(): string
    {
        $email = Str::lower(trim((string) data_get($this->data, 'email')));

        return 'admin-login-wrong:'.hash('sha256', $email.'|'.request()->ip());
    }

    private function throttled(int $seconds): void
    {
        Notification::make()
            ->title(__('filament-panels::auth/pages/login.notifications.throttled.title'))
            ->body(__('filament-panels::auth/pages/login.notifications.throttled.body', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]))
            ->danger()
            ->send();
    }
}
