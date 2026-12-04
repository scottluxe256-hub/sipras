<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengaduan SIPRAS</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm 10mm; }
        body { color: #202a33; font-family: "DejaVu Sans", sans-serif; font-size: 9px; }
        p { margin: 0 0 4px; }
        .report-letterhead { width: 100%; max-width: 100%; margin: 0 0 8px; border-bottom: 2px solid #202a33; border-collapse: collapse; table-layout: fixed; }
        .report-letterhead td { border: 0; vertical-align: middle; }
        .report-letterhead-logo { width: 22mm; text-align: center; }
        .report-letterhead-logo img { width: 20mm; height: 20mm; object-fit: contain; }
        .report-letterhead-school { text-align: center; padding: 0 4mm; }
        .report-letterhead-school p { margin: 0 0 2px; line-height: 1.35; }
        .report-letterhead-school .report-letterhead-foundation { font-family: "DejaVu Serif", serif; font-size: 10px; font-weight: 700; }
        .report-letterhead-school .report-letterhead-type { font-family: "DejaVu Serif", serif; font-size: 15px; font-weight: 700; }
        .report-letterhead-school h1 { margin: 0 0 2px; font-family: "DejaVu Serif", serif; font-size: 14px; font-weight: 800; }
        .report-letterhead-school .report-letterhead-competency-label { margin-bottom: 0; font-size: 9px; font-weight: 700; }
        .report-letterhead-school .report-letterhead-competencies { font-size: 9px; font-weight: 700; }
        .report-letterhead-school .report-letterhead-accreditation { font-size: 8px; }
        .report-letterhead-school .report-letterhead-contact,
        .report-letterhead-school .report-letterhead-address { font-size: 9px; }
        .report-document-heading { margin: 10px 0 8px; text-align: center; }
        .report-document-heading h2 { margin: 0 0 4px; font-size: 14px; }
        .report-document-heading p { font-size: 11px; line-height: 1.5; }
        .report-summary { margin-bottom: 6px; }
        .report-summary span { display: inline-block; margin-right: 5px; }
        .report-section-title { font-size: 12px; margin: 0 0 2px; }
        .report-summary-caption { font-size: 10px; margin: 0 0 4px; }
        .report-print-total, .report-print-range { margin: 0 0 2px; }
        table.report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; }
        .report-table th, .report-table td { padding: 4px 3px; border: 1px solid #cbd2d9; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        .report-table th { background: #edf1f4; font-size: 8px; text-transform: uppercase; }
        .empty { padding: 18px; text-align: center; }
        .report-signature { width: 100%; margin: 16px 0 0; text-align: center; page-break-inside: avoid; }
        .report-signature-parties { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .report-signature-parties td { width: 50%; padding: 0 8px; text-align: center; vertical-align: top; }
        .report-signature p { margin-bottom: 2px; }
        .report-signature-space { height: 42px; }
    </style>
</head>
<body>
    @include('admin.reports.letterhead')

    <h2 class="report-section-title">Rincian Pengaduan</h2>
    <p class="report-summary-caption">Data terbaru sesuai filter.</p>

    <div class="report-summary">
        <p class="report-print-total">Total pengaduan sesuai filter: <strong>{{ $summary['total'] }}</strong></p>
        <p class="report-print-range">{{ $summary['total'] > 0 ? '1–'.$summary['total'].' dari '.$summary['total'] : '0–0 dari 0' }}</p>
        <span>Diajukan: <strong>{{ $summary['menunggu'] }}</strong></span>
        <span>Diverifikasi: <strong>{{ $summary['diverifikasi'] }}</strong></span>
        <span>Diproses: <strong>{{ $summary['diproses'] }}</strong></span>
        <span>Selesai: <strong>{{ $summary['selesai'] }}</strong></span>
        <span>Ditolak: <strong>{{ $summary['ditolak'] }}</strong></span>
        <span>SLA terlewati: <strong>{{ $summary['sla_terlewati'] }}</strong></span>
    </div>

    @if (filled($filters['search'] ?? null) || filled($filters['status'] ?? null) || filled($filters['tanggal_mulai'] ?? null) || filled($filters['tanggal_akhir'] ?? null))
        <p>Filter:
            @if (filled($filters['search'] ?? null))
                pencarian “{{ $filters['search'] }}”
            @endif
            @if (filled($filters['status'] ?? null))
                status {{ ucfirst($filters['status']) }}
            @endif
            @if (filled($filters['tanggal_mulai'] ?? null))
                sejak {{ $filters['tanggal_mulai'] }}
            @endif
            @if (filled($filters['tanggal_akhir'] ?? null))
                sampai {{ $filters['tanggal_akhir'] }}
            @endif
        </p>
    @endif

    <table class="report-table">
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
        <thead>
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
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $complaint->nomor }}</td>
                    <td>{{ $complaint->created_at?->format('d-m-Y') ?? '-' }}</td>
                    <td>{{ $complaint->user?->name ?? '-' }}</td>
                    <td>{{ $complaint->facility?->lokasi ?? $complaint->lokasi }}</td>
                    <td>{{ $complaint->category->nama ?? '-' }}</td>
                    <td>{{ $complaint->facility?->nama ?? $complaint->judul }}</td>
                    <td>{{ $complaint->deskripsi }}</td>
                    <td>{{ $complaint->statusLabel() }}</td>
                    <td>{{ $complaint->priorityLabel() }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="empty">Tidak ada pengaduan yang sesuai dengan filter.</td></tr>
            @endforelse
        </tbody>
    </table>
    @include('admin.reports.signature')
    @if (! empty($autoPrint))
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
