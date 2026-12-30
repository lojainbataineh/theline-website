{{--
  The Line storefront layout (Baianati). Arabic RTL by default, English second. Tokens: docs/DESIGN.md.
  Variables: $title (page title), $page (home | menu | checkout | about | contact | terms | privacy),
  $catalog and $cartState (menu and home only).
--}}
@php
    use App\Shop\Money;
    use App\Shop\TableSession;
    $page = $page ?? 'page';
    $unit = TableSession::current();
    $isAr = app()->getLocale() === 'ar';
    $cart = $cartState ?? app(\App\Shop\Cart::class)->state();
    $askPeople = $unit && $unit->chargesPerPerson() && ! session('qr_popup_seen');
    if ($askPeople) { session(['qr_popup_seen' => true]); }
    $personFeeLabel = Money::format((float) config('shop.sales_units.per_person_fee'));
    $shopStatus = \App\Shop\ShopStatus::current();
    // The pause or the working hours (protocol Step 10, item 10) close ordering; the menu stays open.
    $closedBy = $shopStatus->closedBy();
    $receiving = $closedBy === null;
    // The busy notice shows where ordering happens: the menu and the cart / checkout.
    $busyExtra = in_array($page, ['menu', 'checkout'], true) ? $shopStatus->activeExtraMinutes() : 0;
    // Outside the hours there is nobody to call: no waiter button
    $hoursOpen = \App\Shop\OpeningHours::isOpen();
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}" @class(['page-light' => $page !== 'home', 'has-table' => $unit, 'is-closed' => ! $receiving, 'is-busy' => $busyExtra > 0, 'has-cart' => $cart['count'] > 0 && $page !== 'checkout'])>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) ? $title.' — ' : '' }}{{ __('shop.brand') }}</title>
<meta name="theme-color" content="#100c09">
<link rel="icon" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
{{-- Home screen (protocol Step 10, item 30) --}}
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ __('shop.brand_short') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;500;600;700;800&family=Anton&family=Archivo+Black&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
@livewireStyles
</head>
<body data-page="{{ $page }}">
@yield('skip')

@if (app()->environment('local'))
  <div class="dev-flag">{{ __('shop.dev_flag') }}</div>
@endif

@include('partials.header', ['page' => $page, 'cart' => $cart])

@if ($closedBy === 'hours')
  <p class="closed-bar hours-bar" role="status">🕘 {{ __('hours.closed_bar', ['when' => \App\Shop\OpeningHours::opensLabel()]) }}</p>
@elseif ($closedBy === 'pause')
  <p class="closed-bar" role="status">{{ __('orders.closed_bar') }}</p>
@endif
@if ($busyExtra > 0)
  <p class="closed-bar busy-bar" role="status">⏱ {{ __('status.busy_bar', ['n' => $busyExtra]) }}</p>
@endif

@if ($unit)
  {{-- QR session bar: the sales unit, the 30-minute timer and call the waiter --}}
  <div class="table-bar" id="tableBar" data-seconds-left="{{ $unit->secondsLeft() }}">
    <span class="tb-meta"><b>{{ $unit->isStreet() ? '🚗' : '☕' }} <bdi>{{ $unit->label() }}</bdi></b><small id="tbTimer"></small></span>
    @if ($unit->showsWaiterButton() && $hoursOpen)
      <button class="btn primary xs" id="waiterBtn" type="button" data-label="🔔 {{ __('shop.call_waiter') }}">🔔 {{ __('shop.call_waiter') }}</button>
    @endif
  </div>
@endif

@yield('content')

@include('partials.footer')

@if ($page !== 'checkout')
  {{-- Floating cart bar (platform psMenuFixedCart): View cart · count · total --}}
  <a class="cart-bar{{ $cart['count'] > 0 ? ' on' : '' }}" id="cartBar" href="{{ route('checkout') }}" aria-hidden="{{ $cart['count'] > 0 ? 'false' : 'true' }}" tabindex="{{ $cart['count'] > 0 ? 0 : -1 }}">
    <span class="cb-main"><svg width="20" height="20" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>{{ __('shop.view_cart') }}</span>
    <span class="cb-meta"><span class="cb-count" data-cart-count>{{ $cart['count'] }}</span><b data-cart-total>{{ $cart['subtotal_label'] }}</b></span>
  </a>
@endif

<a class="wa-float" href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg>
</a>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

@if ($unit?->showsWaiterButton())
  {{-- Call the waiter (platform ensureCallWaiterModal: title, optional note up to 1000, Close / Send).
       The call shows on the live orders screen; the same table session may call again after 5 minutes. --}}
  <dialog class="sheet small" id="waiterSheet" aria-labelledby="waiterTitle">
    <form class="sh-in" id="waiterForm" novalidate>
      <h3 class="nm-title" id="waiterTitle">{{ __('shop.waiter_title') }}</h3>
      <p class="hint" id="waiterWait" hidden></p>
      <label class="field"><span>{{ __('shop.waiter_note') }}</span><textarea name="note" maxlength="{{ config('shop.waiter_note_max_length') }}" placeholder="{{ __('shop.waiter_ph') }}"></textarea></label>
      <div class="nm-actions"><button type="button" class="btn outline sm" data-close>{{ __('shop.close') }}</button><button type="submit" class="btn primary sm">{{ __('shop.waiter_send') }}</button></div>
    </form>
  </dialog>
@endif

@if ($unit?->chargesPerPerson())
  {{-- People count for the per-person fee, asked once per QR scan; "Edit" in the checkout summary reopens it --}}
  <dialog class="sheet small" id="qrPop" @if($askPeople) data-open-on-load @endif aria-labelledby="qrTitle">
    <div class="sh-in center">
      <span class="qr-logo">@include('partials.logo')</span>
      <h2 class="d-m" id="qrTitle">{{ config('shop.sales_units.order_popup.title.'.app()->getLocale()) ?: __('shop.people_title') }}</h2>
      <p class="lead">{{ config('shop.sales_units.order_popup.text.'.app()->getLocale()) ?: __('shop.people_text', ['fee' => $personFeeLabel]) }}</p>
      <div class="stepper big" role="group" aria-label="{{ __('shop.people_n') }}"><button type="button" class="ghost" id="pMinus" aria-label="{{ __('shop.qty_dec') }}">−</button><span id="pN">{{ max(1, $unit->people) }}</span><button type="button" class="ghost" id="pPlus" aria-label="{{ __('shop.qty_inc') }}">+</button></div>
      <button class="btn primary block" id="pGo" type="button">{{ __('shop.start_order') }}</button>
    </div>
  </dialog>
@endif

@php
    $tlConfig = [
        'locale' => app()->getLocale(),
        'strings' => __('shop') + ['no_returns' => __('legal.no_returns'), 'no_returns_more' => __('legal.no_returns_more')],
        'cart' => $cart,
        'routes' => [
            'lines' => route('cart.lines.store'),
            'line' => url('/cart/lines'),
            'decrement' => url('/cart/products'),
            'menu' => route('menu'),
            'checkout' => route('checkout'),
            'returns' => route('terms').'#returns',
            'order' => url('/order'),
            'people' => route('table.people'),
            'waiter' => route('waiter.store'),
            'waiterStatus' => route('waiter.status'),
            // The customer's live order status (resources/js/orders-live.js); only for a signed-in customer.
            'liveOrders' => \App\Shop\CustomerSession::current() ? route('orders.live') : null,
        ],
        'channel' => session('checkout.method'),
        'session' => $unit ? ['table' => $unit->isTable(), 'street' => $unit->isStreet(), 'label' => $unit->label(), 'people' => $unit->peopleCount(), 'max_people' => (int) config('shop.sales_units.max_people')] : null,
        'shop' => [
            'delivery' => (bool) config('shop.delivery.enabled'),
            'person_fee_label' => $personFeeLabel,
            // Extra minutes a busy shop adds to every preparation time shown.
            'busy_extra' => $shopStatus->activeExtraMinutes(),
        ],
        'catalog' => $catalog ?? null,
        // Home screen and order notifications (resources/js/pwa.js, protocol Step 10, item 30)
        'pwa' => [
            'push_key' => config('services.webpush.public_key') ?: null,
            'strings' => __('customer_push'),
        ],
    ];
@endphp
<script>window.TL_CONFIG = {{ Js::from($tlConfig) }};</script>
@stack('scripts')
@livewireScripts
</body>
</html>
