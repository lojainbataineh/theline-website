{{-- A menu card's action (platform syncMenuProductQuantities): items with options keep "+" (it opens the sheet); plain
     items show − n + for their plain line; "+" is greyed once the stock counter is reached. menu.js redraws it. --}}
@php
    $plain = $product->optionGroups->isEmpty() ? ($plainQty[$product->id] ?? 0) : 0;
    $limit = $product->stockLimit();
    $full = $limit !== null && ($qty[$product->id] ?? 0) >= $limit;
@endphp
@if (! $product->isOrderable())
  <span class="na-tag">{{ __('shop.unavailable') }}</span>
@elseif ($plain > 0)
  <span class="mini-step"><button type="button" data-dec="{{ $product->id }}" aria-label="{{ __('shop.qty_dec') }}">−</button><b>{{ $plain }}</b><button type="button" data-add="{{ $product->id }}" aria-label="{{ __('shop.qty_inc') }}" @class(['is-disabled' => $full]) aria-disabled="{{ $full ? 'true' : 'false' }}">+</button></span>
@else
  <button type="button" class="add-btn" data-add="{{ $product->id }}" aria-label="{{ __('shop.add_aria') }} {{ $product->tr('name') }}">+</button>
@endif
