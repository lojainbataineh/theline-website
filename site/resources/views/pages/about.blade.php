@use('App\Shop\SiteContent')
@extends('layouts.shop', ['title' => SiteContent::text('about', 'title'), 'page' => 'about'])

{{-- About: facts, and the texts the shop writes in «محتوى الموقع» (SiteContent 'about'); approved ratings at the end. The café photo is the shop's own. --}}
@php
    $locale = app()->getLocale();
    $map = 'https://www.google.com/maps/search/?api=1&query='.config('shop.contact.map.lat').','.config('shop.contact.map.lng');
    $fee = \App\Shop\Money::format((float) config('shop.sales_units.per_person_fee'));
@endphp
@section('content')
<main class="pg">
  <section class="pg-hero" style="background-image:url('{{ asset('images/banners/cafe.jpg') }}')">
    <div class="wrap">
      <h1 class="d-l">{{ SiteContent::text('about', 'headline') }}</h1>
      <p>{{ SiteContent::text('about', 'kicker') }} — {{ SiteContent::text('about', 'intro') }}</p>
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
    <h2 class="d-m">{{ SiteContent::text('about', 'menu_h') }}</h2>
    <p class="muted">{{ SiteContent::text('about', 'menu_l') }}</p>
    <div class="tz-cats pg-cats">
      @foreach ($sections->filter(fn ($c) => $c->sectionProducts->contains->isOrderable()) as $category)
        <a class="tz-cat" href="{{ route('menu') }}#cat-{{ $category->id }}"><span>@if ($category->image_tab)<img src="{{ asset($category->image_tab) }}" alt="" width="76" height="76" loading="lazy">@endif</span>{{ $category->tr('name') }}<small class="muted">{{ \App\Shop\MenuText::count($category->sectionProducts->filter->isOrderable()->count()) }}</small></a>
      @endforeach
    </div>
    <a class="btn primary" href="{{ route('menu') }}">{{ SiteContent::text('about', 'cta') }}</a>
  </div>

  @if ($ratings->isNotEmpty())
    {{-- Approved ratings only (the shop's yes in the admin), with the customer's first name --}}
    <section class="wrap pg-body" id="ratings" aria-labelledby="ratings-h">
      <h2 class="d-m" id="ratings-h">{{ SiteContent::text('about', 'ratings_h') }}</h2>
      <div class="pg-grid rv-grid">
        @foreach ($ratings as $rating)
          <figure class="pg-card rv">
            <p class="rv-stars" aria-label="{{ __('pages.about.stars', ['n' => $rating->stars]) }}">{{ str_repeat('★', $rating->stars) }}<span>{{ str_repeat('★', 5 - $rating->stars) }}</span></p>
            @if (filled($rating->comment))
              <blockquote>{{ $rating->comment }}</blockquote>
            @elseif ($rating->reasons)
              <p class="muted">{{ implode('، ', $rating->reasonLabels()) }}</p>
            @endif
            <figcaption class="muted small">{{ $rating->publicName() }} · {{ $rating->created_at->translatedFormat('F Y') }}</figcaption>
          </figure>
        @endforeach
      </div>
    </section>
  @endif
</main>
@endsection
