<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Perbaikan Teknisi</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm 10mm; }
        body { color: #202a33; font-family: "DejaVu Sans", sans-serif; font-size: 7px; }
        h1 { margin: 0 0 4px; font-size: 11px; }
        p { margin: 0 0 3px; color: #52606b; }
        .letterhead { width: auto; max-width: 100%; margin: 0 auto 6px; border-bottom: 2px solid #202a33; table-layout: auto; }
        .letterhead td { border: 0; text-align: center; vertical-align: middle; }
        .letterhead .logo { width: 16mm; }
        .letterhead img { width: 13mm; height: 13mm; object-fit: contain; }
        .identity { margin-bottom: 8px; }
        .summary { margin: 6px 0; padding: 5px; background: #edf1f4; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { padding: 3px 2px; border: 1px solid #cbd2d9; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        th { background: #edf1f4; font-size: 5.5px; text-transform: uppercase; }
        .history div { margin-bottom: 5px; }
        td { word-wrap: break-word; }
        .empty { padding: 18px; text-align: center; }
        .signatures { margin-top: 14px; width: 100%; }
        .signatures td { width: 50%; border: 0; text-align: center; }
        .signature-space { height: 38px; }
    </style>
</head>
<body>
    <table class="letterhead">
        <tr>
            <td class="logo"><img src="{{ $reportLogos['ifsu'] }}" alt="Logo SMK Informatika Sumedang"></td>
            <td>
                <div>YAYASAN PENDIDIKAN SUMEDANG</div>
                <div style="font-family:'DejaVu Serif',serif;font-size:13px;font-weight:bold">SEKOLAH MENENGAH KEJURUAN</div>
                <div style="font-family:'DejaVu Serif',serif;font-size:12px;font-weight:bold">(SMK) INFORMATIKA SUMEDANG</div>
                <div style="font-size:7px">KOMPETENSI KEAHLIAN: REKAYASA PERANGKAT LUNAK - DESAIN KOMUNIKASI VISUAL</div>
                <div style="font-size:6.5px">TERAKREDITASI - A (UNGGUL) SK-BAN-S/M Nomor: 1466/BAN-SM/SK/2022</div>
                <div style="font-size:7px">Web: www.smkifsu.sch.id - E-mail: info@smkifsu.sch.id</div>
                <div style="font-size:7px">Jl. Angkrek Situ No. 19 Telp. (0261) 202767 Sumedang</div>
            </td>
            <td class="logo"><img src="{{ $reportLogos['yps'] }}" alt="Logo Yayasan Pendidikan Sumedang"></td>
        </tr>
    </table>
    <h1>LAPORAN PERBAIKAN SARANA DAN PRASARANA</h1>
    <div class="identity">
        <p>Teknisi: <strong>{{ $technician->name }}</strong></p>
        <p>Bidang tugas: {{ $technician->position ?: 'Teknisi Sarana dan Prasarana' }}</p>
        <p>Dicetak pada: {{ $generatedAt->format('d-m-Y H:i') }} UTC</p>
    </div>
    <div class="summary">Jumlah perbaikan selesai: <strong>{{ $complaints->count() }}</strong></div>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nomor Pengaduan</th>
                <th>Pengaduan</th>
                <th>Kategori</th>
                <th>Pelapor</th>
                <th>Sarana / Lokasi</th>
                <th>Tanggal Selesai</th>
                <th>Riwayat dan Catatan Progres</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($complaints as $complaint)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $complaint->nomor }}</td>
                    <td>{{ $complaint->judul }}</td>
                    <td>{{ $complaint->category->nama ?? '-' }}</td>
                    <td>{{ $complaint->user->name ?? '-' }}</td>
                    <td>{{ $complaint->facility->nama ?? $complaint->lokasi }}</td>
                    <td>{{ $complaint->updated_at?->format('d-m-Y H:i') ?? '-' }}</td>
                    <td class="history">
                        @forelse ($complaint->updates as $update)
                            <div>
                                <strong>{{ $update->status === 'selesai' ? 'Selesai' : ucfirst($update->status) }}</strong>
                                — {{ $update->created_at?->format('d-m-Y H:i') ?? '-' }}
                                oleh {{ $update->user->name ?? 'Pengguna' }}:
                                {{ $update->isi }}
                            </div>
                        @empty
                            Belum ada catatan progres.
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Belum ada perbaikan selesai untuk teknisi ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>Dibuat oleh,<br>Teknisi<div class="signature-space"></div>( {{ $technician->name }} )</td>
            <td>Sumedang, {{ $generatedAt->locale('id')->translatedFormat('j F Y') }}<br>Mengetahui,<br>Kepala Sekolah<div class="signature-space"></div><strong>Tatang Suryana, S.Ag., M.Pd.</strong><br>NIP. ____________________</td>
        </tr>
    </table>
</body>
</html>
