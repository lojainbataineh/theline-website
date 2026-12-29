@use('App\Shop\SiteContent')
@extends('layouts.shop', ['title' => SiteContent::text('branches', 'title'), 'page' => 'branches'])

{{-- «فروعنا»: the branches the shop shows (web admin and app «فروعنا»), with the texts from «محتوى الموقع». --}}
@section('content')
<main class="pg">
  <section class="pg-hero" style="background-image:url('{{ asset('images/banners/cafe.jpg') }}')">
    <div class="wrap">
      <h1 class="d-l">{{ SiteContent::text('branches', 'title') }}</h1>
      <p>{{ SiteContent::text('branches', 'intro') }}</p>
    </div>
  </section>

  <div class="wrap pg-body pg-grid">
    @forelse ($branches as $branch)
      <article class="pg-card br">
        @if ($branch->imageUrl())
          <img class="br-img" src="{{ $branch->imageUrl() }}" alt="" loading="lazy" width="640" height="360">
        @endif
        <h2 class="pg-h">{{ $branch->tr('name') }}</h2>
        <p>{{ $branch->tr('address') }}</p>
        @if ($branch->tr('hours'))
          <p class="muted"><strong>{{ __('pages.branches.hours') }}:</strong> {{ $branch->tr('hours') }}</p>
        @endif
        @if ($branch->phone)
          <p class="muted"><strong>{{ __('pages.branches.phone') }}:</strong> <a href="tel:{{ $branch->phone }}" dir="ltr">{{ $branch->phone }}</a></p>
        @endif
        @if ($branch->mapUrl())
          <a class="link-btn" href="{{ $branch->mapUrl() }}" target="_blank" rel="noopener">{{ __('pages.branches.map') }}</a>
        @endif
      </article>
    @empty
      <p class="muted">{{ __('pages.branches.none') }}</p>
    @endforelse
  </div>
</main>
@endsection
