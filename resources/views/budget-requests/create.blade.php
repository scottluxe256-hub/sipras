@extends($routePrefix === 'teknisi' ? 'layouts.technician' : 'layouts.admin')

@section('title', 'Buat Pengajuan Biaya')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Pengajuan perbaikan</p>
    <h1>Buat Pengajuan Biaya</h1>
    <p class="dashboard-intro-copy">{{ $workOrder->complaint?->nomor }} · {{ $workOrder->complaint?->judul }}</p>
</section>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <p><strong>Lokasi:</strong> {{ $workOrder->complaint?->facility?->lokasi ?? $workOrder->complaint?->lokasi }}</p>
        <p><strong>Rekomendasi teknisi:</strong> {{ $workOrder->kebutuhan_sparepart ?: '-' }}</p>
        <form method="POST" action="{{ route($routePrefix.'.budget-requests.store', $workOrder) }}" class="d-grid gap-3">
            @csrf
            <div>
                <label class="form-label" for="rincian-sparepart">Rincian sparepart / jasa</label>
                <textarea class="form-control" id="rincian-sparepart" name="rincian_sparepart" rows="4" required>{{ old('rincian_sparepart', $workOrder->kebutuhan_sparepart) }}</textarea>
            </div>
            <div>
                <label class="form-label" for="estimasi-biaya">Estimasi biaya (Rp)</label>
                <input class="form-control" id="estimasi-biaya" name="estimasi_biaya" type="number" min="1" step="1" value="{{ old('estimasi_biaya') }}" required>
            </div>
            <div>
                <label class="form-label" for="vendor-id">Vendor rekomendasi (opsional)</label>
                <select class="form-select" id="vendor-id" name="vendor_id">
                    <option value="">Pilih nanti</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id }}" @selected(old('vendor_id') == $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">Ajukan ke Bendahara</button>
                <a class="btn btn-outline-secondary" href="{{ route($routePrefix.'.work-orders.index') }}">Kembali</a>
            </div>
        </form>
    </div>
</div>
@endsection
