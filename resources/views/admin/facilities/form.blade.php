@extends($routePrefix === 'guru' ? 'layouts.guru' : 'layouts.admin')

@section('title', $mode === 'edit' ? 'Edit Sarana' : 'Tambah Sarana')

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header"><h4 class="mb-0">{{ $mode === 'edit' ? 'Edit Sarana' : 'Tambah Sarana' }}</h4></div>
    <div class="card-body">
        <form action="{{ $mode === 'edit' ? route($routePrefix.'.facilities.update', $facility) : route($routePrefix.'.facilities.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Kategori</label>
                    <select name="kategori_id" class="form-select">
                        <option value="">Pilih Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ old('kategori_id', $facility->kategori_id) == $category->id ? 'selected' : '' }}>{{ $category->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nama Sarana</label>
                    <input type="text" name="nama" class="form-control" value="{{ old('nama', $facility->nama) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kode</label>
                    <input type="text" name="kode" class="form-control" value="{{ old('kode', $facility->kode) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Lokasi</label>
                    <input type="text" name="lokasi" class="form-control" value="{{ old('lokasi', $facility->lokasi) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jumlah</label>
                    <input type="number" name="jumlah" class="form-control" value="{{ old('jumlah', $facility->jumlah ?? 1) }}" min="1" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="acquisition-date">Tanggal perolehan</label>
                    <input id="acquisition-date" type="date" name="acquisition_date" class="form-control" value="{{ old('acquisition_date', $facility->acquisition_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="warranty-expires">Garansi sampai</label>
                    <input id="warranty-expires" type="date" name="warranty_expires_at" class="form-control" value="{{ old('warranty_expires_at', $facility->warranty_expires_at?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="acquisition-cost">Harga perolehan (Rp)</label>
                    <input id="acquisition-cost" type="number" min="0" name="acquisition_cost" class="form-control" value="{{ old('acquisition_cost', $facility->acquisition_cost) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="facility-latitude">Latitude lokasi sarana</label>
                    <input id="facility-latitude" type="number" step="any" min="-90" max="90" name="latitude" class="form-control" value="{{ old('latitude', $facility->latitude) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="facility-longitude">Longitude lokasi sarana</label>
                    <input id="facility-longitude" type="number" step="any" min="-180" max="180" name="longitude" class="form-control" value="{{ old('longitude', $facility->longitude) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kondisi</label>
                    <select name="kondisi" class="form-select">
                        <option value="baik" {{ old('kondisi', $facility->kondisi) === 'baik' ? 'selected' : '' }}>Baik</option>
                        <option value="rusak_ringan" {{ old('kondisi', $facility->kondisi) === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                        <option value="rusak_berat" {{ old('kondisi', $facility->kondisi) === 'rusak_berat' ? 'selected' : '' }}>Rusak Berat</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="aktif" {{ old('status', $facility->status) === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ old('status', $facility->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3">{{ old('deskripsi', $facility->deskripsi) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Foto</label>
                    <input type="file" name="foto" class="form-control" accept="image/*">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route($routePrefix.'.facilities.index') }}" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
