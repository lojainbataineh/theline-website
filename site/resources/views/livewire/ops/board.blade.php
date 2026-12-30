{{-- Live orders screen (platform "إدارة العمليات"). data-ring tells ops.js how many things wait for the team. --}}
@php
    use App\Enums\OrderChannel;
    use App\Enums\OrderStatus;
    use App\Enums\PaymentMethod;
    use App\Shop\Money;
    use App\Shop\OrderTimes;
    $age = function ($time): string {
        $m = (int) $time->diffInMinutes(now(), true);
        return $m < 1 ? __('ops.age_now') : __('ops.age_min', ['m' => $m]);
    };
@endphp
<main class="ops-board" wire:poll.{{ config('shop.orders.board_poll_seconds') }}s data-ring="{{ $ring }}" data-orders="{{ $ringOrders }}" data-calls="{{ $ringCalls }}" data-latest="{{ $latestKey }}">
  <div class="ops-bar">
    @include('ops.partials.shop-status', ['status' => $status])
    <div class="ops-stats">
      <span>{{ __('ops.new') }} <b>{{ $pending->count() }}</b></span>
      <span>{{ __('ops.working') }} <b>{{ $working->count() }}</b></span>
      <span>{{ __('ops.done_today') }} <b>{{ $completedToday }}</b></span>
      <span>{{ __('ops.sales_today') }} <b>{{ Money::format($salesToday) }}</b></span>
    </div>
  </div>
  <p class="ops-sound-hint" id="soundHint">{{ __('ops.sound_hint') }}</p>
  @if ($flash)<p class="ops-flash" role="alert">{{ $flash }}</p>@endif

  @if ($calls->isNotEmpty())
    <section class="ops-calls" aria-label="{{ __('ops.calls') }}">
      <h2>🛎 {{ __('ops.calls') }}</h2>
      @foreach ($calls as $call)
        <div class="ops-call" wire:key="call-{{ $call->id }}">
          <b>{{ $call->salesUnit->label() }}</b>
          <small>{{ $age($call->created_at) }}</small>
          @if ($call->note)<span class="note">{{ $call->note }}</span>@endif
          <button type="button" class="btn primary xs" wire:click="handleCall({{ $call->id }})">{{ __('ops.call_done') }}</button>
        </div>
      @endforeach
    </section>
  @endif

  <div class="ops-cols">
    @foreach (['new' => $pending, 'working' => $working] as $col => $orders)
      <section class="ops-col">
        <h2>{{ __('ops.'.$col) }} <span class="pill-n">{{ $orders->count() }}</span></h2>
        @forelse ($orders as $o)
          @php($next = $o->status->next($o->channel))
          <article @class(['ops-order', 'is-new' => $o->status === OrderStatus::Pending]) wire:key="order-{{ $o->id }}">
            <header>
              <b class="num">#{{ $o->number }}</b>
              <span @class(['st-pill', 'st-'.$o->status->value])><span aria-hidden="true">{{ $o->status->icon() }}</span> {{ $o->status->label() }}</span>
              <small class="age">{{ $age($o->created_at) }}</small>
            </header>
            <p class="who"><b>{{ $o->customer_name }}</b> · <bdi dir="ltr">{{ $o->customer_phone }}</bdi></p>
            <p class="where">
              <span class="ch ch-{{ $o->channel->value }}">{{ $o->channel->label() }}</span>
              @if ($o->channel !== OrderChannel::Pickup) <bdi>{{ $o->placeLabel() }}</bdi> @endif
              @if ($o->people) · {{ __('ops.people') }}: {{ $o->people }} @endif
            </p>
            <p class="pay">{{ $o->payment_method->label() }}@if ($o->payment_method === PaymentMethod::Cliq) · <span class="warn">{{ $o->payment_status->label() }}</span>@endif</p>
            <ul class="items">
              @foreach ($o->lines as $line)
                <li><b>{{ $line->qty }}×</b> {{ $line->name_ar }}@if ($line->reward) 🎁@endif @if ($line->optionsText('ar'))<small>{{ $line->optionsText('ar') }}</small>@endif @if ($line->note)<small class="note">📝 {{ $line->note }}</small>@endif</li>
              @endforeach
            </ul>
            @if ($o->notes)<p class="note">📝 {{ $o->notes }}</p>@endif
            @if ($o->reward)<p class="note">🎁 {{ $o->rewardName('ar') }} · {{ __('loyalty.points', ['n' => $o->reward_points], 'ar') }}</p>@endif
            <p class="tot">{{ Money::format((float) $o->total) }}</p>
            {{-- Order time (protocol Step 10, item 12): the minutes to accept with, or the promised time to move --}}
            @if ($o->status === OrderStatus::Pending)
              @php($mins = $acceptMinutes[$o->id] ?? OrderTimes::acceptMinutes($o))
              <div class="ops-time" role="group" aria-label="{{ __('ops.time.accept_with') }}">
                <button type="button" class="t-step" wire:click="stepAccept({{ $o->id }}, -1)" @disabled($mins <= 0) aria-label="{{ __('ops.time.sooner') }}">−5</button>
                <span class="t-val"><small>{{ __('ops.time.accept_with') }}</small><b>{{ __('ops.time.minutes', ['n' => $mins]) }}</b></span>
                <button type="button" class="t-step" wire:click="stepAccept({{ $o->id }}, 1)" aria-label="{{ __('ops.time.later') }}">+5</button>
              </div>
            @elseif (OrderTimes::canChange($o) && $o->promised_at)
              <div @class(['ops-time', 'late' => OrderTimes::isLate($o)]) role="group" aria-label="{{ __('ops.time.promised') }}">
                <button type="button" class="t-step" wire:click="shiftTime({{ $o->id }}, -1)" aria-label="{{ __('ops.time.sooner') }}">−5</button>
                <span class="t-val"><small>{{ OrderTimes::isLate($o) ? __('ops.time.late') : __('ops.time.left', ['n' => OrderTimes::minutesLeft($o)]) }}</small><b>{{ OrderTimes::clock($o->promised_at, 'ar') }}</b></span>
                <button type="button" class="t-step" wire:click="shiftTime({{ $o->id }}, 1)" aria-label="{{ __('ops.time.later') }}">+5</button>
              </div>
            @endif
            <footer>
              @if ($o->status === OrderStatus::Pending)
                <button type="button" class="btn primary sm" wire:click="accept({{ $o->id }})">{{ __('ops.accept') }}</button>
              @elseif ($next)
                <button type="button" class="btn primary sm" wire:click="advance({{ $o->id }})"><span aria-hidden="true">{{ $next->icon() }}</span> {{ __('ops.next.'.$next->value) }}</button>
              @endif
              <button type="button" class="btn outline sm" wire:click="openCancel({{ $o->id }})">{{ __('ops.cancel') }}</button>
              <button type="button" class="btn ghost sm" wire:click="showDetails({{ $o->id }})">{{ __('ops.details') }}</button>
            </footer>
          </article>
        @empty
          <p class="ops-empty">{{ __('ops.empty_'.$col) }}</p>
        @endforelse
      </section>
    @endforeach
  </div>

  @if ($cancelId)
    @php($c = $pending->concat($working)->firstWhere('id', $cancelId))
    <div class="ops-modal" role="dialog" aria-modal="true" aria-labelledby="cancelTitle">
      <form class="ops-card" wire:submit="confirmCancel">
        <h2 id="cancelTitle">{{ __('ops.cancel_title', ['n' => $c?->number]) }}</h2>
        <label class="field @error('cancelReason') err @enderror"><span>{{ __('ops.cancel_reason') }} *</span>
          <textarea wire:model.live.debounce.400ms="cancelReason" maxlength="300" placeholder="{{ __('ops.cancel_ph') }}"></textarea>
          @error('cancelReason')<small class="field-err">{{ $message }}</small>@enderror
        </label>
        <div class="btn-row">
          <button type="submit" class="btn danger">{{ __('ops.cancel_go') }}</button>
          <button type="button" class="btn outline" wire:click="closeCancel">{{ __('ops.back') }}</button>
        </div>
      </form>
    </div>
  @endif

  @if ($this->details)
    @php($d = $this->details)
    <div class="ops-modal" role="dialog" aria-modal="true" aria-labelledby="detailsTitle">
      <div class="ops-card ops-details" id="printArea">
        <div class="det-head">
          <h2 id="detailsTitle">{{ __('orders.order') }} #{{ $d->number }}</h2>
          <span @class(['st-pill', 'st-'.$d->status->value])><span aria-hidden="true">{{ $d->status->icon() }}</span> {{ $d->status->label() }}</span>
        </div>
        <p class="hint"><bdi>{{ $d->created_at->format('Y-m-d H:i') }}</bdi> · <bdi dir="ltr">{{ strtoupper($d->reference) }}</bdi></p>
        <dl class="det-facts">
          <div><dt>{{ __('ops.customer') }}</dt><dd>{{ $d->customer_name }}</dd></div>
          <div><dt>{{ __('ops.phone') }}</dt><dd><a href="tel:{{ $d->customer_phone }}" dir="ltr">{{ $d->customer_phone }}</a></dd></div>
          <div><dt>{{ __('ops.channel') }}</dt><dd>{{ $d->channel->label() }}</dd></div>
          @if ($d->sales_unit_id || $d->sales_unit_name)
            <div><dt>{{ __('ops.table') }}</dt><dd dir="ltr">{{ $d->table_code }}</dd></div>
            <div><dt>{{ __('ops.unit') }}</dt><dd><bdi>{{ $d->sales_unit_name }}</bdi></dd></div>
          @endif
          @if ($d->people)
            <div><dt>{{ __('ops.people') }}</dt><dd>{{ $d->people }}</dd></div>
          @endif
          @if ($d->channel === OrderChannel::Street)
            <div><dt>{{ __('ops.car') }}</dt><dd>{{ $d->car_type }} / {{ $d->car_color }}</dd></div>
          @endif
          @if ($d->channel === OrderChannel::Delivery)
            <div><dt>{{ __('ops.address') }}</dt><dd>{{ collect([$d->address['building'] ?? '', $d->address['street'] ?? '', __('checkout.apartment').' '.($d->address['apartment'] ?? ''), __('checkout.floor').' '.($d->address['floor'] ?? '')])->filter()->implode('، ') }}@if (! empty($d->address['directions']))<br><small>{{ $d->address['directions'] }}</small>@endif</dd></div>
            <div><dt>{{ __('ops.distance') }}</dt><dd>{{ (float) $d->distance_km }} {{ __('ops.km') }}@if ($d->distanceEstimated()) <small class="warn">({{ __('ops.estimated') }})</small>@endif · <a href="{{ $d->mapUrl() }}" target="_blank" rel="noopener">{{ __('ops.open_map') }}</a></dd></div>
          @endif
          <div><dt>{{ __('ops.payment') }}</dt><dd>{{ $d->payment_method->label() }}@if ($d->payment_status !== \App\Enums\PaymentStatus::Unpaid) · <span class="warn">{{ $d->payment_status->label() }}</span>@endif</dd></div>
          @if ($d->receipt_path)
            <div><dt>{{ __('ops.receipt') }}</dt><dd><a href="{{ route('ops.receipt', $d) }}" target="_blank" rel="noopener">{{ __('ops.receipt_open') }}</a></dd></div>
          @endif
        </dl>
        <ul class="items">
          @foreach ($d->lines as $line)
            <li><b>{{ $line->qty }}×</b> {{ $line->name_ar }}@if ($line->reward) 🎁@endif <span class="p">{{ Money::format((float) $line->total) }}</span>@if ($line->optionsText('ar'))<small>{{ $line->optionsText('ar') }}</small>@endif @if ($line->note)<small class="note">📝 {{ $line->note }}</small>@endif</li>
          @endforeach
        </ul>
        @if ($d->notes)<p class="note">{{ __('ops.notes') }}: {{ $d->notes }}</p>@endif
        <div class="sum"><span>{{ __('orders.subtotal') }}</span><b>{{ Money::format((float) $d->subtotal) }}</b></div>
        @if ((float) $d->person_fee > 0)<div class="sum"><span>{{ __('orders.person_fee') }} ({{ $d->people }})</span><b>{{ Money::format((float) $d->person_fee) }}</b></div>@endif
        @if ($d->channel === OrderChannel::Delivery)<div class="sum"><span>{{ __('orders.fee') }}</span><b>{{ Money::format((float) $d->delivery_fee) }}</b></div>@endif
        @if ($d->otherDiscount() > 0)<div class="sum"><span>{{ __('checkout.discounts') }}</span><b>−{{ Money::format($d->otherDiscount()) }}</b></div>@endif
        @if ($d->pointsDiscountLabel())<div class="sum"><span>{{ $d->pointsDiscountLabel('ar') }}</span><b>−{{ Money::format((float) $d->points_discount) }}</b></div>@endif
        <div class="sum total"><span>{{ __('orders.total') }}</span><span>{{ Money::format((float) $d->total) }}</span></div>
        @if ($d->hasLoyalty() || $d->reward)
          {{-- Loyalty (FEATURE-REVIEW item 13) --}}
          <div class="sum"><span>{{ __('loyalty.admin.order_points', [], 'ar') }}</span><b>{{ __('loyalty.points', ['n' => (int) $d->loyalty_points], 'ar') }}</b></div>
          @if ($d->reward)<div class="sum"><span>🎁 {{ $d->rewardName('ar') }}</span><b>{{ __('loyalty.points', ['n' => $d->reward_points], 'ar') }} · {{ Money::format((float) $d->reward_value) }}</b></div>@endif
        @endif
        <h3>{{ __('ops.history') }}</h3>
        <ol class="det-history">
          @foreach ($d->statusChanges as $change)
            <li><bdi>{{ $change->created_at->format('H:i') }}</bdi> — {{ $change->label() }} · {{ $change->user?->name ?? __('ops.by_customer') }}@if ($change->reason) — {{ $change->reason }}@endif</li>
          @endforeach
        </ol>
        <div class="btn-row no-print">
          <a class="btn primary" href="{{ route('ops.print', $d) }}" target="_blank" rel="noopener">{{ __('ops.print') }}</a>
          <button type="button" class="btn outline" wire:click="closeDetails">{{ __('ops.close') }}</button>
        </div>
      </div>
    </div>
  @endif
  @if ($busyOpen)
    <div class="ops-modal" role="dialog" aria-modal="true" aria-labelledby="busyTitle">
      <form class="ops-card ops-busy" wire:submit="saveBusy">
        <h2 id="busyTitle">{{ __('status.state.busy') }}</h2>
        <p class="ops-muted">{{ __('status.state_hint.busy') }}</p>
        <fieldset><legend>{{ __('status.extra') }}</legend>
          <div class="ops-chips">
            @foreach (\App\Shop\ShopStatus::EXTRA_MINUTES as $m)
              <label class="ops-chip"><input type="radio" wire:model="busyExtra" value="{{ $m }}"><span>{{ __('status.extra_n', ['n' => $m]) }}</span></label>
            @endforeach
          </div>
        </fieldset>
        <fieldset><legend>{{ __('status.duration') }}</legend>
          <div class="ops-chips">
            @foreach (['30', '60', '120', 'off'] as $d)
              <label class="ops-chip"><input type="radio" wire:model="busyFor" value="{{ $d }}"><span>{{ __('status.duration_n.'.$d) }}</span></label>
            @endforeach
          </div>
        </fieldset>
        @error('busyExtra')<p class="field-err">{{ $message }}</p>@enderror
        @error('busyFor')<p class="field-err">{{ $message }}</p>@enderror
        <div class="ops-actions">
          <button type="submit" class="btn primary">{{ __('status.set_busy') }}</button>
          <button type="button" class="btn outline" wire:click="closeBusy">{{ __('status.cancel') }}</button>
        </div>
      </form>
    </div>
  @endif
</main>
