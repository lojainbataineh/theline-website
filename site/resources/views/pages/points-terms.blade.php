{{-- "شروط النقاط": a draft for Baianati's approval (FEATURE-REVIEW item 13), linked from "My points" and checkout. --}}
@extends('layouts.shop')

@section('content')
<main class="pg">
  <div class="wrap legal">
    <h1 class="d-m pg-title">{{ __('loyalty.terms.title') }}</h1>
    @if (filled(__('loyalty.terms.draft')))<p class="hint"><b>{{ __('loyalty.terms.draft') }}</b></p>@endif
    <p>{{ __('loyalty.terms.intro', ['shop' => config('shop.name.'.app()->getLocale())]) }}</p>
    @foreach (__('loyalty.terms.sections') as $section)
      <h2>{{ $section['title'] }}</h2>
      <p>{{ str_replace([':amount', ':points'], [number_format($rule->amountJod(), 2), $rule->points], $section['text']) }}</p>
    @endforeach
    <p><a href="{{ route('points') }}">{{ __('loyalty.title') }}</a></p>
    <h2>{{ __('legal.contact.title') }}</h2>
    @include('partials.legal-contact-lines')
  </div>
</main>
@endsection
