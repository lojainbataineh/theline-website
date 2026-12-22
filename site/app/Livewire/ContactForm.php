<?php

namespace App\Livewire;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * The contact page form, with the platform's fields: first name, last name, phone (optional), email and message.
 * Messages are saved for the shop to read in the web admin (later step); nothing is emailed from here.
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

    public function send(): void
    {
        $this->validate();

        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('message', __('validation.throttle'));

            return;
        }
        RateLimiter::hit($key, 3600);

        ContactMessage::create([
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'phone' => $this->phone ?: null,
            'email' => $this->email,
            'message' => $this->message,
            'locale' => app()->getLocale(),
        ]);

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
