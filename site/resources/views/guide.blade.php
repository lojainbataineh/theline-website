{{--
  «دليل الاستخدام»: the team's user guide (owner or staff), opened in the dashboard app with a signed link.
  A page of its own: plain styles inline, the app's dark look, and Baianati's credit line as the last thing.
--}}
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $title }} — {{ config('shop.name.'.$lang) }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box}
  html{-webkit-text-size-adjust:100%}
  body{margin:0;background:#141212;color:#F4F2EE;font-family:"Alexandria",system-ui,sans-serif;font-size:16px;line-height:1.75}
  .g-head{padding:20px 18px 12px;border-bottom:2px solid #CE1126;background:#0B0A0A}
  .g-head h1{margin:0;font-size:22px;line-height:1.35}
  .g-head p{margin:4px 0 0;color:#BDB6AF;font-size:14px}
  .g-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
  .g-tabs a{padding:8px 14px;border-radius:999px;border:1px solid #3a3434;color:#F4F2EE;text-decoration:none;font-size:14px}
  .g-tabs a.on{background:#CE1126;border-color:#CE1126;font-weight:700}
  main{padding:4px 18px 8px;max-width:760px;margin:0 auto}
  h2{font-size:19px;color:#FF5A66;margin:30px 0 8px;padding-bottom:6px;border-bottom:1px solid #2f2a2a;line-height:1.4}
  h3{font-size:16px;margin:18px 0 6px}
  p,li{margin:6px 0}
  ol,ul{padding-inline-start:24px;margin:8px 0 12px}
  strong{color:#fff}
  code{direction:ltr;unicode-bidi:embed;background:#2B2727;padding:1px 6px;border-radius:5px;font-size:14px}
  a{color:#FF8A93}
  table{width:100%;border-collapse:collapse;margin:12px 0;font-size:14px;display:block;overflow-x:auto}
  th,td{border:1px solid #3a3434;padding:8px 10px;text-align:start;vertical-align:top}
  th{background:#231f1f}
  figure{margin:14px 0 22px;text-align:center}
  figure img{max-width:100%;height:auto;border:1px solid #3a3434;border-radius:12px;background:#000}
  figure.phone img{width:68%;max-width:300px}
  figcaption{color:#9F9791;font-size:13px;margin-top:6px}
  blockquote{margin:16px 0 8px;padding:12px 16px;border-radius:12px;background:#2B2727;border-inline-start:4px solid #CE1126;font-weight:700;color:#fff}
  blockquote p{margin:0}
</style>
</head>
<body>
<header class="g-head">
  <h1>{{ $title }}</h1>
  @if ($subtitle !== '')<p>{{ $subtitle }}</p>@endif
  @if (count($tabs) > 1)
    <nav class="g-tabs" aria-label="{{ $lang === 'ar' ? 'الأدلة' : 'Guides' }}">
      @foreach ($tabs as $name => $url)
        <a href="{{ $url }}" @class(['on' => $name === $guide]) @if ($name === $guide) aria-current="page" @endif>{{ __('guide.tab.'.$name) }}</a>
      @endforeach
    </nav>
  @endif
</header>
<main>{!! $html !!}</main>
<x-powered-by on="dark" />
</body>
</html>
