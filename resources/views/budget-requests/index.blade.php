@extends($isAdmin ? 'layouts.admin' : ($routePrefix === 'teknisi' ? 'layouts.technician' : 'layouts.management'))

@section('title', 'Pengajuan Biaya Perbaikan')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Anggaran perbaikan sarpras</p>
    <h1>Pengajuan Biaya</h1>
    <p class="dashboard-intro-copy">Pengajuan diverifikasi bendahara, disetujui kepala sekolah, lalu dicairkan dengan bukti nota.</p>
</section>

<div class="d-flex flex-wrap gap-2 mb-3">
    @if ($routePrefix !== 'teknisi')
        <a class="btn btn-outline-dark" href="{{ route($routePrefix.'.budget-requests.print', request()->query()) }}" target="_blank">Print</a>
        <a class="btn btn-outline-primary" href="{{ route($routePrefix.'.budget-requests.pdf', request()->query()) }}">PDF</a>
        <a class="btn btn-outline-success" href="{{ route($routePrefix.'.budget-requests.excel', request()->query()) }}">Excel</a>
    @endif
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <label class="visually-hidden" for="budget-status">Status pengajuan</label>
        <select class="form-select" id="budget-status" name="status">
            <option value="">Semua status</option>
            @foreach (['menunggu', 'diverifikasi', 'disetujui', 'ditolak', 'dicairkan'] as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Lokasi / Barang</th><th>Rincian</th><th>Vendor</th><th>Estimasi</th><th>Status</th><th>Persetujuan</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($requests as $costRequest)
                <tr>
                    <td>{{ $costRequest->complaint?->nomor }}</td>
                    <td>{{ $costRequest->complaint?->facility?->lokasi ?? $costRequest->complaint?->lokasi }}<br><span class="text-muted small">{{ $costRequest->complaint?->judul }}</span></td>
                    <td>{{ $costRequest->rincian_sparepart }}</td>
                    <td>{{ $costRequest->vendor?->name ?? '-' }}</td>
                    <td>Rp {{ number_format($costRequest->estimasi_biaya, 0, ',', '.') }}</td>
                    <td>{{ str($costRequest->status_pengajuan)->replace('_', ' ')->title() }}</td>
                    <td class="small">
                        Bendahara: {{ $costRequest->verifiedBy?->name ?? 'Belum' }}<br>
                        Kepala Sekolah: {{ $costRequest->approvedBy?->name ?? 'Belum' }}
                    </td>
                    <td>
                        @if (Auth::user()->isTreasurer() && $costRequest->status_pengajuan === 'menunggu')
                            <form method="POST" action="{{ route('management.budget-requests.verify', $costRequest) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary">Verifikasi</button></form>
                        @elseif (Auth::user()->role === 'kasek' && $costRequest->status_pengajuan === 'diverifikasi')
                            <form method="POST" action="{{ route('management.budget-requests.approve', $costRequest) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-success">Setujui</button></form>
                        @elseif (Auth::user()->isTreasurer() && $costRequest->status_pengajuan === 'disetujui')
                            <form method="POST" enctype="multipart/form-data" action="{{ route('management.budget-requests.disburse', $costRequest) }}" class="d-grid gap-2">
                                @csrf @method('PATCH')
                                <input class="form-control form-control-sm" type="file" name="foto_nota" accept="image/jpeg,image/png,image/webp" required aria-label="Foto nota">
                                <button class="btn btn-sm btn-warning">Catat pencairan</button>
                            </form>
                        @elseif ($costRequest->foto_nota)
                                <a href="{{ route('management.budget-requests.receipt', $costRequest) }}" target="_blank" rel="noopener">Lihat nota</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pengajuan biaya.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $requests->links() }}</div>
</div>
@endsection
