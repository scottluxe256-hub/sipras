@extends(auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.management')

@section('title', 'Vendor dan Pembelian')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Pengadaan perbaikan</p>
    <h1>Vendor dan Pembelian</h1>
    <p class="dashboard-intro-copy">Simpan kontak vendor dan riwayat pembelian barang atau jasa terkait perbaikan.</p>
</section>

@php($procurementRoute = auth()->user()->isSuperAdmin() ? 'admin.procurement' : 'management.procurement')
<div class="row g-4 mb-4">
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header"><h2 class="h5 mb-0">Tambah Vendor</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'admin.procurement.vendors.store' : 'management.procurement.vendors.store') }}" class="d-grid gap-2">
                    @csrf
                    <label class="form-label" for="vendor-name">Nama vendor</label><input id="vendor-name" name="name" class="form-control" required maxlength="150">
                    <label class="form-label" for="vendor-contact">Kontak</label><input id="vendor-contact" name="contact_name" class="form-control" maxlength="150">
                    <label class="form-label" for="vendor-phone">Telepon</label><input id="vendor-phone" name="phone" class="form-control" maxlength="30">
                    <label class="form-label" for="vendor-email">Email</label><input id="vendor-email" type="email" name="email" class="form-control">
                    <label class="form-label" for="vendor-address">Alamat</label><textarea id="vendor-address" name="address" class="form-control" maxlength="2000"></textarea>
                    <button class="btn btn-primary">Simpan vendor</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header"><h2 class="h5 mb-0">Catat Pembelian</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'admin.procurement.store' : 'management.procurement.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-6"><label class="form-label" for="purchase-vendor">Vendor</label><select id="purchase-vendor" name="vendor_id" class="form-select" required><option value="">Pilih vendor</option>@foreach ($vendors as $vendor)<option value="{{ $vendor->id }}">{{ $vendor->name }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label" for="purchase-request">Pengajuan biaya (opsional)</label><select id="purchase-request" name="repair_cost_request_id" class="form-select"><option value="">Tanpa pengajuan</option>@foreach ($requests as $request)<option value="{{ $request->id }}">{{ $request->complaint?->nomor }} · Rp {{ number_format($request->estimasi_biaya, 0, ',', '.') }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label" for="purchase-description">Barang / jasa</label><input id="purchase-description" name="description" class="form-control" maxlength="255" required></div>
                    <div class="col-md-6"><label class="form-label" for="purchase-reference">Nomor nota</label><input id="purchase-reference" name="reference" class="form-control" maxlength="100"></div>
                    <div class="col-md-6"><label class="form-label" for="purchase-amount">Jumlah (Rp)</label><input id="purchase-amount" type="number" min="1" name="amount" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label" for="purchase-date">Tanggal</label><input id="purchase-date" type="date" name="purchased_at" class="form-control" value="{{ today()->toDateString() }}" required></div>
                    <div class="col-12"><button class="btn btn-primary">Simpan pembelian</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0">Daftar Vendor</h2>
        <span class="small text-muted">{{ $vendorList->count() }} vendor tercatat</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Kontak</th><th>Total belanja</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($vendorList as $vendor)
                <tr>
                    <td><strong>{{ $vendor->name }}</strong>@if ($vendor->address)<span class="d-block small text-muted">{{ \Illuminate\Support\Str::limit($vendor->address, 60) }}</span>@endif</td>
                    <td>{{ $vendor->contact_name ?? '-' }}<span class="d-block small text-muted">{{ $vendor->phone ?? $vendor->email ?? '-' }}</span></td>
                    <td>Rp {{ number_format((int) ($vendor->total_spent ?? 0), 0, ',', '.') }}</td>
                    <td><span class="badge {{ $vendor->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $vendor->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route($procurementRoute.'.vendors.show', $vendor) }}">Riwayat &amp; kelola</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada vendor.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Tanggal</th><th>Vendor</th><th>Barang / Jasa</th><th>Pengajuan</th><th>Nominal</th><th>Nota</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($records as $record)
            <tr>
                <td>{{ $record->purchased_at->format('d-m-Y') }}</td>
                <td><a href="{{ route($procurementRoute.'.vendors.show', $record->vendor_id) }}">{{ $record->vendor->name }}</a></td>
                <td>{{ $record->description }}</td>
                <td>{{ $record->repairCostRequest?->complaint?->nomor ?? '-' }}</td>
                <td>Rp {{ number_format($record->amount, 0, ',', '.') }}</td>
                <td>{{ $record->reference ?? '-' }}</td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route($procurementRoute.'.edit', $record) }}">Edit</a>
                    <form class="d-inline" method="POST" action="{{ route($procurementRoute.'.destroy', $record) }}" onsubmit="return confirm('Hapus catatan pembelian ini?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi pembelian.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="p-3">{{ $records->links() }}</div>
</div>
@endsection
