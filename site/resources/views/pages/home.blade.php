@use('App\Shop\SiteContent')
@extends('layouts.shop', ['page' => 'home'])

@section('skip')
  <a class="skip" href="{{ route('menu') }}">{{ __('shop.skip') }}</a>
@endsection

@section('content')
<main id="top">
  {{-- Scroll story: scenes are rendered by resources/js/story.js from data/scenes.json. Never hard-code them here. --}}
  @php
      $scenes = collect($story['scenes'] ?? []);
      $hasReveal = $scenes->contains('layout', 'reveal');
      $hasScenes = $scenes->contains(fn ($s) => ($s['layout'] ?? null) !== 'reveal');
  @endphp
  {{-- Option C stage (layout "reveal" in data/scenes.json): rendered by resources/js/reveal.js --}}
  <section class="reveal" id="reveal" aria-label="{{ __('shop.brand') }}" @unless($hasReveal) hidden @endunless></section>
  <section class="story" id="story" aria-label="The Line" @unless($hasScenes) hidden @endunless>
    <div class="stage" id="stage"></div>
  </section>

  {{-- Menu teaser: the menu is its own page (Baianati Platform's UX) --}}
  <section class="teaser" id="menu">
    <div class="wrap">
      <h2 class="d-m">{{ SiteContent::text('home', 'menu_h') }}</h2>
      <p class="muted">{{ SiteContent::text('home', 'menu_teaser') }}</p>
      <div class="tz-cats">
        @foreach ($sections->filter(fn ($c) => $c->sectionProducts->contains->isOrderable()) as $category)
          <a class="tz-cat" href="{{ route('menu') }}#cat-{{ $category->id }}"><span>@if ($category->image_tab)<img src="{{ asset($category->image_tab) }}" alt="" width="76" height="76" loading="lazy">@endif</span>{{ $category->tr('name') }}</a>
        @endforeach
      </div>
      <a class="btn primary" href="{{ route('menu') }}">{{ SiteContent::text('home', 'full_menu') }}</a>
    </div>
  </section>
</main>

{{-- Channel chooser (item sheet and note dialogs are created by shop.js) --}}
<dialog class="sheet" id="channelSheet" aria-labelledby="chTitle"></dialog>
@endsection

@push('scripts')
  <script>window.TL_STORY = {{ Js::from($story) }};</script>
  @vite('resources/js/story.js')
@endpush
