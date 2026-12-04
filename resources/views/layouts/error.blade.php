<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') — @yield('title') | SIPRAS</title>
    <link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        body { background: #0f172a; color: #e2e8f0; min-height: 100vh; display: grid; place-items: center; padding: 24px; }
        .error-card { max-width: 34rem; width: 100%; border: 1px solid rgba(226,232,240,.14); border-radius: 14px; padding: 2.5rem; background: rgba(255,255,255,.03); }
        .error-code { font-size: clamp(3rem, 12vw, 5.5rem); font-weight: 800; line-height: 1; color: #d99d00; letter-spacing: -.04em; }
        .error-brand { display: inline-flex; align-items: center; gap: .6rem; margin-bottom: 1.75rem; color: #cbd5e1; text-decoration: none; font-weight: 600; }
        .error-brand img { width: 34px; height: 34px; }
        .btn-brand { background: #d99d00; border-color: #d99d00; color: #202833; font-weight: 600; }
        .btn-brand:hover { background: #f2c340; border-color: #f2c340; color: #202833; }
    </style>
</head>
<body>
    <main class="error-card">
        <a class="error-brand" href="{{ url('/') }}">
            <img src="{{ asset('images/ifsu-logo.png') }}" alt="Logo SMK Informatika Sumedang">
            <span>SIPRAS</span>
        </a>
        <p class="error-code mb-2">@yield('code')</p>
        <h1 class="h4 mb-3">@yield('title')</h1>
        <p class="text-secondary mb-4">@yield('message')</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-brand" href="{{ url('/') }}">Kembali ke beranda</a>
            <a class="btn btn-outline-light" href="{{ route('login') }}">Masuk ke SIPRAS</a>
        </div>
    </main>
</body>
</html>
