@php($whatsapp = preg_replace('/\D/', '', (string) config('shop.contact.whatsapp')))
<p class="legal-contact">
  {{ __('legal.contact.phone') }} <a href="tel:{{ config('shop.contact.phone') }}" dir="ltr">{{ config('shop.contact.phone') }}</a><br>
  @if ($whatsapp){{ __('legal.contact.whatsapp') }} <a href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener" dir="ltr">{{ $whatsapp }}</a><br>@endif
  {{ __('legal.contact.email') }} <a href="mailto:{{ config('shop.contact.email') }}">{{ config('shop.contact.email') }}</a>
</p>
