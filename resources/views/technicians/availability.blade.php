@extends('layouts.technician')

@section('title', 'Jadwal Ketersediaan')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Penugasan lebih merata</p>
    <h1>Jadwal Ketersediaan</h1>
    <p class="dashboard-intro-copy">{{ $technician->name }} · {{ $activeWorkOrders }} pekerjaan aktif saat ini.</p>
</section>
@php($days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'])
@php($availabilityByDay = $technician->availabilities->keyBy('weekday'))
<div class="card border-0 shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'admin.technicians.availability.update' : 'teknisi.availability.update', auth()->user()->isSuperAdmin() ? $technician : []) }}">
        @csrf @method('PUT')
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Hari</th><th>Tersedia</th><th>Mulai</th><th>Selesai</th><th>Kapasitas tugas</th></tr></thead>
            <tbody>
            @foreach($days as $weekday => $day)
                @php($schedule = $availabilityByDay->get($weekday))
                <tr>
                    <td>{{ $day }}</td>
                    <td><input type="checkbox" name="availability[{{ $weekday }}][is_available]" value="1" @checked($schedule?->is_available ?? ! in_array($weekday, [0, 6], true)) aria-label="Tersedia hari {{ $day }}"></td>
                    <td><input class="form-control" type="time" name="availability[{{ $weekday }}][available_from]" value="{{ $schedule?->available_from }}"></td>
                    <td><input class="form-control" type="time" name="availability[{{ $weekday }}][available_until]" value="{{ $schedule?->available_until }}"></td>
                    <td><input class="form-control" type="number" name="availability[{{ $weekday }}][daily_capacity]" min="0" max="30" value="{{ $schedule?->daily_capacity ?? 5 }}" required></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <button class="btn btn-primary">Simpan jadwal</button>
    </form>
</div></div>
@endsection
