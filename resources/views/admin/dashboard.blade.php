@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
<section class="dashboard-intro mb-4" data-reveal="top" aria-labelledby="admin-dashboard-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Ruang kendali sekolah</p>
        <h1 id="admin-dashboard-title">Ringkasan SIPRAS</h1>
        <p class="dashboard-intro-copy mb-0">Pantau laporan seluruh sekolah, atur akun, lalu pastikan tindak lanjut berjalan sampai selesai.</p>
    </div>
    <div class="dashboard-shortcuts">
        <a class="btn btn-outline-dark" href="#complaint-history"><i class="fa-solid fa-clock-rotate-left me-2" aria-hidden="true"></i>Riwayat pengaduan</a>
        <a class="btn btn-dark" href="{{ route('admin.complaints.index', ['status' => 'menunggu']) }}"><i class="fa-solid fa-inbox me-2" aria-hidden="true"></i>Periksa pengaduan baru ({{ $stats['baru'] }})</a>
        <a class="btn btn-outline-dark" href="{{ route('admin.complaints.create') }}"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Buat pengaduan</a>
        <a class="btn btn-outline-dark" href="{{ route('admin.technicians.index') }}"><i class="fa-solid fa-screwdriver-wrench me-2" aria-hidden="true"></i>Tim Teknisi</a>
        <a class="btn btn-outline-dark" href="{{ route('admin.reports.index') }}"><i class="fa-solid fa-print me-2" aria-hidden="true"></i>Buka laporan</a>
    </div>
</section>

@include('components.dashboard-nav-shortcuts')

<form method="GET" action="{{ route('admin.dashboard') }}" class="card border-0 shadow-sm mb-4">
    <div class="card-body row g-2 align-items-end">
        <div class="col-sm-4">
            <label for="dashboard-dari" class="form-label small mb-1">Dari tanggal</label>
            <input id="dashboard-dari" type="date" name="dari" class="form-control" value="{{ $filters['dari'] ?? '' }}">
        </div>
        <div class="col-sm-4">
            <label for="dashboard-sampai" class="form-label small mb-1">Sampai tanggal</label>
            <input id="dashboard-sampai" type="date" name="sampai" class="form-control" value="{{ $filters['sampai'] ?? '' }}">
        </div>
        <div class="col-sm-4 d-flex gap-2">
            <button class="btn btn-primary" type="submit">Terapkan filter</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Reset</a>
        </div>
    </div>
</form>

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
    @foreach ([['Total Pengguna', $stats['totalPengguna'], 'fa-users'], ['Total Teknisi', $stats['totalTeknisi'], 'fa-screwdriver-wrench'], ['Total Pengaduan', $stats['totalPengaduan'], 'fa-file-lines'], ['Diajukan', $stats['baru'], 'fa-inbox'], ['Diverifikasi', $stats['diverifikasi'], 'fa-clipboard-check'], ['Diproses', $stats['diproses'], 'fa-screwdriver-wrench'], ['Selesai', $stats['selesai'], 'fa-circle-check'], ['Ditolak', $stats['ditolak'], 'fa-circle-xmark'], ['Total Sarana', $stats['totalSarana'], 'fa-building'], ['SLA Terlewati', $stats['slaTerlewati'], 'fa-triangle-exclamation'], ['Belum Ditugaskan', $stats['belumDitugaskan'], 'fa-user-clock'], ['Rata-rata Penyelesaian (jam)', $stats['rataPenyelesaianJam'] ?? '—', 'fa-stopwatch']] as [$label, $value, $icon])
        <div class="col" data-reveal="{{ $loop->even ? 'right' : 'left' }}">
            <article class="card dashboard-stat h-100">
                <div class="card-body">
                    <div class="dashboard-stat-icon" aria-hidden="true"><i class="fa-solid {{ $icon }}"></i></div>
                    <div class="dashboard-stat-label">{{ $label }}</div>
                    <div class="dashboard-stat-value">{{ $value }}</div>
                </div>
            </article>
        </div>
    @endforeach
</div>

<section class="card shadow-sm border-0 mb-4" aria-labelledby="attention-complaints-title">
    <div class="card-header d-flex justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5 mb-1" id="attention-complaints-title">Pengaduan Perlu Perhatian</h2>
            <p class="small text-muted mb-0">Tiket yang terlambat, belum ditugaskan, atau tidak diperbarui selama 3 hari.</p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.dispatcher.index') }}">Buka dispatcher</a>
    </div>
    <div class="list-group list-group-flush">
        @forelse ($attentionComplaints as $complaint)
            <a class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-2" href="{{ route('complaints.show', $complaint) }}">
                <span>
                    <strong>{{ $complaint->nomor }} · {{ $complaint->judul }}</strong>
                    <span class="d-block small text-muted">{{ $complaint->user?->name ?? 'Pelapor' }} · {{ $complaint->statusLabel() }}</span>
                </span>
                <span class="badge {{ $complaint->isSlaOverdue() ? 'text-bg-danger' : ($complaint->status !== 'menunggu' && ! $complaint->technician_id ? 'text-bg-warning' : 'text-bg-secondary') }}">
                    {{ $complaint->isSlaOverdue() ? 'SLA terlewati' : ($complaint->status !== 'menunggu' && ! $complaint->technician_id ? 'Belum ditugaskan' : 'Tidak diperbarui 3 hari') }}
                </span>
            </a>
        @empty
            <div class="list-group-item text-muted">Tidak ada pengaduan yang memerlukan perhatian saat ini.</div>
        @endforelse
    </div>
</section>

<section id="complaint-history" class="card dashboard-history shadow-sm border-0 mb-4" data-reveal="bottom" aria-labelledby="admin-history-title">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><h2 class="h5 mb-1" id="admin-history-title">Riwayat Pengaduan Terbaru</h2><p class="small text-muted mb-0">Riwayat seluruh pengaduan sekolah, termasuk yang dibuat admin.</p></div>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.complaints.index') }}">Semua pengaduan</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Pelapor</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Lokasi</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($complaints as $complaint)
                    <tr>
                        <td>{{ $complaint->nomor }}</td>
                        <td>{{ $complaint->user->name ?? '-' }}</td>
                        <td>{{ $complaint->judul }}</td>
                        <td>{{ $complaint->category->nama ?? '-' }}</td>
                        <td>{{ $complaint->lokasi }}</td>
                        <td>{{ ucfirst($complaint->prioritas ?? 'sedang') }}</td>
                        <td><span class="badge {{ ['menunggu' => 'bg-warning text-dark', 'diverifikasi' => 'bg-info text-dark', 'diproses' => 'bg-primary', 'selesai' => 'bg-success', 'ditolak' => 'bg-danger'][$complaint->status] ?? 'bg-secondary' }}">{{ $complaint->statusLabel() }}</span></td>
                        <td>{{ $complaint->created_at->format('d-m-Y') }}</td>
                        <td><a href="{{ route('complaints.show', $complaint) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada pengaduan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@include('components.dashboard-charts', ['charts' => $charts, 'chartPrefix' => 'admin', 'scopeLabel' => 'seluruh sekolah'])

<section class="dashboard-guide card border-0 mb-4" data-reveal="bottom" aria-labelledby="admin-guide-title">
    <div class="card-body">
        <h2 class="dashboard-guide-title" id="admin-guide-title">Langkah menangani pengaduan</h2>
        <p class="dashboard-guide-copy">Ikuti urutan ini agar setiap pengaduan segera ditangani:</p>
        <ol class="dashboard-guide-steps">
            <li><strong>1. Periksa</strong> laporan baru.</li>
            <li><strong>2. Verifikasi</strong> laporan dan tentukan tindak lanjut.</li>
            <li><strong>3. Tugaskan</strong> teknisi yang sesuai.</li>
            <li><strong>4. Pantau</strong> notifikasi saat teknisi melaporkan perbaikan selesai.</li>
        </ol>
    </div>
</section>

@endsection
