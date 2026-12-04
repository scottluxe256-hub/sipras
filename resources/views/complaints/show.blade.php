@extends(auth()->user()->isGuru() ? 'layouts.guru' : (auth()->user()->isSuperAdmin() || auth()->user()->isComplaintAdmin() ? 'layouts.admin' : (auth()->user()->isTechnician() ? 'layouts.technician' : 'layouts.user')))

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Detail Pengaduan</h4>
        <span class="badge bg-warning text-dark">{{ $complaint->statusLabel() }}</span>
    </div>
    <div class="card-body">
        @if ($complaint->status === 'ditolak')
            <div class="alert alert-danger" role="status">Pengaduan ini ditolak. Lihat riwayat tanggapan di bawah untuk detailnya.</div>
        @else
            @php($currentStep = match ($complaint->status) { 'menunggu' => 1, 'diverifikasi' => 2, 'diproses' => 3, 'selesai' => 4, default => 1 })
            <section class="mb-4" aria-label="Tahapan pengaduan">
                <div class="row row-cols-2 row-cols-md-4 g-2">
                    @foreach (['Menunggu verifikasi', 'Diverifikasi', 'Perbaikan', 'Selesai'] as $stepIndex => $stepLabel)
                        <div class="col">
                            <div class="border rounded p-2 h-100 {{ $currentStep >= $stepIndex + 1 ? 'border-primary bg-light' : 'text-muted' }}" @if ($currentStep === $stepIndex + 1) aria-current="step" @endif>
                                <span class="badge {{ $currentStep >= $stepIndex + 1 ? 'text-bg-primary' : 'text-bg-secondary' }}">{{ $stepIndex + 1 }}</span>
                                <span class="small">{{ $stepLabel }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
        <div class="row g-3">
            <div class="col-md-6"><strong>Nomor:</strong> {{ $complaint->nomor }}</div>
            <div class="col-md-6"><strong>Judul:</strong> {{ $complaint->judul }}</div>
            <div class="col-md-6"><strong>Pelapor:</strong> {{ $complaint->user->name ?? '-' }}</div>
            <div class="col-md-6"><strong>Kategori:</strong> {{ $complaint->category->nama ?? '-' }}</div>
            <div class="col-md-6"><strong>Lokasi:</strong> {{ $complaint->lokasi }}</div>
            <div class="col-md-6"><strong>Prioritas:</strong> {{ $complaint->prioritas }}</div>
            @if ($complaint->duplicate_of)
                <div class="col-12"><strong>Pengaduan terkait:</strong> {{ $complaint->duplicateOf?->nomor }}</div>
            @endif
            @if ($complaint->sla_deadline)
                <div class="col-md-6"><strong>Batas SLA:</strong> {{ $complaint->sla_deadline->format('d-m-Y H:i') }}
                    <span class="badge {{ $complaint->isSlaOverdue() ? 'text-bg-danger' : 'text-bg-info' }}">{{ $complaint->isSlaOverdue() ? 'Terlewati' : 'Sisa '.$complaint->sla_deadline->locale('id')->diffForHumans() }}</span>
                </div>
            @endif
            <div class="col-12"><strong>Deskripsi:</strong><br>{{ $complaint->deskripsi }}</div>
            @if ($complaint->foto)
                <div class="col-12">
                    <strong>Foto bukti:</strong>
                    <div class="mt-2"><a href="{{ route('complaints.photo', $complaint) }}" target="_blank" rel="noopener">Lihat foto bukti</a></div>
                    <img src="{{ route('complaints.photo', $complaint) }}" alt="Foto bukti pengaduan {{ $complaint->nomor }}" class="img-fluid rounded mt-2" style="max-height: 360px">
                </div>
            @endif
            @if ($complaint->foto_setelah)
                <div class="col-12">
                    <strong>Foto setelah perbaikan:</strong>
                    <div class="mt-2"><a href="{{ route('complaints.after-photo', $complaint) }}" target="_blank" rel="noopener">Lihat bukti hasil perbaikan</a></div>
                    <img src="{{ route('complaints.after-photo', $complaint) }}" alt="Foto hasil perbaikan {{ $complaint->nomor }}" class="img-fluid rounded mt-2" style="max-height: 360px">
                </div>
            @endif
            @if ($complaint->attachments->isNotEmpty())
                <div class="col-12">
                    <strong>Lampiran tambahan:</strong>
                    <ul class="list-group mt-2">
                        @foreach ($complaint->attachments as $attachment)
                            <li class="list-group-item"><a href="{{ route('complaints.attachments.show', $attachment) }}" target="_blank" rel="noopener">{{ str_starts_with($attachment->mime_type, 'video/') ? 'Buka video' : 'Buka foto' }} · {{ number_format($attachment->size / 1024, 0) }} KB</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($complaint->workOrder && (Auth::user()->isSuperAdmin() || Auth::user()->isComplaintAdmin() || (Auth::user()->isTechnician() && (int) $complaint->technician_id === (int) Auth::id())))
                <div class="col-12 d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-outline-dark" href="{{ route(Auth::user()->isTechnician() ? 'teknisi.work-orders.print' : (Auth::user()->isComplaintAdmin() ? 'complaint-admin.work-orders.print' : 'admin.work-orders.print'), $complaint->workOrder) }}" target="_blank">Print Work Order</a>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route(Auth::user()->isTechnician() ? 'teknisi.work-orders.pdf' : (Auth::user()->isComplaintAdmin() ? 'complaint-admin.work-orders.pdf' : 'admin.work-orders.pdf'), $complaint->workOrder) }}">Unduh Work Order PDF</a>
                </div>
            @endif
            @if ($canManageTechnician)
                <div class="col-12">
                    <strong>Teknisi:</strong>
                    @if ($complaint->technician)
                        {{ $complaint->technician->name }}
                        @if ($complaint->technician->phone)
                            · <a href="tel:{{ $complaint->technician->phone }}">{{ $complaint->technician->phone }}</a>
                        @endif
                    @else
                        Belum ditugaskan
                    @endif
                    @if (in_array($complaint->status, ['diverifikasi', 'diproses'], true))
                        <form action="{{ route($routePrefix.'.complaints.technician', $complaint) }}" method="POST" class="row g-2 mt-1 align-items-end">
                            @csrf
                            @method('PATCH')
                            <div class="col-md-8">
                                <label for="technician-assignment" class="form-label">Tugaskan teknisi</label>
                                <select id="technician-assignment" name="technician_id" class="form-select">
                                    <option value="">Belum ditugaskan</option>
                                    @foreach ($technicians as $technician)
                                        <option value="{{ $technician->id }}" @selected((int) $complaint->technician_id === (int) $technician->id)>{{ $technician->name }} · {{ $technician->position ?: 'Teknisi Sarana dan Prasarana' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4"><button class="btn btn-outline-primary" type="submit">Simpan penugasan</button></div>
                        </form>
                    @elseif ($complaint->status === 'menunggu')
                        <div class="text-muted small mt-1">Verifikasi pengaduan terlebih dahulu sebelum menugaskan teknisi.</div>
                    @else
                        <div class="text-muted small mt-1">Penugasan tertutup untuk status ini.</div>
                    @endif
                </div>
            @elseif (Auth::user()->isTechnician())
                <div class="col-12"><strong>Penugasan:</strong> Tugas ini diberikan kepada Anda.</div>
            @endif
        </div>

        <section class="mt-4" aria-labelledby="responses-heading">
            <h5 id="responses-heading">Riwayat Tanggapan</h5>
            <div class="list-group">
                @forelse ($complaint->updates as $update)
                    <article class="list-group-item">
                        <div class="d-flex justify-content-between gap-3">
                            <strong>{{ $update->user->name ?? 'Sistem' }}</strong>
                            <time class="text-muted small" datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->format('d M Y H:i') }}</time>
                        </div>
                        @if ($update->status)
                            <div class="small text-muted">Status: {{ $update->status }}</div>
                        @endif
                        <p class="mb-0 mt-2">{{ $update->isi }}</p>
                    </article>
                @empty
                    <div class="list-group-item text-muted">Belum ada tanggapan.</div>
                @endforelse
            </div>
        </section>

        @if (Auth::user()->isGuru() || Auth::user()->isSuperAdmin() || Auth::user()->isComplaintAdmin())
            <form action="{{ route('complaints.response', $complaint) }}" method="POST" class="mt-4">
                @csrf
                <label for="response-body" class="form-label">Tanggapan Pengaduan</label>
                <textarea id="response-body" name="isi" class="form-control" rows="3" maxlength="5000" required>{{ old('isi') }}</textarea>
                @error('isi')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                <button type="submit" class="btn btn-outline-primary mt-2">Kirim Tanggapan</button>
            </form>
        @endif

        @if ((Auth::user()->isUser() || Auth::user()->isGuru()) && (int) $complaint->user_id === (int) Auth::id() && $complaint->status === 'selesai')
            @if (!$complaint->completion_confirmed_at)
                <form action="{{ route('complaints.confirm-completion', $complaint) }}" method="POST" class="mt-4">
                    @csrf
                    <div class="alert alert-info">Teknisi melaporkan pekerjaan selesai. Periksa bukti perbaikan, lalu konfirmasi.</div>
                    <button class="btn btn-success" type="submit">Konfirmasi pekerjaan selesai</button>
                </form>
            @elseif ($complaint->rating)
                <div class="alert alert-success mt-4">Terima kasih. Anda memberi {{ $complaint->rating->stars }} dari 5 bintang.</div>
                @if ($complaint->rating->feedback)<p>{{ $complaint->rating->feedback }}</p>@endif
            @else
                <form action="{{ route('complaints.rating', $complaint) }}" method="POST" class="mt-4">
                    @csrf
                    <h5>Bagaimana kepuasan Anda?</h5>
                    <label class="form-label" for="rating-stars">Penilaian (1–5 bintang)</label>
                    <select id="rating-stars" class="form-select" name="stars" required>
                        @foreach (range(5, 1) as $stars)
                            <option value="{{ $stars }}">{{ $stars }} bintang</option>
                        @endforeach
                    </select>
                    <label class="form-label mt-2" for="rating-feedback">Ulasan (opsional)</label>
                    <textarea id="rating-feedback" class="form-control" name="feedback" maxlength="2000" rows="3"></textarea>
                    <button class="btn btn-outline-primary mt-2" type="submit">Kirim penilaian</button>
                </form>
            @endif
        @endif
        @if ((Auth::user()->isUser() || Auth::user()->isGuru()) && (int) $complaint->user_id === (int) Auth::id() && $complaint->status === 'selesai' && $complaint->completed_at && $complaint->completed_at->greaterThanOrEqualTo(now()->subDays(30)))
            <form action="{{ route('complaints.reopen', $complaint) }}" method="POST" class="mt-3">
                @csrf
                <label class="form-label" for="reopen-reason">Masalah masih ada atau berulang?</label>
                <textarea id="reopen-reason" name="reason" class="form-control" rows="2" maxlength="2000" required placeholder="Jelaskan mengapa pekerjaan perlu ditindaklanjuti kembali"></textarea>
                <button class="btn btn-outline-danger mt-2" type="submit">Buka kembali pengaduan</button>
            </form>
        @endif

        @if (Auth::user()->isGuru() || Auth::user()->isSuperAdmin() || Auth::user()->isComplaintAdmin())
            <form action="{{ route('complaints.updateStatus', $complaint) }}" method="POST" class="mt-4">
                @csrf
                @method('PUT')
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Ubah Status</label>
                        <select name="status" class="form-select">
                            <option value="menunggu" {{ $complaint->status == 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                            <option value="diverifikasi" {{ $complaint->status == 'diverifikasi' ? 'selected' : '' }}>Diverifikasi</option>
                            <option value="diproses" {{ $complaint->status == 'diproses' ? 'selected' : '' }}>Diproses</option>
                            <option value="selesai" {{ $complaint->status == 'selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="ditolak" {{ $complaint->status == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Catatan</label>
                        <input type="text" name="description" class="form-control" placeholder="Catatan penanganan">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100">Simpan</button>
                    </div>
                </div>
            </form>
        @endif

        @if (Auth::user()->isUser() && Auth::id() === $complaint->user_id && $complaint->status === 'menunggu')
            <div class="mt-4 d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="{{ route('user.complaints.edit', $complaint) }}">Edit pengaduan</a>
                <form action="{{ route('user.complaints.destroy', $complaint) }}" method="POST" onsubmit="return confirm('Batalkan pengaduan ini? Tindakan ini tidak dapat dibatalkan.');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">Batalkan pengaduan</button>
                </form>
            </div>
        @endif

        @if (Auth::user()->isSuperAdmin())
            <form action="{{ route('admin.complaints.destroy', $complaint) }}" method="POST" class="mt-3" onsubmit="return confirm('Hapus pengaduan ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Hapus Pengaduan</button>
            </form>
        @endif
    </div>
</div>
@endsection
