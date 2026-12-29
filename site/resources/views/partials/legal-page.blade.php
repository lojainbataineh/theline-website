{{-- A legal page from App\Shop\LegalText: numbered sections, each with a paragraph, a list and a closing note.
     Section ids are anchors (/terms#returns). --}}
<main class="pg">
  <div class="wrap legal">
    <h1 class="d-m pg-title">{{ $legal['title'] }}</h1>
    <p class="legal-date">{{ __('legal.updated') }}@isset($version) · {{ __('legal.version', ['version' => $version]) }}@endisset</p>
    <p class="legal-intro">{{ $legal['intro'] }}</p>
    <nav class="legal-toc" aria-label="{{ $legal['title'] }}">
      <ol>
        @foreach ($legal['sections'] as $section)
          <li><a href="#{{ $section['id'] }}">{{ $section['title'] }}</a></li>
        @endforeach
      </ol>
    </nav>
    @foreach ($legal['sections'] as $section)
      <section id="{{ $section['id'] }}" @class(['legal-sec', 'legal-key' => $section['highlight'] ?? false])>
        <h2><span class="legal-n">{{ $loop->iteration }}.</span> {{ $section['title'] }}</h2>
        @isset($section['text'])<p>{{ $section['text'] }}</p>@endisset
        @if ($section['items'])
          <ul>
            @foreach ($section['items'] as $item)
              <li>@if ($item['lead'])<strong>{{ $item['lead'] }}</strong> @endif{{ $item['text'] }}</li>
            @endforeach
          </ul>
        @endif
        @isset($section['note'])<p>{{ $section['note'] }}</p>@endisset
        @isset($section['link'])<p><a href="{{ route($section['link']['route']) }}">{{ $section['link']['label'] }}</a></p>@endisset
        @if ($section['contact'] ?? false)
          @include('partials.legal-contact-lines')
        @endif
      </section>
    @endforeach
    <section class="legal-sec" id="contact-us">
      <h2>{{ __('legal.contact.title') }}</h2>
      <p>{{ __('shop.brand') }}<br>{{ config('shop.contact.address.'.app()->getLocale()) }}</p>
      @include('partials.legal-contact-lines')
    </section>
  </div>
</main>
