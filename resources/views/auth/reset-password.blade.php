<x-guest-layout>
    <h2 class="auth-heading">Atur Ulang Kata Sandi</h2>
    <p class="auth-subheading">Buat kata sandi baru untuk akun SIPRAS Anda.</p>

    @if ($errors->any())
        <div class="alert alert-danger auth-alert" role="alert">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="auth-form" method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label" for="password">Kata Sandi Baru</label>
            <div class="auth-password-wrap">
                <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password">
                <button type="button" data-password-toggle="password" aria-label="Tampilkan password" title="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i><span class="visually-hidden">Tampilkan password</span></button>
            </div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Ulangi Kata Sandi Baru</label>
            <div class="auth-password-wrap">
                <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password">
                <button type="button" data-password-toggle="password_confirmation" aria-label="Tampilkan password" title="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i><span class="visually-hidden">Tampilkan password</span></button>
            </div>
            @error('password_confirmation')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <button class="btn auth-submit w-100" type="submit">Simpan Kata Sandi Baru</button>
    </form>
</x-guest-layout>
