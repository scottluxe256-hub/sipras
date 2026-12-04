@extends(auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.guru')

@section('title', 'Detail Sarana')

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header"><h1 class="h4 mb-0">Detail Sarana & Prasarana</h1></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6"><strong>Nama</strong><div>{{ $facility->nama }}</div></div>
            <div class="col-md-6"><strong>Kode</strong><div>{{ $facility->kode }}</div></div>
            <div class="col-md-6"><strong>Kategori</strong><div>{{ $facility->category->nama ?? '-' }}</div></div>
            <div class="col-md-6"><strong>Lokasi</strong><div>{{ $facility->lokasi }}</div></div>
            <div class="col-md-4"><strong>Kondisi</strong><div>{{ $facility->kondisi }}</div></div>
            <div class="col-md-4"><strong>Jumlah</strong><div>{{ $facility->jumlah }}</div></div>
            <div class="col-md-4"><strong>Status</strong><div>{{ $facility->status }}</div></div>
            <div class="col-md-4"><strong>Tanggal perolehan</strong><div>{{ $facility->acquisition_date?->format('d-m-Y') ?? '-' }}</div></div>
            <div class="col-md-4"><strong>Garansi</strong><div>{{ $facility->warranty_expires_at?->format('d-m-Y') ?? '-' }} @if($facility->warranty_expires_at && $facility->warranty_expires_at->isFuture())<span class="badge text-bg-success">Aktif</span>@endif</div></div>
            <div class="col-md-4"><strong>Harga perolehan</strong><div>{{ $facility->acquisition_cost !== null ? 'Rp '.number_format($facility->acquisition_cost, 0, ',', '.') : '-' }}</div></div>
            <div class="col-12"><strong>Keterangan</strong><div>{{ $facility->deskripsi ?? '-' }}</div></div>
            @if ($facility->latitude !== null && $facility->longitude !== null)
                <div class="col-12"><strong>Lokasi peta</strong><div><a href="https://www.openstreetmap.org/?mlat={{ $facility->latitude }}&mlon={{ $facility->longitude }}#map=19/{{ $facility->latitude }}/{{ $facility->longitude }}" target="_blank" rel="noopener">Buka {{ $facility->nama }} di OpenStreetMap</a></div></div>
            @endif
            @if ($facility->foto)
                <div class="col-12"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($facility->foto) }}" alt="Foto {{ $facility->nama }}" class="img-fluid rounded" style="max-height: 320px"></div>
            @endif
            @if (auth()->user()->isSuperAdmin())
                <div class="col-12">
                    <strong>Label QR sarana</strong>
                    <p class="small text-muted mb-2">Cetak dan tempel pada sarana. Memindai kode ini membuka halaman publik sarana yang langsung menawarkan form pengaduan.</p>
                    <img src="{{ route('admin.facilities.qr', $facility) }}" alt="Kode QR untuk {{ $facility->nama }}" width="200" height="200" class="border rounded p-2 bg-white">
                    <div class="small mt-1"><a href="{{ route('facilities.scan', $facility->kode) }}" target="_blank" rel="noopener">Pratinjau halaman publik</a></div>
                </div>
            @endif
        </div>
        <div class="d-flex gap-2 mt-4">
            @if (auth()->user()->isSuperAdmin())
                <a href="{{ route($routePrefix.'.facilities.edit', $facility) }}" class="btn btn-primary">Edit Sarana</a>
                <a href="{{ route('admin.facilities.history.print', $facility) }}" class="btn btn-outline-dark" target="_blank">Cetak riwayat aset</a>
                <a href="{{ route('admin.facilities.history.pdf', $facility) }}" class="btn btn-outline-primary">PDF riwayat</a>
                <a href="{{ route('admin.facilities.history.excel', $facility) }}" class="btn btn-outline-success">Excel riwayat</a>
                <a href="{{ route($routePrefix.'.facilities.index') }}" class="btn btn-outline-secondary">Kembali</a>
            @else
                <a href="{{ route($routePrefix.'.facilities.index') }}" class="btn btn-outline-secondary">Kembali</a>
            @endif
        </div>
    </div>
</div>
@endsection
