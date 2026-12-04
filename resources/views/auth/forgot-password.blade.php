<x-guest-layout>
    <h2 class="auth-heading">Lupa Kata Sandi</h2>
    <p class="auth-subheading">Masukkan email akun SIPRAS Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>

    @if (session('status'))
        <div class="alert alert-success auth-alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger auth-alert" role="alert">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="auth-form" method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <button class="btn auth-submit w-100" type="submit">Kirim Tautan Atur Ulang</button>
    </form>
    <p class="form-text text-center mt-3 mb-0"><a class="fw-semibold" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</x-guest-layout>
