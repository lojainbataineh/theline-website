{{-- Checkout: Baianati Platform's /checkout UX (baianati-reference/platform-ux.md, source/platform-pages/checkout.*.html)
     in The Line's look. "Confirm and pay" saves the order and opens its tracking page. --}}
@php
    use App\Shop\Money;
    $totals = $this->totals;
    $loyalty = $this->loyalty;
    $money = fn ($n) => Money::format((float) $n);
    $locale = app()->getLocale();
@endphp
<main class="co" id="co">
    <ol class="steps">
      <li class="{{ $step === 1 ? 'on' : 'done' }}"><span>1</span>{{ __('checkout.step_cart') }}</li>
      <li class="{{ $step === 2 ? 'on' : '' }}"><span>2</span>{{ __('checkout.step_pay') }}</li>
    </ol>

    @if ($again = session('order_again'))
      {{-- After "order again" (FEATURE-REVIEW item 10): what was added and what changed --}}
      <div class="again-note" role="status">
        <p>{{ $again['added'] > 0 ? __('orders.again.added', ['n' => $again['added']]) : __('orders.again.none') }}</p>
        @if ($again['missing'])<p>{{ __('orders.again.missing') }}: {{ implode('، ', $again['missing']) }}</p>@endif
        @if ($again['changed'])<p>{{ __('orders.again.changed') }}: {{ implode('، ', $again['changed']) }}</p>@endif
      </div>
    @endif

    @unless ($receiving)
      <p class="closed-note" role="status">{{ $closedNote }}</p>
    @endunless
    @if ($receiving && $busyExtra > 0)
      <p class="busy-note" role="status">{{ __('status.busy_note', ['n' => $busyExtra]) }}</p>
    @endif
    @if ($cart->isEmpty())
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
                <div class="cl-body"><b>{{ $line->product->tr('name') }}</b>@if ($extra)<small>{{ $extra }}</small>@endif<span class="cl-price">@if ($line->onOffer())<s class="was">{{ $money($line->listUnitPrice() * $line->qty) }}</s> @endif{{ $money($line->total()) }}</span></div>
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
                @if ($totals['out_of_area'])
                  <p class="field-err" data-out-of-area>{{ __('checkout.out_range_help') }}</p>
                @else
                  @error('savedAddress') <p class="field-err">{{ $message }}</p> @enderror
                @endif
              @endif
            @endif

            <label class="field"><span>{{ __('checkout.notes') }}</span><textarea wire:model="notes" maxlength="{{ config('shop.order_note_max_length') }}"></textarea>@error('notes')<small class="field-err">{{ $message }}</small>@enderror</label>
            <div class="coupon"><input wire:model="coupon" placeholder="{{ __('checkout.coupon') }}" aria-label="{{ __('checkout.coupon') }}"><button type="button" class="btn outline sm" wire:click="applyCoupon">{{ __('checkout.apply') }}</button></div>
            @error('coupon') <p class="field-err">{{ $message }}</p> @enderror

            @if ($loyalty['on'] && $loyalty['options']->isNotEmpty())
              {{-- Loyalty rewards (FEATURE-REVIEW item 13): one per order; the server checks it again when the order is saved --}}
              <h2 class="co-h2">{{ __('loyalty.use_reward') }} <small class="pts-bal">{{ __('loyalty.your_balance', ['n' => $loyalty['balance']]) }}</small></h2>
              <div class="rw-pick">
                <label class="rcard"><input type="radio" name="reward" value="" wire:model.live="rewardId"><span class="rc-t"><b>{{ __('loyalty.no_reward') }}</b></span></label>
                @foreach ($loyalty['options'] as $option)
                  @php($reward = $option['reward'])
                  <label class="rcard @unless ($option['usable']) off @endunless" wire:key="rw-{{ $reward->id }}">
                    <input type="radio" name="reward" value="{{ $reward->id }}" wire:model.live="rewardId" @disabled(! $option['usable'])>
                    @if ($reward->imageUrl())<img class="rw-img" src="{{ $reward->imageUrl() }}" alt="">@endif
                    <span class="rc-t"><b>{{ $reward->name() }}</b><small>{{ $option['usable'] ? ($reward->text() ?? $reward->type->label()) : $option['why'] }}</small></span>
                    <span class="x">{{ __('loyalty.needs', ['n' => $reward->points]) }}</span>
                  </label>
                @endforeach
                @error('reward') <p class="field-err">{{ $message }}</p> @enderror
                @if ($this->rewardGroups()->isNotEmpty())
                  <div class="co-box rw-opts">
                    <h3>{{ __('loyalty.reward_pick_options') }}: {{ $loyalty['reward']->product->tr('name') }}</h3>
                    @foreach ($this->rewardGroups() as $group)
                      <fieldset class="rw-group" wire:key="rwg-{{ $group->id }}">
                        <legend>{{ $group->tr('name') }} *</legend>
                        @foreach ($group->values as $value)
                          <label class="chip-opt">
                            @if ($group->isSingleChoice())
                              <input type="radio" value="{{ $value->id }}" wire:model.live="rewardOptions.{{ $group->id }}">
                            @else
                              <input type="checkbox" value="{{ $value->id }}" wire:model.live="rewardOptions.{{ $group->id }}">
                            @endif
                            <span>{{ $value->tr('name') }}</span>
                          </label>
                        @endforeach
                        @error('rewardOptions.'.$group->id) <small class="field-err">{{ $message }}</small> @enderror
                      </fieldset>
                    @endforeach
                    @error('rewardOptions') <small class="field-err">{{ $message }}</small> @enderror
                  </div>
                @endif
              </div>
            @endif

            @if ($loyalty['redeem'] && $loyalty['redeem']['balance'] > 0)
              {{-- «تبديل النقاط»: nothing is used unless the customer picks it; the server works the discount out again --}}
              @php($rd = $loyalty['redeem'])
              <div class="co-box pts-redeem" wire:key="pts-redeem">
                <label class="pts-use">
                  <input type="checkbox" wire:model.live="usePoints">
                  <span><b>{{ __('loyalty.redeem.use_points') }}</b> <small class="pts-bal">{{ __('loyalty.your_balance', ['n' => $rd['balance']]) }}</small></span>
                </label>
                @if ($usePoints)
                  @if ($rd['mode'] === 'value')
                    <p class="hint">{{ $rd['value_label'] }}</p>
                    <div class="rw-pick">
                      <label class="rcard"><input type="radio" value="all" wire:model.live="pointsWay"><span class="rc-t"><b>{{ __('loyalty.redeem.all_points', ['n' => $rd['balance']]) }}</b></span></label>
                      <label class="rcard"><input type="radio" value="some" wire:model.live="pointsWay"><span class="rc-t"><b>{{ __('loyalty.redeem.some_points') }}</b></span></label>
                    </div>
                    @if ($pointsWay === 'some')
                      <label class="field"><span>{{ __('loyalty.redeem.points_input') }}</span>
                        <input type="number" inputmode="numeric" min="1" max="{{ $rd['balance'] }}" wire:model.live.debounce.500ms="pointsCount">
                      </label>
                    @endif
                  @else
                    <div class="rw-pick">
                      @foreach ($rd['steps'] as $step)
                        <label class="rcard @unless ($step['reached']) off @endunless" wire:key="pst-{{ $step['points'] }}">
                          <input type="radio" value="{{ $step['points'] }}" wire:model.live="pointsStep" @disabled(! $step['reached'])>
                          <span class="rc-t"><b>{{ $step['label'] }}</b><small>{{ $step['reached'] ? __('loyalty.redeem.reached') : __('loyalty.redeem.need_more', ['n' => $step['left']]) }}</small></span>
                        </label>
                      @endforeach
                    </div>
                  @endif
                  @error('points') <p class="field-err">{{ $message }}</p> @enderror
                  @if ($loyalty['quote']->redeemPoints > 0)
                    <div class="pts-preview" role="status">
                      <p><span>{{ __('loyalty.redeem.discount_now') }}</span><b>−{{ $money($totals['points_discount']) }}</b></p>
                      <p><span>{{ __('loyalty.redeem.points_left', ['n' => $rd['left_after']]) }}</span></p>
                      <p class="pts-new"><span>{{ __('loyalty.redeem.new_total') }}</span><b>{{ $money($totals['due']) }}</b></p>
                    </div>
                  @endif
                  <p class="hint">{{ __('loyalty.redeem.items_only') }}</p>
                @endif
              </div>
            @endif

            <h2 class="co-h2">{{ __('checkout.pay_h') }}</h2>
            {{-- As on the shop's checkout today: online card shown as not available, cash on --}}
            <label class="rcard off"><input type="radio" disabled><span class="rc-t"><b>{{ __('checkout.pay_online') }}</b><small>{{ __('checkout.not_avail') }}</small></span></label>
            @foreach ($this->paymentOptions() as $key)
              <label class="rcard"><input type="radio" name="payment" value="{{ $key }}" wire:model.live="payment"><span class="rc-t"><b>{{ __('checkout.pay_'.$key) }}</b><small>{{ __('checkout.pay_'.$key.'_l') }}</small></span></label>
              @if ($key === 'cliq' && $payment === 'cliq')
                <div class="co-box cliq-box">
                  <p>{{ __('checkout.cliq_alias') }} <b dir="ltr">{{ config('shop.payments.cliq.alias') }}</b></p>
                  @if (config('shop.payments.cliq.account_name'))
                    <p>{{ __('checkout.cliq_name') }} <b>{{ config('shop.payments.cliq.account_name') }}</b></p>
                  @endif
                  <label class="field @error('receipt') err @enderror"><span>{{ __('checkout.cliq_file') }} *</span><input type="file" wire:model="receipt" accept="image/*,.pdf"></label>
                  <p class="hint" wire:loading wire:target="receipt">{{ __('checkout.uploading') }}</p>
                  @if ($receipt && ! $errors->has('receipt'))<p class="hint">✓ {{ $receipt->getClientOriginalName() }}</p>@endif
                  @error('receipt') <small class="field-err">{{ $message }}</small> @enderror
                </div>
              @endif
            @endforeach
            @error('payment') <p class="field-err">{{ $message }}</p> @enderror
          @endif
        </section>

        <aside class="co-side">
          <div class="sum-card"><h2>{{ __('checkout.summary') }}</h2>
            <div class="sum"><span>{{ __('checkout.subtotal') }}</span><b>{{ $money($totals['subtotal']) }}</b></div>
            <div class="sum"><span>{{ __('checkout.coupon_row') }}</span><span>—</span></div>
            <div class="sum"><span>{{ __('checkout.discounts') }}</span><span>{{ $money($totals['other_discount']) }}</span></div>
            @if ($loyalty['quote']->redeemPoints > 0)
              <div class="sum rw-sum"><span>{{ __('loyalty.redeem.invoice_line', ['n' => $loyalty['quote']->redeemPoints]) }}</span><span>−{{ $money($totals['points_discount']) }}</span></div>
            @endif
            @if ($loyalty['reward'])
              <div class="sum rw-sum"><span>{{ __('loyalty.reward_row') }}: {{ $loyalty['reward']->name() }}</span><span>{{ __('loyalty.reward_spends', ['n' => $loyalty['reward']->points]) }}</span></div>
              @if ($loyalty['quote']->freeItem)
                <div class="sum"><span>{{ $loyalty['quote']->freeItem['product']->tr('name') }}</span><span><s class="was">{{ $money($loyalty['quote']->freeItem['value_fils'] / 1000) }}</s> {{ __('loyalty.free') }}</span></div>
              @endif
            @endif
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
            <div class="sum"><span>{{ __('orders.times.estimate') }}</span><span>{{ $totals['eta'] }}</span></div>
            <div class="sum total"><span>{{ $loyalty['quote']->redeemPoints > 0 ? __('loyalty.redeem.new_total') : ($loyalty['reward'] ? __('loyalty.new_total') : __('checkout.due')) }}</span><span data-due>{{ $totals['blocked'] ? '—' : $money($totals['due']) }}</span></div>
            @if ($loyalty['reward'] && $loyalty['quote']->itemDiscountFils > 0 && $loyalty['quote']->itemDiscountFils < (int) $loyalty['reward']->discount_fils)
              <p class="hint">{{ __('loyalty.capped') }}</p>
            @endif
            @if ($loyalty['on'])
              {{-- What this order earns (FEATURE-REVIEW item 13): neutral wording for men and women --}}
              @php($pts = $loyalty['quote']->points)
              <p class="pts-line" data-points="{{ $pts }}">
                @if (! $loyalty['signed_in'])
                  {{ $pts > 0 ? __('loyalty.earn_guest', ['n' => $pts]) : __('loyalty.earn_guest_none') }}
                @elseif ($pts > 0)
                  <b>{{ __('loyalty.earn_line', ['n' => $pts]) }}</b> <small>{{ __('loyalty.earn_after') }}</small>
                @else
                  {{ __('loyalty.earn_none', ['amount' => number_format($loyalty['rule']->amountJod(), 2), 'points' => $loyalty['rule']->points]) }}
                @endif
                <a class="pts-terms" href="{{ route('points.terms') }}" target="_blank" rel="noopener">{{ __('loyalty.terms_link') }}</a>
              </p>
            @endif
            {{-- The cancellation and refund policy (part of the terms): the bag and the confirm step --}}
            <p class="policy-link"><a href="{{ route('refunds') }}" target="_blank" rel="noopener">{{ __('legal.refunds_link') }}</a></p>
          </div>
          @if ($step === 1)
            <button type="button" class="btn primary block" wire:click="proceed">{{ __('checkout.continue') }}</button>
          @else
            {{-- The terms box: unticked; the server refuses the order without it and saves the terms version --}}
            <label class="terms-ok">
              <input type="checkbox" wire:model="acceptTerms">
              <span>{!! __('legal.accept', [
                'terms' => '<a href="'.e(route('terms')).'" target="_blank" rel="noopener">'.e(__('legal.accept_terms')).'</a>',
                'refunds' => '<a href="'.e(route('refunds')).'" target="_blank" rel="noopener">'.e(__('legal.accept_refunds')).'</a>',
              ]) !!}</span>
            </label>
            @error('acceptTerms') <p class="field-err">{{ $message }}</p> @enderror
            @error('closed') <p class="field-err">{{ $message }}</p> @enderror
            {{-- The shop's minimum for delivery: the button stays off below it and the server refuses the order --}}
            @if ($totals['min_short'] > 0)
              <p class="field-err" data-min-order>{{ $this->minimumMessage() }}</p>
            @else
              @error('minimum') <p class="field-err">{{ $message }}</p> @enderror
            @endif
            <button type="button" class="btn primary block" wire:click="placeOrder" wire:loading.attr="disabled" @disabled($totals['blocked'] || $totals['min_short'] > 0 || ! $receiving)>{{ __('checkout.confirm_pay') }}</button>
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
  {{-- Address sheet: the customer places a pin (map and search with the browser key, "use my location" always); the
       server measures the driving distance and the fee (protocol Step 8). The slider is only for a local build without a key. --}}
  <dialog class="sheet" wire:ignore.self x-data="{ open: $wire.$entangle('addressOpen') }"
          x-effect="open ? ($el.open || $el.showModal()) : ($el.open && $el.close())" @close="open = false">
    <form class="sh-in" wire:submit="saveAddress" novalidate>
      <div class="sh-top"><h2 class="d-m">{{ __('checkout.addr_add') }}</h2><button type="button" class="ghost" @click="open = false" aria-label="{{ __('shop.close') }}">✕</button></div>
      @if ($this->demoDistance)
        <div class="dist"><span>{{ __('checkout.demo_dist') }}</span><input type="range" min="0.5" max="30" step="0.5" wire:model.live="address.km"><b>{{ $address['km'] }} {{ __('shop.km') }}</b></div>
      @else
        @include('partials.pin-map', ['mode' => 'livewire', 'lat' => $address['lat'] ?? null, 'lng' => $address['lng'] ?? null])
        @error('address.lat')<small class="field-err">{{ $message }}</small>@enderror
      @endif
      @if ($this->demoDistance || filled($address['lat'] ?? null))
        <p class="hint" data-pin-fee>
          @unless ($this->demoDistance){{ __('checkout.distance') }}: <b>{{ $address['km'] }} {{ __('shop.km') }}</b>@if (! empty($address['estimated'])) <small>({{ __('checkout.estimated') }})</small>@endif · @endunless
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
