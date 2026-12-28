@php($search = mb_strtolower($product->name_ar.' '.$product->name_en.' '.$product->description_ar.' '.$product->description_en.' '.$category->name_ar.' '.$category->name_en))
<article class="row{{ $product->isOrderable() ? '' : ' na' }}" data-id="{{ $product->id }}" data-search="{{ $search }}">
  <button type="button" class="row-open" data-open="{{ $product->id }}" @disabled(! $product->isOrderable()) aria-label="{{ $product->tr('name') }}"></button>
  <div class="row-img"><img src="{{ $product->imageUrl() }}" alt="" loading="lazy" width="168" height="140"></div>
  <div class="row-body">
    <h3>{{ $product->tr('name') }}@if ($product->onOffer()) <span class="offer-badge">{{ __('shop.offer_badge') }}</span>@endif</h3>
    @if ($product->tr('description'))
      <p>{{ $product->tr('description') }}</p>
    @endif
    <div class="row-foot"><b class="row-price">@if ($product->onOffer())<s class="was">{{ \App\Shop\Money::format($product->listPrice()) }}</s> @endif{{ \App\Shop\Money::format($product->unitPrice()) }}</b><span class="row-act" data-act-for="{{ $product->id }}">@include('partials.row-act')</span></div>
  </div>
</article>
