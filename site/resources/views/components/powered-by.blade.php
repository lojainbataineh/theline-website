{{--
  Baianati's credit line (protocol Step 10b): "Powered by" and Baianati's logo on one row, the last thing on every
  page and app screen. The same for every shop; the approved look is in docs/DESIGN.md "Baianati's credit line".
  on: dark (white letters), light (the original colours) or auto (both, switched by the admin's .dark class).
  Styles are inline so the line also works on pages without the site's stylesheet (admin, print, error pages).
--}}
@props(['on' => 'dark'])
@php
    $url = config('shop.credit.url', 'https://baianati.com');
    $label = config('shop.credit.label', 'Baianati');
@endphp
@once
<style>
  .pb{display:flex;justify-content:center;align-items:center;min-height:52px;margin:0;padding:4px 16px;box-sizing:border-box;background:none;border:0}
  .pb a{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 8px;direction:ltr;text-decoration:none;color:inherit;font:500 13px/1 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;opacity:.88}
  .pb a:hover,.pb a:focus-visible{opacity:1}
  .pb img{display:block;width:100px;height:38px;object-fit:contain}
  .pb-dark a{color:#F4F2EE}.pb-light a{color:#3B3636}
  .pb-auto a{color:#3B3636}.dark .pb-auto a{color:#F4F2EE}
  .pb-auto .pb-w{display:none}.dark .pb-auto .pb-w{display:block}.dark .pb-auto .pb-c{display:none}
  @media (max-width:345px){.pb{justify-content:flex-start;padding-inline-end:76px}}
  @media print{.pb{display:none!important}}
</style>
@endonce
<div class="pb pb-{{ $on }}" data-powered-by>
  <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="Powered by {{ $label }}">
    <span>Powered by</span>
    @if ($on === 'auto')
      <img class="pb-c" src="{{ asset('images/baianati.png') }}" alt="{{ $label }}" width="100" height="38">
      <img class="pb-w" src="{{ asset('images/baianati-white.png') }}" alt="" width="100" height="38">
    @else
      <img src="{{ asset($on === 'light' ? 'images/baianati.png' : 'images/baianati-white.png') }}" alt="{{ $label }}" width="100" height="38">
    @endif
  </a>
</div>
