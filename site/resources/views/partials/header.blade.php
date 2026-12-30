@use('App\Shop\SiteContent')
@php($isAr = app()->getLocale() === 'ar')
<header class="hdr" id="hdr" x-data="{ open: false }">
  <a class="hdr-logo" href="{{ route('home') }}" aria-label="{{ __('shop.brand') }}">@include('partials.brand')</a>
  <nav class="hdr-nav" aria-label="Main">
    <a href="{{ route('home') }}" @if($page === 'home') aria-current="page" @endif>{{ SiteContent::text('header', 'nav_home') }}</a>
    @if ($page === 'home')
      <button type="button" data-act="layout" data-layout="build" data-at="0.13" hidden>{{ __('shop.nav_build') }}</button>
    @endif
    <a href="{{ route('menu') }}" @if($page === 'menu') aria-current="page" @endif>{{ SiteContent::text('header', 'nav_menu') }}</a>
    @if ($page === 'home')
      <button type="button" data-open="channels">{{ SiteContent::text('header', 'nav_order_ways') }}</button>
    @else
      <a href="{{ route('home') }}#ways">{{ SiteContent::text('header', 'nav_order_ways') }}</a>
    @endif
    <a class="nav-extra" href="{{ route('about') }}" @if($page === 'about') aria-current="page" @endif>{{ SiteContent::text('header', 'nav_about') }}</a>
    @if (SiteContent::on('header', 'branches_link'))
      <a class="nav-extra" href="{{ route('branches') }}" @if($page === 'branches') aria-current="page" @endif>{{ SiteContent::text('header', 'nav_branches') }}</a>
    @endif
    <a class="nav-extra" href="{{ route('contact') }}" @if($page === 'contact') aria-current="page" @endif>{{ SiteContent::text('header', 'nav_contact') }}</a>
    <a class="nav-extra" href="{{ route('orders.index') }}" @if($page === 'orders') aria-current="page" @endif>{{ __('shop.my_orders') }}</a>
    <a class="nav-legal" href="{{ route('terms') }}" @if($page === 'terms') aria-current="page" @endif>{{ __('shop.terms') }}</a>
    <a class="nav-legal" href="{{ route('privacy') }}" @if($page === 'privacy') aria-current="page" @endif>{{ __('shop.privacy') }}</a>
  </nav>
  <div class="hdr-actions">
    <a class="ghost lang" href="{{ route('locale', ['locale' => $isAr ? 'en' : 'ar', 'redirect' => request()->getRequestUri()]) }}" hreflang="{{ $isAr ? 'en' : 'ar' }}" aria-label="{{ __('shop.language') }}">{{ __('shop.language_short') }}</a>
    <a class="ghost bag-btn" href="{{ route('checkout') }}" aria-label="{{ __('shop.cart') }}" @if($page === 'checkout') aria-current="page" @endif>
      <svg width="24" height="24" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>
      <span class="bag-count" @if(! $cart['count']) hidden @endif>{{ $cart['count'] }}</span>
    </a>
    @if ($page === 'home')
      <button class="btn primary sm hdr-cta" type="button" data-open="channels">{{ __('shop.order_now') }}</button>
    @else
      <a class="ghost call-btn" href="tel:{{ config('shop.contact.phone') }}" aria-label="{{ __('shop.call') }}">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>
      </a>
    @endif
    <button class="ghost menu-btn" type="button" @click="open = !open" :aria-expanded="open" aria-controls="mobileNav" aria-label="{{ __('shop.menu_open') }}">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
  </div>
  @if ($page === 'home')
    <i class="progress" id="progress"></i>
  @endif
  {{-- Phone menu: the same links as the desktop bar --}}
  <nav class="mobile-nav" id="mobileNav" x-show="open" x-cloak x-transition.opacity @click.outside="open = false" @keydown.escape.window="open = false" aria-label="Main">
    <a href="{{ route('home') }}">{{ SiteContent::text('header', 'nav_home') }}</a>
    <a href="{{ route('menu') }}">{{ SiteContent::text('header', 'nav_menu') }}</a>
    <a href="{{ route('home') }}#ways">{{ SiteContent::text('header', 'nav_order_ways') }}</a>
    <a href="{{ route('about') }}">{{ SiteContent::text('header', 'nav_about') }}</a>
    @if (SiteContent::on('header', 'branches_link'))
      <a href="{{ route('branches') }}">{{ SiteContent::text('header', 'nav_branches') }}</a>
    @endif
    <a href="{{ route('contact') }}">{{ SiteContent::text('header', 'nav_contact') }}</a>
    <a href="{{ route('orders.index') }}">{{ __('shop.my_orders') }}</a>
    <a href="{{ route('terms') }}">{{ __('shop.terms') }}</a>
    <a href="{{ route('privacy') }}">{{ __('shop.privacy') }}</a>
    <a href="{{ route('refunds') }}">{{ __('legal.refunds_link') }}</a>
  </nav>
</header>
