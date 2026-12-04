@extends('layouts.admin')

@section('title', 'Edit Akun Teknisi')

@section('content')
<section class="dashboard-intro mb-4" aria-labelledby="edit-technician-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Kelola akun teknisi</p>
        <h1 id="edit-technician-title">Edit Akun Teknisi</h1>
        <p class="dashboard-intro-copy mb-0">Perbarui identitas dan akses masuk {{ $technician->name }}.</p>
    </div>
</section>

<section class="card shadow-sm border-0">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.technicians.update', $technician) }}" class="row g-3">
            @csrf
            @method('PUT')
            <div class="col-md-6">
                <label for="technician-name" class="form-label">Nama</label>
                <input id="technician-name" name="name" class="form-control" value="{{ old('name', $technician->name) }}" required maxlength="255">
                @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="technician-email" class="form-label">Email login</label>
                <input id="technician-email" type="email" name="email" class="form-control" value="{{ old('email', $technician->email) }}" required maxlength="255">
                @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="technician-phone" class="form-label">Nomor kontak</label>
                <input id="technician-phone" type="tel" name="phone" class="form-control" value="{{ old('phone', $technician->phone) }}" required inputmode="numeric" pattern="[0-9]{10,13}" minlength="10" maxlength="13">
                @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="technician-position" class="form-label">Bidang tugas</label>
                <input id="technician-position" name="position" class="form-control" value="{{ old('position', $technician->position) }}" maxlength="100">
                @error('position')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="technician-password" class="form-label">Password baru <span class="text-muted">(opsional)</span></label>
                <input id="technician-password" type="password" name="password" class="form-control" minlength="8" autocomplete="new-password">
                @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="technician-password-confirmation" class="form-label">Ulangi password baru</label>
                <input id="technician-password-confirmation" type="password" name="password_confirmation" class="form-control" minlength="8" autocomplete="new-password">
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-dark" type="submit">Simpan perubahan</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.technicians.index') }}">Kembali</a>
            </div>
        </form>
    </div>
</section>
@endsection
