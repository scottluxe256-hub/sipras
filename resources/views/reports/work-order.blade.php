<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Perintah Kerja {{ $workOrder->complaint?->nomor }}</title>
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
        .document-title { margin: 10px 0 8px; text-align: center; }
        .document-title h1 { font-size: 13px; margin: 0 0 4px; }
        .document-title div { font-size: 10px; line-height: 1.6; }
        .section-title { background: #edf1f4; font-weight: bold; font-size: 10px; padding: 6px; }
        .detail { table-layout: fixed; }
        .detail td { border: 1px solid #bac4ce; padding: 4px; vertical-align: top; overflow-wrap: anywhere; }
        .detail td:first-child { font-weight: bold; width: 26%; }
        .damage-photo { height: 110px; max-width: 100%; object-fit: contain; }
        .signature { margin-top: 14px; table-layout: fixed; }
        .signature td { border: 0; text-align: center; width: 50%; }
        .signature-space { height: 38px; }
        .actions { display: flex; gap: 8px; margin-bottom: 12px; }
        .actions a { color: #173b70; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    @if ($printMode)
        <div class="actions no-print">
            <a href="{{ route($routePrefix.'.work-orders.pdf', $workOrder) }}">Unduh PDF</a>
            <a href="{{ route($routePrefix.'.work-orders.excel', $workOrder) }}">Ekspor Excel</a>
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
    <div class="document-title">
        <h1>SURAT PERINTAH KERJA PERBAIKAN SARANA DAN PRASARANA</h1>
        <div>Ditujukan kepada: <strong>{{ $workOrder->technician?->name ?? 'Teknisi Pelaksana' }}</strong></div>
        <div>Hasil pekerjaan disampaikan kepada Admin Pengaduan / Wakasek Sarpras untuk monitoring.</div>
        <div>Nomor tiket: <strong>{{ $workOrder->complaint?->nomor }}</strong> · Tanggal cetak: {{ $generatedAt->format('d-m-Y') }}</div>
    </div>
    <div class="section-title">Informasi Tiket dan Kerusakan</div>
    <table class="detail">
        <tr><td>Tanggal masuk</td><td>{{ $workOrder->complaint?->created_at?->format('d-m-Y') ?? '-' }}</td></tr>
        <tr><td>Prioritas</td><td>{{ ucfirst((string) $workOrder->complaint?->prioritas) }}</td></tr>
        <tr><td>Pelapor</td><td>{{ $workOrder->complaint?->user?->name ?? '-' }}</td></tr>
        <tr><td>Lokasi</td><td>{{ $workOrder->complaint?->facility?->lokasi ?? $workOrder->complaint?->lokasi ?? '-' }}</td></tr>
        <tr><td>Barang / fasilitas</td><td>{{ $workOrder->complaint?->facility?->nama ?? $workOrder->complaint?->judul ?? '-' }}</td></tr>
        <tr><td>Deskripsi kerusakan</td><td>{{ $workOrder->complaint?->deskripsi ?? '-' }}</td></tr>
        <tr><td>Foto bukti</td><td>@if ($photo)<img class="damage-photo" src="{{ $photo }}" alt="Foto bukti kerusakan">@else Belum ada foto bukti yang dapat ditampilkan.@endif</td></tr>
        <tr><td>Foto hasil perbaikan</td><td>@if ($afterPhoto)<img class="damage-photo" src="{{ $afterPhoto }}" alt="Foto hasil perbaikan">@else Belum ada foto hasil perbaikan.@endif</td></tr>
    </table>
    <div class="section-title">Hasil Pengerjaan Teknisi</div>
    <table class="detail">
        <tr><td>Teknisi pelaksana</td><td>{{ $workOrder->technician?->name ?? '-' }}</td></tr>
        <tr><td>Tanggal penanganan</td><td>{{ $workOrder->tgl_penanganan?->format('d-m-Y') ?? '________________' }}</td></tr>
        <tr><td>Tindakan perbaikan</td><td>{{ $workOrder->rincian_tindakan ?? '_________________________________________________________' }}</td></tr>
        <tr><td>Kebutuhan sparepart</td><td>{{ $workOrder->kebutuhan_sparepart ?? '_________________________________________________________' }}</td></tr>
        <tr><td>Status kerja</td><td>{{ str($workOrder->status_kerja)->replace('_', ' ')->title() }}</td></tr>
    </table>
    <table class="signature">
        <tr><td>Teknisi Pelaksana</td><td>Mengetahui,<br>Monitoring Pengaduan / Supervisor</td></tr>
        <tr><td class="signature-space"></td><td class="signature-space"></td></tr>
        <tr><td>({{ $workOrder->technician?->name ?? '________________________' }})</td><td>(________________________)</td></tr>
    </table>
    @if ($printMode)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
