<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <title>@yield('title', 'SIPRAS')</title>
    <meta name="description" content="@yield('description', 'Sistem Informasi Pengaduan Sarana dan Prasarana SMK Informatika Sumedang.')">
    <link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome.min.css') }}">
    <style>
        body { background: #f1f5f9; }
        .public-shell { min-height: 100vh; }
    </style>
</head>
<body>
    <a class="visually-hidden-focusable position-absolute top-0 start-0 p-2 bg-dark text-white" href="#main-content">Lewati ke konten utama</a>
    @yield('content')
</body>
</html>
