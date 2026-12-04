<x-guest-layout>
    <h2 class="auth-heading">Autentikasi dua faktor</h2>
    <p class="auth-subheading">Lindungi akun dengan kode dari aplikasi authenticator.</p>

    @if (session('status'))
        <div class="alert alert-info auth-alert" role="status">{{ session('status') }}</div>
    @endif

    @if ($enabled)
        <div class="alert alert-success auth-alert" role="status">Autentikasi dua faktor aktif pada akun ini.</div>

        @if (count($recoveryCodes) > 0)
            <div class="card mb-3">
                <div class="card-body">
                    <h3 class="h6">Kode pemulihan</h3>
                    <p class="small text-muted">Simpan di tempat aman. Setiap kode hanya dapat dipakai sekali.</p>
                    <ul class="small font-monospace mb-0">
                        @foreach ($recoveryCodes as $recoveryCode)
                            <li>{{ $recoveryCode }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('two-factor.disable') }}" class="auth-form" onsubmit="return confirm('Nonaktifkan autentikasi dua faktor?')">
            @csrf
            <div class="mb-3">
                <label for="password" class="form-label">Konfirmasi password untuk menonaktifkan</label>
                <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn btn-outline-danger w-100">Nonaktifkan dua faktor</button>
        </form>
    @elseif ($qrCode !== null)
        <div class="text-center my-3">{!! $qrCode !!}</div>
        <p class="small text-muted text-center">Pindai dengan Google Authenticator, Microsoft Authenticator, atau aplikasi TOTP lain.</p>

        <form method="POST" action="{{ route('two-factor.confirm') }}" class="auth-form">
            @csrf
            <div class="mb-3">
                <label for="code" class="form-label">Masukkan kode 6 digit untuk mengaktifkan</label>
                <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" class="form-control @error('code') is-invalid @enderror" required>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn auth-submit w-100">Aktifkan</button>
        </form>
    @else
        <form method="POST" action="{{ route('two-factor.enable') }}">
            @csrf
            <button type="submit" class="btn auth-submit w-100">Mulai pengaturan dua faktor</button>
        </form>
    @endif
</x-guest-layout>
