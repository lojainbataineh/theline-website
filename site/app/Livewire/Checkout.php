<?php

namespace App\Livewire;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Enums\RewardType;
use App\Models\LoyaltyReward;
use App\Shop\Cart;
use App\Shop\CustomerSession;
use App\Shop\DeliveryPricing;
use App\Shop\Loyalty\Fils;
use App\Shop\Loyalty\Points;
use App\Shop\Loyalty\Quote;
use App\Shop\Loyalty\Redeem;
use App\Shop\Loyalty\Rewards;
use App\Shop\Loyalty\Rule as LoyaltyRule;
use App\Shop\Maps\DrivingDistance;
use App\Shop\Money;
use App\Shop\OpeningHours;
use App\Shop\OrderTimes;
use App\Shop\PlaceOrder;
use App\Shop\ShopStatus;
use App\Shop\TableSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Checkout, as on Baianati Platform's /checkout: step 1 cart and order summary (with the per-person fee rows in a QR
 * table session), then sign-in, then step 2 with the delivery method (pickup, delivery when the shop switches it on,
 * or the table or car of a QR sales unit), car details for street units, notes, coupon and payment.
 *
 * "Confirm and pay" saves the order (Pending) and opens its tracking page with the success screen. Sign-in is name
 * and phone in local and test builds until the WhatsApp code arrives; the customer account is created on first
 * sign-in. Online card payment waits for a gateway.
 */
class Checkout extends Component
{
    use WithFileUploads;

    public int $step = 1;

    /** The busy extra minutes the customer last saw; a change before confirming is shown before the order is placed. */
    public int $busySeen = 0;

    public string $method = 'pickup';

    /**
     * The address sheet. lat / lng are the customer's pin; km and estimated are worked out on the server from it
     * (protocol Step 8). km is typed by the demo slider only on a local build without a Google server key.
     *
     * @var array{building: string, street: string, apartment: string, floor: string, directions: string, km: float|int|string, lat?: float|null, lng?: float|null, estimated?: bool}
     */
    public array $address = ['building' => '', 'street' => '', 'apartment' => '', 'floor' => '', 'directions' => '', 'km' => 3, 'lat' => null, 'lng' => null, 'estimated' => false];

    /** @var array{building: string, street: string, apartment: string, floor: string, directions: string, km: float}|null */
    public ?array $savedAddress = null;

    public bool $addressOpen = false;

    public bool $signInOpen = false;

    public string $name = '';

    public string $phone = '';

    /** @var array{name: string, phone: string}|null */
    public ?array $customer = null;

    public string $payment = 'cash';

    /** The terms box at the confirm step: unticked; the order is refused without it (legal-pages step). */
    public bool $acceptTerms = false;

    public string $notes = '';

    public string $carType = '';

    public string $carColor = '';

    public string $coupon = '';

    /** The loyalty reward picked for this order (one per order), FEATURE-REVIEW item 13 */
    public ?int $rewardId = null;

    /** «تبديل النقاط»: nothing is used until the customer opens «استخدم نقاطك» and picks */
    public bool $usePoints = false;

    /** The value way: 'all' the points or 'some' (pointsCount) */
    public string $pointsWay = 'all';

    public ?int $pointsCount = null;

    /** The steps way: the points of the step picked */
    public ?int $pointsStep = null;

    /** @var array<int|string, int|string|list<int|string>> The free item's required options, by option group id */
    public array $rewardOptions = [];

    /** @var TemporaryUploadedFile|null The CliQ transfer receipt (CliQ is OFF today) */
    public $receipt = null;

    public function mount(): void
    {
        $this->method = $this->pickMethod(session('checkout.method'));
        $customer = CustomerSession::current();
        $this->customer = $customer ? ['name' => $customer->name, 'phone' => $customer->phone] : null;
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

        $customer = CustomerSession::signIn(trim($data['name']), $data['phone']);
        $this->customer = ['name' => $customer->name, 'phone' => $customer->phone];
        $this->signInOpen = false;
        $this->step = 2;
        $this->dispatch('checkout-scroll');
    }

    public function backToCart(): void
    {
        $this->step = 1;
        $this->dispatch('checkout-scroll');
    }

    /**
     * The people pop-up (shop.js) saved a new count: redraw the per-person rows.
     */
    #[On('people-updated')]
    public function peopleChanged(): void
    {
        unset($this->totals, $this->loyalty);
    }

    public function updatedMethod(string $value): void
    {
        $this->method = $this->pickMethod($value);
        session(['checkout.method' => $this->method]);
        $this->resetValidation();
    }

    public function updatedRewardId(): void
    {
        // One points discount or one reward per order
        if ($this->rewardId) {
            $this->usePoints = false;
        }
        $this->rewardOptions = [];
        $this->resetValidation(['reward', 'rewardOptions']);
        unset($this->totals, $this->loyalty);
    }

    public function updatedUsePoints(): void
    {
        if ($this->usePoints) {
            $this->rewardId = null;
            $this->rewardOptions = [];
        }
        $this->resetValidation(['points', 'reward']);
        unset($this->totals, $this->loyalty);
    }

    public function updatedPointsWay(): void
    {
        $this->resetValidation('points');
        unset($this->totals, $this->loyalty);
    }

    public function updatedPointsCount(): void
    {
        $this->resetValidation('points');
        unset($this->totals, $this->loyalty);
    }

    public function updatedPointsStep(): void
    {
        $this->resetValidation('points');
        unset($this->totals, $this->loyalty);
    }

    /**
     * The customer's points choice for the server (Redeem::apply), or null when points are not used.
     *
     * @return array{points?: int, step?: int}|null
     */
    private function redeemChoice(): ?array
    {
        if (! $this->usePoints || ! Redeem::enabled()) {
            return null;
        }
        if (Redeem::current()->mode === 'steps') {
            return $this->pointsStep ? ['step' => (int) $this->pointsStep] : null;
        }

        return ['points' => $this->pointsWay === 'some' ? max(0, (int) $this->pointsCount) : 0];
    }

    public function updatedRewardOptions(): void
    {
        $this->resetValidation('rewardOptions');
        unset($this->totals, $this->loyalty);
    }

    public function updatedPayment(): void
    {
        $this->resetValidation(['payment', 'receipt']);
    }

    /* ---------- address (delivery only) ---------- */

    public function openAddress(): void
    {
        $this->resetValidation();
        $this->addressOpen = true;
    }

    /**
     * A local build without a Google server key may type the distance with a slider; every other build measures it
     * from the customer's pin on the server.
     */
    #[Computed]
    public function demoDistance(): bool
    {
        return (bool) config('shop.delivery.demo_distance') && blank(config('services.google_maps.server_key'));
    }

    /** The customer placed or moved the pin (map, search or "use my location"): measure the distance at once. */
    #[On('pin-picked')]
    public function pinPicked(mixed $lat = null, mixed $lng = null): void
    {
        if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return;
        }

        $this->address['lat'] = round((float) $lat, 6);
        $this->address['lng'] = round((float) $lng, 6);
        $measured = app(DrivingDistance::class)->measure($this->address['lat'], $this->address['lng']);
        $this->address['km'] = $measured['km'];
        $this->address['estimated'] = $measured['estimated'];
        $this->resetValidation('address.lat');
    }

    public function saveAddress(): void
    {
        $demo = $this->demoDistance();
        $data = $this->validate([
            'address.building' => ['required', 'string', 'max:120'],
            'address.street' => ['required', 'string', 'max:120'],
            'address.apartment' => ['required', 'string', 'max:40'],
            'address.floor' => ['required', 'string', 'max:40'],
            'address.directions' => ['nullable', 'string', 'max:300'],
            'address.lat' => [Rule::requiredIf(! $demo), 'nullable', 'numeric', 'between:-90,90'],
            'address.lng' => [Rule::requiredIf(! $demo), 'nullable', 'numeric', 'between:-180,180'],
            'address.km' => [Rule::requiredIf($demo), 'nullable', 'numeric', 'min:0', 'max:100'],
        ], ['address.lat.required' => __('checkout.need_pin'), 'address.lng.required' => __('checkout.need_pin')], $this->addressAttributes())['address'];

        $data['directions'] = (string) ($data['directions'] ?? '');

        if (filled($data['lat'] ?? null) && filled($data['lng'] ?? null)) {
            // Measured again here, never taken from the browser: a value set by hand in the page changes nothing.
            $data = [...$data, ...$this->measureFrom((float) $data['lat'], (float) $data['lng'])];
        } else {
            $data['km'] = (float) $data['km'];
            unset($data['lat'], $data['lng']);
        }

        $this->address = [...$this->address, ...$data];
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

    /* ---------- confirm ---------- */

    /**
     * "Confirm and pay": checks the order as the platform does, saves it as Pending and opens its tracking page.
     */
    public function placeOrder(PlaceOrder $placeOrder): void
    {
        $customer = CustomerSession::current();

        if ($this->cart()->isEmpty() || ! $customer) {
            $this->customer = null;
            $this->step = 1;

            return;
        }

        $status = ShopStatus::current();

        // The pause wins; outside the working hours the server refuses too (protocol Step 10, item 10)
        if ($status->closedBy() === 'pause') {
            throw ValidationException::withMessages(['closed' => __('orders.closed')]);
        }
        if ($status->closedBy() === 'hours') {
            throw ValidationException::withMessages(['closed' => __('hours.refused', ['when' => OpeningHours::opensLabel()])]);
        }

        if ($status->extraMinutes !== $this->busySeen) {
            $this->busySeen = $status->extraMinutes;
            unset($this->totals);
            $minutes = $this->cart()->prepMinutes() + $status->extraMinutes;

            throw ValidationException::withMessages(['closed' => __($status->extraMinutes > 0 ? 'status.busy_changed' : 'status.busy_ended', ['m' => $minutes])]);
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
            // The fee shown is the fee charged; the distance is measured again only when the shop has moved its pin.
            if (isset($this->savedAddress['lat'], $this->savedAddress['lng']) && ($this->savedAddress['origin'] ?? null) !== self::originKey()) {
                $this->savedAddress = [...$this->savedAddress, ...$this->measureFrom((float) $this->savedAddress['lat'], (float) $this->savedAddress['lng'])];
                session(['checkout.address' => $this->savedAddress]);
            }
            if (! app(DeliveryPricing::class)->isDeliverable((float) $this->savedAddress['km'])) {
                throw ValidationException::withMessages(['savedAddress' => __('checkout.out_range')]);
            }
            // The shop's minimum for delivery; PlaceOrder checks it again
            if ($this->totals['min_short'] > 0) {
                throw ValidationException::withMessages(['minimum' => $this->minimumMessage()]);
            }
        }

        $this->validate([
            'carType' => [Rule::requiredIf($channel === 'street'), 'nullable', 'string', 'max:40'],
            'carColor' => [Rule::requiredIf($channel === 'street'), 'nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:'.config('shop.order_note_max_length')],
            'payment' => ['required', Rule::in($this->paymentOptions())],
            'receipt' => [Rule::requiredIf($this->payment === 'cliq'), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'acceptTerms' => ['accepted'],
        ], [
            'acceptTerms.accepted' => __('legal.accept_required'),
            'carType.required' => __('checkout.need_car'),
            'carColor.required' => __('checkout.need_car'),
            'payment.in' => __('checkout.card_off'),
            'receipt.required' => __('checkout.need_receipt'),
        ], [
            'carType' => __('checkout.car_type'),
            'carColor' => __('checkout.car_color'),
            'notes' => __('checkout.notes'),
            'receipt' => __('checkout.cliq_file'),
        ]);

        $session = TableSession::current();
        $payment = PaymentMethod::from($this->payment);

        $order = $placeOrder->handle(
            customer: $customer,
            channel: OrderChannel::from($channel),
            payment: $payment,
            address: $channel === 'delivery' ? $this->savedAddress : null,
            session: $session,
            carType: trim($this->carType),
            carColor: trim($this->carColor),
            notes: trim($this->notes),
            receipt: $payment === PaymentMethod::Cliq ? $this->receipt : null,
            reward: $this->usePoints ? null : $this->chosenReward(),
            rewardValues: $this->usePoints ? [] : $this->rewardValueIds(),
            redeem: $this->redeemChoice(),
            termsVersion: (string) config('shop.legal.terms_version'),
        );

        session(['order_placed' => $order->reference]);
        $this->dispatch('cart-updated', state: $this->cart()->state());
        $this->redirectRoute('orders.show', ['order' => $order->reference]);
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
     * @return array{subtotal: float, fee: float|null, blocked: bool, out_of_area: bool, min_order: float, min_short: float, people: int, person_fee: float, due: float, eta: string}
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
        // The saved address is past the last band or in a gap between bands: no time and no total are shown
        $outOfArea = $channel === 'delivery' && $this->savedAddress && $fee === null;
        // The minimum counts the items after offers, before the fee and any reward; delivery orders only
        $minShort = $channel === 'delivery' ? $pricing->shortOfMinimum($subtotal) : 0.0;

        $people = $channel === 'table' ? (int) $session?->peopleCount() : 0;
        $personFee = $channel === 'table' ? (float) $session?->personFee() : 0.0;

        $quote = $this->loyalty['quote'];
        // The order time (protocol Step 10, item 12), as the order will get it when placed
        $times = OrderTimes::quote($cart->lines()->map(fn ($line) => $line->product), $channel, $channel === 'delivery' ? $this->savedAddress : null);
        $eta = $blocked ? '—' : ($channel === 'delivery' && ! $this->savedAddress
            ? __('checkout.eta_need_addr')
            : __($channel === 'delivery' ? 'orders.times.estimate_arrive' : 'orders.times.estimate_ready', ['n' => $times['total']]));

        return [
            'subtotal' => $subtotal,
            'fee' => $fee,
            'blocked' => $blocked,
            'out_of_area' => $outOfArea,
            'min_order' => $pricing->minimumOrder(),
            'min_short' => $minShort,
            'people' => $people,
            'person_fee' => $personFee,
            'discount' => $quote->discount(),
            'points_discount' => Fils::toJod($quote->redeemDiscountFils),
            'other_discount' => Fils::toJod($quote->discountFils() - $quote->redeemDiscountFils),
            'due' => Money::round(Fils::toJod(Fils::of($subtotal) + Fils::of($fee ?? 0) + Fils::of($personFee) - $quote->discountFils())),
            'eta' => $eta,
        ];
    }

    /**
     * "الحد الأدنى للتوصيل X د.أ، أضف Y د.أ": shown while a delivery order is below the shop's minimum.
     */
    public function minimumMessage(): string
    {
        return __('checkout.min_order', ['min' => Money::format($this->totals['min_order']), 'more' => Money::format($this->totals['min_short'])]);
    }

    /**
     * Loyalty points on this order (FEATURE-REVIEW item 13), worked out on the server: the points it earns, the
     * customer's balance, the rewards they can pick and the quote with the chosen one. A reward that no longer fits
     * (points spent elsewhere, item gone) is dropped with its reason.
     *
     * @return array{on: bool, signed_in: bool, quote: Quote, balance: int|null, options: Collection<int, array{reward: LoyaltyReward, usable: bool, why: string|null}>, reward: LoyaltyReward|null, rule: LoyaltyRule|null}
     */
    #[Computed]
    public function loyalty(): array
    {
        $cart = $this->cart();
        $customer = CustomerSession::current();
        $channel = $this->channel();
        $session = TableSession::current();
        $fee = $channel === 'delivery' && $this->savedAddress ? (float) app(DeliveryPricing::class)->feeFor((float) $this->savedAddress['km']) : 0.0;
        $personFee = $channel === 'table' ? (float) $session?->personFee() : 0.0;
        $on = LoyaltyRule::enabled();
        $reward = $on && $customer && ! $this->usePoints ? $this->chosenReward() : null;
        $quote = Rewards::quote($customer, $cart->lines(), $channel, $fee, $personFee);

        // «تبديل النقاط»: worked out on the server from the customer's choice; a choice that does not fit is shown
        $redeemOn = $customer && Redeem::enabled();
        $choice = $redeemOn ? $this->redeemChoice() : null;
        if ($choice !== null) {
            try {
                $quote = Rewards::quote($customer, $cart->lines(), $channel, $fee, $personFee, null, [], $choice);
            } catch (ValidationException $e) {
                $this->addError('points', collect($e->errors())->flatten()->first());
            }
        }

        if ($reward) {
            try {
                $quote = Rewards::quote($customer, $cart->lines(), $channel, $fee, $personFee, $reward, $this->rewardValueIds());
            } catch (ValidationException $e) {
                // Options still to pick keep the reward; any other problem drops it
                $errors = $e->errors();
                if (! collect(array_keys($errors))->every(fn (string $key): bool => str_starts_with($key, 'rewardOptions'))) {
                    $reward = null;
                    $this->rewardId = null;
                    $this->addError('reward', collect($errors)->flatten()->first());
                }
            }
        }

        return [
            'on' => $on,
            'signed_in' => $customer !== null,
            'quote' => $quote,
            'balance' => $on && $customer ? Points::balance($customer) : null,
            'options' => $on && $customer ? Rewards::options($customer, $cart->lines(), $channel, $fee) : collect(),
            'reward' => $reward,
            'rule' => $on ? LoyaltyRule::current() : null,
            'redeem' => $redeemOn ? $this->redeemInfo(Points::balance($customer), $quote) : null,
        ];
    }

    /**
     * What the points panel shows: the way, the steps with whether each is reached, and the points left after.
     *
     * @return array{mode: string, balance: int, steps: list<array{points: int, label: string, reached: bool, left: int}>, left_after: int, items_only: bool, min: int|null}
     */
    private function redeemInfo(int $balance, Quote $quote): array
    {
        $rule = Redeem::current();

        return [
            'mode' => $rule->mode,
            'balance' => $balance,
            'steps' => collect($rule->steps)->map(fn (array $step): array => [
                'points' => $step['points'],
                'label' => Redeem::stepLabel($step),
                'reached' => $balance >= $step['points'] && (! $rule->minPoints || $step['points'] >= $rule->minPoints),
                'left' => max(0, $step['points'] - $balance),
            ])->all(),
            'value_label' => $rule->mode === 'value' ? __('loyalty.redeem.step_line', ['n' => $rule->valuePoints, 'what' => __('loyalty.redeem.amount_off', ['v' => Money::format(Fils::toJod($rule->valueFils))])]) : null,
            'left_after' => $balance - $quote->redeemPoints,
            'min' => $rule->minPoints,
        ];
    }

    private function chosenReward(): ?LoyaltyReward
    {
        return $this->rewardId ? LoyaltyReward::with('product.optionGroups.values')->find($this->rewardId) : null;
    }

    /** @return list<int> */
    private function rewardValueIds(): array
    {
        return collect($this->rewardOptions)->flatten()->filter(fn ($id): bool => filled($id) && $id !== false)->map(fn ($id): int => (int) $id)->values()->all();
    }

    /** The free item's required option groups, for the picker. */
    public function rewardGroups(): Collection
    {
        $reward = $this->loyalty['reward'];

        return $reward?->type === RewardType::FreeItem ? $reward->product->optionGroups->where('required', true)->values() : collect();
    }

    /**
     * Payment methods a customer can pick: cash only today. Visa on delivery and CliQ are built but OFF, and online
     * card has no gateway, so it is shown as "not available" and cannot be chosen (source/admin-audit.md).
     *
     * @return list<string>
     */
    public function paymentOptions(): array
    {
        return collect(PaymentMethod::cases())
            ->filter(fn (PaymentMethod $method): bool => $method->isEnabled())
            ->map(fn (PaymentMethod $method): string => $method->value)
            ->values()
            ->all();
    }

    /**
     * The fee for the distance shown in the address sheet (demo distance until the Google key is set).
     */
    /** @return array{km: float, estimated: bool, minutes: int|null, origin: string} */
    private function measureFrom(float $lat, float $lng): array
    {
        return [...app(DrivingDistance::class)->measure($lat, $lng), 'origin' => self::originKey()];
    }

    /** The shop's pin as it was when a distance was measured. */
    private static function originKey(): string
    {
        return sprintf('%.6f,%.6f', (float) config('shop.delivery.origin.lat'), (float) config('shop.delivery.origin.lng'));
    }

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
            'receiving' => ($status = ShopStatus::current())->takesOrders(),
            'closedNote' => match ($status->closedBy()) {
                'pause' => __('orders.closed'),
                'hours' => __('hours.refused', ['when' => OpeningHours::opensLabel()]),
                default => null,
            },
            'busyExtra' => $this->busySeen = $status->extraMinutes,
        ])->extends('layouts.shop', ['title' => __('checkout.title'), 'page' => 'checkout'])->section('content');
    }

    private function cart(): Cart
    {
        return app(Cart::class);
    }

    private function cartChanged(): void
    {
        unset($this->totals, $this->loyalty);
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
            'address.lat' => __('checkout.pin'),
            'address.lng' => __('checkout.pin'),
        ];
    }
}
