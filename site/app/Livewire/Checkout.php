<?php

namespace App\Livewire;

use App\Shop\Cart;
use App\Shop\CartLine;
use App\Shop\DeliveryPricing;
use App\Shop\Money;
use App\Shop\TableSession;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Checkout, as on Baianati Platform's /checkout: step 1 cart and order summary (with the per-person fee rows in a QR
 * table session), then sign-in, then step 2 with the delivery method (pickup, delivery when the shop switches it on,
 * or the table or car of a QR sales unit), car details for street units, notes, coupon and payment.
 *
 * Step 5 stops before an order is saved: "Confirm and pay" checks everything an order needs, then shows a review.
 * Nothing is saved or sent. Sign-in is name and phone in local and test builds until the WhatsApp code arrives,
 * and it is kept in the session only (no customer account is created yet).
 */
class Checkout extends Component
{
    public int $step = 1;

    public string $method = 'pickup';

    /** @var array{building: string, street: string, apartment: string, floor: string, directions: string, km: float|int|string} */
    public array $address = ['building' => '', 'street' => '', 'apartment' => '', 'floor' => '', 'directions' => '', 'km' => 3];

    /** @var array{building: string, street: string, apartment: string, floor: string, directions: string, km: float}|null */
    public ?array $savedAddress = null;

    public bool $addressOpen = false;

    public bool $signInOpen = false;

    public string $name = '';

    public string $phone = '';

    /** @var array{name: string, phone: string}|null */
    public ?array $customer = null;

    public string $payment = 'cash';

    public string $notes = '';

    public string $carType = '';

    public string $carColor = '';

    public string $coupon = '';

    /** @var array<string, mixed>|null What the order would be; shown instead of saving it */
    public ?array $review = null;

    public function mount(): void
    {
        $this->method = $this->pickMethod(session('checkout.method'));
        $this->customer = session('checkout.customer');
        $this->savedAddress = session('checkout.address');

        if ($this->savedAddress) {
            $this->address = $this->savedAddress;
        }
    }

    /* ---------- cart lines ---------- */

    public function increment(string $key): void
    {
        $line = $this->cart()->lines()->firstWhere('key', $key);

        if ($line) {
            try {
                $this->cart()->setQty($key, $line->qty + 1);
            } catch (ValidationException $e) {
                $this->dispatch('toast', message: collect($e->errors())->flatten()->first());
            }
        }
        $this->cartChanged();
    }

    public function decrement(string $key): void
    {
        $line = $this->cart()->lines()->firstWhere('key', $key);

        if ($line) {
            $this->cart()->setQty($key, $line->qty - 1);
        }
        $this->cartChanged();
    }

    public function removeLine(string $key): void
    {
        $this->cart()->remove($key);
        $this->cartChanged();
    }

    /* ---------- steps and sign-in ---------- */

    /**
     * "Continue" on the cart step: every order is placed by a signed-in customer, table orders included.
     */
    public function proceed(): void
    {
        if ($this->cart()->isEmpty()) {
            return;
        }

        if ($this->customer) {
            $this->step = 2;
            $this->dispatch('checkout-scroll');
        } else {
            $this->signInOpen = true;
        }
    }

    /**
     * Name and phone only. The WhatsApp code arrives in a later step; until then this runs in local builds and tests.
     */
    public function signIn(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw ValidationException::withMessages(['phone' => __('shop.error')]);
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'regex:/^07\d{8}$/'],
        ], ['phone.regex' => __('checkout.bad_phone')], ['name' => __('checkout.name'), 'phone' => __('checkout.phone')]);

        session()->regenerate();
        $this->customer = ['name' => trim($data['name']), 'phone' => $data['phone']];
        session(['checkout.customer' => $this->customer]);
        $this->signInOpen = false;
        $this->step = 2;
        $this->dispatch('checkout-scroll');
    }

    public function backToCart(): void
    {
        $this->review = null;
        $this->step = 1;
        $this->dispatch('checkout-scroll');
    }

    public function backToEdit(): void
    {
        $this->review = null;
    }

    /**
     * The people pop-up (shop.js) saved a new count: redraw the per-person rows.
     */
    #[On('people-updated')]
    public function peopleChanged(): void
    {
        unset($this->totals);
        $this->review = null;
    }

    public function updatedMethod(string $value): void
    {
        $this->method = $this->pickMethod($value);
        session(['checkout.method' => $this->method]);
        $this->resetValidation();
    }

    /* ---------- address (delivery only) ---------- */

    public function openAddress(): void
    {
        $this->resetValidation();
        $this->addressOpen = true;
    }

    public function saveAddress(): void
    {
        $data = $this->validate([
            'address.building' => ['required', 'string', 'max:120'],
            'address.street' => ['required', 'string', 'max:120'],
            'address.apartment' => ['required', 'string', 'max:40'],
            'address.floor' => ['required', 'string', 'max:40'],
            'address.directions' => ['nullable', 'string', 'max:300'],
            'address.km' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [], $this->addressAttributes())['address'];

        $data['km'] = (float) $data['km'];
        $data['directions'] = (string) ($data['directions'] ?? '');
        $this->savedAddress = $data;
        session(['checkout.address' => $data]);
        $this->addressOpen = false;
    }

    public function applyCoupon(): void
    {
        $this->validate(['coupon' => ['required', 'string', 'max:40']], [], ['coupon' => __('checkout.coupon')]);

        // No coupons are set up for this shop (source/admin-audit.md), so every code is refused.
        $this->addError('coupon', __('checkout.coupon_bad'));
    }

    /* ---------- confirm: check, then review ---------- */

    /**
     * "Confirm and pay": checks the order as the platform does, then shows what would be saved. Nothing is saved.
     */
    public function placeOrder(): void
    {
        if ($this->cart()->isEmpty() || ! $this->customer) {
            $this->customer = session('checkout.customer');
            $this->step = 1;

            return;
        }

        $channel = $this->channel();

        if (in_array($channel, ['delivery', 'pickup'], true) && ! in_array($channel, $this->methods(), true)) {
            throw ValidationException::withMessages(['method' => __('checkout.method_off')]);
        }

        if ($channel === 'delivery') {
            if (! $this->savedAddress) {
                $this->addressOpen = true;
                throw ValidationException::withMessages(['savedAddress' => __('checkout.need_addr')]);
            }
            if (! app(DeliveryPricing::class)->isDeliverable((float) $this->savedAddress['km'])) {
                throw ValidationException::withMessages(['savedAddress' => __('checkout.out_range')]);
            }
        }

        $this->validate([
            'carType' => [Rule::requiredIf($channel === 'street'), 'nullable', 'string', 'max:40'],
            'carColor' => [Rule::requiredIf($channel === 'street'), 'nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:'.config('shop.order_note_max_length')],
            'payment' => ['required', Rule::in($this->paymentOptions())],
        ], [
            'carType.required' => __('checkout.need_car'),
            'carColor.required' => __('checkout.need_car'),
            'payment.in' => __('checkout.card_off'),
        ], [
            'carType' => __('checkout.car_type'),
            'carColor' => __('checkout.car_color'),
            'notes' => __('checkout.notes'),
        ]);

        $session = TableSession::current();
        $totals = $this->totals;

        $this->review = [
            'channel' => $channel,
            'where' => $this->whereText($channel, $session),
            'unit_name' => $session?->unit->name,
            'people' => $totals['people'],
            'lines' => $this->cart()->lines()->map(fn (CartLine $line): array => [
                'name' => $line->product->tr('name'),
                'qty' => $line->qty,
                'extra' => collect([$line->optionsText(), $line->note])->filter()->implode(' — '),
                'total' => Money::format($line->total()),
            ])->values()->all(),
            'customer' => $this->customer,
            'payment' => __('checkout.pay_'.$this->payment),
            'notes' => trim($this->notes),
            'subtotal' => $totals['subtotal'],
            'person_fee' => $totals['person_fee'],
            'fee' => $totals['fee'],
            'due' => $totals['due'],
            'prep' => $this->cart()->prepMinutes(),
        ];
        $this->dispatch('checkout-scroll');
    }

    /* ---------- figures ---------- */

    /**
     * Pickup, and home delivery once the shop switches it on (OFF at launch: no distance bands, BRIEF 8.2).
     *
     * @return list<string>
     */
    public function methods(): array
    {
        return array_values(array_filter([
            config('shop.delivery.enabled') ? 'delivery' : null,
            config('shop.pickup.enabled') ? 'pickup' : null,
        ]));
    }

    private function pickMethod(mixed $wanted): string
    {
        $methods = $this->methods();

        return in_array($wanted, $methods, true) ? $wanted : ($methods[0] ?? 'pickup');
    }

    /**
     * delivery | pickup, or table | street when the guest came from a QR sales unit.
     */
    public function channel(): string
    {
        return TableSession::current()?->channel() ?? $this->method;
    }

    /**
     * @return array{subtotal: float, fee: float|null, blocked: bool, people: int, person_fee: float, due: float, eta: string}
     */
    #[Computed]
    public function totals(): array
    {
        $cart = $this->cart();
        $channel = $this->channel();
        $session = TableSession::current();
        $pricing = app(DeliveryPricing::class);
        $subtotal = $cart->subtotal();
        $fee = 0.0;
        $blocked = false;

        if ($channel === 'delivery') {
            $fee = $this->savedAddress ? $pricing->feeFor((float) $this->savedAddress['km']) : null;
            $blocked = ! $pricing->hasBands() || ($this->savedAddress && $fee === null);
        }

        $people = $channel === 'table' ? (int) $session?->peopleCount() : 0;
        $personFee = $channel === 'table' ? (float) $session?->personFee() : 0.0;

        $prep = $cart->prepMinutes();
        $eta = $channel === 'delivery'
            ? ($this->savedAddress ? __('checkout.eta_drive', ['p' => $prep]) : __('checkout.eta_need_addr'))
            : $prep.' '.__('shop.min');

        return [
            'subtotal' => $subtotal,
            'fee' => $fee,
            'blocked' => $blocked,
            'people' => $people,
            'person_fee' => $personFee,
            'due' => Money::round($subtotal + ($fee ?? 0) + $personFee),
            'eta' => $eta,
        ];
    }

    /**
     * Payment methods a customer can pick: cash only today. Card, Visa on delivery and CliQ are OFF (admin-audit.md).
     *
     * @return list<string>
     */
    public function paymentOptions(): array
    {
        return array_values(array_filter([
            config('shop.payments.cash.enabled') ? 'cash' : null,
        ]));
    }

    /**
     * The fee for the distance shown in the address sheet (demo distance until the Google key is set).
     */
    public function draftFee(): ?float
    {
        return app(DeliveryPricing::class)->feeFor((float) ($this->address['km'] ?? 0));
    }

    public function render(): View
    {
        return view('livewire.checkout', [
            'cart' => $this->cart(),
            'channel' => $this->channel(),
            'methods' => $this->methods(),
            'unit' => TableSession::current(),
            'pricing' => app(DeliveryPricing::class),
        ])->extends('layouts.shop', ['title' => __('checkout.title'), 'page' => 'checkout'])->section('content');
    }

    private function whereText(string $channel, ?TableSession $session): string
    {
        return match ($channel) {
            'table', 'street' => $session->label().($channel === 'street' ? ' · '.trim($this->carType).' / '.trim($this->carColor) : ''),
            'delivery' => __('checkout.fast').' — '.$this->savedAddress['building'].'، '.$this->savedAddress['street'],
            default => __('checkout.pickup').' — '.config('shop.contact.address.'.app()->getLocale()),
        };
    }

    private function cart(): Cart
    {
        return app(Cart::class);
    }

    private function cartChanged(): void
    {
        unset($this->totals);
        $this->review = null;
        $this->dispatch('cart-updated', state: $this->cart()->state());

        if ($this->cart()->isEmpty()) {
            $this->step = 1;
        }
    }

    /**
     * @return array<string, string>
     */
    private function addressAttributes(): array
    {
        return [
            'address.building' => __('checkout.building'),
            'address.street' => __('checkout.street'),
            'address.apartment' => __('checkout.apartment'),
            'address.floor' => __('checkout.floor'),
            'address.directions' => __('checkout.directions'),
            'address.km' => __('checkout.demo_dist'),
        ];
    }
}
