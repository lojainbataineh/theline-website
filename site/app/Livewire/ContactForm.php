<?php

namespace App\Livewire;

use App\Models\ContactMessage;
use App\Shop\Push\StaffPush;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * The contact page form, with the platform's fields: first name, last name, phone (optional), email and message.
 * Messages are saved for the shop to read in the web admin and the app, and the owners' phones get a short
 * push (StaffPush::newMessage); nothing is emailed from here.
 *
 * Spam guard (FEATURE-REVIEW item 8; all 8 messages on the platform were spam or marketing): a hidden field people
 * never fill, a form sent less than 3 seconds after it opened, or a message with more than 2 links is answered as
 * if it was sent and never saved, so a bot learns nothing.
 */
class ContactForm extends Component
{
    #[Validate('required|string|max:80')]
    public string $firstName = '';

    #[Validate('required|string|max:80')]
    public string $lastName = '';

    #[Validate(['nullable', 'regex:/^07\d{8}$/'])]
    public string $phone = '';

    #[Validate('required|email|max:120')]
    public string $email = '';

    #[Validate('required|string|min:5|max:2000')]
    public string $message = '';

    public bool $sent = false;

    /** The hidden field: people never see it, form-filling bots fill it. */
    public string $website = '';

    /** When the form was opened (Unix time). */
    public int $openedAt = 0;

    public function mount(): void
    {
        $this->openedAt = now()->getTimestamp();
    }

    private function looksLikeSpam(): bool
    {
        return $this->website !== ''
            || now()->getTimestamp() - $this->openedAt < 3
            || preg_match_all('#https?://|www\.#i', $this->message) > 2;
    }

    public function send(): void
    {
        $this->validate();

        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('message', __('validation.throttle'));

            return;
        }
        RateLimiter::hit($key, 3600);

        if ($this->looksLikeSpam()) {
            $this->reset('firstName', 'lastName', 'phone', 'email', 'message', 'website');
            $this->sent = true;

            return;
        }

        $saved = ContactMessage::create([
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'phone' => $this->phone ?: null,
            'email' => $this->email,
            'message' => $this->message,
            'locale' => app()->getLocale(),
        ]);
        StaffPush::newMessage($saved);

        $this->reset('firstName', 'lastName', 'phone', 'email', 'message');
        $this->sent = true;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'firstName' => __('pages.contact.first_name'),
            'lastName' => __('pages.contact.last_name'),
            'phone' => __('checkout.phone'),
            'email' => __('pages.contact.form_email'),
            'message' => __('pages.contact.message'),
        ];
    }

    public function render(): View
    {
        return view('livewire.contact-form');
    }
}
