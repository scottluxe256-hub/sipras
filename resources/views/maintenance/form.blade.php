@extends('layouts.admin')

@section('title', $plan->exists ? 'Ubah Jadwal Pemeliharaan' : 'Buat Jadwal Pemeliharaan')

@section('content')
<section class="card shadow-sm border-0">
    <div class="card-header">
        <h1 class="h4 mb-0">{{ $plan->exists ? 'Ubah Jadwal Pemeliharaan' : 'Buat Jadwal Pemeliharaan' }}</h1>
    </div>
    <div class="card-body">
        @if ($facilities->isEmpty())
            <div class="alert alert-warning" role="status">Belum ada sarana aktif. Aktifkan atau daftarkan sarana sebelum membuat jadwal pemeliharaan.</div>
        @endif
        <form method="POST" action="{{ $plan->exists ? route($routePrefix.'.maintenance.update', $plan) : route($routePrefix.'.maintenance.store') }}">
            @csrf
            @if ($plan->exists)
                @method('PUT')
            @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="facility">Sarana</label>
                    <select class="form-select" id="facility" name="facility_id" required>
                        <option value="">Pilih sarana</option>
                        @foreach ($facilities as $facility)
                            <option value="{{ $facility->id }}" @selected(old('facility_id', $plan->facility_id) == $facility->id)>{{ $facility->nama }} · {{ $facility->kode }} · {{ $facility->lokasi }}</option>
                        @endforeach
                    </select>
                    @error('facility_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="technician">Teknisi penanggung jawab</label>
                    <select class="form-select" id="technician" name="assigned_technician_id">
                        <option value="">Belum ditugaskan</option>
                        @foreach ($technicians as $technician)
                            <option value="{{ $technician->id }}" @selected(old('assigned_technician_id', $plan->assigned_technician_id) == $technician->id)>{{ $technician->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Jika belum ditugaskan, administrator tetap menerima pengingat jatuh tempo.</div>
                    @error('assigned_technician_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="interval">Interval pemeriksaan (hari)</label>
                    <input class="form-control" id="interval" type="number" name="interval_days" min="1" max="3650" value="{{ old('interval_days', $plan->interval_days) }}" required>
                    @error('interval_days')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="due-date">Jadwal pemeriksaan berikutnya</label>
                    <input class="form-control" id="due-date" type="datetime-local" name="next_due_at" value="{{ old('next_due_at', $plan->next_due_at?->format('Y-m-d\TH:i')) }}" required>
                    @error('next_due_at')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="instructions">Instruksi pemeriksaan</label>
                    <textarea class="form-control" id="instructions" name="instructions" rows="4" maxlength="5000">{{ old('instructions', $plan->instructions) }}</textarea>
                    @error('instructions')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                @if ($plan->exists)
                    <div class="col-12 form-check ms-2">
                        <input class="form-check-input" id="active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active))>
                        <label class="form-check-label" for="active">Jadwal aktif dan mengirim pengingat saat jatuh tempo</label>
                    </div>
                @endif
                <div class="col-12">
                    <button class="btn btn-primary" type="submit" @disabled($facilities->isEmpty())>Simpan jadwal</button>
                    <a class="btn btn-outline-secondary" href="{{ route($routePrefix.'.maintenance.index') }}">Kembali</a>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
