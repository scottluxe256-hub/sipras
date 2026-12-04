<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <title>@yield('title', 'Dashboard Pengguna')</title>
    <link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome.min.css') }}">
    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
</head>
<body class="dashboard-page">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 p-2 bg-dark text-white" href="#main-content">Lewati ke konten utama</a>
    <x-pwa-install />
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <aside class="offcanvas-lg offcanvas-start col-lg-2 dashboard-sidebar p-3" tabindex="-1" id="studentSidebar" aria-labelledby="studentSidebarTitle">
            <div class="offcanvas-header d-lg-none px-0 pt-0">
                <h2 class="h5 text-white mb-0" id="studentSidebarTitle">Menu SIPRAS</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
            </div>
            <div class="sidebar-brand mb-4">
                <img src="{{ asset('images/ifsu-logo.png') }}" alt="Logo IFSU" width="42" height="42">
                <span class="text-white fw-bold fs-4">SIPRAS</span>
            </div>
            <nav class="nav flex-column gap-1">
                <a class="sidebar-link {{ request()->routeIs('user.dashboard') ? 'sidebar-link-active' : '' }}" href="{{ route('user.dashboard') }}"><i class="fa-solid fa-gauge me-2"></i>Dashboard</a>
                <a class="sidebar-link {{ request()->routeIs('user.complaints.create') ? 'sidebar-link-active' : '' }}" href="{{ route('user.complaints.create') }}"><i class="fa-solid fa-plus me-2"></i>Buat Pengaduan</a>
                <a class="sidebar-link {{ request()->routeIs('user.complaints.*') && ! request()->routeIs('user.complaints.create') ? 'sidebar-link-active' : '' }}" href="{{ route('user.complaints.index') }}"><i class="fa-solid fa-clipboard-list me-2"></i>Riwayat Pengaduan</a>
                <a class="sidebar-link {{ request()->routeIs('notifications.*') ? 'sidebar-link-active' : '' }}" href="{{ route('notifications.index') }}"><i class="fa-solid fa-bell me-2"></i>Notifikasi</a>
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
                    <button class="btn btn-dark d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#studentSidebar" aria-controls="studentSidebar" aria-label="Buka menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                    <span class="fw-bold">Dashboard Pengguna</span>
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
                    <div class="alert alert-info" role="status">Anda sedang masuk sebagai {{ Auth::user()->displayRole() }}: {{ Auth::user()->name }}.</div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success" role="status" aria-live="polite">{{ session('success') }}</div>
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
