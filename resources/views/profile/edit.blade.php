@extends($layout)

@section('title', 'Profil Akun')

@section('content')
@if ($user->must_change_password)
    <div class="alert alert-warning" role="alert">
        Kata sandi ini masih sementara. Ganti kata sandi sekarang sebelum menggunakan fitur SIPRAS lainnya.
    </div>
@endif
<section class="dashboard-intro mb-4" aria-labelledby="profile-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Pengaturan akun</p>
        <h1 id="profile-title">Profil Saya</h1>
        <p class="dashboard-intro-copy mb-0">Perbarui informasi, jaga keamanan kata sandi, dan kelola akun sekolahmu.</p>
    </div>
</section>

@if (session('status') === 'profile-updated' || session('status') === 'password-updated')
    <div class="alert alert-success" role="status">Perubahan profil berhasil disimpan.</div>
@endif
@if (session('status') === 'notification-preferences-updated')
    <div class="alert alert-success" role="status">Preferensi notifikasi berhasil disimpan.</div>
@endif

<div class="row g-4">
    <div class="col-xl-7">
        <section class="card border-0 shadow-sm h-100" aria-labelledby="profile-information-title">
            <div class="card-body p-4">
                <h2 id="profile-information-title" class="h5">Informasi akun</h2>
                <p class="text-muted small mb-4">Nama dan email yang digunakan untuk masuk SIPRAS.</p>
                <form id="send-verification" method="POST" action="{{ route('verification.send') }}">@csrf</form>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="d-grid gap-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="form-label fw-semibold" for="profile_photo">Foto profil</label>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            @if ($user->profile_photo_path)
                                <img class="profile-photo-preview" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="Foto profil {{ $user->name }}">
                            @elseif ($user->google_avatar_url)
                                <img class="profile-photo-preview" src="{{ $user->google_avatar_url }}" alt="Foto profil {{ $user->name }}" referrerpolicy="no-referrer">
                            @else
                                <span class="user-avatar profile-photo-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            @endif
                            <span class="small text-muted">JPG, PNG, atau WebP; maksimal 2 MB.</span>
                        </div>
                        <input class="form-control" id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        @error('profile_photo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="name">Nama lengkap</label>
                        <input class="form-control" id="name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name" required>
                        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="email">Email</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
                        @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    @if (! $user->hasVerifiedEmail())
                        <div class="small text-muted">Email belum diverifikasi. <button class="btn btn-link btn-sm p-0 align-baseline" form="send-verification" type="submit">Kirim ulang tautan verifikasi</button></div>
                    @endif
                    <div><button class="btn btn-primary" type="submit">Simpan profil</button></div>
                </form>
            </div>
        </section>
    </div>

    <div class="col-xl-5">
        <section class="card border-0 shadow-sm h-100" aria-labelledby="password-title">
            <div class="card-body p-4">
                <h2 id="password-title" class="h5">Ganti kata sandi</h2>
                <p class="text-muted small mb-4">Gunakan kata sandi baru yang kuat dan tidak dipakai di tempat lain.</p>
                <form method="POST" action="{{ route('password.update') }}" class="d-grid gap-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="form-label fw-semibold" for="current_password">Kata sandi saat ini</label>
                        <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                        @error('current_password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="password">Kata sandi baru</label>
                        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="password_confirmation">Konfirmasi kata sandi baru</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>
                    <div><button class="btn btn-primary" type="submit">Perbarui kata sandi</button></div>
                </form>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm" aria-labelledby="notification-preferences-title">
            <div class="card-body p-4">
                <h2 id="notification-preferences-title" class="h5">Preferensi notifikasi</h2>
                <p class="text-muted small">Notifikasi dalam aplikasi selalu aktif. Pesan email mengikuti pilihan ini.</p>
                <form method="POST" action="{{ route('profile.notification-preferences') }}" class="d-flex flex-wrap gap-4 align-items-center">
                    @csrf
                    @method('PATCH')
                    <label class="form-check"><input class="form-check-input" type="checkbox" name="notify_email_enabled" value="1" @checked($user->notify_email_enabled)> Email</label>
                    <button class="btn btn-outline-primary" type="submit">Simpan preferensi</button>
                </form>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm" aria-labelledby="two-factor-title">
            <div class="card-body p-4">
                <h2 id="two-factor-title" class="h5">Autentikasi dua faktor</h2>
                <p class="text-muted small mb-2">Tambahan lapisan keamanan untuk akun dengan akses administratif.</p>
                <p class="mb-3">
                    Status:
                    @if ($user->hasTwoFactorEnabled())
                        <span class="badge text-bg-success">Aktif</span>
                    @else
                        <span class="badge text-bg-secondary">Belum aktif</span>
                    @endif
                </p>
                <a class="btn btn-outline-primary" href="{{ route('two-factor.show') }}">
                    {{ $user->hasTwoFactorEnabled() ? 'Kelola dua faktor' : 'Aktifkan dua faktor' }}
                </a>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-danger-subtle shadow-sm" aria-labelledby="delete-account-title">
            <div class="card-body p-4">
                <h2 id="delete-account-title" class="h5 text-danger">Hapus akun</h2>
                <p class="text-muted small">Penghapusan tidak dapat dibatalkan. Akun dengan riwayat pengaduan tidak dapat dihapus agar data sekolah tetap terjaga.</p>
                @if ($errors->userDeletion->has('password'))
                    <div class="alert alert-danger" role="alert">{{ $errors->userDeletion->first('password') }}</div>
                @endif
                <form method="POST" action="{{ route('profile.destroy') }}" class="row g-2 align-items-end" onsubmit="return confirm('Hapus akun ini secara permanen?')">
                    @csrf
                    @method('DELETE')
                    <div class="col-sm-6 col-lg-4">
                        <label class="form-label fw-semibold" for="delete-password">Konfirmasi kata sandi</label>
                        <input class="form-control" id="delete-password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-danger" type="submit">Hapus akun</button></div>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
