{{-- The invoice's points block (FEATURE-REVIEW item 13): the order page and the printed receipt. $inv from
     Order::loyaltyInvoice(); $locale for the receipt (always Arabic) or the page's language. --}}
@php($locale ??= app()->getLocale())
<div class="inv-pts">
  @unless ($inv['cancelled'])
    <p><b>{{ __('loyalty.invoice_points', ['n' => $inv['points']], $locale) }}</b>@if ($inv['pending'] && $inv['points'] > 0) <small>— {{ __('loyalty.earn_after', [], $locale) }}</small>@endif</p>
  @endunless
  @if ($inv['reward'])
    <p>{{ __('loyalty.invoice_reward', ['name' => $inv['reward']], $locale) }} · {{ __('loyalty.invoice_spent', ['n' => $inv['reward_points']], $locale) }}</p>
    @if ($inv['returned'])<p><small>{{ __('loyalty.invoice_returned', [], $locale) }}</small></p>@endif
  @endif
  @if ($inv['redeemed'] > 0)
    <p>{{ __('loyalty.redeem.invoice_spent', ['n' => $inv['redeemed']], $locale) }}</p>
    @if ($inv['returned'])<p><small>{{ __('loyalty.invoice_returned', [], $locale) }}</small></p>@endif
  @endif
  @if ($inv['balance'] !== null)
    <p>{{ __('loyalty.invoice_balance', ['n' => $inv['balance']], $locale) }}</p>
    @if ($inv['next'])<p><small>{{ __('loyalty.invoice_next', ['n' => $inv['next']['left'], 'name' => $inv['next']['name']], $locale) }}</small></p>@endif
  @endif
</div>
