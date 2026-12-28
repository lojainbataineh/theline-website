@extends('layouts.shop', ['title' => __('pages.privacy.title'), 'page' => 'privacy'])

@section('content')
<main class="pg">
  <div class="wrap legal">
    <h1 class="d-m pg-title">{{ __('pages.privacy.title') }}</h1>
    <p class="muted small">{{ __('pages.privacy.updated') }}</p>
    <p>{{ __('pages.privacy.intro') }}</p>
    @foreach (__('pages.privacy.sections') as $section)
      <h2>{{ $section['title'] }}</h2>
      <p>{{ $section['text'] }}</p>
      @isset($section['items'])
        <ul>
          @foreach ($section['items'] as $item)
            <li>{{ $item }}</li>
          @endforeach
        </ul>
      @endisset
    @endforeach
    @include('partials.legal-contact')
  </div>
</main>
@endsection
