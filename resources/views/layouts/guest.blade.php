<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIPRAS IFSU')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/fontawesome.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/auth.css') }}" rel="stylesheet">
</head>
<body>
<main class="auth-shell {{ request()->routeIs('login') ? 'auth-shell-login' : '' }} {{ request()->routeIs('login', 'register') ? 'auth-shell-school-entry' : '' }}">
    <section class="auth-brand" aria-labelledby="brand-title">
        <a href="{{ route('home') }}" class="auth-logo" aria-label="Beranda SIPRAS">
            <img src="{{ asset('images/ifsu-logo.png') }}" alt="" width="34" height="34">
            <span>SIPRAS · SMK Informatika Sumedang</span>
        </a>
        <div class="auth-brand-copy">
            <p class="auth-kicker">SMK INFORMATIKA SUMEDANG</p>
            <img class="auth-brand-emblem" src="{{ asset('images/ifsu-logo.png') }}" alt="Logo SMK Informatika Sumedang">
            <h1 id="brand-title">SIPRAS</h1>
            <p class="auth-description">Sistem Informasi Pengaduan Sarana dan Prasarana Sekolah.</p>
            <p class="auth-motto">Profesional Religius</p>
        </div>
        <div class="auth-brand-index"><span>IFSU</span><span>01 / SIPRAS</span></div>
    </section>
    <section class="auth-panel {{ request()->routeIs('register') ? 'auth-panel-register' : (request()->routeIs('login') ? 'auth-panel-login' : '') }}" aria-label="Form akun SIPRAS">
        <div class="auth-panel-top"><span>PORTAL SEKOLAH</span><a href="{{ route('home') }}" title="Kembali ke beranda">Beranda <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a></div>
        <div class="auth-form-wrap">{{ $slot }}</div>
        <footer class="auth-footer">&copy; {{ date('Y') }} SIPRAS IFSU <span>•</span> Sistem layanan sekolah</footer>
    </section>
</main>
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
<script>
    document.querySelectorAll('[data-captcha-refresh]').forEach((button) => {
        button.addEventListener('click', async () => {
            const widget = button.closest('.mb-3');
            const image = widget.querySelector('.auth-captcha-image');
            const input = widget.querySelector('#captcha');
            const error = widget.querySelector('[data-captcha-error]');
            const icon = button.querySelector('i');
            button.disabled = true;
            error.hidden = true;
            icon?.classList.add('fa-spin');

            try {
                const response = await fetch(@json(route('captcha.refresh')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });

                if (!response.ok) {
                    throw new Error('Kode verifikasi baru gagal dimuat. Silakan coba lagi.');
                }

                const payload = await response.json();
                image.src = payload.image;
                input.value = '';
                input.focus();
            } catch (exception) {
                error.textContent = exception instanceof Error ? exception.message : 'Kode verifikasi baru gagal dimuat.';
                error.hidden = false;
            } finally {
                button.disabled = false;
                icon?.classList.remove('fa-spin');
            }
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            button.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
            button.innerHTML = `<i class="fa-solid ${isPassword ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
        });
    });
</script>
</body>
</html>
