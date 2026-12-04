<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Pemeliharaan {{ $facility->nama }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm; }
        body { color: #202a33; font-family: "DejaVu Sans", sans-serif; font-size: 10px; padding: 0; }
        table { border-collapse: collapse; width: 100%; }
        .letterhead { width: 100%; border-bottom: 2px solid #202a33; margin: 0 0 8px; table-layout: fixed; }
        .letterhead td { border: 0; vertical-align: middle; }
        .letterhead td:first-child, .letterhead td:last-child { width: 22mm; text-align: center; }
        .letterhead td:nth-child(2) { text-align: center; padding: 0 4mm; }
        .letterhead .logo { width: 22mm; }
        .logo img { height: 20mm; width: 20mm; object-fit: contain; }
        .school-name { font-family: "DejaVu Serif", serif; font-size: 14px; font-weight: bold; }
        .letterhead-secondary { font-size: 9px; line-height: 1.5; }
        h1 { font-size: 14px; margin: 10px 0 6px; text-align: center; }
        .report-subtitle { text-align: center; font-size: 11px; margin: 0 0 10px; }
        .details { table-layout: fixed; }
        .details th, .details td { border: 1px solid #bac4ce; padding: 3px 2px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        .details th { background: #edf1f4; }
        .asset td { border: 0; padding: 3px; }
        .signatures { margin-top: 14px; table-layout: fixed; }
        .signatures td { width: 50%; border: 0; text-align: center; vertical-align: top; }
        .signature-space { height: 38px; }
        .actions { display: flex; gap: 8px; margin-bottom: 12px; }
        @media print { .no-print { display: none !important; } body { padding: 12mm 10mm 10mm; } }
    </style>
</head>
<body>
    @if ($printMode)
        <div class="actions no-print">
            <a href="{{ route($routePrefix.'.facilities.history.pdf', $facility) }}">Unduh PDF</a>
            <a href="{{ route($routePrefix.'.facilities.history.excel', $facility) }}">Ekspor Excel</a>
            <button type="button" onclick="window.print()">Cetak</button>
        </div>
    @endif
    <table class="letterhead">
        <tr>
            <td class="logo"><img src="{{ $reportLogos['ifsu'] }}" alt="Logo SMK Informatika Sumedang"></td>
            <td>
                <div><strong>YAYASAN PENDIDIKAN SUMEDANG</strong></div>
                <div style="font-family:'DejaVu Serif',serif;font-size:15px;font-weight:bold">SEKOLAH MENENGAH KEJURUAN</div>
                <div class="school-name">(SMK) INFORMATIKA SUMEDANG</div>
                <div class="letterhead-secondary">KOMPETENSI KEAHLIAN: REKAYASA PERANGKAT LUNAK - DESAIN KOMUNIKASI VISUAL<br>TERAKREDITASI - A (UNGGUL) SK-BAN-S/M Nomor: 1466/BAN-SM/SK/2022<br>Web: www.smkifsu.sch.id - E-mail: info@smkifsu.sch.id<br>Jl. Angkrek Situ No. 19 Telp. (0261) 202767 Sumedang</div>
            </td>
            <td class="logo"><img src="{{ $reportLogos['yps'] }}" alt="Logo Yayasan Pendidikan Sumedang"></td>
        </tr>
    </table>
    <h1>KARTU RIWAYAT PEMELIHARAAN BARANG / FASILITAS</h1>
    <p class="report-subtitle">Ditujukan kepada Wakil Kepala Sekolah Bidang Sarana dan Prasarana serta Kepala Sekolah.</p>
    <table class="asset">
        <tr><td><strong>Kode Barang:</strong> {{ $facility->kode }}</td><td><strong>Nama Aset:</strong> {{ $facility->nama }}</td><td><strong>Kategori:</strong> {{ $facility->category?->nama ?? '-' }}</td><td><strong>Lokasi Permanen:</strong> {{ $facility->lokasi }}</td></tr>
    </table>
    <table class="details">
        <thead><tr><th>No</th><th>Tanggal Rusak</th><th>Kode Tiket</th><th>Detail Kerusakan</th><th>Tindakan Perbaikan</th><th>Total Biaya Dicairkan</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($complaints as $complaint)
            <tr>
                <td>{{ $loop->iteration }}</td><td>{{ $complaint->created_at?->format('d-m-Y') }}</td>
                <td>{{ $complaint->nomor }}</td><td>{{ $complaint->deskripsi }}</td>
                <td>{{ $complaint->workOrder?->rincian_tindakan ?? '-' }}</td>
                <td>Rp {{ number_format((int) $complaint->costRequests->where('status_pengajuan', 'dicairkan')->sum('estimasi_biaya'), 0, ',', '.') }}</td>
                <td>{{ $complaint->statusLabel() }}</td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align:center">Belum ada riwayat pemeliharaan untuk aset ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p><strong>Total Biaya Pemeliharaan yang Sudah Dikeluarkan:</strong> Rp {{ number_format($totalSpent, 0, ',', '.') }}</p>
    <table class="signatures">
        <tr>
            <td>Dibuat Oleh,<br>Admin Sarana Prasarana<div class="signature-space"></div>(_______________________)<br>NIP. ____________________</td>
            <td>Sumedang, {{ $generatedAt->locale('id')->translatedFormat('j F Y') }}<br>Mengetahui,<br>Kepala Sekolah<div class="signature-space"></div><strong>Tatang Suryana, S.Ag., M.Pd.</strong><br>NIP. ____________________</td>
        </tr>
    </table>
    @if ($printMode)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
