@extends('layouts.shop', ['title' => __('shop.mp_title'), 'page' => 'menu'])

{{-- Menu: Baianati Platform's /menu UX (baianati-reference/platform-ux.md, source/platform-pages/menu.*.html) in The
     Line's look. All categories as sections on one page, sticky category tabs with scroll-spy, collapsible sections,
     unavailable items grouped and disabled. --}}
@section('content')
<main class="mp" id="menuTop">
  <div class="wrap mp-head">
    <h1 class="d-m">{{ __('shop.mp_title') }}</h1>
    <p>{{ __('shop.mp_sub') }}</p>
    <form class="search" id="searchForm" role="search" action="{{ route('menu') }}">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input id="search" name="q" type="search" placeholder="{{ __('shop.search_ph') }}" aria-label="{{ __('shop.search_ph') }}" autocomplete="off">
      <button class="btn primary xs" type="submit">{{ __('shop.search_btn') }}</button>
    </form>
  </div>

  {{-- Sticky category tab bar: "All" first, then one pill per category (round image + name) --}}
  <div class="cat-bar" id="catBar">
    <button type="button" class="cat-arrow prev" id="catPrev" aria-label="‹">‹</button>
    <nav class="cat-tabs" id="catTabs" aria-label="Categories">
      <button type="button" class="cat-tab on" data-tab="all" aria-current="true"><span class="cat-dot">{{ mb_substr(__('shop.all'), 0, 1) }}</span><span>{{ __('shop.all') }}</span></button>
      @if ($offers->isNotEmpty())
        <button type="button" class="cat-tab cat-offers" data-tab="offers"><span class="cat-dot">%</span><span>{{ __('shop.offers') }}</span></button>
      @endif
      @foreach ($sections as $category)
        <button type="button" class="cat-tab" data-tab="{{ $category->id }}"><span class="cat-dot">@if ($category->image_tab)<img src="{{ asset($category->image_tab) }}" alt="" width="32" height="32">@endif</span><span>{{ $category->tr('name') }}</span></button>
      @endforeach
    </nav>
    <button type="button" class="cat-arrow next" id="catNext" aria-label="›">›</button>
  </div>

  {{-- #allAnchor is the platform's menu-all-anchor --}}
  <div class="wrap mp-list"><div class="all-anchor" id="allAnchor" aria-hidden="true"></div><div id="sections">
    {{-- Offers (FEATURE-REVIEW item 11): fills itself from the products on offer now and disappears when none runs --}}
    @if ($offers->isNotEmpty())
      <section class="msec msec-offers" id="cat-offers" data-sec="offers">
        <button type="button" class="msec-h" data-collapse="offers" aria-expanded="true" aria-controls="secList-offers">
          <span class="msec-t"><span class="msec-title">{{ __('shop.offers') }}</span><span class="msec-count">{{ \App\Shop\MenuText::count($offers->count()) }}</span></span>
          <span class="chev" aria-hidden="true"></span>
        </button>
        <div class="msec-body" id="secList-offers"><div class="msec-in">
          @foreach ($offers as $product)
            @include('partials.menu-row', ['category' => $product->category ?? $sections->first()])
          @endforeach
        </div></div>
      </section>
    @endif
    @foreach ($sections as $category)
      @php($on = $category->sectionProducts->filter->isOrderable())
      @php($off = $category->sectionProducts->reject->isOrderable())
      <section class="msec" id="cat-{{ $category->id }}" data-sec="{{ $category->id }}">
        <button type="button" class="msec-h" data-collapse="{{ $category->id }}" aria-expanded="true" aria-controls="secList-{{ $category->id }}">
          <span class="msec-t"><span class="msec-title">{{ $category->tr('name') }}</span><span class="msec-count">{{ \App\Shop\MenuText::count($on->count()) }}</span></span>
          <span class="chev" aria-hidden="true"></span>
        </button>
        <div class="msec-body" id="secList-{{ $category->id }}"><div class="msec-in">
          @foreach ($on as $product)
            @include('partials.menu-row')
          @endforeach
          @if ($off->isNotEmpty())
            <div class="na-group">
              <button type="button" class="na-h" data-na="{{ $category->id }}" aria-expanded="false"><span>{{ \App\Shop\MenuText::unavailable($off->count()) }}</span><span class="chev" aria-hidden="true"></span></button>
              <div class="na-list">
                @foreach ($off as $product)
                  @include('partials.menu-row')
                @endforeach
              </div>
            </div>
          @endif
        </div></div>
      </section>
    @endforeach
  </div></div>
  <p class="empty" id="empty" hidden>{{ __('shop.no_found') }}</p>
</main>
@endsection

@push('scripts')
  @vite('resources/js/menu.js')
@endpush
