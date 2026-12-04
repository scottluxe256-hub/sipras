@php
    $sections = [
        'Sarana & Prasarana' => [
            ['route' => 'admin.facilities.index', 'label' => 'Data Sarana', 'icon' => 'building-columns'],
            ['route' => 'admin.facilities.create', 'label' => 'Tambah Sarana', 'icon' => 'plus'],
            ['route' => 'admin.categories.index', 'label' => 'Kategori', 'icon' => 'tags'],
            ['route' => 'admin.maintenance.index', 'label' => 'Pemeliharaan', 'icon' => 'calendar-check'],
        ],
        'Pengaduan' => [
            ['route' => 'admin.complaints.index', 'label' => 'Seluruh Pengaduan', 'icon' => 'file-lines'],
            ['route' => 'admin.dispatcher.index', 'label' => 'Monitoring / Dispatcher', 'icon' => 'tower-broadcast'],
            ['route' => 'admin.work-orders.index', 'label' => 'Perintah Kerja', 'icon' => 'clipboard-check'],
            ['route' => 'admin.technicians.index', 'label' => 'Tim Teknisi', 'icon' => 'screwdriver-wrench'],
        ],
        'Anggaran & Logistik' => [
            ['route' => 'admin.budget-requests.index', 'label' => 'Pengajuan Biaya', 'icon' => 'coins'],
            ['route' => 'admin.budgets.index', 'label' => 'Kontrol Anggaran', 'icon' => 'scale-balanced'],
            ['route' => 'admin.spare-parts.index', 'label' => 'Suku Cadang', 'icon' => 'boxes-stacked'],
            ['route' => 'admin.procurement.index', 'label' => 'Vendor & Pembelian', 'icon' => 'truck'],
        ],
        'Sistem' => [
            ['route' => 'admin.users.index', 'label' => 'Data Pengguna', 'icon' => 'users'],
            ['route' => 'admin.faqs.index', 'label' => 'Panduan & FAQ', 'icon' => 'circle-question'],
            ['route' => 'admin.reports.index', 'label' => 'Laporan', 'icon' => 'chart-column'],
            ['route' => 'profile.edit', 'label' => 'Profil', 'icon' => 'user'],
        ],
    ];
@endphp

<section class="dashboard-nav-shortcuts mb-4" aria-labelledby="quick-nav-title" data-reveal="bottom">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 mb-0" id="quick-nav-title">Navigasi cepat</h2>
        <span class="small text-muted">Klik untuk langsung menuju menu</span>
    </div>
    @foreach ($sections as $section => $links)
        <div class="dashboard-nav-group">
            <p class="dashboard-nav-group-title">{{ $section }}</p>
            <div class="dashboard-nav-grid">
                @foreach ($links as $link)
                    <a class="dashboard-nav-card" href="{{ route($link['route']) }}">
                        <i class="fa-solid fa-{{ $link['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $link['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</section>
