@extends('layouts.ops', ['title' => __('ops.qr_title')])

@section('content')
<main class="ops-qr">
  <div class="ops-qr-head">
    <div><h1>{{ __('ops.qr_title') }}</h1><p class="hint">{{ __('ops.qr_hint') }}</p></div>
    <button type="button" class="btn primary" onclick="window.print()">{{ __('ops.qr_print') }}</button>
  </div>
  @foreach ($groups as $kind => $cards)
    <section class="qr-group">
      <h2>{{ __('ops.qr_group.'.$kind) }} <small>({{ $cards->count() }})</small></h2>
      <div class="qr-grid">
        @foreach ($cards as $card)
          <figure class="qr-card">
            <span class="qr-card-logo">@include('partials.logo')</span>
            <figcaption><b>{{ $card['unit']->label() }}</b><small>{{ __('ops.qr_scan') }}</small></figcaption>
            <div class="qr-svg">{!! $card['svg'] !!}</div>
            <code dir="ltr">{{ $card['url'] }}</code>
          </figure>
        @endforeach
      </div>
    </section>
  @endforeach
</main>
@endsection
