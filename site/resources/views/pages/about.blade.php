@extends('layouts.shop', ['title' => __('pages.about.title'), 'page' => 'about'])

{{-- About: facts only (no ready-made about texts, BRIEF 8.2). The café photo is the shop's own. --}}
@php
    $locale = app()->getLocale();
    $map = 'https://www.google.com/maps/search/?api=1&query='.config('shop.contact.map.lat').','.config('shop.contact.map.lng');
    $fee = \App\Shop\Money::format((float) config('shop.sales_units.per_person_fee'));
@endphp
@section('content')
<main class="pg">
  <section class="pg-hero" style="background-image:url('{{ asset('images/banners/cafe.jpg') }}')">
    <div class="wrap">
      <h1 class="d-l">{{ __('shop.foot_line') }}</h1>
      <p>{{ __('pages.about.kicker') }} — {{ __('pages.about.intro') }}</p>
    </div>
  </section>

  <div class="wrap pg-body pg-grid">
    <div class="pg-card">
      <h2 class="pg-h">{{ __('pages.about.where_h') }}</h2>
      <p>{{ config('shop.contact.address.'.$locale) }}</p>
      <a class="link-btn" href="{{ $map }}" target="_blank" rel="noopener">{{ __('pages.about.map') }}</a>
    </div>
    <div class="pg-card">
      <h2 class="pg-h">{{ __('pages.about.hours_h') }}</h2>
      <p>{{ config('shop.contact.hours.'.$locale) }}</p>
    </div>
    <div class="pg-card pg-wide">
      <h2 class="pg-h">{{ __('pages.about.ways_h') }}</h2>
      <ul class="pg-list">
        @if (config('shop.sales_units.tables') > 0)
          <li>{{ __('pages.about.way_table', ['fee' => $fee]) }}</li>
        @endif
        @if (config('shop.pickup.enabled'))
          <li>{{ __('pages.about.way_pickup') }}</li>
        @endif
        <li>{{ __('pages.about.pay') }}</li>
      </ul>
    </div>
  </div>

  <div class="wrap pg-body">
    <h2 class="d-m">{{ __('pages.about.menu_h') }}</h2>
    <p class="muted">{{ __('pages.about.menu_l') }}</p>
    <div class="tz-cats pg-cats">
      @foreach ($sections->filter(fn ($c) => $c->sectionProducts->contains->isOrderable()) as $category)
        <a class="tz-cat" href="{{ route('menu') }}#cat-{{ $category->id }}"><span>@if ($category->image_tab)<img src="{{ asset($category->image_tab) }}" alt="" width="76" height="76" loading="lazy">@endif</span>{{ $category->tr('name') }}<small class="muted">{{ \App\Shop\MenuText::count($category->sectionProducts->filter->isOrderable()->count()) }}</small></a>
      @endforeach
    </div>
    <a class="btn primary" href="{{ route('menu') }}">{{ __('pages.about.cta') }}</a>
  </div>
</main>
@endsection
