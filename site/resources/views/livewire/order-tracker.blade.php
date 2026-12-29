{{-- One order as its customer follows it (platform "My orders"). resources/js/orders-live.js asks the server every few
     seconds and sends "order-changed" when something changed, so the page redraws at once (protocol Step 8). --}}
@php
    use App\Enums\OrderChannel;
    use App\Enums\OrderStatus;
    use App\Shop\Money;
    $o = $order;
    $cancelled = $o->status === OrderStatus::Cancelled;
    $stepIndex = array_search($o->status, $steps, true);
@endphp
<main class="co track" data-live-order="{{ $o->reference }}">
  @if ($justPlaced)
    <div class="co-done">
      <div class="ok-ic">✅</div>
      <h1 class="d-m">{{ __('orders.placed_title') }}</h1>
      <p class="hint">{{ __('orders.placed_l') }}</p>
      <div class="co-box">
        <p>{{ __('orders.number') }}: <b>#{{ $o->number }}</b></p>
        <p>{{ __('orders.reference') }}: <b dir="ltr">{{ strtoupper($o->reference) }}</b></p>
        <p>{{ __('orders.prep') }}: <b>{{ $o->prep_minutes }} {{ __('shop.min') }}</b></p>
      </div>
      <div class="btn-row center"><a class="btn outline" href="{{ route('orders.index') }}">{{ __('orders.track_all') }}</a></div>
    </div>
  @endif

  <section class="trk-card">
    <div class="trk-head">
      <h1 class="co-h">{{ __('orders.order') }} #{{ $o->number }}</h1>
      <span @class(['st-pill', 'st-'.$o->status->value])><span aria-hidden="true">{{ $o->status->icon() }}</span> {{ $o->status->label() }}</span>
    </div>
    <p class="hint">{{ __('orders.placed_at') }}: <bdi>{{ $o->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</bdi></p>

    @if ($cancelled)
      <div class="closed-note">{{ __('orders.cancelled_l') }} @if ($o->cancelReason()) {{ __('orders.reason') }}: {{ $o->cancelReason() }} @endif</div>
    @else
      <ol class="trk-steps" aria-label="{{ __('orders.status.'.$o->status->value) }}">
        @foreach ($steps as $i => $step)
          <li @class(['done' => $i < $stepIndex, 'on' => $i === $stepIndex])>
            <span class="dot" aria-hidden="true">{{ $i < $stepIndex ? '✓' : $step->icon() }}</span>
            <b>{{ $step->label() }}</b>
            @if ($reached->has($step->value))<small><bdi>{{ $reached[$step->value]->timezone(config('app.timezone'))->format('H:i') }}</bdi></small>@endif
          </li>
        @endforeach
      </ol>
      <p class="hint">{{ __('orders.auto') }}</p>
      {{-- The customer's own cancel, only while the shop has not accepted (FEATURE-REVIEW item 7) --}}
      @if ($cancelNotice)<p class="closed-note" role="status">{{ $cancelNotice }}</p>@endif
      @if ($o->status === OrderStatus::Pending)
        @if ($cancelOpen)
          <div class="cancel-self" role="group" aria-label="{{ __('orders.cancel_self.button') }}">
            <p><b>{{ __('orders.cancel_self.confirm') }}</b></p>
            <label class="field"><span>{{ __('orders.cancel_self.reason') }}</span><input wire:model="cancelReason" maxlength="300"></label>
            <div class="btn-row">
              <button type="button" class="btn primary" wire:click="cancel" wire:loading.attr="disabled">{{ __('orders.cancel_self.yes') }}</button>
              <button type="button" class="btn outline" wire:click="$set('cancelOpen', false)">{{ __('orders.cancel_self.keep') }}</button>
            </div>
          </div>
        @else
          <button type="button" class="btn outline sm cancel-self-btn" wire:click="$set('cancelOpen', true)">{{ __('orders.cancel_self.button') }}</button>
          <p class="hint">{{ __('orders.cancel_self.hint') }}</p>
        @endif
      @endif
    @endif

    <dl class="trk-facts">
      <div><dt>{{ __('orders.where') }}</dt><dd>{{ $o->channel->label() }}@if ($o->channel !== OrderChannel::Pickup) — <bdi>{{ $o->placeLabel() }}</bdi>@endif</dd></div>
      <div><dt>{{ __('orders.payment') }}</dt><dd>{{ $o->payment_method->label() }}@if ($o->payment_status !== \App\Enums\PaymentStatus::Unpaid) · {{ $o->payment_status->label() }}@endif@if ($o->payment_note) <small class="muted">— {{ $o->payment_note }}</small>@endif</dd></div>
      <div><dt>{{ __('orders.prep') }}</dt><dd>{{ $o->prep_minutes }} {{ __('shop.min') }}</dd></div>
    </dl>

    <h2 class="co-h2">{{ __('orders.items') }}</h2>
    @foreach ($o->lines as $line)
      @php($extra = collect([$line->reward ? '🎁 '.__('loyalty.reward_row') : null, $line->optionsText(), $line->note])->filter()->implode(' — '))
      <div class="trk-line"><span class="q">{{ $line->qty }}×</span><span class="n"><b>{{ $line->tr('name') }}</b>@if ($extra)<small>{{ $extra }}</small>@endif</span><span class="p">{{ Money::format((float) $line->total) }}</span></div>
    @endforeach
    @if ($o->notes)<p class="hint">{{ __('orders.notes') }}: {{ $o->notes }}</p>@endif

    <div class="sum"><span>{{ __('orders.subtotal') }}</span><b>{{ Money::format((float) $o->subtotal) }}</b></div>
    @if ($o->people)<div class="sum"><span>{{ __('orders.people') }}</span><span>{{ $o->people }}</span></div>@endif
    @if ((float) $o->person_fee > 0)<div class="sum"><span>{{ __('orders.person_fee') }}</span><b>{{ Money::format((float) $o->person_fee) }}</b></div>@endif
    @if ($o->channel === OrderChannel::Delivery)<div class="sum"><span>{{ __('orders.fee') }}</span><b>{{ Money::format((float) $o->delivery_fee) }}</b></div>@endif
    @if ((float) $o->discount > 0)<div class="sum"><span>{{ __('checkout.discounts') }}</span><b>−{{ Money::format((float) $o->discount) }}</b></div>@endif
    <div class="sum total"><span>{{ __('orders.total') }}</span><span>{{ Money::format((float) $o->total) }}</span></div>
    @if ($inv = $o->loyaltyInvoice())
      @include('partials.loyalty-invoice', ['inv' => $inv])
      <p class="hint"><a href="{{ route('points') }}">{{ __('loyalty.title') }}</a></p>
    @endif
    @unless ($o->status->isOpen())
      {{-- "Order again" (FEATURE-REVIEW item 10): today's prices, the customer checks out --}}
      <button type="button" class="btn outline block again-btn" wire:click="orderAgain" wire:loading.attr="disabled">↻ {{ __('orders.again.button') }}</button>
    @endunless
  </section>

  {{-- "Rate your order" (FEATURE-REVIEW item 4): one rating per completed order, for the shop only --}}
  @if ($o->rating)
    <section class="trk-card rate-done" aria-label="{{ __('orders.rating.title') }}">
      <p class="rate-stars-done" aria-label="{{ __('orders.rating.stars_n', ['n' => $o->rating->stars]) }}">@for ($i = 1; $i <= 5; $i++)<span @class(['on' => $i <= $o->rating->stars])>★</span>@endfor</p>
      <p class="hint">{{ __('orders.rating.thanks') }}</p>
    </section>
  @elseif ($canRate)
    <section class="trk-card rate" aria-labelledby="rateTitle">
      <h2 class="co-h2" id="rateTitle">{{ __('orders.rating.title') }}</h2>
      <div class="rate-stars" role="radiogroup" aria-label="{{ __('orders.rating.title') }}">
        @for ($i = 1; $i <= 5; $i++)
          <button type="button" role="radio" aria-checked="{{ $stars === $i ? 'true' : 'false' }}" aria-label="{{ __('orders.rating.stars_n', ['n' => $i]) }}" @class(['on' => $i <= $stars]) wire:click="$set('stars', {{ $i }})">★</button>
        @endfor
      </div>
      @error('stars')<small class="field-err">{{ $message }}</small>@enderror
      <div class="rate-reasons">
        @foreach (\App\Models\OrderRating::REASONS as $reason)
          <label class="chip"><input type="checkbox" value="{{ $reason }}" wire:model="reasons"><span>{{ __('orders.rating.reasons.'.$reason) }}</span></label>
        @endforeach
      </div>
      <label class="field"><span>{{ __('orders.rating.comment') }}</span><textarea wire:model="comment" maxlength="500" rows="2"></textarea></label>
      <button type="button" class="btn primary block" wire:click="rate" wire:loading.attr="disabled">{{ __('orders.rating.send') }}</button>
      <p class="hint">{{ __('orders.rating.private') }}</p>
    </section>
  @endif
</main>
