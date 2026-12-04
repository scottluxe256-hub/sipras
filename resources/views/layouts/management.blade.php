<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <title>@yield('title', 'Manajemen SIPRAS')</title>
    <link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome.min.css') }}">
    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
</head>
<body class="dashboard-page">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 p-2 bg-dark text-white" href="#main-content">Lewati ke konten utama</a>
    <x-pwa-install />
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <aside class="offcanvas-lg offcanvas-start col-lg-2 dashboard-sidebar p-3" tabindex="-1" id="managementSidebar" aria-labelledby="managementSidebarTitle">
            <div class="offcanvas-header d-lg-none px-0 pt-0">
                <h2 class="h5 text-white mb-0" id="managementSidebarTitle">Menu SIPRAS</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
            </div>
            <div class="sidebar-brand mb-4">
                <img src="{{ asset('images/ifsu-logo.png') }}" alt="Logo IFSU" width="42" height="42">
                <span class="text-white fw-bold fs-4">SIPRAS</span>
            </div>
            <nav class="nav flex-column gap-1" aria-label="Navigasi manajemen">
                <a class="sidebar-link {{ request()->routeIs('management.dashboard') ? 'sidebar-link-active' : '' }}" href="{{ route('management.dashboard') }}"><i class="fa-solid fa-gauge me-2" aria-hidden="true"></i>Dashboard</a>
                <a class="sidebar-link {{ request()->routeIs('management.reports.*') ? 'sidebar-link-active' : '' }}" href="{{ route('management.reports.index') }}"><i class="fa-solid fa-chart-column me-2" aria-hidden="true"></i>Laporan</a>
                <a class="sidebar-link {{ request()->routeIs('management.budget-requests.*') ? 'sidebar-link-active' : '' }}" href="{{ route('management.budget-requests.index') }}"><i class="fa-solid fa-coins me-2" aria-hidden="true"></i>Pengajuan Biaya</a>
                <a class="sidebar-link {{ request()->routeIs('management.budgets.*') ? 'sidebar-link-active' : '' }}" href="{{ route('management.budgets.index') }}"><i class="fa-solid fa-scale-balanced me-2" aria-hidden="true"></i>Kontrol Anggaran</a>
                @if (Auth::user()->isTreasurer())
                    <a class="sidebar-link {{ request()->routeIs('management.procurement.*') ? 'sidebar-link-active' : '' }}" href="{{ route('management.procurement.index') }}"><i class="fa-solid fa-truck me-2" aria-hidden="true"></i>Vendor &amp; Pembelian</a>
                @endif
                <a class="sidebar-link {{ request()->routeIs('management.maintenance.*') ? 'sidebar-link-active' : '' }}" href="{{ route('management.maintenance.index') }}"><i class="fa-solid fa-calendar-check me-2" aria-hidden="true"></i>Pemeliharaan Sarana</a>
                <a class="sidebar-link {{ request()->routeIs('notifications.*') ? 'sidebar-link-active' : '' }}" href="{{ route('notifications.index') }}"><i class="fa-solid fa-bell me-2" aria-hidden="true"></i>Notifikasi</a>
                <a class="sidebar-link" href="{{ route('faq.index') }}"><i class="fa-solid fa-circle-question me-2" aria-hidden="true"></i>Panduan &amp; FAQ</a>
                <a class="sidebar-link" href="{{ route('profile.edit') }}"><i class="fa-solid fa-user me-2" aria-hidden="true"></i>Profil</a>
                <form action="{{ route('logout') }}" method="POST" class="mt-2">
                    @csrf
                    <button class="sidebar-link w-100 border-0 bg-transparent" type="submit"><i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>Logout</button>
                </form>
            </nav>
        </aside>
        <main class="col-lg-10 dashboard-main" id="main-content">
            <nav class="dashboard-topbar navbar px-4 py-3">
                <div class="container-fluid">
                    <button class="btn btn-dark d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#managementSidebar" aria-controls="managementSidebar" aria-label="Buka menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                    <span class="fw-bold">Manajemen SIPRAS</span>
                    <div class="ms-auto d-flex align-items-center gap-3">
                        <span class="badge bg-dark text-white rounded-pill">{{ Auth::user()->displayRole() }}</span>
                        <span class="fw-semibold">{{ Auth::user()->name }}</span>
                        <x-notifications-dropdown />
                    </div>
                </div>
            </nav>
            <div class="dashboard-content">
                @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
                @if (session('warning'))<div class="alert alert-warning" role="status">{{ session('warning') }}</div>@endif
                @if (session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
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
