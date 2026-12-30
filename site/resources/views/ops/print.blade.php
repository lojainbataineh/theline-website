@php
  use App\Enums\OrderChannel;
  use App\Shop\Money;
  $o = $order;
  $address = $o->address ?? [];
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ __('ops.print') }} #{{ $o->number }} — {{ config('shop.name.ar') }}</title>
<style>
  /* Plain page for an 80 mm receipt printer or A4; no site styles so it prints the same everywhere */
  *{box-sizing:border-box}
  body{font-family:"Alexandria",Tahoma,Arial,sans-serif;color:#000;margin:0 auto;padding:12px;max-width:80mm;font-size:13px;line-height:1.45}
  h1{font-size:18px;margin:0 0 2px;text-align:center}
  .c{text-align:center}
  .big{font-size:22px;font-weight:700;text-align:center;margin:6px 0}
  hr{border:0;border-top:1px dashed #000;margin:8px 0}
  table{width:100%;border-collapse:collapse}
  td{vertical-align:top;padding:2px 0}
  td.n{white-space:nowrap;text-align:end;padding-inline-start:8px}
  .inv-pts p{margin:2px 0}
  small{display:block;color:#333}
  dl{margin:0;display:grid;grid-template-columns:auto 1fr;gap:2px 8px}
  dt{font-weight:700}
  dd{margin:0}
  .tot td{font-weight:700;font-size:15px}
  @media print{.no-print{display:none}body{padding:0}}
  .no-print{margin-top:14px;text-align:center}
  .no-print button{font:inherit;padding:8px 18px;border-radius:8px;border:1px solid #000;background:#fff;cursor:pointer}
</style>
</head>
<body onload="window.print()">
  <h1>{{ config('shop.name.ar') }}</h1>
  <p class="c">{{ $o->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</p>
  <p class="big">#{{ $o->number }}</p>
  <p class="c"><b>{{ $o->channel->label('ar') }}</b>@if ($o->salesUnit || $o->sales_unit_name) — <bdi>{{ $o->salesUnit?->label('ar') ?? $o->sales_unit_name }}</bdi>@endif</p>
  <hr>
  <dl>
    <dt>{{ __('ops.customer') }}</dt><dd>{{ $o->customer_name }}</dd>
    <dt>{{ __('ops.phone') }}</dt><dd dir="ltr" style="text-align:end">{{ $o->customer_phone }}</dd>
    @if ($o->channel === OrderChannel::Delivery)
      <dt>{{ __('ops.address') }}</dt>
      <dd>{{ collect([$address['building'] ?? null, $address['street'] ?? null, $address['apartment'] ?? null, $address['floor'] ?? null])->filter()->implode('، ') }}@if (! empty($address['directions']))<small>{{ $address['directions'] }}</small>@endif</dd>
      @if ($o->distance_km)<dt>{{ __('ops.distance') }}</dt><dd>{{ rtrim(rtrim(number_format((float) $o->distance_km, 2), '0'), '.') }} {{ __('ops.km') }}</dd>@endif
    @endif
    @if ($o->channel === OrderChannel::Street)
      <dt>{{ __('ops.car') }}</dt><dd>{{ $o->car_type }} / {{ $o->car_color }}</dd>
    @endif
    @if ($o->table_code)
      <dt>{{ __('ops.table') }}</dt><dd dir="ltr" style="text-align:end">{{ $o->table_code }}</dd>
    @endif
    @if ($o->people)
      <dt>{{ __('ops.people') }}</dt><dd>{{ $o->people }}</dd>
    @endif
    <dt>{{ __('ops.payment') }}</dt><dd>{{ $o->payment_method->label('ar') }}@if ($o->payment_status !== \App\Enums\PaymentStatus::Unpaid) · {{ $o->payment_status->label('ar') }}@endif</dd>
  </dl>
  <hr>
  <table>
    @foreach ($o->lines as $line)
      <tr>
        <td><b>{{ $line->qty }}×</b> {{ $line->name_ar }}@if ($line->reward) 🎁@endif
          @if ($line->optionsText('ar'))<small>{{ $line->optionsText('ar') }}</small>@endif
          @if ($line->note)<small>📝 {{ $line->note }}</small>@endif
        </td>
        <td class="n">{{ Money::format((float) $line->total, 'ar') }}</td>
      </tr>
    @endforeach
  </table>
  @if ($o->notes)
    <hr><p><b>{{ __('ops.notes') }}:</b> {{ $o->notes }}</p>
  @endif
  <hr>
  <table>
    <tr><td>{{ __('orders.subtotal', [], 'ar') }}</td><td class="n">{{ Money::format((float) $o->subtotal, 'ar') }}</td></tr>
    @if ((float) $o->person_fee > 0)<tr><td>{{ __('orders.person_fee', [], 'ar') }} ({{ $o->people }})</td><td class="n">{{ Money::format((float) $o->person_fee, 'ar') }}</td></tr>@endif
    @if ((float) $o->delivery_fee > 0)<tr><td>{{ __('orders.fee', [], 'ar') }}</td><td class="n">{{ Money::format((float) $o->delivery_fee, 'ar') }}</td></tr>@endif
    @if ($o->otherDiscount() > 0)<tr><td>{{ __('checkout.discounts', [], 'ar') }}</td><td class="n">−{{ Money::format($o->otherDiscount(), 'ar') }}</td></tr>@endif
    @if ($o->pointsDiscountLabel())<tr><td>{{ $o->pointsDiscountLabel('ar') }}</td><td class="n">−{{ Money::format((float) $o->points_discount, 'ar') }}</td></tr>@endif
    <tr class="tot"><td>{{ __('orders.total', [], 'ar') }}</td><td class="n">{{ Money::format((float) $o->total, 'ar') }}</td></tr>
  </table>
  @if ($inv = $o->loyaltyInvoice('ar'))
    <hr>
    @include('partials.loyalty-invoice', ['inv' => $inv, 'locale' => 'ar'])
  @endif
  <p class="c" style="margin-top:10px">{{ strtoupper($o->reference) }}</p>
  {{-- The cancellation and refund policy's address, at the bottom of every receipt --}}
  <p class="c" style="margin-top:6px;font-size:11px">{{ __('legal.refunds_link', [], 'ar') }}: <span dir="ltr">{{ route('refunds') }}</span></p>
  <div class="no-print"><button type="button" onclick="window.print()">{{ __('ops.print') }}</button></div>
<x-powered-by on="light" />
</body>
</html>
