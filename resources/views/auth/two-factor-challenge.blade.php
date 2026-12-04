<x-guest-layout>
    <h2 class="auth-heading">Verifikasi dua faktor</h2>
    <p class="auth-subheading">Masukkan kode 6 digit dari aplikasi authenticator Anda, atau salah satu kode pemulihan.</p>

    @if (session('warning'))
        <div class="alert alert-warning auth-alert" role="status">{{ session('warning') }}</div>
    @endif

    <form method="POST" action="{{ route('two-factor.verify') }}" class="auth-form">
        @csrf
        <div class="mb-3">
            <label for="code" class="form-label">Kode verifikasi</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="14" class="form-control @error('code') is-invalid @enderror" required autofocus>
            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn auth-submit w-100">Verifikasi</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn btn-link w-100">Keluar dari akun</button>
    </form>
</x-guest-layout>
