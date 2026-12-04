@extends('layouts.user')

@section('title', 'Dashboard Pengguna')

@section('content')
<section class="dashboard-intro mb-4" data-reveal="top" aria-labelledby="student-dashboard-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Ruang Pengguna</p>
        <h1 id="student-dashboard-title">Pantau pengaduanmu</h1>
        <p class="dashboard-intro-copy mb-0">Buat laporan fasilitas dan ikuti setiap pembaruan status dari halaman ini.</p>
    </div>
    <div class="dashboard-shortcuts">
        <a class="btn btn-dark" href="{{ route('user.complaints.create') }}"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Buat pengaduan</a>
        <a class="btn btn-outline-dark" href="{{ route('user.complaints.index') }}"><i class="fa-solid fa-clock-rotate-left me-2" aria-hidden="true"></i>Riwayat Pengaduan</a>
    </div>
</section>

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-4">
    @foreach ([['Total Pengaduan', $stats['total'], 'fa-file-lines'], ['Diajukan', $stats['diajukan'], 'fa-inbox'], ['Diverifikasi', $stats['diverifikasi'], 'fa-clipboard-check'], ['Diproses', $stats['diproses'], 'fa-screwdriver-wrench'], ['Selesai', $stats['selesai'], 'fa-circle-check'], ['Ditolak', $stats['ditolak'], 'fa-circle-xmark']] as [$label, $value, $icon])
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

<section id="complaint-history" class="card dashboard-history shadow-sm border-0 mb-4" data-reveal="bottom" aria-labelledby="student-history-title">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><h2 class="h5 mb-1" id="student-history-title">Riwayat Pengaduan Saya</h2><p class="small text-muted mb-0">Status dan catatan perkembangan pengaduan milikmu.</p></div>
        <a href="{{ route('user.complaints.index') }}" class="btn btn-sm btn-outline-primary">Buka riwayat</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
                <tr>
                    <th>Judul</th>
                    <th>Status</th>
                    <th>Batas SLA</th>
                    <th>Lokasi</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($complaints as $complaint)
                    <tr>
                        <td><a href="{{ route('user.complaints.show', $complaint) }}">{{ $complaint->judul }}</a></td>
                        <td><span class="badge {{ ['menunggu' => 'bg-warning text-dark', 'diverifikasi' => 'bg-info text-dark', 'diproses' => 'bg-primary', 'selesai' => 'bg-success', 'ditolak' => 'bg-danger'][$complaint->status] ?? 'bg-secondary' }}">{{ $complaint->statusLabel() }}</span></td>
                        <td>
                            @if ($complaint->sla_deadline)
                                <span class="{{ $complaint->isSlaOverdue() ? 'text-danger fw-bold' : 'text-muted' }}">{{ $complaint->sla_deadline->locale('id')->translatedFormat('j M Y, H:i') }} WIB</span>
                            @else
                                <span class="text-muted">Menunggu verifikasi</span>
                            @endif
                        </td>
                        <td>{{ $complaint->lokasi }}</td>
                        <td>{{ $complaint->created_at->format('d-m-Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengaduan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@include('components.dashboard-charts', ['charts' => ['monthly' => $charts['monthly'], 'statuses' => $charts['statuses']], 'chartPrefix' => 'siswa', 'scopeLabel' => 'laporan Anda'])

<section class="dashboard-guide card border-0 mb-4" data-reveal="bottom" aria-labelledby="student-guide-title">
    <div class="card-body">
        <h2 class="dashboard-guide-title" id="student-guide-title">Cara melihat laporanmu</h2>
        <p class="dashboard-guide-copy">Kamu bisa melihat status dan tanggapan setiap laporan dari daftar di atas.</p>
        <ol class="dashboard-guide-steps">
            <li><strong>1. Buat pengaduan</strong> untuk fasilitas yang rusak.</li>
            <li><strong>2. Diajukan</strong> menunggu pemeriksaan guru atau admin.</li>
            <li><strong>3. Diproses</strong> berarti teknisi sedang memperbaiki.</li>
            <li><strong>4. Selesai</strong> berarti perbaikan sudah dilaporkan.</li>
        </ol>
    </div>
</section>
@endsection
