@extends(auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.management')

@section('title', 'Riwayat Vendor')

@section('content')
@php($procurementRoute = auth()->user()->isSuperAdmin() ? 'admin.procurement' : 'management.procurement')

<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Riwayat vendor</p>
    <h1>{{ $vendor->name }}</h1>
    <p class="dashboard-intro-copy"><a href="{{ route($procurementRoute.'.index') }}">Kembali ke daftar vendor dan pembelian</a></p>
</section>

<div class="row g-4 mb-4">
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header"><h2 class="h5 mb-0">Kelola Vendor</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route($procurementRoute.'.vendors.update', $vendor) }}" class="d-grid gap-2">
                    @csrf @method('PUT')
                    <label class="form-label" for="vendor-edit-name">Nama vendor</label>
                    <input id="vendor-edit-name" name="name" class="form-control" value="{{ old('name', $vendor->name) }}" required maxlength="150">
                    <label class="form-label" for="vendor-edit-contact">Kontak</label>
                    <input id="vendor-edit-contact" name="contact_name" class="form-control" value="{{ old('contact_name', $vendor->contact_name) }}" maxlength="150">
                    <label class="form-label" for="vendor-edit-phone">Telepon</label>
                    <input id="vendor-edit-phone" name="phone" class="form-control" value="{{ old('phone', $vendor->phone) }}" maxlength="30">
                    <label class="form-label" for="vendor-edit-email">Email</label>
                    <input id="vendor-edit-email" type="email" name="email" class="form-control" value="{{ old('email', $vendor->email) }}">
                    <label class="form-label" for="vendor-edit-address">Alamat</label>
                    <textarea id="vendor-edit-address" name="address" class="form-control" maxlength="2000">{{ old('address', $vendor->address) }}</textarea>
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check">
                        <input id="vendor-edit-active" class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $vendor->is_active))>
                        <label class="form-check-label" for="vendor-edit-active">Vendor aktif</label>
                    </div>
                    <button class="btn btn-primary" type="submit">Simpan vendor</button>
                </form>
                <form method="POST" action="{{ route($procurementRoute.'.vendors.destroy', $vendor) }}" class="mt-3" onsubmit="return confirm('Hapus atau nonaktifkan vendor ini?');">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger w-100" type="submit">Hapus vendor</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5 mb-3">Ringkasan</h2>
                <div class="row row-cols-2 g-3">
                    <div class="col"><div class="text-muted small">Total pembelian</div><div class="fs-4 fw-bold">{{ $vendor->procurementRecords()->count() }}</div></div>
                    <div class="col"><div class="text-muted small">Total belanja</div><div class="fs-4 fw-bold">Rp {{ number_format((int) $vendor->procurementRecords()->sum('amount'), 0, ',', '.') }}</div></div>
                    <div class="col"><div class="text-muted small">Kontak</div><div>{{ $vendor->contact_name ?? '-' }}</div></div>
                    <div class="col"><div class="text-muted small">Telepon / email</div><div>{{ $vendor->phone ?? '-' }}<span class="d-block small text-muted">{{ $vendor->email ?? '' }}</span></div></div>
                </div>
                @if ($vendor->address)
                    <hr>
                    <div class="text-muted small">Alamat</div>
                    <p class="mb-0">{{ $vendor->address }}</p>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header"><h2 class="h5 mb-0">Riwayat Pembelian</h2></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Tanggal</th><th>Barang / Jasa</th><th>Pengajuan</th><th>Nominal</th><th>Nota</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->purchased_at->format('d-m-Y') }}</td>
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
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi untuk vendor ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $records->links() }}</div>
</div>
@endsection