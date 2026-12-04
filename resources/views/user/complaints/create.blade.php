@extends($layout)

@section('title', 'Buat Pengaduan')

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header">
        <h4 class="mb-0">Form Pengaduan</h4>
    </div>
    <div class="card-body">
        <form action="{{ route($routePrefix.'.complaints.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if (session('duplicate_candidates'))
                <div class="alert alert-warning" role="alert">
                    <strong>Pengaduan mirip ditemukan.</strong> Tiket {{ session('duplicate_candidates.0.nomor') }} untuk sarana/lokasi dan judul serupa masih aktif.
                    <label class="form-check mt-2"><input class="form-check-input" type="checkbox" name="duplicate_confirmed" value="1" @checked(old('duplicate_confirmed'))> Saya tetap ingin membuat pengaduan baru</label>
                </div>
            @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Judul</label>
                    <input type="text" name="judul" class="form-control" value="{{ old('judul') }}" required maxlength="150">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kategori</label>
                    <select name="kategori_id" class="form-select" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('kategori_id') == $category->id)>{{ $category->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Lokasi</label>
                    <input type="text" name="lokasi" class="form-control" value="{{ old('lokasi', $selectedFacility?->lokasi) }}" required maxlength="150">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Prioritas awal</label>
                    <select name="prioritas" class="form-select" required>
                        <option value="rendah" @selected(old('prioritas', 'sedang') === 'rendah')>Rendah</option>
                        <option value="sedang" @selected(old('prioritas', 'sedang') === 'sedang')>Sedang</option>
                        <option value="tinggi" @selected(old('prioritas') === 'tinggi')>Tinggi</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Sarana</label>
                    <select name="sarana_id" class="form-select">
                        <option value="">Pilih sarana (opsional)</option>
                        @foreach($facilities as $facility)
                            <option value="{{ $facility->id }}" @selected(old('sarana_id', $selectedFacility?->id) == $facility->id)>{{ $facility->nama }} — {{ $facility->lokasi }}</option>
                        @endforeach
                    </select>
                    @if ($selectedFacility)
                        <div class="form-text">Lokasi dan sarana dipilih dari fasilitas {{ $selectedFacility->kode }}. Admin akan memvalidasi lokasi dan prioritas.</div>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="complaint-photo">Foto Bukti</label>
                    <input id="complaint-photo" type="file" name="foto" class="form-control" accept="image/jpeg,image/png" capture="environment" required>
                    <div class="form-text">Foto wajib. Di HP, kamera belakang akan ditawarkan; di komputer, pilih berkas foto.</div>
                    @error('foto')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="complaint-attachments">Lampiran tambahan (maksimal 5)</label>
                    <input id="complaint-attachments" type="file" name="attachments[]" class="form-control" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple>
                    <div class="form-text">Foto atau video MP4/WebM, maksimal 20 MB per file.</div>
                    @error('attachments')<div class="text-danger small">{{ $message }}</div>@enderror
                    @error('attachments.*')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label d-block">Lokasi perangkat</label>
                    <p class="form-text mt-0 mb-0">Tidak perlu GPS. Isi lokasi pada kolom <strong>Lokasi</strong>.</p>
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="5" required>{{ old('deskripsi') }}</textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary px-4" data-busy-label="Mengirim...">Kirim Pengaduan</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
