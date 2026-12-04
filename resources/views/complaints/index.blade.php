@extends(auth()->user()->isGuru() ? 'layouts.guru' : (auth()->user()->isSuperAdmin() || auth()->user()->isComplaintAdmin() ? 'layouts.admin' : 'layouts.user'))

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Daftar Pengaduan</h4>
        @if (auth()->user()->isGuru())
            <a href="{{ route('guru.complaints.create') }}" class="btn btn-primary btn-sm">Kirim Pengaduan</a>
        @elseif (auth()->user()->isUser())
            <a href="{{ route('user.complaints.create') }}" class="btn btn-primary btn-sm">Buat Pengaduan</a>
        @elseif (auth()->user()->isSuperAdmin())
            <a href="{{ route('admin.complaints.create') }}" class="btn btn-primary btn-sm">Buat Pengaduan</a>
        @endif
    </div>
    <form method="GET" action="{{ url()->current() }}" class="row g-2 p-3 border-bottom">
        <div class="col-md-4"><label class="visually-hidden" for="complaint-search">Cari pengaduan</label><input id="complaint-search" type="search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nomor, judul, lokasi, atau pelapor"></div>
        <div class="col-md-2"><label class="visually-hidden" for="complaint-status">Filter status</label><select id="complaint-status" name="status" class="form-select"><option value="">Semua status</option>@foreach (['menunggu' => 'Menunggu', 'diverifikasi' => 'Diverifikasi', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="visually-hidden" for="complaint-category">Kategori</label><select id="complaint-category" name="kategori_id" class="form-select"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((int) ($filters['kategori_id'] ?? 0) === $category->id)>{{ $category->nama }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="visually-hidden" for="complaint-priority">Prioritas</label><select id="complaint-priority" name="prioritas" class="form-select"><option value="">Semua prioritas</option>@foreach(['tinggi', 'sedang', 'rendah'] as $priority)<option value="{{ $priority }}" @selected(($filters['prioritas'] ?? '') === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="visually-hidden" for="complaint-technician">Teknisi</label><select id="complaint-technician" name="teknisi_id" class="form-select"><option value="">Semua teknisi</option>@foreach($technicians as $technician)<option value="{{ $technician->id }}" @selected((int) ($filters['teknisi_id'] ?? 0) === $technician->id)>{{ $technician->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small mb-1" for="complaint-from">Dari tanggal</label><input id="complaint-from" name="dari" type="date" class="form-control" value="{{ $filters['dari'] ?? '' }}"></div>
        <div class="col-md-3"><label class="form-label small mb-1" for="complaint-until">Sampai tanggal</label><input id="complaint-until" name="sampai" type="date" class="form-control" value="{{ $filters['sampai'] ?? '' }}"></div>
        <div class="col-md-6 d-flex gap-2 align-items-end"><button class="btn btn-primary" type="submit">Terapkan filter</button><a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a></div>
    </form>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor</th>
                        <th>Tanggal &amp; Jam</th>
                        <th>Judul</th>
                        <th>Pelapor</th>
                        <th>Status</th>
                        <th>Validasi Lokasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($complaints as $complaint)
                        <tr>
                            <td>{{ $complaint->nomor }}</td>
                            <td class="text-nowrap">{{ $complaint->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }} <span class="text-muted small">WIB</span></td>
                            <td>{{ $complaint->judul }}</td>
                            <td>{{ $complaint->user->name ?? '-' }}</td>
                            <td><span class="badge bg-warning text-dark">{{ $complaint->status }}</span></td>
                            <td>
                                <span class="badge {{ $complaint->location_status === 'inside' ? 'bg-success' : ($complaint->location_status === 'outside' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                    {{ $complaint->locationStatusLabel() }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('complaints.show', $complaint) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $complaints->links() }}</div>
    </div>
</div>
@endsection
