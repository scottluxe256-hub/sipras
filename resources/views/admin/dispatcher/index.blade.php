@extends('layouts.admin')

@section('title', 'Monitoring Pengaduan')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Dispatcher / Control Room</p>
    <h1>Monitoring Pengaduan</h1>
    <p class="dashboard-intro-copy">Validasi aduan, tetapkan prioritas dan SLA, lalu disposisikan pekerjaan ke teknisi.</p>
</section>

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-4">
    @foreach ([
        ['Menunggu Verifikasi', $stats['menunggu'], 'fa-inbox'],
        ['Diverifikasi', $stats['diverifikasi'], 'fa-clipboard-check'],
        ['Sedang Diproses', $stats['diproses'], 'fa-screwdriver-wrench'],
        ['Selesai Bulan Ini', $stats['selesaiBulanIni'], 'fa-circle-check'],
        ['SLA Terlewati', $stats['slaTerlewati'], 'fa-triangle-exclamation'],
        ['Belum Ditugaskan', $stats['belumDitugaskan'], 'fa-user-clock'],
    ] as [$label, $value, $icon])
        <div class="col">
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

@include('components.dashboard-charts', ['charts' => $charts, 'chartPrefix' => 'dispatcher', 'scopeLabel' => 'seluruh sekolah'])

<form id="bulk-dispatch-form" method="POST" action="{{ route($routePrefix.'.dispatcher.bulk') }}" class="card border-0 shadow-sm mb-3">
    @csrf
    <div class="card-body">
        <h2 class="h6 mb-1">Aksi massal untuk pengaduan berstatus menunggu</h2>
        <p class="small text-muted">Centang pengaduan pada tabel, lalu pilih keputusan dan teknisi yang sama untuk semuanya.</p>
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="bulk-decision">Keputusan</label>
                <select id="bulk-decision" name="decision" class="form-select form-select-sm" required>
                    <option value="verify">Validasi dan tugaskan</option>
                    <option value="reject">Tolak aduan</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="bulk-priority">Prioritas</label>
                <select id="bulk-priority" name="prioritas" class="form-select form-select-sm">
                    <option value="tinggi">Tinggi · SLA 1×24 jam</option>
                    <option value="sedang" selected>Sedang · SLA 3×24 jam</option>
                    <option value="rendah">Rendah · SLA 7 hari</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1" for="bulk-technician">Teknisi</label>
                <select id="bulk-technician" name="technician_id" class="form-select form-select-sm">
                    <option value="">Pilih teknisi</option>
                    @foreach ($technicians as $technician)
                        @php
                            $availability = $technician->availabilities->first();
                            $isUnavailable = $availability && ! $availability->is_available;
                            $isAtCapacity = $availability && $technician->assigned_today_count >= $availability->daily_capacity;
                        @endphp
                        <option value="{{ $technician->id }}" @disabled($isUnavailable || $isAtCapacity)>
                            {{ $technician->name }}{{ $isUnavailable ? ' — Tidak tersedia hari ini' : ($isAtCapacity ? ' — Kapasitas penuh' : '') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary btn-sm w-100" type="submit">Terapkan ke pengaduan terpilih</button>
            </div>
        </div>
        @error('complaint_ids')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th class="text-center">Pilih</th><th>Tiket</th><th>Pelapor / Lokasi</th><th>Status &amp; SLA</th><th>Validasi / Disposisi</th></tr></thead>
            <tbody>
            @forelse ($complaints as $complaint)
                <tr>
                    <td class="text-center">
                        @if ($complaint->status === 'menunggu')
                            <input class="form-check-input" type="checkbox" name="complaint_ids[]" value="{{ $complaint->id }}" form="bulk-dispatch-form" aria-label="Pilih pengaduan {{ $complaint->nomor }}">
                        @endif
                    </td>
                    <td><a href="{{ route('complaints.show', $complaint) }}"><strong>{{ $complaint->nomor }}</strong></a><span class="d-block">{{ $complaint->judul }}</span></td>
                    <td>{{ $complaint->user?->name ?? '-' }}<span class="d-block small text-muted">{{ $complaint->facility?->lokasi ?? $complaint->lokasi }}</span></td>
                    <td>
                        <span class="badge text-bg-secondary">{{ $complaint->statusLabel() }}</span>
                        @if ($complaint->sla_deadline)
                            <span class="d-block small {{ $complaint->isSlaOverdue() ? 'text-danger fw-bold' : 'text-muted' }}">
                                SLA {{ $complaint->isSlaOverdue() ? 'terlewati' : 'hingga' }} {{ $complaint->sla_deadline->format('d-m-Y H:i') }}
                            </span>
                        @else
                            <span class="d-block small text-muted">SLA belum ditetapkan</span>
                        @endif
                        @if ($complaint->status !== 'menunggu')
                            <span class="d-block small text-muted">Prioritas {{ $complaint->priorityLabel() }} · {{ $complaint->technician?->name ?? 'Belum ditugaskan' }}</span>
                        @endif
                    </td>
                    <td>
                        @if ($complaint->status === 'menunggu')
                            <form method="POST" action="{{ route($routePrefix.'.dispatcher.verify', $complaint) }}" class="d-grid gap-2">
                                @csrf @method('PATCH')
                                <select class="form-select form-select-sm" name="decision" required aria-label="Keputusan untuk {{ $complaint->nomor }}">
                                    <option value="verify">Validasi dan tugaskan</option>
                                    <option value="reject">Tolak aduan</option>
                                </select>
                                <select class="form-select form-select-sm" name="prioritas" required aria-label="Prioritas {{ $complaint->nomor }}">
                                    <option value="tinggi" @selected($complaint->prioritas === 'tinggi')>Tinggi · SLA 1×24 jam</option>
                                    <option value="sedang" @selected($complaint->prioritas === 'sedang')>Sedang · SLA 3×24 jam</option>
                                    <option value="rendah" @selected($complaint->prioritas === 'rendah')>Rendah · SLA 7 hari</option>
                                </select>
                                <select class="form-select form-select-sm" name="technician_id" aria-label="Teknisi {{ $complaint->nomor }}">
                                    <option value="">Pilih teknisi</option>
                                    @foreach ($technicians as $technician)
                                        @php
                                            $availability = $technician->availabilities->first();
                                            $isUnavailable = $availability && ! $availability->is_available;
                                            $isAtCapacity = $availability && $technician->assigned_today_count >= $availability->daily_capacity;
                                        @endphp
                                        <option value="{{ $technician->id }}" @disabled($isUnavailable || $isAtCapacity)>
                                            {{ $technician->name }}{{ $isUnavailable ? ' — Tidak tersedia hari ini' : ($isAtCapacity ? ' — Kapasitas penuh' : '') }}
                                        </option>
                                    @endforeach
                                </select>
                                <input class="form-control form-control-sm" name="catatan" maxlength="2000" placeholder="Catatan admin (opsional)">
                                <button class="btn btn-sm btn-primary" type="submit">Simpan keputusan</button>
                            </form>
                        @else
                            <span class="d-block small mb-2">{{ $complaint->technician?->name ?? 'Belum ditugaskan' }}</span>
                            @if (! in_array($complaint->status, ['selesai', 'ditolak'], true))
                                <form method="POST" action="{{ route('complaints.updateStatus', $complaint) }}" class="d-grid gap-2">
                                    @csrf @method('PUT')
                                    <label class="small mb-0" for="dispatch-status-{{ $complaint->id }}">Ubah status</label>
                                    <select class="form-select form-select-sm" id="dispatch-status-{{ $complaint->id }}" name="status" required>
                                        @foreach (['diverifikasi' => 'Diverifikasi', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)
                                            <option value="{{ $value }}" @selected($complaint->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input class="form-control form-control-sm" name="description" maxlength="2000" placeholder="Catatan (opsional)">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Simpan status</button>
                                </form>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pengaduan yang perlu dimonitor.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $complaints->links() }}</div>
</div>
@endsection
