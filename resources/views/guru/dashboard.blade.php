@extends('layouts.guru')

@section('title', 'Dashboard Guru')

@section('content')
<section class="dashboard-intro mb-4" data-reveal="top" aria-labelledby="guru-dashboard-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Ruang kerja Guru</p>
        <h1 id="guru-dashboard-title">Tinjau dan tindak lanjuti</h1>
        <p class="dashboard-intro-copy mb-0">Periksa laporan yang perlu perhatian, pantau progres, dan bantu siswa melaporkan fasilitas.</p>
    </div>
    <div class="dashboard-shortcuts">
        <a class="btn btn-outline-dark" href="#complaint-history"><i class="fa-solid fa-clock-rotate-left me-2" aria-hidden="true"></i>Riwayat pengaduan</a>
        <a class="btn btn-dark" href="{{ route('guru.complaints.index', ['status' => 'menunggu']) }}"><i class="fa-solid fa-inbox me-2" aria-hidden="true"></i>Laporan baru ({{ $stats['baru'] }})</a>
        <a class="btn btn-outline-dark" href="{{ route('guru.complaints.create') }}"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Kirim pengaduan</a>
        <a class="btn btn-outline-dark" href="{{ route('guru.reports.index') }}"><i class="fa-solid fa-file-pdf me-2" aria-hidden="true"></i>Laporan PDF</a>
    </div>
</section>

@if ($stats['butuhTindakan'] > 0)
    <section class="card border-0 shadow-sm mb-4 dashboard-attention" data-reveal="top" aria-labelledby="guru-attention-title">
        <div class="alert alert-warning mb-0">
            <div>
                <h2 class="h6 mb-1" id="guru-attention-title"><i class="fa-solid fa-exclamation-triangle me-2" aria-hidden="true"></i>Butuh Perhatian Guru</h2>
                <p class="mb-0">{{ $stats['butuhTindakan'] }} pengaduan membutuhkan tindakan Anda — verifikasi pengaduan baru, konfirmasi penyelesaian, atau follow-up SLA.</p>
            </div>
            <a class="btn btn-sm btn-warning" href="{{ route('guru.complaints.index') }}">Lihat daftar pengaduan</a>
        </div>
    </section>
@endif

@if ($stats['slaTerlewati'] > 0)
    <div class="alert alert-danger mb-4" role="alert">{{ $stats['slaTerlewati'] }} pengaduan teknisi telah melewati tenggat SLA — tinjau lewat Daftar Pengaduan.</div>
@endif

@if (! $ownComplaints->isEmpty())
<section class="card border-0 shadow-sm mb-4" data-reveal="bottom" aria-labelledby="guru-own-title">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><h2 class="h5 mb-1" id="guru-own-title">Pengaduan Saya</h2><p class="small text-muted mb-0">Pengaduan terbaru yang Anda kirim.</p></div>
        <a href="{{ route('guru.complaints.index') }}" class="btn btn-sm btn-primary">Lihat semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light">
                <tr><th>Judul</th><th>Status</th><th>Lokasi</th></tr>
            </thead>
            <tbody>
                @foreach ($ownComplaints as $complaint)
                    <tr>
                        <td>{{ $complaint->judul }}</td>
                        <td><span class="badge {{ ['menunggu' => 'bg-warning text-dark', 'diverifikasi' => 'bg-info text-dark', 'diproses' => 'bg-primary', 'selesai' => 'bg-success', 'ditolak' => 'bg-danger'][$complaint->status] ?? 'bg-secondary' }}">{{ $complaint->statusLabel() }}</span></td>
                        <td>{{ $complaint->lokasi }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3 mb-4">
    @foreach ([['Total Teknisi', $stats['totalTeknisi'], 'fa-screwdriver-wrench'], ['Total Pengguna', $stats['totalPengguna'], 'fa-users'], ['Total Pengaduan', $stats['totalPengaduan'], 'fa-file-lines'], ['Diajukan', $stats['baru'], 'fa-inbox'], ['Diverifikasi', $stats['diverifikasi'], 'fa-clipboard-check'], ['Diproses', $stats['diproses'], 'fa-screwdriver-wrench'], ['Selesai', $stats['selesai'], 'fa-circle-check'], ['Ditolak', $stats['ditolak'], 'fa-circle-xmark']] as [$label, $value, $icon])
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

<section id="complaint-history" class="card dashboard-history shadow-sm border-0 mb-4" data-reveal="bottom" aria-labelledby="guru-history-title">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><h2 class="h5 mb-1" id="guru-history-title">Riwayat Pengaduan Sekolah</h2><p class="small text-muted mb-0">Semua status pengaduan sekolah ditampilkan di sini.</p></div>
        <a href="{{ route('guru.complaints.index') }}" class="btn btn-sm btn-primary">Lihat semua</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
                <tr>
                    <th>Judul</th>
                    <th>Pelapor</th>
                    <th>Status</th>
                    <th>Lokasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($complaints as $complaint)
                    <tr>
                        <td>{{ $complaint->judul }}</td>
                        <td>{{ $complaint->user->name ?? '-' }}</td>
                        <td><span class="badge {{ ['menunggu' => 'bg-warning text-dark', 'diverifikasi' => 'bg-info text-dark', 'diproses' => 'bg-primary', 'selesai' => 'bg-success', 'ditolak' => 'bg-danger'][$complaint->status] ?? 'bg-secondary' }}">{{ $complaint->statusLabel() }}</span></td>
                        <td>{{ $complaint->lokasi }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('complaints.show', $complaint) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengaduan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@include('components.dashboard-charts', ['charts' => ['monthly' => $charts['monthly'], 'statuses' => $charts['statuses']], 'chartPrefix' => 'guru', 'scopeLabel' => 'seluruh sekolah'])

<section class="dashboard-guide card border-0 mb-4" data-reveal="bottom" aria-labelledby="guru-guide-title">
    <div class="card-body">
        <h2 class="dashboard-guide-title" id="guru-guide-title">Tugas utama guru</h2>
        <p class="dashboard-guide-copy">Kirim pengaduan, bantu verifikasi keluhan, tugaskan teknisi, dan lengkapi data sarana sekolah.</p>
        <ol class="dashboard-guide-steps">
            <li><strong>1. Tinjau</strong> laporan berstatus Diajukan.</li>
            <li><strong>2. Verifikasi</strong> laporan yang sesuai.</li>
            <li><strong>3. Tugaskan</strong> teknisi untuk memperbaiki.</li>
            <li><strong>4. Tambahkan</strong> sarana baru lewat menu Sarana &amp; Prasarana.</li>
        </ol>
    </div>
</section>
@endsection
