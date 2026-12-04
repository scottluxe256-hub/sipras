<x-guest-layout>
    <h2 class="auth-heading">Masuk ke SIPRAS</h2>
    <p class="auth-subheading">Khusus warga sekolah: siswa masuk dengan NIS, guru dengan NIP, dan petugas sekolah dengan email.</p>

    @if (session('status'))
        <div class="alert alert-success auth-alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger auth-alert" role="alert">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form id="login-form" class="auth-form" method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="identifier">NIS / NIP / Email</label>
            <input id="identifier" class="form-control" type="text" name="identifier" value="{{ old('identifier') }}" autocomplete="username" required autofocus>
            @error('identifier')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <div class="auth-password-wrap">
                <input id="password" class="form-control" type="password" name="password" autocomplete="current-password" required>
                <button type="button" data-password-toggle="password" aria-label="Tampilkan password" title="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i><span class="visually-hidden">Tampilkan password</span></button>
            </div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        @include('auth.partials.captcha')
        <div class="d-flex justify-content-end align-items-center mb-4">
            <a class="small fw-semibold" href="{{ route('password.request') }}">Lupa password?</a>
        </div>
        <button id="login-submit" class="btn auth-submit w-100" type="submit"><span class="button-label">Masuk</span><span class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span></button>
    </form>
    <p class="form-text text-center mt-2 mb-3">Akun dibuat oleh admin sekolah. Hubungi admin jika belum mendapat akun atau lupa NIS/NIP.</p>
    <script>
        document.getElementById('login-form').addEventListener('submit', () => {
            const button = document.getElementById('login-submit');
            button.disabled = true;
            button.querySelector('.button-label').textContent = 'Memeriksa akun';
            button.querySelector('.spinner-border').classList.remove('d-none');
        });
    </script>
</x-guest-layout>
