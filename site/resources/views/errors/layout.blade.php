{{--
  The shop's own error pages (403, 404, 419, 429, 500, 503), in both languages. Standalone: no database, no Vite,
  no session data, so they work when the site does not. They end with Baianati's credit line (protocol Step 10b).
--}}
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('code') — The Line Coffee House</title>
<style>
  body{margin:0;min-height:100svh;display:flex;flex-direction:column;background:#141212;color:#F4F2EE;font-family:system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;text-align:center}
  main{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:32px 20px;gap:10px}
  .code{font-size:64px;font-weight:800;line-height:1;color:#CE1126}
  h1{font-size:22px;margin:6px 0 0} p{margin:0;color:#B9B3AC} p[dir=ltr]{font-size:15px}
  a.btn{margin-top:14px;display:inline-flex;align-items:center;min-height:48px;padding:0 26px;border-radius:999px;background:#CE1126;color:#fff;text-decoration:none;font-weight:700}
</style>
</head>
<body>
<main>
  <div class="code">@yield('code')</div>
  <h1>@yield('ar')</h1>
  <p dir="ltr" lang="en">@yield('en')</p>
  <a class="btn" href="/home">الرئيسية · Home</a>
</main>
<x-powered-by on="dark" />
</body>
</html>
