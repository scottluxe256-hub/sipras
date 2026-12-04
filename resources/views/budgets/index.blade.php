@extends(auth()->user()->isSuperAdmin() || auth()->user()->isComplaintAdmin() ? 'layouts.admin' : 'layouts.management')

@section('title', 'Kontrol Anggaran')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Anggaran tahunan</p>
    <h1>Kontrol Anggaran Perbaikan</h1>
    <p class="dashboard-intro-copy">Pantau pencairan biaya terhadap pagu yang ditetapkan. Pengajuan yang melewati pagu tetap diperbolehkan dengan peringatan.</p>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted">Pagu {{ $year }}</div><div class="fs-4 fw-bold">{{ $budget ? 'Rp '.number_format($budget->amount, 0, ',', '.') : 'Belum ditetapkan' }}</div></div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted">Sudah dicairkan</div><div class="fs-4 fw-bold">Rp {{ number_format($spent, 0, ',', '.') }}</div></div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted">Sisa pagu</div><div class="fs-4 fw-bold">{{ $budget ? 'Rp '.number_format($budget->amount - $spent, 0, ',', '.') : '-' }}</div></div></div></div>
</div>

@if ($budget && $spent > $budget->amount)
    <div class="alert alert-warning">Pencairan tahun {{ $year }} melebihi pagu sebesar Rp {{ number_format($spent - $budget->amount, 0, ',', '.') }}.</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-header"><h2 class="h5 mb-0">Tahun Anggaran</h2></div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-4">
            <div class="col-auto"><label class="visually-hidden" for="budget-year">Tahun</label><input id="budget-year" class="form-control" type="number" name="year" min="2000" max="2100" value="{{ $year }}"></div>
            <div class="col-auto"><button class="btn btn-outline-primary">Lihat</button></div>
        </form>
        @if (auth()->user()->isSuperAdmin() || auth()->user()->role === 'kasek')
            <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'admin.budgets.store' : 'management.budgets.store') }}" class="row g-3">
                @csrf
                <div class="col-md-3"><label class="form-label" for="budget-amount">Pagu (Rp)</label><input id="budget-amount" class="form-control" type="number" min="0" name="amount" value="{{ old('amount', $budget?->amount) }}" required></div>
                <input type="hidden" name="year" value="{{ $year }}">
                <div class="col-md-6"><label class="form-label" for="budget-note">Catatan</label><input id="budget-note" class="form-control" name="note" maxlength="2000" value="{{ old('note', $budget?->note) }}"></div>
                <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary">Simpan pagu</button></div>
            </form>
        @endif
    </div>
</div>
@endsection
