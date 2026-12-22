{{-- QR preview in the web admin's sales-unit modal. Inline styles: the panel's CSS is Filament's own build. --}}
<div style="display:flex;flex-direction:column;align-items:center;gap:12px;text-align:center">
  <div style="width:240px;height:240px;background:#fff;padding:8px;border-radius:12px">{!! $svg !!}</div>
  <p style="margin:0;font-weight:700">{{ $unit->label() }}</p>
  <p dir="ltr" style="margin:0;font-family:ui-monospace,monospace;font-size:12px;word-break:break-all;opacity:.75">{{ $url }}</p>
</div>
