@extends('layouts.admin')

@section('title', 'Impor Akun dari XLSX')

@section('content')
<section class="dashboard-intro mb-4" aria-labelledby="user-import-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Manajemen akun</p>
        <h1 id="user-import-title">Impor akun dari Excel</h1>
        <p class="dashboard-intro-copy mb-0">Buat akun warga sekolah dan pengelola SIPRAS sekaligus dengan template.</p>
    </div>
</section>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Impor belum diproses.</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    <div class="col-xl-7">
        <section class="card border-0 shadow-sm h-100" aria-labelledby="import-form-title">
            <div class="card-body p-4">
                <h2 id="import-form-title" class="h5">Unggah file akun</h2>
                <p class="text-muted">Gunakan berkas XLSX dari template SIPRAS. Maksimal 500 akun dan 5 MB per berkas.</p>
                <form method="POST" action="{{ route('admin.users.import.store') }}" enctype="multipart/form-data" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label fw-semibold" for="account-file">Berkas XLSX</label>
                        <input class="form-control" id="account-file" name="file" type="file" accept=".xlsx" required>
                        <div class="form-text">Semua baris divalidasi dahulu. Jika satu baris tidak valid, tidak ada akun yang dibuat.</div>
                    </div>
                    <button class="btn btn-primary align-self-start" type="submit"><i class="fa-solid fa-file-import me-2" aria-hidden="true"></i>Validasi dan impor akun</button>
                </form>
            </div>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="card border-0 shadow-sm h-100" aria-labelledby="template-guide-title">
            <div class="card-body p-4">
                <h2 id="template-guide-title" class="h5">Kolom template</h2>
                <p class="text-muted">Unduh template sebelum menyiapkan daftar akun.</p>
                <a class="btn btn-outline-primary mb-3" href="{{ route('admin.users.import.template') }}"><i class="fa-solid fa-download me-2" aria-hidden="true"></i>Unduh template XLSX</a>
                <ul class="small text-muted mb-0">
                    <li>Kolom wajib: nama, email, role, password; siswa (<code>user</code>) wajib memiliki NIS. Nomor HP siswa boleh kosong, sedangkan akun staf wajib mengisinya.</li>
                    <li>Role impor: <code>user</code> (siswa), <code>guru</code>, <code>teknisi</code>, <code>bendahara</code>, <code>wakasek</code>, atau <code>kasek</code>. Akun admin dibuat terpisah.</li>
                    <li>Siswa masuk menggunakan NIS; guru masuk menggunakan NIP. NIS maksimal 10 karakter; NISN harus 10 angka; nomor HP 10–13 angka.</li>
                    <li>Semua akun hasil impor wajib mengganti password awal saat login. Simpan file kredensial dengan aman dan hapus setelah dibagikan kepada pemilik akun.</li>
                    <li>Email contoh hanya boleh dipakai untuk uji coba; ganti dengan email asli bila akun perlu menerima tautan pemulihan password.</li>
                </ul>
            </div>
        </section>
    </div>
</div>
<div class="mt-4"><a class="btn btn-link px-0" href="{{ route('admin.users.index') }}"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali ke Data Pengguna</a></div>
@endsection
