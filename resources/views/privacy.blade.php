<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kebijakan Privasi | SIPRAS</title>
    @vite(['resources/css/landing-regna.css', 'resources/js/app.js'])
</head>
<body>
    <main class="section track-page">
        <div class="container">
            <a class="text-link" href="{{ route('home') }}">← Kembali ke Beranda</a>
            <div class="section-heading">
                <span class="section-kicker">Informasi Pengguna</span>
                <h1>Kebijakan Privasi SIPRAS</h1>
                <p>Terakhir diperbarui {{ now()->locale('id')->translatedFormat('j F Y') }}.</p>
            </div>
            <article class="card bg-white border-0 shadow-sm p-4 p-md-5">
                <h2 class="h4">Data yang digunakan</h2>
                <p>SIPRAS menyimpan identitas akun sekolah, detail laporan sarana, lokasi yang ditulis pelapor, foto bukti, dan—jika pengguna memilih untuk memberikannya—koordinat serta akurasi GPS.</p>

                <h2 class="h4 mt-4">Tujuan dan akses</h2>
                <p>Data digunakan untuk memverifikasi laporan, mengatur penugasan, mencatat perbaikan, mengirim pembaruan, dan menyusun laporan operasional sekolah. Akses ke detail laporan dan foto dibatasi berdasarkan peran pengguna.</p>

                <h2 class="h4 mt-4">Informasi publik dan pelacakan</h2>
                <p>Beranda publik hanya menampilkan ringkasan status dan tanggal laporan terbaru—bukan judul, lokasi rinci, foto, koordinat, atau identitas pelapor. Pelacakan tiket memerlukan nomor tiket dan identitas pelapor (NIS, nomor HP, atau email); jangan bagikan keduanya kepada orang lain.</p>

                <h2 class="h4 mt-4">Notifikasi pihak ketiga</h2>
                <p>Notifikasi dalam aplikasi selalu tersedia. Jika notifikasi email diaktifkan, alamat surel peminat menerima ringkasan pesan terkait laporan melalui layanan surel sekolah.</p>

                <h2 class="h4 mt-4">Penyimpanan dan pertanyaan</h2>
                <p>Data disimpan untuk kebutuhan operasional dan arsip sekolah. Jadwal retensi serta permintaan koreksi data mengikuti kebijakan sekolah yang berlaku. Untuk pertanyaan atau permintaan terkait data, hubungi sekolah melalui <a href="mailto:info@smkifsu.sch.id">info@smkifsu.sch.id</a>.</p>
            </article>
        </div>
    </main>
</body>
</html>
