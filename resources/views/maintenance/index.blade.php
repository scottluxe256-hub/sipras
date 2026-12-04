@extends($routePrefix === 'teknisi' ? 'layouts.technician' : ($routePrefix === 'management' ? 'layouts.management' : (auth()->user()->isGuru() ? 'layouts.guru' : 'layouts.admin')))

@section('title', 'Pemeliharaan Sarana')

@section('content')
<section class="dashboard-intro mb-4" aria-labelledby="maintenance-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Pencegahan kerusakan</p>
        <h1 id="maintenance-title">Pemeliharaan Sarana</h1>
        <p class="dashboard-intro-copy mb-0">Jadwal pemeriksaan berkala, pengingat jatuh tempo, dan riwayat kondisi aset.</p>
    </div>
    @if ($canManagePlans)
        <div class="dashboard-shortcuts">
            <a class="btn btn-dark" href="{{ route($routePrefix.'.maintenance.create') }}">Buat jadwal</a>
        </div>
    @endif
</section>

<section class="card shadow-sm border-0">
    <div class="list-group list-group-flush">
        @forelse ($plans as $plan)
            <article class="list-group-item p-3 p-lg-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <h2 class="h5 mb-1">{{ $plan->facility->nama }} <span class="small text-muted">({{ $plan->facility->kode }})</span></h2>
                        <p class="mb-1">{{ $plan->facility->lokasi }} · Kondisi saat ini: {{ str_replace('_', ' ', $plan->facility->kondisi) }}</p>
                        <p class="small text-muted mb-1">
                            Pemeriksaan {{ $plan->interval_days }} hari sekali ·
                            Teknisi: {{ $plan->technician?->name ?? 'Belum ditugaskan' }}
                        </p>
                        @if ($plan->instructions)
                            <p class="small mb-0">{{ $plan->instructions }}</p>
                        @endif
                    </div>
                    <div class="text-lg-end">
                        @if (! $plan->is_active)
                            <span class="badge text-bg-secondary">Nonaktif</span>
                        @elseif ($plan->next_due_at->isPast())
                            <span class="badge text-bg-danger">Terlambat</span>
                        @else
                            <span class="badge text-bg-primary">Jadwal berikutnya</span>
                        @endif
                        <div class="fw-semibold mt-1">{{ $plan->next_due_at->locale('id')->translatedFormat('j F Y, H:i') }}</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    @if ($canManagePlans)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route($routePrefix.'.maintenance.edit', $plan) }}">Ubah jadwal</a>
                    @endif
                    @if ($plan->is_active && (auth()->user()->isSuperAdmin() || auth()->user()->isComplaintAdmin() || (auth()->user()->isTechnician() && (int) $plan->assigned_technician_id === (int) auth()->id())))
                        <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#maintenance-log-{{ $plan->id }}" aria-expanded="false" aria-controls="maintenance-log-{{ $plan->id }}">Catat pemeriksaan</button>
                    @endif
                </div>

                @if ($plan->is_active && (auth()->user()->isSuperAdmin() || auth()->user()->isComplaintAdmin() || (auth()->user()->isTechnician() && (int) $plan->assigned_technician_id === (int) auth()->id())))
                    <form id="maintenance-log-{{ $plan->id }}" class="collapse row g-2 mt-2" method="POST" action="{{ route($routePrefix.'.maintenance.complete', $plan) }}">
                        @csrf
                        <div class="col-md-3">
                            <label class="form-label" for="condition-{{ $plan->id }}">Kondisi setelah diperiksa</label>
                            <select class="form-select" id="condition-{{ $plan->id }}" name="condition_after" required>
                                @foreach (['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'] as $condition => $conditionLabel)
                                    <option value="{{ $condition }}" @selected($plan->facility->kondisi === $condition)>{{ $conditionLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="notes-{{ $plan->id }}">Hasil / tindakan</label>
                            <textarea class="form-control" id="notes-{{ $plan->id }}" name="notes" rows="2" maxlength="5000" required></textarea>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button class="btn btn-primary w-100" type="submit">Simpan hasil</button>
                        </div>
                    </form>
                @endif

                @if ($plan->logs->isNotEmpty())
                    <details class="mt-3">
                        <summary class="fw-semibold">Riwayat pemeriksaan terbaru</summary>
                        <ul class="list-group list-group-flush mt-2">
                            @foreach ($plan->logs as $log)
                                <li class="list-group-item px-0">
                                    <strong>{{ $log->performed_at->locale('id')->translatedFormat('j F Y, H:i') }}</strong>
                                    · {{ str_replace('_', ' ', $log->condition_after) }}
                                    · {{ $log->performer?->name ?? 'Akun yang sudah dihapus' }}
                                    <span class="d-block">{{ $log->notes }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </article>
        @empty
            <div class="list-group-item text-center text-muted py-5">Belum ada jadwal pemeliharaan.</div>
        @endforelse
    </div>
    @if ($plans->hasPages())
        <div class="card-footer">{{ $plans->links() }}</div>
    @endif
</section>
@endsection
