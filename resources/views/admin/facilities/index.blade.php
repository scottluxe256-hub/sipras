@extends(auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.guru')

@section('title', 'Sarana & Prasarana')

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Sarana & Prasarana</h4>
        @if (auth()->user()->isSuperAdmin())
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.facilities.export') }}" class="btn btn-outline-success btn-sm">Ekspor CSV</a>
                <a href="{{ route('admin.facilities.create') }}" class="btn btn-primary btn-sm">Tambah Sarana</a>
            </div>
        @endif
    </div>
    <form method="GET" action="{{ route($routePrefix.'.facilities.index') }}" class="row g-2 p-3 border-bottom">
        <div class="col-lg-5"><label for="facility-search" class="visually-hidden">Cari sarana</label><input id="facility-search" type="search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, kode, lokasi"></div>
        <div class="col-lg-3"><label for="facility-condition" class="visually-hidden">Kondisi</label><select id="facility-condition" name="kondisi" class="form-select"><option value="">Semua kondisi</option>@foreach (['baik' => 'Baik', 'rusak_ringan' => 'Rusak Ringan', 'rusak_berat' => 'Rusak Berat'] as $value => $label)<option value="{{ $value }}" @selected(($filters['kondisi'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-lg-2"><label for="facility-status" class="visually-hidden">Status</label><select id="facility-status" name="status" class="form-select"><option value="">Semua status</option><option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option><option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option></select></div>
        <div class="col-lg-2"><label for="facility-category" class="visually-hidden">Kategori</label><select id="facility-category" name="kategori_id" class="form-select"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((int) ($filters['kategori_id'] ?? 0) === $category->id)>{{ $category->nama }}</option>@endforeach</select></div>
        <div class="col-lg-2"><label for="facility-warranty" class="visually-hidden">Garansi</label><select id="facility-warranty" name="garansi" class="form-select"><option value="">Semua garansi</option><option value="aktif" @selected(($filters['garansi'] ?? '') === 'aktif')>Garansi aktif</option><option value="kedaluwarsa" @selected(($filters['garansi'] ?? '') === 'kedaluwarsa')>Garansi kedaluwarsa</option></select></div>
        <div class="col-lg-1 d-flex gap-2"><button class="btn btn-primary" type="submit">Cari</button></div>
        <div class="col-lg-2"><a class="btn btn-outline-secondary" href="{{ route($routePrefix.'.facilities.index') }}">Reset</a></div>
    </form>
    @if (auth()->user()->isSuperAdmin())
        <form action="{{ route('admin.facilities.import') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-wrap align-items-end gap-2 p-3 border-bottom">
            @csrf
            <div><label class="form-label" for="facility-csv">Impor data sarana (CSV)</label><input id="facility-csv" type="file" name="file" accept=".csv,text/csv" class="form-control" required></div>
            <button type="submit" class="btn btn-outline-primary">Impor CSV</button>
            @error('file')<div class="text-danger small">{{ $message }}</div>@enderror
        </form>
    @endif
    @if ($mapFacilities->isNotEmpty())
        <div class="border-bottom p-3">
            <strong>Peta lokasi sarana</strong>
            <div class="d-flex flex-wrap gap-2 mt-2">
                @foreach ($mapFacilities as $mapFacility)
                    <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $mapFacility->latitude }}&mlon={{ $mapFacility->longitude }}#map=19/{{ $mapFacility->latitude }}/{{ $mapFacility->longitude }}">{{ $mapFacility->nama }} · {{ $mapFacility->lokasi }}</a>
                @endforeach
            </div>
            <div class="form-text">Pilih sarana untuk membuka titik lokasi di OpenStreetMap.</div>
        </div>
    @endif
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama</th>
                        <th>Kode</th>
                        <th>Lokasi</th>
                        <th>Kondisi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($facilities as $facility)
                        <tr>
                            <td>{{ $facility->nama }}</td>
                            <td>{{ $facility->kode }}</td>
                            <td>{{ $facility->lokasi }}</td>
                            <td>{{ $facility->kondisi }}</td>
                            <td><div class="d-flex gap-2">
                                <a href="{{ route($routePrefix.'.facilities.show', $facility) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                @if (auth()->user()->isSuperAdmin())
                                    <a href="{{ route($routePrefix.'.facilities.edit', $facility) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form action="{{ route($routePrefix.'.facilities.destroy', $facility) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Hapus sarana ini?')">Hapus</button>
                                    </form>
                                @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $facilities->links() }}</div>
    </div>
</div>
@endsection
