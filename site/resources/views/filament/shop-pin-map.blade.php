{{-- The shop's pin on a map in the admin's delivery settings (protocol Step 8): sets the lat / lng fields of the form. --}}
<div class="tl-admin-pin">
  <style>
    .tl-admin-pin .pin-map-canvas{height:320px;border-radius:12px;margin:8px 0}
    .tl-admin-pin .pin-map-search gmp-place-autocomplete{width:100%}
    .tl-admin-pin .pin-locate{display:inline-flex;align-items:center;gap:6px;min-height:40px;padding:0 14px;border-radius:999px;border:1px solid currentColor;background:none;cursor:pointer;font:inherit}
    .tl-admin-pin .hint,.tl-admin-pin .pin-msg{display:block;font-size:13px;opacity:.75;margin:4px 0}
  </style>
  @include('partials.pin-map', [
      'mode' => 'state',
      'lat' => data_get($getLivewire()->data ?? [], 'delivery.origin.lat'),
      'lng' => data_get($getLivewire()->data ?? [], 'delivery.origin.lng'),
      'latState' => 'data.delivery.origin.lat',
      'lngState' => 'data.delivery.origin.lng',
  ])
</div>
