@extends('layouts.shop')

@section('content')
<main class="co track">
  <h1 class="co-h">{{ __('orders.mine') }}</h1>
  @if (config('shop.loyalty.enabled'))
    <p class="pts-link"><a class="btn outline sm" href="{{ route('points') }}">★ {{ __('loyalty.from_my_orders') }}</a></p>
  @endif
  @if (! $customer)
    <div class="co-empty"><p>{{ __('orders.signin_first') }}</p><a class="btn primary" href="{{ route('checkout') }}">{{ __('checkout.title') }}</a></div>
  @elseif ($orders->isEmpty())
    <div class="co-empty">@if ($pic = \App\Shop\OrderTimes::picture('empty'))<img class="empty-pic" src="{{ $pic }}" width="120" height="120" alt="">@endif<p>{{ __('orders.none') }}</p><a class="btn primary" href="{{ route('menu') }}">{{ __('checkout.browse') }}</a></div>
  @else
    <p class="hint">{{ __('orders.mine_l') }}</p>
    <ul class="ord-list">
      @foreach ($orders as $o)
        <li data-live-ref="{{ $o->reference }}">
          <a href="{{ route('orders.show', $o) }}">
            <span><span><b>#{{ $o->number }}</b> · {{ $o->channel->label() }}</span><small><bdi>{{ $o->created_at->format('Y-m-d H:i') }}</bdi> · {{ __('orders.items') }}: {{ (int) $o->lines_sum_qty }}</small></span>
            <span @class(['st-pill', 'st-'.$o->status->value]) data-live-pill>{{ $o->status->icon() }} {{ $o->status->label() }}</span>
            <b class="p">{{ \App\Shop\Money::format((float) $o->total) }}</b>
            @if ($o->status === \App\Enums\OrderStatus::Completed && ! $o->rating_exists)<small class="rate-badge">★ {{ __('orders.rating.rate_it') }}</small>@endif
          </a>
        </li>
      @endforeach
    </ul>
  @endif
</main>
@endsection
