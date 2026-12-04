@extends($isAdmin ? 'layouts.admin' : 'layouts.technician')

@section('title', 'Perintah Kerja')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Tugas teknisi</p>
    <h1>Perintah Kerja</h1>
    <p class="dashboard-intro-copy">Rincian tugas lapangan yang dibuat dari penugasan pengaduan.</p>
</section>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Barang / Aduan</th><th>Lokasi</th><th>Teknisi</th><th>Status kerja</th><th>Checklist</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($workOrders as $workOrder)
                <tr>
                    <td>{{ $workOrder->complaint?->nomor ?? '-' }}</td>
                    <td>{{ $workOrder->complaint?->judul ?? '-' }}</td>
                    <td>{{ $workOrder->complaint?->facility?->lokasi ?? $workOrder->complaint?->lokasi ?? '-' }}</td>
                    <td>{{ $workOrder->technician?->name ?? 'Belum ditugaskan' }}</td>
                    <td><span class="badge text-bg-secondary">{{ str($workOrder->status_kerja)->replace('_', ' ')->title() }}</span></td>
                    <td>
                        @php
                            $checklistDone = $workOrder->checklistItems->whereNotNull('completed_at')->count();
                            $checklistTotal = $workOrder->checklistItems->count();
                        @endphp
                        <span class="badge text-bg-info mb-1">{{ $checklistDone }}/{{ $checklistTotal }}</span>
                        @if ($routePrefix === 'teknisi' && $checklistTotal > 0)
                            <div class="small">
                                @foreach ($workOrder->checklistItems as $checklistItem)
                                    <form action="{{ route('teknisi.work-orders.checklist', [$workOrder, $checklistItem]) }}" method="POST" class="form-check">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="is_done" value="0">
                                        <input class="form-check-input" type="checkbox" name="is_done" value="1" id="checklist-{{ $checklistItem->id }}" @checked($checklistItem->completed_at !== null) onchange="this.form.submit()">
                                        <label class="form-check-label" for="checklist-{{ $checklistItem->id }}">{{ $checklistItem->item }}</label>
                                    </form>
                                @endforeach
                            </div>
                        @elseif ($checklistTotal > 0)
                            <div class="progress" role="progressbar" aria-label="Progres checklist" aria-valuenow="{{ $checklistTotal > 0 ? (int) round(($checklistDone / $checklistTotal) * 100) : 0 }}" aria-valuemin="0" aria-valuemax="100" style="height: 6px">
                                <div class="progress-bar" style="width: {{ $checklistTotal > 0 ? (int) round(($checklistDone / $checklistTotal) * 100) : 0 }}%"></div>
                            </div>
                        @endif
                    </td>
                    <td class="d-flex flex-wrap gap-2">
                        @if ($isAdmin)
                            <a class="btn btn-sm btn-outline-dark" href="{{ route($routePrefix.'.work-orders.print', $workOrder) }}" target="_blank">Print</a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route($routePrefix.'.work-orders.pdf', $workOrder) }}">PDF</a>
                            <a class="btn btn-sm btn-outline-success" href="{{ route($routePrefix.'.work-orders.excel', $workOrder) }}">Excel</a>
                            @if ($workOrder->status_kerja === 'butuh_biaya')
                                <a class="btn btn-sm btn-warning" href="{{ route($routePrefix.'.budget-requests.create', $workOrder) }}">Ajukan biaya</a>
                            @endif
                        @else
                            <a class="btn btn-sm btn-outline-dark" href="{{ route('teknisi.work-orders.print', $workOrder) }}" target="_blank">Print</a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('teknisi.work-orders.pdf', $workOrder) }}">PDF</a>
                            <a class="btn btn-sm btn-outline-success" href="{{ route('teknisi.work-orders.excel', $workOrder) }}">Excel</a>
                            @if ($workOrder->status_kerja === 'butuh_biaya')
                                <a class="btn btn-sm btn-warning" href="{{ route('teknisi.budget-requests.create', $workOrder) }}">Ajukan biaya</a>
                            @endif
                        @endif
                        @if ($workOrder->sparePartUsages->isNotEmpty())
                            <div class="w-100 small">
                                @foreach ($workOrder->sparePartUsages as $usage)
                                    <div>{{ $usage->sparePart?->name ?? 'Sparepart' }}: {{ $usage->quantity }} {{ $usage->sparePart?->unit }}</div>
                                @endforeach
                            </div>
                        @endif
                        @if ($workOrder->status_kerja !== 'selesai' && $workOrder->status_kerja !== 'ditolak' && ($isAdmin || $workOrder->teknisi_id === auth()->id()) && $spareParts->isNotEmpty())
                            <form action="{{ route($routePrefix.'.work-orders.spare-parts.store', $workOrder) }}" method="POST" class="w-100 d-flex flex-wrap gap-2 align-items-center">
                                @csrf
                                <label class="visually-hidden" for="part-{{ $workOrder->id }}">Sparepart</label>
                                <select id="part-{{ $workOrder->id }}" name="spare_part_id" class="form-select form-select-sm" required>
                                    <option value="">Pilih sparepart</option>
                                    @foreach ($spareParts as $sparePart)
                                        <option value="{{ $sparePart->id }}">{{ $sparePart->name }} (stok {{ $sparePart->stock }} {{ $sparePart->unit }})</option>
                                    @endforeach
                                </select>
                                <label class="visually-hidden" for="quantity-{{ $workOrder->id }}">Jumlah digunakan</label>
                                <input id="quantity-{{ $workOrder->id }}" type="number" name="quantity" min="1" class="form-control form-control-sm" placeholder="Jumlah" required style="max-width: 110px">
                                <button class="btn btn-sm btn-outline-primary" type="submit">Catat pemakaian</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada perintah kerja.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $workOrders->links() }}</div>
</div>
@endsection
