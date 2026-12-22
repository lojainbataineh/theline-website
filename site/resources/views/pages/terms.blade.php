@extends('layouts.shop', ['title' => __('pages.terms.title'), 'page' => 'terms'])

@section('content')
<main class="pg">
  <div class="wrap legal">
    <h1 class="d-m pg-title">{{ __('pages.terms.title') }}</h1>
    <p>{{ __('pages.terms.intro') }}</p>
    @foreach (__('pages.terms.sections') as $section)
      <h2>{{ $section['title'] }}</h2>
      <p>{{ $section['text'] }}</p>
    @endforeach
    @include('partials.legal-contact')
  </div>
</main>
@endsection
