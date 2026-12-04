<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lacak Pengaduan | SIPRAS</title>
    @vite(['resources/css/landing-regna.css', 'resources/js/app.js'])
</head>
<body>
    <main class="section track-page">
        <div class="container">
            <a class="text-link" href="{{ route('home') }}">← Kembali ke Beranda</a>
            <div class="section-heading">
                <span class="section-kicker">Pelacakan Pengaduan</span>
                <h1>Cari pengaduan Anda</h1>
                <p>Gunakan nomor tiket dan salah satu identitas pelapor (NIS, nomor HP, atau email) untuk melihat status laporan.</p>
            </div>
            <form class="ticket-track-form" method="POST" action="{{ route('complaints.track') }}">
                @csrf
                <div class="tracking-field tracking-field-number">
                    <label for="tracking-number">Nomor tiket</label>
                    <input id="tracking-number" name="nomor" type="text" maxlength="60" value="{{ old('nomor', $ticketNumber) }}" placeholder="Contoh: SP-202610-000032" required>
                    @error('nomor')<span class="tracking-error tracking-error-number">{{ $message }}</span>@enderror
                </div>
                <div class="tracking-field">
                    <label for="tracking-identity-type">Jenis identitas</label>
                    <select id="tracking-identity-type" name="jenis_identitas" required>
                        <option value="nis" @selected(old('jenis_identitas', 'nis') === 'nis')>NIS</option>
                        <option value="telepon" @selected(old('jenis_identitas') === 'telepon')>Nomor HP</option>
                        <option value="email" @selected(old('jenis_identitas') === 'email')>Email</option>
                    </select>
                    @error('jenis_identitas')<span class="tracking-error">{{ $message }}</span>@enderror
                </div>
                <div class="tracking-field">
                    <label for="tracking-identity">Identitas pelapor</label>
                    <input id="tracking-identity" name="identitas" type="text" maxlength="255" value="{{ old('identitas') }}" placeholder="Contoh: 12345678, 0812xxxx, atau nama@email.com" required>
                    @error('identitas')<span class="tracking-error tracking-error-nis">{{ $message }}</span>@enderror
                </div>
                <button class="button button-primary" type="submit">Cari Status</button>
            </form>
            @if ($complaint)
                <article class="public-report">
                    <div>
                        <span class="section-kicker">{{ $complaint->statusLabel() }}</span>
                        <h2>{{ $complaint->nomor }}</h2>
                        <p class="mb-0">Dikirim {{ $complaint->created_at?->locale('id')->translatedFormat('j F Y, H:i') }} WIB</p>
                        @if ($complaint->sla_deadline)
                            <p class="mt-2 mb-0">
                                {{ $complaint->isSlaOverdue() ? 'Batas penanganan terlewati pada' : 'Batas penanganan' }}
                                {{ $complaint->sla_deadline->locale('id')->translatedFormat('j F Y, H:i') }} WIB
                            </p>
                        @endif
                    </div>
                </article>
                <p class="mt-3">Untuk melihat detail lengkap, foto bukti, dan tanggapan petugas, masuk ke akun SIPRAS.</p>
                <a class="button button-primary" href="{{ route('login') }}">Masuk ke SIPRAS</a>
            @elseif (request()->isMethod('post'))
                <div class="public-report" role="status">
                    <div>
                        <h2>Tiket tidak ditemukan</h2>
                        <p class="mb-0">Pastikan nomor tiket dan identitas pelapor sesuai dengan data saat pengaduan dibuat.</p>
                    </div>
                </div>
            @endif
        </div>
    </main>
</body>
</html>
