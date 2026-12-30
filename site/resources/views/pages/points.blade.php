{{-- "نقاطي" (FEATURE-REVIEW item 13): balance, pending points, a bar to the next reward, rewards and history. --}}
@extends('layouts.shop')

@php
    use App\Enums\LoyaltyEntryType;
@endphp

@section('content')
<main class="co track pts">
  <h1 class="co-h">{{ __('loyalty.title') }}</h1>
  @if (! $on)
    <div class="co-empty"><p>{{ __('loyalty.off') }}</p><a class="btn primary" href="{{ route('menu') }}">{{ __('checkout.browse') }}</a></div>
  @else
    <p class="hint">{{ __('loyalty.page_intro') }} <b>{{ __('loyalty.rule', ['amount' => number_format($rule->amountJod(), 2), 'points' => $rule->points]) }}</b></p>

    @if (! $customer)
      <div class="pts-card">
        <h2>{{ __('loyalty.guest_title') }}</h2>
        <p class="hint">{{ __('loyalty.guest_text') }}</p>
        <a class="btn primary" href="{{ route('checkout') }}">{{ __('checkout.signin') }}</a>
      </div>
    @else
      <div class="pts-card">
        <div class="pts-row"><span>{{ __('loyalty.balance') }}</span></div>
        <div class="pts-big" data-points-balance>{{ __('loyalty.points', ['n' => $balance]) }}</div>
        @if ($pending > 0)
          <div class="pts-row"><span>{{ __('loyalty.pending') }}</span><b>{{ __('loyalty.points', ['n' => $pending]) }}</b></div>
        @endif
        @if ($redeem)
          {{-- «تبديل النقاط»: what the balance gives now, and the points left to the next discount --}}
          @if ($redeem['worth'])<p class="pts-worth"><b>{{ $redeem['worth'] }}</b></p>@endif
          @if ($redeem['left'])<p class="hint">{{ $redeem['left'] }}</p>@endif
        @endif
        @if ($next)
          @php($pct = max(4, min(100, (int) floor($balance * 100 / max(1, $next['reward']->points)))))
          <div class="pts-bar" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $next['reward']->points }}" aria-valuenow="{{ $balance }}"><i style="width: {{ $pct }}%"></i></div>
          <p class="hint">{{ __('loyalty.next', ['n' => $next['left'], 'name' => $next['reward']->name()]) }}</p>
        @elseif ($rewards->isNotEmpty())
          <p class="hint">{{ __('loyalty.all_reached') }}</p>
        @endif
      </div>
    @endif

    @if (\App\Shop\Loyalty\Redeem::rewardsEnabled())
    <section class="pts-card">
      <h2>{{ __('loyalty.rewards') }}</h2>
      @if ($rewards->isEmpty())
        <p class="hint">{{ __('loyalty.rewards_none') }}</p>
      @else
        <div class="rw-cards">
          @foreach ($rewards as $reward)
            <div @class(['rw-card', 'ok' => $customer && $balance >= $reward->points])>
              @if ($reward->imageUrl())<img src="{{ $reward->imageUrl() }}" alt="">@endif
              <div class="rw-t">
                <b>{{ $reward->name() }}</b>
                <small>{{ $reward->text() ?? $reward->type->label() }}</small>
                @if ($reward->ends_on || $reward->per_customer_limit)
                  <small>{{ collect([$reward->ends_on ? __('loyalty.until', ['date' => $reward->ends_on->format('Y-m-d')]) : null, $reward->per_customer_limit ? trans_choice('loyalty.limit', $reward->per_customer_limit, ['n' => $reward->per_customer_limit]) : null])->filter()->implode(' · ') }}</small>
                @endif
              </div>
              <span class="st-pill">{{ __('loyalty.needs', ['n' => $reward->points]) }}</span>
            </div>
          @endforeach
        </div>
      @endif
    </section>
    @endif

    @if ($customer)
      <section class="pts-card">
        <h2>{{ __('loyalty.history') }}</h2>
        @if ($entries->isEmpty())
          <p class="hint">{{ __('loyalty.history_none') }}</p>
        @else
          <ul class="pts-list">
            @foreach ($entries as $entry)
              {{-- A spend row carries no points: the reserve row took them --}}
              <li>
                <span>{{ $entry->type->label() }}
                  <small><bdi>{{ $entry->created_at->format('Y-m-d H:i') }}</bdi>@if ($entry->order) · <a href="{{ route('orders.show', $entry->order->reference) }}">{{ __('loyalty.order_link', ['n' => $entry->order->number]) }}</a>@endif @if ($entry->type === LoyaltyEntryType::Adjust && $entry->reason) · {{ $entry->reason }}@endif</small>
                </span>
                <b @class(['pts-plus' => $entry->points > 0, 'pts-minus' => $entry->points < 0])>{{ $entry->points > 0 ? '+' : '' }}{{ $entry->points }}</b>
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    @endif

    <p class="hint"><a href="{{ route('points.terms') }}">{{ __('loyalty.terms_link') }}</a></p>
  @endif
</main>
@endsection
