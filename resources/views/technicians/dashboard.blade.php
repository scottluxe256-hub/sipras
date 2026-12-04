@extends('layouts.technician')

@section('title', $isMonitoring ? 'Kelola Dashboard Teknisi' : 'Tugas Perbaikan')

@section('content')
<section class="dashboard-intro mb-4" data-reveal="top" aria-labelledby="technician-dashboard-title">
    <div>
        <p class="dashboard-eyebrow mb-2">{{ $isMonitoring ? 'Dikelola oleh Admin · ' : 'Ruang kerja teknisi · ' }}{{ $dashboardTechnician->name }}</p>
        <h1 id="technician-dashboard-title">{{ $isMonitoring ? 'Tugas Teknisi' : 'Tugas Perbaikan' }}</h1>
        <p class="dashboard-intro-copy mb-0">{{ $isMonitoring ? 'Admin dapat memantau dan mengelola tugas teknisi ini. Perubahan dilakukan oleh akun admin dan tercatat di riwayat.' : 'Buka tugas, catat progres perbaikan, lalu laporkan saat selesai. Admin akan langsung mendapat notifikasi.' }}</p>
        <a class="btn btn-outline-dark mt-3" href="#complaint-history"><i class="fa-solid fa-clock-rotate-left me-2" aria-hidden="true"></i>Riwayat pengaduan</a>
        <a class="btn btn-dark mt-3" href="{{ $isMonitoring ? route('admin.technicians.report.pdf', $dashboardTechnician) : route('teknisi.report.pdf') }}">
            <i class="fa-solid fa-file-pdf me-2" aria-hidden="true"></i>Unduh Riwayat Perbaikan PDF
        </a>
    </div>
</section>

<section class="dashboard-guide card border-0 mb-4" data-reveal="bottom" aria-labelledby="technician-guide-title">
    <div class="card-body">
        <h2 class="dashboard-guide-title" id="technician-guide-title">Langkah menyelesaikan tugas</h2>
        <ol class="dashboard-guide-steps">
            <li><strong>1. Buka</strong> detail sarana yang ditugaskan.</li>
            <li><strong>2. Perbarui</strong> status dan tulis catatan perbaikan.</li>
            <li><strong>3. Unggah foto hasil perbaikan</strong>, lalu pilih Selesai agar laporan terkirim ke admin.</li>
        </ol>
    </div>
</section>

@if (Auth::user()->isSuperAdmin())
    <section class="card shadow-sm border-0 mb-4" data-reveal="bottom" aria-labelledby="technician-assignment-title">
        <div class="card-header">
            <h2 class="h5 mb-1" id="technician-assignment-title">Tugaskan pengaduan ke teknisi</h2>
            <p class="small text-muted mb-0">Pilih teknisi agar tugas dan notifikasinya masuk ke akun teknisi tersebut.</p>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Pengaduan</th><th>Pelapor</th><th>Teknisi saat ini</th><th>Tugaskan</th></tr>
                </thead>
                <tbody>
                    @forelse ($availableComplaints as $complaint)
                        <tr>
                            <td>
                                <a href="{{ route('complaints.show', $complaint) }}"><strong>{{ $complaint->judul }}</strong></a>
                                <span class="d-block small text-muted">{{ $complaint->nomor }} · {{ $complaint->statusLabel() }}</span>
                            </td>
                            <td>{{ $complaint->user->name ?? '-' }}</td>
                            <td>{{ $complaint->technician->name ?? 'Belum ditugaskan' }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.complaints.technician', $complaint) }}" class="d-flex flex-wrap gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="technician_id" class="form-select form-select-sm" aria-label="Pilih teknisi untuk {{ $complaint->nomor }}" required>
                                        <option value="">Pilih teknisi</option>
                                        @foreach ($assignableTechnicians as $technicianOption)
                                            <option value="{{ $technicianOption->id }}" @selected((int) $complaint->technician_id === (int) $technicianOption->id)>
                                                {{ $technicianOption->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-dark" type="submit" @disabled($assignableTechnicians->isEmpty())>
                                        {{ $complaint->technician_id ? 'Perbarui tugas' : 'Tugaskan teknisi' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada pengaduan yang siap ditugaskan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($availableComplaints->hasPages())
            <div class="p-3">{{ $availableComplaints->links() }}</div>
        @endif
    </section>
@endif

<div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
    @foreach ([['Semua tugas', $stats['total'], 'fa-clipboard-list'], ['Menunggu', $stats['menunggu'], 'fa-inbox'], ['Diproses', $stats['diproses'], 'fa-screwdriver-wrench'], ['Selesai', $stats['selesai'], 'fa-circle-check']] as [$label, $value, $icon])
        <div class="col" data-reveal="{{ $loop->even ? 'right' : 'left' }}"><article class="card dashboard-stat h-100"><div class="card-body"><div class="dashboard-stat-icon" aria-hidden="true"><i class="fa-solid {{ $icon }}"></i></div><div class="dashboard-stat-label">{{ $label }}</div><div class="dashboard-stat-value">{{ $value }}</div></div></article></div>
    @endforeach
</div>

<section id="complaint-history" class="card dashboard-history shadow-sm border-0 mb-4" data-reveal="bottom" aria-labelledby="completed-repairs-title">
    <div class="card-header d-flex justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5 mb-1" id="completed-repairs-title">Riwayat Pengaduan Selesai</h2>
            <p class="small text-muted mb-0">Arsip pengaduan yang sudah ditangani teknisi ini, termasuk catatan progresnya.</p>
        </div>
        <span class="small text-muted">{{ $completedRepairs->total() }} selesai</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Pengaduan</th><th>Pelapor</th><th>Sarana / Lokasi</th><th>Tanggal selesai</th><th>Riwayat progres</th></tr></thead>
            <tbody>
                @forelse ($completedRepairs as $repair)
                    <tr>
                        <td><a href="{{ route('complaints.show', $repair) }}"><strong>{{ $repair->judul }}</strong></a><span class="d-block small text-muted">{{ $repair->nomor }}</span></td>
                        <td>{{ $repair->user->name ?? '-' }}</td>
                        <td>{{ $repair->facility->nama ?? $repair->lokasi }}</td>
                        <td>{{ $repair->updated_at?->format('d-m-Y H:i') ?? '-' }}</td>
                        <td>
                            @forelse ($repair->updates as $update)
                                <div class="mb-2">
                                    <strong>{{ $update->status === 'selesai' ? 'Selesai' : ucfirst($update->status) }}</strong>
                                    <span class="small text-muted">· {{ $update->created_at?->format('d-m-Y H:i') ?? '-' }} · {{ $update->user->name ?? 'Pengguna' }}</span>
                                    <span class="d-block">{{ $update->isi }}</span>
                                </div>
                            @empty
                                <span class="text-muted">Belum ada catatan progres.</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat pengaduan yang selesai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($completedRepairs->hasPages())
        <div class="p-3">{{ $completedRepairs->links() }}</div>
    @endif
</section>

<section class="card shadow-sm border-0" data-reveal="bottom" aria-labelledby="repair-list-title">
    <div class="card-header d-flex justify-content-between align-items-center gap-3">
        <div><h2 class="h5 mb-1" id="repair-list-title">Daftar Pengaduan</h2><p class="small text-muted mb-0">{{ $isMonitoring ? 'Pengaduan yang ditugaskan kepada '.$dashboardTechnician->name.' dan belum berstatus selesai.' : 'Pengaduan yang ditugaskan kepada akun Anda dan belum berstatus selesai.' }}</p></div>
        <span class="small text-muted">{{ $complaints->total() }} pengaduan</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Pengaduan</th><th>Pelapor</th><th>Sarana / Lokasi</th><th>Status</th><th>Catatan progres</th></tr></thead>
            <tbody>
                @forelse ($complaints as $complaint)
                    <tr>
                        <td><a href="{{ route('complaints.show', $complaint) }}"><strong>{{ $complaint->judul }}</strong></a><span class="d-block small text-muted">{{ $complaint->nomor }}</span></td>
                        <td>{{ $complaint->user->name ?? '-' }}</td>
                        <td>{{ $complaint->facility->nama ?? $complaint->lokasi }}</td>
                        <td>{{ $complaint->statusLabel() }}</td>
                        <td>
                            @if (in_array($complaint->status, ['diverifikasi', 'diproses'], true))
                                <form method="POST" action="{{ $isMonitoring ? route('admin.technicians.complaints.status', [$dashboardTechnician, $complaint]) : route('teknisi.complaints.status', $complaint) }}" class="d-grid gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="status" class="form-select form-select-sm" aria-label="Status perbaikan untuk {{ $complaint->nomor }}" required>
                                        <option value="diproses" @selected($complaint->status === 'diproses')>Sedang diproses</option>
                                        <option value="butuh_biaya">Butuh biaya / sparepart</option>
                                        <option value="selesai">Selesai — lampirkan foto hasil</option>
                                    </select>
                                    <input name="isi" class="form-control form-control-sm" placeholder="Catatan perbaikan" maxlength="2000" required aria-label="Catatan progres {{ $complaint->nomor }}">
                                    <input name="tgl_penanganan" type="date" class="form-control form-control-sm" aria-label="Tanggal penanganan">
                                    <textarea name="rincian_tindakan" class="form-control form-control-sm" rows="2" maxlength="5000" placeholder="Rincian tindakan perbaikan"></textarea>
                                    <textarea name="kebutuhan_sparepart" class="form-control form-control-sm" rows="2" maxlength="5000" placeholder="Kebutuhan sparepart / estimasi untuk admin"></textarea>
                                    <label class="small" for="after-photo-{{ $complaint->id }}">Foto setelah perbaikan (wajib saat status Selesai)</label>
                                    <input id="after-photo-{{ $complaint->id }}" name="foto_setelah" type="file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" capture="environment">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Simpan progres</button>
                                </form>
                            @elseif ($complaint->status === 'menunggu')
                                <span class="text-muted">Menunggu verifikasi admin atau guru.</span>
                            @else
                                <span class="text-muted">Tidak ada tindakan untuk status ini</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada tugas perbaikan untuk akun ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $complaints->links() }}</div>
</section>

@endsection
