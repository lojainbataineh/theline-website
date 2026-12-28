@php($locale = app()->getLocale())
<footer class="foot">
  <div class="wrap foot-in">
    <span class="foot-logo">@include('partials.brand')</span>
    <div>
      <p class="d-m foot-line">{{ __('shop.foot_line') }}</p>
      <p class="muted">{{ config('shop.contact.address.'.$locale) }} · {{ config('shop.contact.hours.'.$locale) }}</p>
      <p class="muted"><a href="tel:{{ config('shop.contact.phone') }}" dir="ltr">{{ config('shop.contact.phone') }}</a> · <a href="mailto:{{ config('shop.contact.email') }}">{{ config('shop.contact.email') }}</a></p>
      <p><a href="{{ config('shop.contact.instagram') }}" target="_blank" rel="noopener">Instagram</a> · <a href="{{ config('shop.contact.facebook') }}" target="_blank" rel="noopener">Facebook</a> · <a href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener">WhatsApp</a></p>
      <p class="foot-nav"><a href="{{ route('menu') }}">{{ __('shop.nav_menu') }}</a><a href="{{ route('about') }}">{{ __('shop.nav_about') }}</a><a href="{{ route('contact') }}">{{ __('shop.nav_contact') }}</a><a href="{{ route('terms') }}">{{ __('shop.terms') }}</a><a href="{{ route('privacy') }}">{{ __('shop.privacy') }}</a></p>
    </div>
  </div>
  <p class="muted small wrap">© {{ date('Y') }} The Line Coffee House. {{ __('shop.rights') }}</p>
  <x-powered-by on="dark" />
</footer>
