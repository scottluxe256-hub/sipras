<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <title>@yield('title', 'SIPRAS - Dashboard')</title>
    <link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome.min.css') }}">
    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
</head>
<body class="dashboard-page">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 p-2 bg-dark text-white" href="#main-content">Lewati ke konten utama</a>
    <x-pwa-install />
    @php($isComplaintAdmin = Auth::user()->isComplaintAdmin())
    <div class="container-fluid p-0">
        <div class="row g-0 min-vh-100">
            <aside class="offcanvas-lg offcanvas-start col-lg-2 dashboard-sidebar p-3" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarTitle">
                <div class="offcanvas-header d-lg-none px-0 pt-0">
                    <h2 class="h5 text-white mb-0" id="adminSidebarTitle">Menu SIPRAS</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
                </div>
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div>
                        <div class="sidebar-brand">
                            <img src="{{ asset('images/ifsu-logo.png') }}" alt="Logo IFSU" width="42" height="42">
                            <span class="fw-bold text-white fs-4">SIPRAS</span>
                        </div>
                        <small class="text-light">SMK Informatika Sumedang</small>
                    </div>
                </div>

                <nav class="nav flex-column gap-1">
                    @if ($isComplaintAdmin)
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.dashboard') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.dashboard') }}"><i class="fa-solid fa-gauge me-2"></i>Dashboard Monitoring</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.complaints.*', 'complaints.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.complaints.index') }}"><i class="fa-solid fa-file-signature me-2"></i>Pengaduan</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.dispatcher.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.dispatcher.index') }}"><i class="fa-solid fa-tower-broadcast me-2" aria-hidden="true"></i>Verifikasi &amp; Disposisi</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.work-orders.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.work-orders.index') }}"><i class="fa-solid fa-clipboard-check me-2" aria-hidden="true"></i>Perintah Kerja</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.spare-parts.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.spare-parts.index') }}"><i class="fa-solid fa-boxes-stacked me-2" aria-hidden="true"></i>Inventaris Sparepart</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.maintenance.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.maintenance.index') }}"><i class="fa-solid fa-calendar-check me-2" aria-hidden="true"></i>Pemeliharaan Sarana</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.budget-requests.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.budget-requests.index') }}"><i class="fa-solid fa-coins me-2" aria-hidden="true"></i>Pengajuan Biaya</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.reports.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.reports.index') }}"><i class="fa-solid fa-chart-column me-2"></i>Laporan</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.faqs.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.faqs.index') }}"><i class="fa-solid fa-circle-question me-2" aria-hidden="true"></i>Panduan &amp; FAQ</a>
                        <a class="sidebar-link {{ request()->routeIs('complaint-admin.budgets.*') ? 'sidebar-link-active' : '' }}" href="{{ route('complaint-admin.budgets.index') }}"><i class="fa-solid fa-scale-balanced me-2" aria-hidden="true"></i>Kontrol Anggaran</a>
                    @else
                        <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-gauge me-2"></i>Dashboard</a>
                        <a class="sidebar-link" href="{{ route('admin.dashboard') }}#complaint-history"><i class="fa-solid fa-clock-rotate-left me-2" aria-hidden="true"></i>Riwayat Pengaduan</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.complaints.*', 'complaints.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.complaints.index') }}"><i class="fa-solid fa-file-signature me-2"></i>Pengaduan</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.dispatcher.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.dispatcher.index') }}"><i class="fa-solid fa-tower-broadcast me-2" aria-hidden="true"></i>Monitoring / Dispatcher</a>
                    @endif
                    <a class="sidebar-link {{ request()->routeIs('notifications.*') ? 'sidebar-link-active' : '' }}" href="{{ route('notifications.index') }}"><i class="fa-solid fa-bell me-2"></i>Notifikasi</a>
                    @unless ($isComplaintAdmin)
                        <a class="sidebar-link {{ request()->routeIs('admin.facilities.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.facilities.index') }}"><i class="fa-solid fa-building-columns me-2"></i>Sarana & Prasarana</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="fa-solid fa-tags me-2"></i>Kategori</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.users.*', 'admin.students.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.users.index') }}"><i class="fa-solid fa-users me-2"></i>Data Pengguna</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.technicians.*', 'teknisi.dashboard') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.technicians.index') }}"><i class="fa-solid fa-screwdriver-wrench me-2"></i>Tim Teknisi &amp; Penugasan</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.work-orders.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.work-orders.index') }}"><i class="fa-solid fa-clipboard-check me-2" aria-hidden="true"></i>Perintah Kerja</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.spare-parts.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.spare-parts.index') }}"><i class="fa-solid fa-boxes-stacked me-2" aria-hidden="true"></i>Inventaris Sparepart</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.maintenance.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.maintenance.index') }}"><i class="fa-solid fa-calendar-check me-2" aria-hidden="true"></i>Pemeliharaan Sarana</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.budget-requests.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.budget-requests.index') }}"><i class="fa-solid fa-coins me-2" aria-hidden="true"></i>Pengajuan Biaya</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.budgets.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.budgets.index') }}"><i class="fa-solid fa-scale-balanced me-2" aria-hidden="true"></i>Kontrol Anggaran</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.procurement.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.procurement.index') }}"><i class="fa-solid fa-truck me-2" aria-hidden="true"></i>Vendor &amp; Pembelian</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.faqs.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.faqs.index') }}"><i class="fa-solid fa-circle-question me-2" aria-hidden="true"></i>Panduan &amp; FAQ</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.reports.*') ? 'sidebar-link-active' : '' }}" href="{{ route('admin.reports.index') }}"><i class="fa-solid fa-chart-column me-2"></i>Laporan</a>
                    @endunless
                    <a class="sidebar-link {{ request()->routeIs('profile.*') ? 'sidebar-link-active' : '' }}" href="{{ route('profile.edit') }}"><i class="fa-solid fa-user me-2"></i>Profil</a>
                    <form action="{{ route('logout') }}" method="POST" class="mt-2">
                        @csrf
                        <button class="sidebar-link w-100 border-0 bg-transparent" type="submit"><i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>Logout</button>
                    </form>
                </nav>
            </aside>

            <main class="col-lg-10 dashboard-main" id="main-content">
                <nav class="dashboard-topbar navbar navbar-expand-lg px-4 py-3">
                    <div class="container-fluid">
                        <button class="btn btn-dark d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Buka menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                        <span class="fw-bold fs-5">SIPRAS IFSU</span>
                        <div class="ms-auto d-flex align-items-center gap-3">
                            <span class="badge bg-dark text-white rounded-pill">{{ Auth::user()->displayRole() }}</span>
                            @if (Auth::user()->profile_photo_path || Auth::user()->google_avatar_url)
                                <img class="user-avatar-image" src="{{ Auth::user()->profile_photo_path ? asset('storage/'.Auth::user()->profile_photo_path) : Auth::user()->google_avatar_url }}" alt="Foto profil {{ Auth::user()->name }}" referrerpolicy="no-referrer">
                            @else
                                <span class="user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                            @endif
                            <span class="fw-semibold">{{ Auth::user()->name }}</span>
                            <x-notifications-dropdown />
                            @if (session('super_admin_original_id'))
                                <form action="{{ route('leave-impersonation') }}" method="POST">
                                    @csrf
                                    <button class="btn btn-dark btn-sm">Kembali ke Admin</button>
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
                    @if (session('warning'))
                        <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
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
