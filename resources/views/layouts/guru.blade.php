<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <title>@yield('title', 'SIPRAS Guru')</title>
    <link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome.min.css') }}">
    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
</head>
<body class="dashboard-page">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 p-2 bg-dark text-white" href="#main-content">Lewati ke konten utama</a>
    <x-pwa-install />
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <aside class="offcanvas-lg offcanvas-start col-lg-2 dashboard-sidebar p-3" tabindex="-1" id="guruSidebar" aria-labelledby="guruSidebarTitle">
            <div class="offcanvas-header d-lg-none px-0 pt-0">
                <h2 class="h5 text-white mb-0" id="guruSidebarTitle">Menu SIPRAS</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
            </div>
            <div class="sidebar-brand mb-4">
                <img src="{{ asset('images/ifsu-logo.png') }}" alt="Logo IFSU" width="42" height="42">
                <span class="text-white fw-bold fs-4">SIPRAS</span>
            </div>
            <nav class="nav flex-column gap-1">
                <a class="sidebar-link {{ request()->routeIs('guru.dashboard') ? 'sidebar-link-active' : '' }}" href="{{ route('guru.dashboard') }}"><i class="fa-solid fa-gauge me-2"></i>Dashboard</a>
                <a class="sidebar-link" href="{{ route('guru.dashboard') }}#complaint-history"><i class="fa-solid fa-clock-rotate-left me-2" aria-hidden="true"></i>Riwayat Pengaduan</a>
                <a class="sidebar-link {{ request()->routeIs('guru.complaints.*') ? 'sidebar-link-active' : '' }}" href="{{ route('guru.complaints.index') }}"><i class="fa-solid fa-file-signature me-2"></i>Pengaduan</a>
                <a class="sidebar-link {{ request()->routeIs('guru.students.*') ? 'sidebar-link-active' : '' }}" href="{{ route('guru.students.index') }}"><i class="fa-solid fa-users me-2"></i>Data Siswa</a>
                <a class="sidebar-link {{ request()->routeIs('guru.technicians.*') ? 'sidebar-link-active' : '' }}" href="{{ route('guru.technicians.index') }}"><i class="fa-solid fa-screwdriver-wrench me-2"></i>Tim Teknisi</a>
                <a class="sidebar-link {{ request()->routeIs('guru.facilities.*') ? 'sidebar-link-active' : '' }}" href="{{ route('guru.facilities.index') }}"><i class="fa-solid fa-building-columns me-2"></i>Sarana & Prasarana</a>
                <a class="sidebar-link {{ request()->routeIs('guru.reports.*') ? 'sidebar-link-active' : '' }}" href="{{ route('guru.reports.index') }}"><i class="fa-solid fa-chart-column me-2"></i>Laporan</a>
                <a class="sidebar-link {{ request()->routeIs('notifications.*') ? 'sidebar-link-active' : '' }}" href="{{ route('notifications.index') }}"><i class="fa-solid fa-bell me-2" aria-hidden="true"></i>Notifikasi</a>
                <a class="sidebar-link {{ request()->routeIs('faq.*') ? 'sidebar-link-active' : '' }}" href="{{ route('faq.index') }}"><i class="fa-solid fa-circle-question me-2"></i>Panduan &amp; FAQ</a>
                <a class="sidebar-link {{ request()->routeIs('profile.*') ? 'sidebar-link-active' : '' }}" href="{{ route('profile.edit') }}"><i class="fa-solid fa-user me-2"></i>Profil</a>
                <form action="{{ route('logout') }}" method="POST" class="mt-2">
                    @csrf
                    <button class="sidebar-link w-100 border-0 bg-transparent" type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>Logout</button>
                </form>
            </nav>
        </aside>
        <main class="col-lg-10 dashboard-main" id="main-content">
            <nav class="dashboard-topbar navbar px-4 py-3">
                <div class="container-fluid">
                    <button class="btn btn-dark d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#guruSidebar" aria-controls="guruSidebar" aria-label="Buka menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                    <span class="fw-bold">Guru Dashboard</span>
                    <div class="ms-auto d-flex align-items-center gap-3">
                        @if (Auth::user()->profile_photo_path || Auth::user()->google_avatar_url)
                            <img class="user-avatar-image" src="{{ Auth::user()->profile_photo_path ? asset('storage/'.Auth::user()->profile_photo_path) : Auth::user()->google_avatar_url }}" alt="Foto profil {{ Auth::user()->name }}" referrerpolicy="no-referrer">
                        @else
                            <span class="user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                        @endif
                        <span class="badge bg-light text-dark">{{ Auth::user()->name }}</span>
                        <x-notifications-dropdown />
                        @if (session('super_admin_original_id'))
                            <form action="{{ route('leave-impersonation') }}" method="POST">
                                @csrf
                                <button class="btn btn-dark btn-sm" type="submit">Kembali ke Admin</button>
                            </form>
                        @endif
                    </div>
                </div>
            </nav>
            <div class="dashboard-content">
                @if (session('super_admin_original_id'))
                    <div class="alert alert-info" role="status">Anda sedang masuk sebagai Guru: {{ Auth::user()->name }}.</div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success" role="status" aria-live="polite">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
                @include('components.dashboard-footer')
            </div>
        </main>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
