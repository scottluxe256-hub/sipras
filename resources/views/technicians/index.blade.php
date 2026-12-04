@extends($layout)

@section('title', 'Tim Teknisi')

@section('content')
<section class="dashboard-intro mb-4" aria-labelledby="technicians-title">
    <div>
        <p class="dashboard-eyebrow mb-2">Penanganan sarana sekolah</p>
        <h1 id="technicians-title">Tim Teknisi</h1>
        <p class="dashboard-intro-copy mb-0">
            @if ($canManageTechnicians)
                Kelola akun teknisi dan pantau penugasan dalam satu halaman.
            @else
                Lihat kontak teknisi aktif.
            @endif
        </p>
    </div>
</section>

@if ($canManageTechnicians)
<section class="mb-4" aria-label="Ringkasan penugasan teknisi">
    <div class="row row-cols-1 row-cols-sm-3 g-3">
        @foreach ([['Tugas berjalan', $assignmentStats['menunggu'], 'fa-screwdriver-wrench'], ['Belum ditugaskan', $assignmentStats['belumDitugaskan'], 'fa-inbox'], ['Perbaikan selesai', $assignmentStats['selesai'], 'fa-circle-check']] as [$label, $value, $icon])
            <div class="col">
                <article class="card dashboard-stat h-100">
                    <div class="card-body">
                        <div class="dashboard-stat-icon" aria-hidden="true"><i class="fa-solid {{ $icon }}"></i></div>
                        <div class="dashboard-stat-label">{{ $label }}</div>
                        <div class="dashboard-stat-value">{{ $value }}</div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
</section>
@endif
@if ($canManageTechnicians)
<section class="card shadow-sm border-0 mb-4" aria-labelledby="technician-assignment-title">
    <div class="card-header">
        <h2 class="h5 mb-1" id="technician-assignment-title">Antrean Penugasan Teknisi</h2>
        <p class="small text-muted mb-0">
            Tugaskan laporan terverifikasi ke anggota teknisi yang aktif.
        </p>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Pengaduan</th><th>Pelapor</th><th>Teknisi</th><th>Penugasan</th></tr>
            </thead>
            <tbody>
                @forelse ($availableComplaints as $complaint)
                    <tr>
                        <td>
                            <a href="{{ route('complaints.show', $complaint) }}"><strong>{{ $complaint->judul }}</strong></a>
                            <span class="d-block small text-muted">{{ $complaint->nomor }} · {{ $complaint->statusLabel() }}</span>
                        </td>
                        <td>{{ $complaint->user->name ?? '-' }}</td>
                        <td>{{ $complaint->technician->name ?? 'Belum ditugaskan' }}</td>
                        <td>
                            <form method="POST" action="{{ route($routePrefix.'.complaints.technician', $complaint) }}" class="d-flex flex-wrap gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="technician_id" class="form-select form-select-sm" aria-label="Pilih teknisi untuk {{ $complaint->nomor }}" required>
                                    <option value="">Pilih teknisi aktif</option>
                                    @foreach ($assignableTechnicians as $technicianOption)
                                        <option value="{{ $technicianOption->id }}" @selected((int) $complaint->technician_id === (int) $technicianOption->id)>{{ $technicianOption->name }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-dark" type="submit" @disabled($assignableTechnicians->isEmpty())>
                                    {{ $complaint->technician_id ? 'Perbarui tugas' : 'Tugaskan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada pengaduan yang menunggu penugasan teknisi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($availableComplaints->hasPages())
        <div class="p-3">{{ $availableComplaints->links() }}</div>
    @endif
</section>
@endif

<div class="row g-4">
    @if ($canManageTechnicians)
        <div class="col-xl-4">
            <section class="card shadow-sm border-0 h-100" aria-labelledby="create-technician-title">
            <div class="card-header"><h2 class="h5 mb-0" id="create-technician-title">Tambah Teknisi</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route($routePrefix.'.technicians.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="technician-name" class="form-label">Nama</label>
                        <input id="technician-name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="255" autocomplete="name">
                        @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="technician-email" class="form-label">Email login</label>
                        <input id="technician-email" type="email" name="email" class="form-control" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
                        @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="technician-phone" class="form-label">Nomor kontak</label>
                    <input id="technician-phone" type="tel" name="phone" class="form-control" value="{{ old('phone') }}" required inputmode="numeric" pattern="[0-9]{10,13}" minlength="10" maxlength="13" autocomplete="tel">
                        @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="technician-position" class="form-label">Bidang tugas</label>
                        <input id="technician-position" name="position" class="form-control" value="{{ old('position', 'Teknisi Sarana dan Prasarana') }}" maxlength="100">
                        @error('position')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="technician-password" class="form-label">Password awal</label>
                        <input id="technician-password" type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                        @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="technician-password-confirmation" class="form-label">Ulangi password</label>
                        <input id="technician-password-confirmation" type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <button class="btn btn-dark" type="submit"><i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>Buat akun teknisi</button>
                </form>
            </div>
            </section>
        </div>
    @endif

    <div class="{{ $canManageTechnicians ? 'col-xl-8' : 'col-12' }}">
        <section class="card shadow-sm border-0" aria-labelledby="technician-list-title">
            <div class="card-header d-flex justify-content-between align-items-center gap-3">
                <h2 class="h5 mb-0" id="technician-list-title">Kontak dan Beban Tugas</h2>
                <span class="small text-muted">{{ $technicians->total() }} teknisi terdaftar</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Nama</th><th>Peran</th><th>Bidang tugas</th><th>Kontak</th><th>Jumlah tugas</th>@if ($canManageTechnicians)<th>Aksi</th>@endif</tr></thead>
                    <tbody>
                        @forelse ($technicians as $technician)
                            <tr>
                                <td><strong>{{ $technician->name }}</strong><span class="d-block small text-muted">{{ $technician->email }}</span></td>
                                <td>Teknisi</td>
                                <td>{{ $technician->position ?: 'Teknisi Sarana dan Prasarana' }}</td>
                                <td>
                                    @if ($technician->phone)
                                        <a href="tel:{{ $technician->phone }}">{{ $technician->phone }}</a>
                                    @else
                                        <span class="text-muted">Belum diisi</span>
                                    @endif
                                </td>
                                <td>{{ $technician->assigned_complaints_count }}<span class="d-block small text-muted">{{ ucfirst($technician->status ?? 'aktif') }}</span></td>
                                @if ($canManageTechnicians)
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.technicians.dashboard', $technician) }}">Pantau dashboard</a>
                                            <form method="POST" action="{{ route('impersonate', $technician) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-info" type="submit">Masuk sebagai teknisi</button>
                                            </form>
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.technicians.report.pdf', $technician) }}">Unduh laporan PDF</a>
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.technicians.edit', $technician) }}">Edit</a>
                                            <form method="POST" action="{{ route('admin.technicians.toggle-status', $technician) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary" type="submit">{{ $technician->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.technicians.destroy', $technician) }}" onsubmit="return confirm('Hapus akun teknisi ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManageTechnicians ? 6 : 5 }}" class="text-center text-muted py-4">Belum ada teknisi yang terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($technicians->hasPages())
                <div class="p-3">{{ $technicians->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
<div>
    <!-- People find pleasure in different ways. I find it in keeping my mind clear. - Marcus Aurelius -->
</div>
