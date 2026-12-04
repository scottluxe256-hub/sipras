@extends('layouts.user')

@section('title', 'Edit Pengaduan')

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Edit Pengaduan {{ $complaint->nomor }}</h4>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('user.complaints.show', $complaint) }}">Kembali</a>
    </div>
    <div class="card-body">
        <div class="alert alert-info" role="status">Pengaduan hanya dapat diubah selama statusnya masih menunggu verifikasi.</div>
        <form action="{{ route('user.complaints.update', $complaint) }}" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="edit-judul">Judul</label>
                    <input id="edit-judul" type="text" name="judul" class="form-control" value="{{ old('judul', $complaint->judul) }}" required maxlength="150">
                    @error('judul')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit-kategori">Kategori</label>
                    <select id="edit-kategori" name="kategori_id" class="form-select" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('kategori_id', $complaint->kategori_id) == $category->id)>{{ $category->nama }}</option>
                        @endforeach
                    </select>
                    @error('kategori_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit-lokasi">Lokasi</label>
                    <input id="edit-lokasi" type="text" name="lokasi" class="form-control" value="{{ old('lokasi', $complaint->lokasi) }}" required maxlength="150">
                    @error('lokasi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit-prioritas">Prioritas awal</label>
                    <select id="edit-prioritas" name="prioritas" class="form-select" required>
                        @foreach (['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('prioritas', $complaint->prioritas) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit-sarana">Sarana</label>
                    <select id="edit-sarana" name="sarana_id" class="form-select">
                        <option value="">Tanpa sarana</option>
                        @foreach ($facilities as $facility)
                            <option value="{{ $facility->id }}" @selected(old('sarana_id', $complaint->sarana_id) == $facility->id)>{{ $facility->nama }} — {{ $facility->lokasi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit-foto">Ganti foto bukti (opsional)</label>
                    <input id="edit-foto" type="file" name="foto" class="form-control" accept="image/jpeg,image/png">
                    <div class="form-text">Biarkan kosong jika foto lama masih sesuai.</div>
                    @error('foto')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="edit-deskripsi">Deskripsi</label>
                    <textarea id="edit-deskripsi" name="deskripsi" class="form-control" rows="5" required>{{ old('deskripsi', $complaint->deskripsi) }}</textarea>
                    @error('deskripsi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary px-4">Simpan perubahan</button>
                    <a class="btn btn-outline-secondary" href="{{ route('user.complaints.show', $complaint) }}">Batal</a>
                </div>
            </div>
        </form>
        <form method="POST" action="{{ route('user.complaints.destroy', $complaint) }}" class="mt-3" onsubmit="return confirm('Batalkan pengaduan ini? Tindakan ini tidak dapat dibatalkan.');">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger" type="submit">Batalkan pengaduan</button>
        </form>
    </div>
</div>
@endsection