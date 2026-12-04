@extends($layout)

@section('title', 'Pusat Laporan')

@section('content')
<section class="report-page-heading mb-4" aria-labelledby="reports-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Rekap untuk pimpinan</p>
        <h1 id="reports-title">Pusat Laporan</h1>
        <p class="dashboard-intro-copy mb-0">Pilih jenis laporan, lihat tujuan penerima, lalu cetak atau unduh sesuai kebutuhan.</p>
    </div>
    <div class="report-actions report-no-print">
        @if ($printMode)
            <a class="btn btn-outline-dark" href="{{ route($reportRoute, request()->except('print')) }}">Kembali ke laporan</a>
        @else
            <a class="btn btn-outline-dark" href="{{ route($reportRoute, array_merge($filters, ['print' => 1])) }}"><i class="fa-solid fa-print me-2" aria-hidden="true"></i>Cetak laporan</a>
            <a class="btn btn-dark" href="{{ route($pdfRoute, $filters) }}"><i class="fa-solid fa-file-pdf me-2" aria-hidden="true"></i>Unduh PDF</a>
            @if ($showExcel)
                <a class="btn btn-outline-primary" href="{{ route($excelRoute, $filters) }}"><i class="fa-solid fa-file-excel me-2" aria-hidden="true"></i>Unduh Excel</a>
            @endif
        @endif
    </div>
</section>

@if ($showReportHub)
    <section class="report-hub report-no-print mb-4" aria-labelledby="report-hub-title">
        <div class="mb-3">
            <h2 id="report-hub-title" class="h4 mb-1">Pusat Laporan SIPRAS</h2>
            <p class="text-muted mb-0">Semua laporan tersedia dari menu ini. Tujuan laporan dicantumkan agar jelas alur penyampaiannya.</p>
        </div>
        <div class="row g-3">
            <div class="col-12 col-xl-6">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5">Rekap Pengaduan Sarpras</h3>
                        <p class="mb-3">Untuk evaluasi status, prioritas, dan waktu penanganan. Ditujukan kepada <strong>Wakasek Sarpras, diteruskan kepada Kepala Sekolah</strong>.</p>
                        <a class="btn btn-sm btn-outline-primary" href="#complaint-report-details">Lihat rincian rekap</a>
                    </div>
                </article>
            </div>
            <div class="col-12 col-xl-6">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5">Laporan Pengajuan Biaya Perbaikan</h3>
                        <p class="mb-3">Rekap estimasi dan status biaya. Diajukan kepada <strong>Bendahara Sekolah untuk verifikasi, lalu Kepala Sekolah untuk persetujuan</strong>.</p>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-outline-dark" href="{{ route($reportPrefix.'.budget-requests.print') }}">Cetak</a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route($reportPrefix.'.budget-requests.pdf') }}">Unduh PDF</a>
                            <a class="btn btn-sm btn-outline-success" href="{{ route($reportPrefix.'.budget-requests.excel') }}">Unduh Excel</a>
                        </div>
                    </div>
                </article>
            </div>

            @if ($showAssetHistoryReports)
                <div class="col-12">
                    <article class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h3 class="h5">Riwayat Pemeliharaan Aset</h3>
                            <p class="mb-3">Rincian kerusakan dan biaya per barang. Ditujukan kepada <strong>Wakasek Sarpras dan Kepala Sekolah</strong>.</p>
                            @forelse ($facilities as $facility)
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top py-2">
                                    <div>
                                        <strong>{{ $facility->nama }}</strong>
                                        <span class="small text-muted d-block">{{ $facility->kode }} · {{ $facility->lokasi }}</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-sm btn-outline-dark" href="{{ route($reportPrefix.'.facilities.history.print', $facility) }}">Cetak</a>
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route($reportPrefix.'.facilities.history.pdf', $facility) }}">PDF</a>
                                        <a class="btn btn-sm btn-outline-success" href="{{ route($reportPrefix.'.facilities.history.excel', $facility) }}">Excel</a>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-0">Belum ada data aset untuk dibuatkan laporan.</p>
                            @endforelse
                        </div>
                    </article>
                </div>
            @endif

            @if ($showWorkOrderReports)
                <div class="col-12 col-xl-6">
                    <article class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h3 class="h5">Surat Perintah Kerja</h3>
                            <p class="mb-3">Instruksi perbaikan untuk <strong>Teknisi Pelaksana</strong>, dengan hasil pekerjaan untuk monitoring Admin Pengaduan dan Wakasek Sarpras. Tiap surat dapat dicetak atau diunduh dalam PDF/Excel.</p>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route($reportPrefix.'.work-orders.index') }}">Pilih perintah kerja</a>
                        </div>
                    </article>
                </div>
            @endif

            @if ($showTechnicianReports)
                <div class="col-12 col-xl-6">
                    <article class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h3 class="h5">Laporan Kinerja Teknisi</h3>
                            <p class="mb-3">Rekap pekerjaan selesai, ditujukan kepada <strong>Admin Sarpras dan Wakasek Sarpras</strong>. Laporan per teknisi saat ini tersedia dalam format PDF.</p>
                            @forelse ($technicians as $technician)
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top py-2">
                                    <strong>{{ $technician->name }}</strong>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.technicians.report.pdf', $technician) }}">Unduh laporan PDF</a>
                                </div>
                            @empty
                                <p class="text-muted mb-0">Belum ada akun teknisi untuk dibuatkan laporan.</p>
                            @endforelse
                        </div>
                    </article>
                </div>
            @endif
        </div>
    </section>
@endif

<div class="report-print-only report-print-header">
    @include('admin.reports.letterhead')
    <p class="report-print-total">Total pengaduan sesuai filter: <strong>{{ $summary['total'] }}</strong></p>
</div>

<section class="report-summary row row-cols-2 row-cols-md-3 row-cols-xl-7 g-3 mb-4" aria-label="Ringkasan hasil laporan">
    @foreach ([['Total hasil', $summary['total']], ['Diajukan', $summary['menunggu']], ['Diverifikasi', $summary['diverifikasi']], ['Diproses', $summary['diproses']], ['Selesai', $summary['selesai']], ['Ditolak', $summary['ditolak']], ['SLA terlewati', $summary['sla_terlewati']]] as [$label, $value])
        <div class="col"><div class="report-summary-item"><span>{{ $label }}</span><strong>{{ $value }}</strong></div></div>
    @endforeach
</section>

<form method="GET" action="{{ route($reportRoute) }}" class="report-controls row g-2 p-3 mb-3 bg-white border rounded-1">
    <div class="col-md-5">
        <label for="report-search" class="visually-hidden">Cari laporan</label>
        <input id="report-search" type="search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nomor, judul, lokasi, pelapor">
    </div>
    <div class="col-md-3">
        <label for="report-status" class="visually-hidden">Status laporan</label>
        <select id="report-status" name="status" class="form-select">
            <option value="">Semua status</option>
            @foreach (['menunggu' => 'Diajukan', 'diverifikasi' => 'Diverifikasi', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label for="report-start-date" class="form-label small mb-1">Tanggal awal</label>
        <input id="report-start-date" type="date" name="tanggal_mulai" class="form-control" value="{{ $filters['tanggal_mulai'] ?? '' }}">
    </div>
    <div class="col-md-2">
        <label for="report-end-date" class="form-label small mb-1">Tanggal akhir</label>
        <input id="report-end-date" type="date" name="tanggal_akhir" class="form-control" value="{{ $filters['tanggal_akhir'] ?? '' }}">
    </div>
    <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Terapkan</button>
        <a class="btn btn-outline-secondary" href="{{ route($reportRoute) }}">Reset</a>
    </div>
</form>

<div id="complaint-report-details" class="card shadow-sm border-0">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><h2 class="h5 mb-1">Rincian Pengaduan</h2><p class="small text-muted mb-0">Data terbaru sesuai filter.</p></div>
        @if ($printMode)
            <span class="small text-muted">{{ $summary['total'] > 0 ? '1–'.$summary['total'].' dari '.$summary['total'] : '0–0 dari 0' }}</span>
        @else
            <span class="small text-muted">{{ $complaints->firstItem() ?? 0 }}–{{ $complaints->lastItem() ?? 0 }} dari {{ $complaints->total() }}</span>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table report-table align-middle mb-0">
            <colgroup>
                <col style="width: 3%">
                <col style="width: 10%">
                <col style="width: 6%">
                <col style="width: 9%">
                <col style="width: 8%">
                <col style="width: 7%">
                <col style="width: 9%">
                <col style="width: 31%">
                <col style="width: 9%">
                <col style="width: 8%">
            </colgroup>
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Kode Tiket</th>
                    <th>Tanggal</th>
                    <th>Pelapor</th>
                    <th>Lokasi</th>
                    <th>Kategori</th>
                    <th>Nama Barang</th>
                    <th>Deskripsi Kerusakan</th>
                    <th>Status</th>
                    <th>Prioritas</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($complaints as $complaint)
                    <tr>
                        <td>{{ $loop->iteration + ($printMode ? 0 : $complaints->firstItem() - 1) }}</td>
                        <td>{{ $complaint->nomor }}</td>
                        <td>{{ $complaint->created_at?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $complaint->user->name ?? '-' }}</td>
                        <td>{{ $complaint->facility?->lokasi ?? $complaint->lokasi }}</td>
                        <td>{{ $complaint->category->nama ?? '-' }}</td>
                        <td>{{ $complaint->facility?->nama ?? $complaint->judul }}</td>
                        <td>{{ $complaint->deskripsi }}</td>
                        <td>{{ $complaint->statusLabel() }}</td>
                        <td>{{ $complaint->priorityLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada pengaduan yang sesuai dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @unless ($printMode)
        <div class="p-3">{{ $complaints->links() }}</div>
    @endunless
</div>

<div class="report-print-only">
    @include('admin.reports.signature')
</div>

@if ($printMode)
    <script>
        window.addEventListener('load', () => window.print());
    </script>
@endif
@endsection