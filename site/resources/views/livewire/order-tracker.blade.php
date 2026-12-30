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
  {{-- Order times and the stage picture (protocol Step 10, item 12): the time first, then one friendly sentence, the
       picture of the stage, the steps with their times, and at the bottom the summary, contact and the actions that
       apply now. Fixed sizes keep the page from jumping when orders-live.js redraws it. --}}
  <section class="trk-card trk-hero">
    @if ($justPlaced)
      <p class="trk-placed" role="status">✅ {{ __('orders.placed_title') }}</p>
    @endif
    <div class="trk-head">
      <h1 class="co-h">{{ __('orders.order') }} #{{ $o->number }}</h1>
      <span @class(['st-pill', 'st-'.$o->status->value])><span aria-hidden="true">{{ $o->status->icon() }}</span> {{ $o->status->label() }}</span>
    </div>

    <div class="trk-eta" aria-live="polite">
      @if ($headline['when'])
        <p class="trk-when">{{ $headline['when'] }}</p>
      @elseif ($headline['late'])
        {{-- Never a negative countdown: a calm note beside the unchanged status --}}
        <p class="trk-when calm">{{ __('orders.times.late') }}</p>
      @endif
      <p class="trk-say">{{ $headline['line'] }}</p>
    </div>

    <figure @class(['trk-stage', 'stage-'.$stageName, 'live' => $o->status->isOpen()])>
      <img src="{{ $stage }}" width="168" height="168" alt="{{ __('orders.times.stage_alt.'.$stageName) }}" onerror="this.onerror=null;this.src='{{ asset('images/brand-mark.png') }}'">
    </figure>

    @if ($cancelled)
      <div class="closed-note">{{ __('orders.cancelled_l') }} @if ($o->cancelReason()) {{ __('orders.reason') }}: {{ $o->cancelReason() }} @endif</div>
    @else
      @php($promisedStep = App\Shop\OrderTimes::promisedStep($o))
      <ol class="trk-steps" aria-label="{{ __('orders.status.'.$o->status->value) }}">
        @foreach ($steps as $i => $step)
          <li @class(['done' => $i < $stepIndex, 'on' => $i === $stepIndex])>
            <span class="dot" aria-hidden="true">{{ $i < $stepIndex ? '✓' : $step->icon() }}</span>
            <b>{{ App\Shop\OrderTimes::stepLabel($step, $o->channel) }}</b>
            @if ($reached->has($step->value))
              <small><bdi>{{ App\Shop\OrderTimes::clock($reached[$step->value]) }}</bdi></small>
            @elseif ($step === $promisedStep && $o->promised_at && ! $headline['late'])
              <small class="soon"><bdi>~ {{ App\Shop\OrderTimes::clock($o->promised_at) }}</bdi></small>
            @endif
          </li>
        @endforeach
      </ol>
      <p class="hint">{{ __('orders.auto') }}</p>
    @endif
  </section>

  @if ($o->status->isOpen())
    {{-- Order notifications (protocol Step 10, item 30): resources/js/pwa.js shows it where Web Push works --}}
    <section class="trk-card push-card" id="pushCard" wire:ignore hidden data-url="{{ route('orders.push', $o) }}" data-order="{{ $o->reference }}" aria-labelledby="pushTitle">
      <span class="pc-bell" aria-hidden="true">🔔</span>
      <div class="pc-body">
        <h2 class="pc-title" id="pushTitle">{{ __('customer_push.card_title') }}</h2>
        <p class="pc-text" aria-live="polite">{{ __('customer_push.card_text') }}</p>
        <div class="pc-actions">
          <button type="button" class="btn primary pc-on">{{ __('customer_push.card_on') }}</button>
          <button type="button" class="link-btn pc-later">{{ __('customer_push.card_later') }}</button>
        </div>
      </div>
    </section>
  @endif

  <section class="trk-card trk-sum">
    <h2 class="co-h2">{{ __('orders.times.summary') }}</h2>
    <dl class="trk-facts">
      <div><dt>{{ __('orders.where') }}</dt><dd>{{ $o->channel->label() }}@if ($o->channel !== OrderChannel::Pickup) — <bdi>{{ $o->placeLabel() }}</bdi>@endif</dd></div>
      <div><dt>{{ __('orders.payment') }}</dt><dd>{{ $o->payment_method->label() }}@if ($o->payment_status !== \App\Enums\PaymentStatus::Unpaid) · {{ $o->payment_status->label() }}@endif@if ($o->payment_note) <small class="muted">— {{ $o->payment_note }}</small>@endif</dd></div>
      <div><dt>{{ __('orders.placed_at') }}</dt><dd><bdi>{{ $o->created_at->timezone(config('app.timezone'))->format('Y-m-d') }} · {{ App\Shop\OrderTimes::clock($o->created_at) }}</bdi></dd></div>
      <div><dt>{{ __('orders.reference') }}</dt><dd><b dir="ltr">{{ strtoupper($o->reference) }}</b></dd></div>
    </dl>

    @foreach ($o->lines as $line)
      @php($extra = collect([$line->reward ? '🎁 '.__('loyalty.reward_row') : null, $line->optionsText(), $line->note])->filter()->implode(' — '))
      <div class="trk-line"><span class="q">{{ $line->qty }}×</span><span class="n"><b>{{ $line->tr('name') }}</b>@if ($extra)<small>{{ $extra }}</small>@endif</span><span class="p">{{ Money::format((float) $line->total) }}</span></div>
    @endforeach
    @if ($o->notes)<p class="hint">{{ __('orders.notes') }}: {{ $o->notes }}</p>@endif

    <div class="sum"><span>{{ __('orders.subtotal') }}</span><b>{{ Money::format((float) $o->subtotal) }}</b></div>
    @if ($o->people)<div class="sum"><span>{{ __('orders.people') }}</span><span>{{ $o->people }}</span></div>@endif
    @if ((float) $o->person_fee > 0)<div class="sum"><span>{{ __('orders.person_fee') }}</span><b>{{ Money::format((float) $o->person_fee) }}</b></div>@endif
    @if ($o->channel === OrderChannel::Delivery)<div class="sum"><span>{{ __('orders.fee') }}</span><b>{{ Money::format((float) $o->delivery_fee) }}</b></div>@endif
    @if ($o->otherDiscount() > 0)<div class="sum"><span>{{ __('checkout.discounts') }}</span><b>−{{ Money::format($o->otherDiscount()) }}</b></div>@endif
    @if ($o->pointsDiscountLabel())<div class="sum"><span>{{ $o->pointsDiscountLabel() }}</span><b>−{{ Money::format((float) $o->points_discount) }}</b></div>@endif
    <div class="sum total"><span>{{ __('orders.total') }}</span><span>{{ Money::format((float) $o->total) }}</span></div>
    @if ($inv = $o->loyaltyInvoice())
      @include('partials.loyalty-invoice', ['inv' => $inv])
      <p class="hint"><a href="{{ route('points') }}">{{ __('loyalty.title') }}</a></p>
    @endif

    <div class="trk-contact">
      <a class="btn outline" href="tel:{{ config('shop.contact.phone') }}">📞 {{ __('orders.times.call') }}</a>
      @if (config('shop.contact.whatsapp'))
        <a class="btn outline" href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener">💬 {{ __('orders.times.whatsapp') }}</a>
      @endif
    </div>

    {{-- Only the actions that apply now: cancel while pending (FEATURE-REVIEW item 7), order again once ended (item 10) --}}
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
    @unless ($o->status->isOpen())
      <button type="button" class="btn outline block again-btn" wire:click="orderAgain" wire:loading.attr="disabled">↻ {{ __('orders.again.button') }}</button>
    @endunless
    @if ($justPlaced)
      <p class="hint center"><a href="{{ route('orders.index') }}">{{ __('orders.track_all') }}</a></p>
    @endif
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
