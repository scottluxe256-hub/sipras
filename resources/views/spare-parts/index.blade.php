@extends('layouts.admin')

@section('title', 'Inventaris Sparepart')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Persediaan sarana</p>
    <h1>Inventaris Sparepart</h1>
    <p class="dashboard-intro-copy">Pantau stok masuk dan pemakaian sparepart yang dicatat pada perintah kerja.</p>
</section>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header"><h2 class="h5 mb-0">Tambah Sparepart</h2></div>
    <div class="card-body">
        <form action="{{ route(request()->routeIs('complaint-admin.*') ? 'complaint-admin.spare-parts.store' : 'admin.spare-parts.store') }}" method="POST" class="row g-3">
            @csrf
            <div class="col-md-2"><label class="form-label" for="part-code">Kode</label><input id="part-code" name="code" class="form-control" value="{{ old('code') }}" required maxlength="60"></div>
            <div class="col-md-3"><label class="form-label" for="part-name">Nama barang</label><input id="part-name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="150"></div>
            <div class="col-md-2"><label class="form-label" for="part-unit">Satuan</label><input id="part-unit" name="unit" class="form-control" value="{{ old('unit', 'unit') }}" required maxlength="40"></div>
            <div class="col-md-2"><label class="form-label" for="part-opening">Stok awal</label><input id="part-opening" type="number" min="0" name="opening_stock" class="form-control" value="{{ old('opening_stock', 0) }}" required></div>
            <div class="col-md-2"><label class="form-label" for="part-minimum">Batas minimum</label><input id="part-minimum" type="number" min="0" name="minimum_stock" class="form-control" value="{{ old('minimum_stock', 0) }}" required></div>
            <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary" type="submit">Simpan</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <form method="GET" class="row g-2 p-3 border-bottom">
        <div class="col-md-7"><label class="visually-hidden" for="part-search">Cari sparepart</label><input id="part-search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau kode"></div>
        <div class="col-md-3"><label class="visually-hidden" for="part-stock">Filter stok</label><select id="part-stock" name="stock" class="form-select"><option value="all">Semua stok</option><option value="low" @selected(($filters['stock'] ?? '') === 'low')>Stok minimum</option></select></div>
        <div class="col-md-2 d-flex gap-2"><button class="btn btn-outline-primary" type="submit">Filter</button><a class="btn btn-outline-secondary" href="{{ route(request()->routeIs('complaint-admin.*') ? 'complaint-admin.spare-parts.index' : 'admin.spare-parts.index') }}">Reset</a></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Kode / Barang</th><th>Stok</th><th>Batas minimum</th><th>Tambah stok</th><th>Pergerakan terbaru</th></tr></thead>
            <tbody>
            @forelse ($parts as $part)
                <tr>
                    <td><strong>{{ $part->name }}</strong><div class="small text-muted">{{ $part->code }} · {{ $part->unit }}</div></td>
                    <td><span class="badge {{ $part->isLowStock() ? 'text-bg-danger' : 'text-bg-success' }}">{{ $part->stock }}</span></td>
                    <td>{{ $part->minimum_stock }}</td>
                    <td>
                        <form action="{{ route(request()->routeIs('complaint-admin.*') ? 'complaint-admin.spare-parts.receive' : 'admin.spare-parts.receive', $part) }}" method="POST" class="d-flex gap-2">
                            @csrf
                            <label class="visually-hidden" for="receive-{{ $part->id }}">Jumlah masuk {{ $part->name }}</label>
                            <input id="receive-{{ $part->id }}" type="number" name="quantity" min="1" class="form-control form-control-sm" placeholder="Jumlah" required>
                            <button class="btn btn-sm btn-outline-primary" type="submit">Catat</button>
                        </form>
                    </td>
                    <td>
                        @forelse ($part->movements as $movement)
                            <div class="small">{{ $movement->type === 'incoming' ? '+' : '−' }}{{ $movement->quantity }} · {{ $movement->user?->name ?? 'Sistem' }}</div>
                        @empty
                            <span class="text-muted small">Belum ada riwayat</span>
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data sparepart.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $parts->links() }}</div>
</div>
@endsection
