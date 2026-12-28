{{--
  A pin on a map (protocol Step 8): the customer's delivery pin in the checkout's address sheet, and the shop's pin
  in the admin's delivery settings. Map, place search (Places API (New)) and a movable pin with the browser key;
  "use my location" always. The page reports only the point; the server works out the distance and the fee.
  mode: livewire (sends "pin-picked" to the checkout) or state (sets $latState / $lngState on the page's Livewire form).
--}}
@php
    $key = (string) config('services.google_maps.browser_key');
    $center = config('shop.delivery.origin');
    $mode = $mode ?? 'livewire';
@endphp
<div class="pin-map" data-pin-map wire:ignore
     data-key="{{ $key }}" data-mode="{{ $mode }}" data-lang="{{ app()->getLocale() }}"
     data-center-lat="{{ $center['lat'] }}" data-center-lng="{{ $center['lng'] }}"
     data-lat="{{ $lat ?? '' }}" data-lng="{{ $lng ?? '' }}"
     data-lat-state="{{ $latState ?? '' }}" data-lng-state="{{ $lngState ?? '' }}"
     data-search-ph="{{ __('checkout.map_search') }}" data-denied="{{ __('checkout.location_denied') }}" data-locating="{{ __('checkout.locating') }}" data-failed="{{ __('checkout.map_failed') }}">
  @if ($key !== '')
    <div class="pin-map-search" data-pin-search></div>
    <div class="pin-map-canvas" data-pin-canvas role="application" aria-label="{{ __('checkout.map_hint') }}"></div>
    <p class="hint">{{ __('checkout.map_hint') }}</p>
  @else
    <p class="hint">{{ __('checkout.map_no_key') }}</p>
  @endif
  <button type="button" class="btn outline sm pin-locate" data-pin-locate>📍 {{ __('checkout.use_location') }}</button>
  <small class="pin-msg" data-pin-msg aria-live="polite"></small>
</div>
@vite('resources/js/pin-map.js')
