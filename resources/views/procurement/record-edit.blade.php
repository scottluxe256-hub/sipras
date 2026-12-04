@extends(auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.management')

@section('title', 'Edit Catatan Pembelian')

@section('content')
@php($procurementRoute = auth()->user()->isSuperAdmin() ? 'admin.procurement' : 'management.procurement')

<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Pengadaan perbaikan</p>
    <h1>Edit Catatan Pembelian</h1>
    <p class="dashboard-intro-copy">Perbarui data transaksi pembelian yang sudah tercatat.</p>
</section>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route($procurementRoute.'.update', $record) }}" class="row g-3">
            @csrf @method('PUT')
            <div class="col-md-6">
                <label class="form-label" for="edit-vendor">Vendor</label>
                <select id="edit-vendor" name="vendor_id" class="form-select" required>
                    <option value="">Pilih vendor</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id }}" @selected(old('vendor_id', $record->vendor_id) == $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
                @error('vendor_id')<span class="text-danger small">{{ $message }}</span>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="edit-request">Pengajuan biaya (opsional)</label>
                <select id="edit-request" name="repair_cost_request_id" class="form-select">
                    <option value="">Tanpa pengajuan</option>
                    @foreach ($requests as $request)
                        <option value="{{ $request->id }}" @selected(old('repair_cost_request_id', $record->repair_cost_request_id) == $request->id)>{{ $request->complaint?->nomor }} · Rp {{ number_format($request->estimasi_biaya, 0, ',', '.') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="edit-description">Barang / jasa</label>
                <input id="edit-description" name="description" class="form-control" maxlength="255" value="{{ old('description', $record->description) }}" required>
                @error('description')<span class="text-danger small">{{ $message }}</span>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="edit-reference">Nomor nota</label>
                <input id="edit-reference" name="reference" class="form-control" maxlength="100" value="{{ old('reference', $record->reference) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="edit-amount">Jumlah (Rp)</label>
                <input id="edit-amount" type="number" min="1" name="amount" class="form-control" value="{{ old('amount', $record->amount) }}" required>
                @error('amount')<span class="text-danger small">{{ $message }}</span>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="edit-date">Tanggal</label>
                <input id="edit-date" type="date" name="purchased_at" class="form-control" value="{{ old('purchased_at', $record->purchased_at?->toDateString()) }}" required>
                @error('purchased_at')<span class="text-danger small">{{ $message }}</span>@enderror
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan perubahan</button>
                <a class="btn btn-outline-secondary" href="{{ route($procurementRoute.'.index') }}">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection