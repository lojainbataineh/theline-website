{{-- Checkout: Baianati Platform's /checkout UX (baianati-reference/platform-ux.md, source/platform-pages/checkout.*.html)
     in The Line's look. Step 5 stops at a review: no order is saved or sent. --}}
@php
    use App\Shop\Money;
    $totals = $this->totals;
    $money = fn ($n) => Money::format((float) $n);
    $locale = app()->getLocale();
@endphp
<main class="co" id="co">
    <ol class="steps">
      <li class="{{ $step === 1 ? 'on' : 'done' }}"><span>1</span>{{ __('checkout.step_cart') }}</li>
      <li class="{{ $step === 2 ? 'on' : '' }}"><span>2</span>{{ __('checkout.step_pay') }}</li>
    </ol>

    @if ($review)
      {{-- Review: what the order would be. Saving it comes with the orders step. --}}
      <div class="co-done" id="review">
        <div class="ok-ic" aria-hidden="true">✓</div>
        <h1 class="d-m">{{ __('checkout.review_title') }}</h1>
        <p class="dev-note">{{ __('checkout.review_l') }}</p>
        <div class="co-box">
          <h3>{{ __('checkout.review_where') }}</h3>
          <p><bdi>{{ $review['where'] }}</bdi>@if ($review['people']) · {{ __('checkout.persons') }}: {{ $review['people'] }}@endif</p>
          <h3>{{ __('checkout.review_customer') }}</h3>
          <p>{{ $review['customer']['name'] }} · <span dir="ltr">{{ $review['customer']['phone'] }}</span></p>
          <h3>{{ __('checkout.review_items') }}</h3>
          <ul class="rv-lines">
            @foreach ($review['lines'] as $line)
              <li><span><b>{{ $line['qty'] }}×</b> {{ $line['name'] }}@if ($line['extra'])<small>{{ $line['extra'] }}</small>@endif</span><span>{{ $line['total'] }}</span></li>
            @endforeach
          </ul>
          @if ($review['notes'] !== '')
            <h3>{{ __('checkout.review_notes') }}</h3><p>{{ $review['notes'] }}</p>
          @endif
          <h3>{{ __('checkout.review_pay') }}</h3><p>{{ $review['payment'] }}</p>
          <div class="sum"><span>{{ __('checkout.subtotal') }}</span><b>{{ $money($review['subtotal']) }}</b></div>
          @if ($review['people'])
            <div class="sum"><span>{{ __('checkout.persons_fee') }}</span><span>{{ $money($review['person_fee']) }}</span></div>
          @endif
          @if ($review['channel'] === 'delivery')
            <div class="sum"><span>{{ __('checkout.shipping') }}</span><span>{{ $money($review['fee']) }}</span></div>
          @endif
          <div class="sum"><span>{{ __('checkout.prep_eta') }}</span><span>{{ $review['prep'] }} {{ __('shop.min') }}</span></div>
          <div class="sum total"><span>{{ __('checkout.due') }}</span><span>{{ $money($review['due']) }}</span></div>
        </div>
        <div class="btn-row center"><button type="button" class="btn primary" wire:click="backToEdit">{{ __('checkout.back_edit') }}</button><a class="btn outline" href="{{ route('menu') }}">{{ __('checkout.browse') }}</a></div>
      </div>
    @elseif ($cart->isEmpty())
      <div class="co-empty"><p>{{ __('checkout.cart_empty') }}</p><a class="btn primary" href="{{ route('menu') }}">{{ __('checkout.browse') }}</a></div>
    @else
      <div class="co-grid">
        <section class="co-main">
          @if ($step === 1)
            <h1 class="co-h">{{ __('checkout.step_cart') }} <span class="pill-n">{{ $cart->count() }}</span></h1>
            @foreach ($cart->lines() as $line)
              @php($extra = collect([$line->optionsText(), $line->note])->filter()->implode(' — '))
              <div class="cline" wire:key="line-{{ $line->key }}">
                <img src="{{ $line->product->imageUrl() }}" alt="">
                <div class="cl-body"><b>{{ $line->product->tr('name') }}</b>@if ($extra)<small>{{ $extra }}</small>@endif<span class="cl-price">{{ $money($line->total()) }}</span></div>
                <div class="cl-act">
                  <span class="mini-step"><button type="button" wire:click="decrement('{{ $line->key }}')" aria-label="{{ __('shop.qty_dec') }}">−</button><b>{{ $line->qty }}</b><button type="button" wire:click="increment('{{ $line->key }}')" aria-label="{{ __('shop.qty_inc') }}">+</button></span>
                  <button type="button" class="cl-del" wire:click="removeLine('{{ $line->key }}')" aria-label="{{ __('checkout.remove') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg></button>
                </div>
              </div>
            @endforeach
          @else
            @if ($customer)
              <p class="signed">{{ __('checkout.signed_as') }} <b>{{ $customer['name'] }}</b> · <span dir="ltr">{{ $customer['phone'] }}</span></p>
            @endif

            <h2 class="co-h2">{{ __('checkout.method') }}</h2>
            @if ($channel === 'table')
              <div class="rcard sel"><span class="rc-t"><b><bdi>{{ $unit->label() }}</bdi></b><small>{{ __('checkout.table_l') }}</small></span></div>
            @elseif ($channel === 'street')
              <div class="rcard sel"><span class="rc-t"><b><bdi>{{ $unit->label() }}</bdi></b><small>{{ __('checkout.street_l') }}</small></span></div>
              <div class="co-box"><h3>{{ __('checkout.car_h') }}</h3><p class="hint">{{ __('checkout.car_need') }}</p>
                <label class="field @error('carType') err @enderror"><span>{{ __('checkout.car_type') }} *</span><input wire:model="carType" maxlength="40">@error('carType')<small class="field-err">{{ $message }}</small>@enderror</label>
                <label class="field @error('carColor') err @enderror"><span>{{ __('checkout.car_color') }} *</span><input wire:model="carColor" maxlength="40">@error('carColor')<small class="field-err">{{ $message }}</small>@enderror</label>
              </div>
            @else
              @if (in_array('delivery', $methods, true))
                <label class="rcard"><input type="radio" name="method" value="delivery" wire:model.live="method"><span class="rc-t"><b>{{ __('checkout.fast') }}</b><small>{{ __('checkout.fast_l') }}</small></span>@if ($pricing->lowestFee() !== null)<span class="x">{{ __('checkout.from') }} {{ $money($pricing->lowestFee()) }}</span>@endif</label>
              @endif
              @if (in_array('pickup', $methods, true))
                <label class="rcard"><input type="radio" name="method" value="pickup" wire:model.live="method"><span class="rc-t"><b>{{ __('checkout.pickup') }}</b><small>{{ __('checkout.pickup_l') }}</small></span><span class="x">{{ config('shop.contact.address.'.$locale) }}</span></label>
              @endif
              @error('method')<p class="field-err">{{ $message }}</p>@enderror
              @if ($channel === 'delivery')
                <button type="button" class="addr-row" wire:click="openAddress">
                  <span class="pin" aria-hidden="true">📍</span>
                  <span><b>{{ __('checkout.address') }}</b><small>
                    @if ($savedAddress)
                      <bdi>{{ $savedAddress['building'] }}</bdi>، <bdi>{{ $savedAddress['street'] }}</bdi> · <bdi>{{ $savedAddress['km'] }} {{ __('shop.km') }}</bdi>
                    @else
                      {{ __('checkout.address_tap') }}
                    @endif
                  </small></span>
                  <span class="link-btn">{{ $savedAddress ? __('checkout.change') : '+' }}</span>
                </button>
                @error('savedAddress') <p class="field-err">{{ $message }}</p> @enderror
              @endif
            @endif

            <label class="field"><span>{{ __('checkout.notes') }}</span><textarea wire:model="notes" maxlength="{{ config('shop.order_note_max_length') }}"></textarea>@error('notes')<small class="field-err">{{ $message }}</small>@enderror</label>
            <div class="coupon"><input wire:model="coupon" placeholder="{{ __('checkout.coupon') }}" aria-label="{{ __('checkout.coupon') }}"><button type="button" class="btn outline sm" wire:click="applyCoupon">{{ __('checkout.apply') }}</button></div>
            @error('coupon') <p class="field-err">{{ $message }}</p> @enderror

            <h2 class="co-h2">{{ __('checkout.pay_h') }}</h2>
            {{-- As on the shop's checkout today: online card shown as not available, cash on --}}
            <label class="rcard off"><input type="radio" disabled><span class="rc-t"><b>{{ __('checkout.pay_online') }}</b><small>{{ __('checkout.not_avail') }}</small></span></label>
            @foreach ($this->paymentOptions() as $key)
              <label class="rcard"><input type="radio" name="payment" value="{{ $key }}" wire:model.live="payment"><span class="rc-t"><b>{{ __('checkout.pay_'.$key) }}</b><small>{{ __('checkout.pay_'.$key.'_l') }}</small></span></label>
            @endforeach
            @error('payment') <p class="field-err">{{ $message }}</p> @enderror
          @endif
        </section>

        <aside class="co-side">
          <div class="sum-card"><h2>{{ __('checkout.summary') }}</h2>
            <div class="sum"><span>{{ __('checkout.subtotal') }}</span><b>{{ $money($totals['subtotal']) }}</b></div>
            <div class="sum"><span>{{ __('checkout.coupon_row') }}</span><span>—</span></div>
            <div class="sum"><span>{{ __('checkout.discounts') }}</span><span>{{ $money(0) }}</span></div>
            @if ($totals['people'])
              {{-- Per-person block (platform applyPersonCountSummaryPanels): QR table session only --}}
              <div class="sum-person">
                <div class="sum"><span>{{ __('checkout.persons') }}</span><span>{{ $totals['people'] }} <button type="button" class="link-btn" data-edit-people>{{ __('checkout.edit') }}</button></span></div>
                <div class="sum"><span>{{ __('checkout.per_person') }}</span><span>{{ $money(config('shop.sales_units.per_person_fee')) }}</span></div>
                <div class="sum"><span>{{ __('checkout.persons_fee') }}</span><span>{{ $money($totals['person_fee']) }}</span></div>
                @if (config('shop.sales_units.per_person_note.'.$locale))
                  <p class="hint">{{ config('shop.sales_units.per_person_note.'.$locale) }}</p>
                @endif
              </div>
            @endif
            <div class="sum"><span>{{ __('checkout.shipping') }}</span><span>
              @if ($totals['blocked']) <span class="blocked">{{ __('checkout.out_range') }}</span>
              @elseif ($totals['fee'] === null) —
              @else {{ $money($totals['fee']) }}
              @endif
            </span></div>
            <div class="sum"><span>{{ $channel === 'delivery' ? __('checkout.eta') : __('checkout.prep_eta') }}</span><span>{{ $totals['eta'] }}</span></div>
            <div class="sum total"><span>{{ __('checkout.due') }}</span><span>{{ $money($totals['due']) }}</span></div>
          </div>
          @if ($step === 1)
            <button type="button" class="btn primary block" wire:click="proceed">{{ __('checkout.continue') }}</button>
          @else
            <button type="button" class="btn primary block" wire:click="placeOrder" wire:loading.attr="disabled" @disabled($totals['blocked'])>{{ __('checkout.confirm_pay') }}</button>
            <button type="button" class="btn outline block" wire:click="backToCart">{{ __('checkout.back_cart') }}</button>
          @endif
        </aside>
      </div>
    @endif

  {{-- Sign-in sheet (platform wording). The WhatsApp code comes in a later step. --}}
  <dialog class="sheet" wire:ignore.self x-data="{ open: $wire.$entangle('signInOpen') }"
          x-effect="open ? ($el.open || $el.showModal()) : ($el.open && $el.close())" @close="open = false">
    <form class="sh-in" wire:submit="signIn" novalidate>
      <div class="sh-top"><h2 class="d-m">{{ __('checkout.signin') }}</h2><button type="button" class="ghost" @click="open = false" aria-label="{{ __('shop.close') }}">✕</button></div>
      <p class="hint">{{ __('checkout.signin_l') }}</p>
      <label class="field @error('name') err @enderror"><span>{{ __('checkout.name') }}</span><input wire:model="name" autocomplete="name">@error('name')<small class="field-err">{{ $message }}</small>@enderror</label>
      <label class="field @error('phone') err @enderror"><span>{{ __('checkout.phone') }}</span><input wire:model="phone" inputmode="tel" autocomplete="tel" placeholder="07XXXXXXXX" dir="ltr">@error('phone')<small class="field-err">{{ $message }}</small>@enderror</label>
      <button type="button" class="btn outline sm block" disabled>{{ __('checkout.send_code') }}</button>
      <label class="field" style="margin-top:12px"><span>{{ __('checkout.code') }}</span><input inputmode="numeric" maxlength="6" dir="ltr" disabled></label>
      <p class="dev-note">{{ __('checkout.signin_dev') }}</p>
      <button type="submit" class="btn primary block">{{ __('checkout.signin_go') }}</button>
      <p class="hint" style="margin-top:10px">{{ __('checkout.signin_auto') }}</p>
    </form>
  </dialog>

  @if (in_array('delivery', $methods, true))
  {{-- Address sheet: Google map search and "use my location" come with the Google key; the distance is a demo until then --}}
  <dialog class="sheet" wire:ignore.self x-data="{ open: $wire.$entangle('addressOpen') }"
          x-effect="open ? ($el.open || $el.showModal()) : ($el.open && $el.close())" @close="open = false">
    <form class="sh-in" wire:submit="saveAddress" novalidate>
      <div class="sh-top"><h2 class="d-m">{{ __('checkout.addr_add') }}</h2><button type="button" class="ghost" @click="open = false" aria-label="{{ __('shop.close') }}">✕</button></div>
      <div class="map-ph">{{ __('checkout.map_ph') }}</div>
      @if (config('shop.delivery.demo_distance'))
        <div class="dist"><span>{{ __('checkout.demo_dist') }}</span><input type="range" min="0.5" max="30" step="0.5" wire:model.live="address.km"><b>{{ $address['km'] }} {{ __('shop.km') }}</b></div>
        <p class="hint">
          @if ($this->draftFee() === null) <span class="blocked">{{ __('checkout.out_range') }}</span>
          @else {{ __('checkout.shipping') }}: <b>{{ $money($this->draftFee()) }}</b>
          @endif
        </p>
      @endif
      <h3 class="co-h3">{{ __('checkout.addr_h') }}</h3><p class="hint">{{ __('checkout.addr_req') }}</p>
      @foreach (['building', 'street', 'apartment', 'floor'] as $field)
        <label class="field @error('address.'.$field) err @enderror"><span>{{ __('checkout.'.$field) }} *</span><input wire:model="address.{{ $field }}">@error('address.'.$field)<small class="field-err">{{ $message }}</small>@enderror</label>
      @endforeach
      <label class="field"><span>{{ __('checkout.directions') }}</span><textarea wire:model="address.directions" maxlength="300"></textarea></label>
      <button type="submit" class="btn primary block">{{ __('checkout.addr_save') }}</button>
    </form>
  </dialog>
  @endif
</main>
