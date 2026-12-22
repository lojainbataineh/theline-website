@extends('layouts.shop', ['title' => __('pages.contact.title'), 'page' => 'contact'])

@php
    $locale = app()->getLocale();
    $map = 'https://www.google.com/maps/search/?api=1&query='.config('shop.contact.map.lat').','.config('shop.contact.map.lng');
@endphp
@section('content')
<main class="pg">
  <div class="wrap pg-body">
    <h1 class="d-m pg-title">{{ __('pages.contact.headline') }}</h1>
    <p class="muted">{{ __('pages.contact.intro') }}</p>
  </div>

  <div class="wrap pg-grid contact-grid">
    <div class="contact-list">
      <a class="pg-card c-row" href="tel:{{ config('shop.contact.phone') }}"><span>{{ __('pages.contact.phone') }}</span><b dir="ltr">{{ config('shop.contact.phone') }}</b></a>
      <a class="pg-card c-row" href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener"><span>{{ __('pages.contact.whatsapp') }}</span><b dir="ltr">{{ config('shop.contact.phone') }}</b></a>
      <a class="pg-card c-row" href="mailto:{{ config('shop.contact.email') }}"><span>{{ __('pages.contact.email') }}</span><b class="break">{{ config('shop.contact.email') }}</b></a>
      <a class="pg-card c-row" href="{{ $map }}" target="_blank" rel="noopener"><span>{{ __('pages.contact.location') }}</span><b>{{ config('shop.contact.address.'.$locale) }}</b></a>
      <div class="pg-card c-row"><span>{{ __('pages.contact.hours') }}</span><b>{{ config('shop.contact.hours.'.$locale) }}</b></div>
      <div class="pg-card c-row"><span>{{ __('pages.contact.social') }}</span><b class="c-social"><a href="{{ config('shop.contact.instagram') }}" target="_blank" rel="noopener">Instagram</a><a href="{{ config('shop.contact.facebook') }}" target="_blank" rel="noopener">Facebook</a></b></div>
    </div>

    <livewire:contact-form />
  </div>
</main>
@endsection
