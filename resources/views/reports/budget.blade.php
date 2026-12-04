<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengajuan Biaya SIPRAS</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm; }
        body { color: #202a33; font-family: "DejaVu Sans", sans-serif; font-size: 9px; padding: 0; }
        table { border-collapse: collapse; width: 100%; }
        .letterhead { width: 100%; border-bottom: 2px solid #202a33; margin: 0 0 8px; table-layout: fixed; }
        .letterhead td { border: 0; vertical-align: middle; }
        .letterhead td:first-child, .letterhead td:last-child { width: 22mm; text-align: center; }
        .letterhead td:nth-child(2) { text-align: center; padding: 0 4mm; }
        .letterhead .logo { width: 22mm; }
        .logo img { height: 20mm; width: 20mm; object-fit: contain; }
        .school-name { font-family: "DejaVu Serif", serif; font-size: 14px; font-weight: bold; }
        .letterhead-secondary { font-size: 9px; line-height: 1.5; }
        h1 { font-size: 13px; margin: 10px 0 4px; text-align: center; }
        .report-subtitle { font-size: 10px; line-height: 1.6; margin: 0 0 8px; }
        .details { table-layout: fixed; }
        .details th, .details td { border: 1px solid #bac4ce; padding: 4px 3px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        .details th { background: #edf1f4; }
        .total { text-align: right !important; font-weight: bold; }
        .signatures { margin-top: 28px; }
        .signatures td { border: 0; text-align: center; width: 33%; }
        .signature-space { height: 38px; }
        .actions { display: flex; gap: 8px; margin-bottom: 12px; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    @if ($printMode)
        <div class="actions no-print">
            <a href="{{ route($routePrefix.'.budget-requests.pdf', $filters) }}">Unduh PDF</a>
            <a href="{{ route($routePrefix.'.budget-requests.excel', $filters) }}">Ekspor Excel</a>
            <button type="button" onclick="window.print()">Cetak</button>
        </div>
    @endif
    <table class="letterhead">
        <tr>
            <td class="logo"><img src="{{ $reportLogos['ifsu'] }}" alt="Logo SMK Informatika Sumedang"></td>
            <td><div><strong>YAYASAN PENDIDIKAN SUMEDANG</strong></div><div style="font-family:'DejaVu Serif',serif;font-size:15px;font-weight:bold">SEKOLAH MENENGAH KEJURUAN</div><div class="school-name">(SMK) INFORMATIKA SUMEDANG</div><div class="letterhead-secondary">KOMPETENSI KEAHLIAN: REKAYASA PERANGKAT LUNAK - DESAIN KOMUNIKASI VISUAL<br>TERAKREDITASI - A (UNGGUL) SK-BAN-S/M Nomor: 1466/BAN-SM/SK/2022<br>Web: www.smkifsu.sch.id - E-mail: info@smkifsu.sch.id<br>Jl. Angkrek Situ No. 19 Telp. (0261) 202767 Sumedang</div></td>
            <td class="logo"><img src="{{ $reportLogos['yps'] }}" alt="Logo Yayasan Pendidikan Sumedang"></td>
        </tr>
    </table>
    <h1>LAPORAN PENGAJUAN BIAYA DAN ESTIMASI PERBAIKAN SARPRAS</h1>
    <p class="report-subtitle">Ditujukan kepada Bendahara Sekolah untuk verifikasi, kemudian kepada Kepala Sekolah untuk persetujuan.</p>
    <p class="report-subtitle">Periode: {{ $filters['tanggal_mulai'] ?? 'Semua tanggal' }} s/d {{ $filters['tanggal_akhir'] ?? 'sekarang' }} · Status: {{ isset($filters['status']) ? str($filters['status'])->replace('_', ' ')->title() : 'Semua status' }}</p>
    <table class="details">
        <thead><tr><th>No</th><th>Nomor Pengajuan</th><th>Tanggal</th><th>Kode Tiket</th><th>Lokasi</th><th>Barang / Fasilitas</th><th>Sparepart / Jasa</th><th>Estimasi Biaya</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($requests as $costRequest)
            <tr>
                <td>{{ $loop->iteration }}</td><td>PB-{{ $costRequest->id }}</td><td>{{ $costRequest->created_at?->format('d-m-Y') }}</td>
                <td>{{ $costRequest->complaint?->nomor ?? '-' }}</td>
                <td>{{ $costRequest->complaint?->facility?->lokasi ?? $costRequest->complaint?->lokasi ?? '-' }}</td>
                <td>{{ $costRequest->complaint?->facility?->nama ?? $costRequest->complaint?->judul ?? '-' }}</td>
                <td>{{ $costRequest->rincian_sparepart }}</td>
                <td>Rp {{ number_format($costRequest->estimasi_biaya, 0, ',', '.') }}</td>
                <td>{{ str($costRequest->status_pengajuan)->replace('_', ' ')->title() }}</td>
            </tr>
        @empty
            <tr><td colspan="9" style="text-align:center">Belum ada data pengajuan biaya.</td></tr>
        @endforelse
        <tr><td colspan="7" class="total">Total estimasi</td><td colspan="2"><strong>Rp {{ number_format((int) $requests->sum('estimasi_biaya'), 0, ',', '.') }}</strong></td></tr>
        </tbody>
    </table>
    <table class="signatures">
        <tr><td>Diajukan oleh,<br>Admin Sarpras</td><td>Diverifikasi oleh,<br>Bendahara Sekolah</td><td>Sumedang, {{ $generatedAt->locale('id')->translatedFormat('j F Y') }}<br>Disetujui oleh,<br>Kepala Sekolah</td></tr>
        <tr><td class="signature-space"></td><td class="signature-space"></td><td class="signature-space"></td></tr>
        <tr><td>(_____________________)</td><td>(_____________________)</td><td><strong>Tatang Suryana, S.Ag., M.Pd.</strong><br>NIP. ____________________</td></tr>
    </table>
    @if ($printMode)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
