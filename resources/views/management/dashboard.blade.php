@extends('layouts.management')

@section('title', 'Dashboard Manajemen SIPRAS')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Pemantauan sarana dan prasarana</p>
    <h1>Dashboard {{ Auth::user()->displayRole() }}</h1>
    <p class="dashboard-intro-copy">Ringkasan aduan sekolah dan pengajuan biaya perbaikan.</p>
</section>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <section class="card border-0 shadow-sm h-100" aria-labelledby="budget-summary-title">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h2 class="h5 mb-0" id="budget-summary-title">Realisasi anggaran {{ $year }}</h2>
                    <span class="badge text-bg-primary">{{ number_format($stats['serapanPersen'], 1, ',', '.') }}% terserap</span>
                </div>
                <div class="progress mb-3" role="progressbar" aria-label="Serapan anggaran {{ $year }}" aria-valuenow="{{ $stats['serapanPersen'] }}" aria-valuemin="0" aria-valuemax="100" style="height: 12px">
                    <div class="progress-bar" style="width: {{ $stats['serapanPersen'] }}%"></div>
                </div>
                <div class="row row-cols-1 row-cols-sm-3 g-3">
                    <div class="col"><div class="text-muted small">Pagu anggaran</div><div class="fs-5 fw-bold">Rp {{ number_format($stats['paguAnggaran'], 0, ',', '.') }}</div></div>
                    <div class="col"><div class="text-muted small">Realisasi belanja</div><div class="fs-5 fw-bold">Rp {{ number_format($stats['realisasiAnggaran'], 0, ',', '.') }}</div></div>
                    <div class="col"><div class="text-muted small">Sisa pagu</div><div class="fs-5 fw-bold">Rp {{ number_format(max(0, $stats['paguAnggaran'] - $stats['realisasiAnggaran']), 0, ',', '.') }}</div></div>
                </div>
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5 mb-1">Pengajuan biaya</h2>
                <p class="small text-muted">Status pengajuan perbaikan saat ini.</p>
                <div class="d-flex justify-content-between border-bottom py-2"><span>Perlu tindakan</span><strong>{{ $stats['pengajuanMenunggu'] }}</strong></div>
                <div class="d-flex justify-content-between border-bottom py-2"><span>Disetujui</span><strong>{{ $stats['pengajuanDisetujui'] }}</strong></div>
                <div class="d-flex justify-content-between py-2"><span>Rata-rata rating</span><strong>{{ $stats['rataRating'] === null ? 'Belum ada' : number_format($stats['rataRating'], 1, ',', '.') }}</strong></div>
            </div>
        </section>
    </div>
</div>

@include('components.dashboard-charts', ['charts' => $charts, 'chartPrefix' => 'management', 'scopeLabel' => 'seluruh sekolah'])

<div class="row row-cols-2 row-cols-lg-3 g-3 mb-4">
    @foreach ([
        ['Total Pengaduan', $stats['totalPengaduan']],
        ['Menunggu', $stats['menunggu']],
        ['Dalam Proses', $stats['diproses']],
        ['Selesai', $stats['selesai']],
        ['Pengajuan Perlu Tindakan', $stats['pengajuanMenunggu']],
        ['Pengajuan Disetujui', $stats['pengajuanDisetujui']],
        ['SLA Terlewati', $stats['slaTerlewati']],
        ['Rata-rata Penyelesaian', $stats['rataPenyelesaianJam'] === null ? 'Belum ada data' : number_format($stats['rataPenyelesaianJam'], 1, ',', '.').' jam'],
    ] as [$label, $value])
        <div class="col"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">{{ $label }}</div><div class="fs-3 fw-bold">{{ $value }}</div></div></div></div>
    @endforeach
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-primary" href="{{ route('management.reports.index') }}">Lihat laporan pengaduan</a>
    <a class="btn btn-outline-primary" href="{{ route('management.budget-requests.index') }}">Lihat pengajuan biaya</a>
</div>

<section class="card border-0 shadow-sm">
    <div class="card-header"><h2 class="h5 mb-0">Pengaduan terbaru</h2></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Judul</th><th>Lokasi</th><th>Pelapor</th><th>Status</th><th>Tanggal</th></tr></thead>
            <tbody>
            @forelse ($complaints as $complaint)
                <tr>
                    <td>{{ $complaint->nomor }}</td><td>{{ $complaint->judul }}</td><td>{{ $complaint->lokasi }}</td>
                    <td>{{ $complaint->user?->name ?? '-' }}</td><td>{{ $complaint->statusLabel() }}</td>
                    <td>{{ $complaint->created_at?->format('d-m-Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengaduan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
