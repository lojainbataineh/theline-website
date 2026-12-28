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
      <span @class(['st-pill', 'st-'.$o->status->value])>{{ $o->status->label() }}</span>
    </div>
    <p class="hint">{{ __('orders.placed_at') }}: <bdi>{{ $o->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</bdi></p>

    @if ($cancelled)
      <div class="closed-note">{{ __('orders.cancelled_l') }} @if ($o->cancelReason()) {{ __('orders.reason') }}: {{ $o->cancelReason() }} @endif</div>
    @else
      <ol class="trk-steps" aria-label="{{ __('orders.status.'.$o->status->value) }}">
        @foreach ($steps as $i => $step)
          <li @class(['done' => $i < $stepIndex, 'on' => $i === $stepIndex])>
            <span class="dot" aria-hidden="true">{{ $i < $stepIndex ? '✓' : $i + 1 }}</span>
            <b>{{ $step->label() }}</b>
            @if ($reached->has($step->value))<small><bdi>{{ $reached[$step->value]->timezone(config('app.timezone'))->format('H:i') }}</bdi></small>@endif
          </li>
        @endforeach
      </ol>
      <p class="hint">{{ __('orders.auto') }}</p>
    @endif

    <dl class="trk-facts">
      <div><dt>{{ __('orders.where') }}</dt><dd>{{ $o->channel->label() }}@if ($o->channel !== OrderChannel::Pickup) — <bdi>{{ $o->placeLabel() }}</bdi>@endif</dd></div>
      <div><dt>{{ __('orders.payment') }}</dt><dd>{{ $o->payment_method->label() }}@if ($o->payment_status !== \App\Enums\PaymentStatus::Unpaid) · {{ $o->payment_status->label() }}@endif@if ($o->payment_note) <small class="muted">— {{ $o->payment_note }}</small>@endif</dd></div>
      <div><dt>{{ __('orders.prep') }}</dt><dd>{{ $o->prep_minutes }} {{ __('shop.min') }}</dd></div>
    </dl>

    <h2 class="co-h2">{{ __('orders.items') }}</h2>
    @foreach ($o->lines as $line)
      @php($extra = collect([$line->optionsText(), $line->note])->filter()->implode(' — '))
      <div class="trk-line"><span class="q">{{ $line->qty }}×</span><span class="n"><b>{{ $line->tr('name') }}</b>@if ($extra)<small>{{ $extra }}</small>@endif</span><span class="p">{{ Money::format((float) $line->total) }}</span></div>
    @endforeach
    @if ($o->notes)<p class="hint">{{ __('orders.notes') }}: {{ $o->notes }}</p>@endif

    <div class="sum"><span>{{ __('orders.subtotal') }}</span><b>{{ Money::format((float) $o->subtotal) }}</b></div>
    @if ($o->people)<div class="sum"><span>{{ __('orders.people') }}</span><span>{{ $o->people }}</span></div>@endif
    @if ((float) $o->person_fee > 0)<div class="sum"><span>{{ __('orders.person_fee') }}</span><b>{{ Money::format((float) $o->person_fee) }}</b></div>@endif
    @if ($o->channel === OrderChannel::Delivery)<div class="sum"><span>{{ __('orders.fee') }}</span><b>{{ Money::format((float) $o->delivery_fee) }}</b></div>@endif
    <div class="sum total"><span>{{ __('orders.total') }}</span><span>{{ Money::format((float) $o->total) }}</span></div>
  </section>
</main>
