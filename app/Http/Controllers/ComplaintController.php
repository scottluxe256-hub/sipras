<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\Facility;
use App\Models\Notification;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\EmailNotifier;
use App\Services\SchoolLocationVerifier;
use App\Support\PrivateFilePath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:menunggu,diverifikasi,diproses,selesai,ditolak'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
            'prioritas' => ['nullable', 'in:rendah,sedang,tinggi'],
            'teknisi_id' => ['nullable', 'integer', 'exists:users,id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $complaints = Complaint::with(['user', 'category', 'facility'])
            ->when(! $user->isSuperAdmin() && ! $user->isComplaintAdmin() && ! $user->isGuru(), fn ($query) => $query->where('user_id', $user->id))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('judul', 'like', '%'.$search.'%')
                        ->orWhere('nomor', 'like', '%'.$search.'%')
                        ->orWhere('lokasi', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['kategori_id'] ?? null, fn ($query, int $categoryId) => $query->where('kategori_id', $categoryId))
            ->when($filters['prioritas'] ?? null, fn ($query, string $priority) => $query->where('prioritas', $priority))
            ->when($filters['teknisi_id'] ?? null, fn ($query, int $technicianId) => $query->where('technician_id', $technicianId))
            ->when($filters['dari'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['sampai'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->orderBy('nama')->get(['id', 'nama']);
        $technicians = User::query()->where('role', 'teknisi')->orderBy('name')->get(['id', 'name']);

        return view('complaints.index', compact('complaints', 'filters', 'categories', 'technicians'));
    }

    public function create(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user?->isUser() || $user?->isGuru() || $user?->isSuperAdmin(), 403);

        $categories = Category::all();
        $facilities = Facility::all();
        $selectedFacility = $request->integer('sarana_id') > 0
            ? Facility::find($request->integer('sarana_id'))
            : null;
        $layout = $user->isSuperAdmin() ? 'layouts.admin' : ($user->isGuru() ? 'layouts.guru' : 'layouts.user');
        $routePrefix = $user->isSuperAdmin() ? 'admin' : ($user->isGuru() ? 'guru' : 'user');

        return view('user.complaints.create', compact('categories', 'facilities', 'layout', 'routePrefix', 'selectedFacility'));
    }

    public function store(Request $request, SchoolLocationVerifier $locationVerifier, EmailNotifier $email): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->isUser() || $user?->isGuru() || $user?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'kategori_id' => ['required', 'exists:kategoris,id'],
            'sarana_id' => ['nullable', 'exists:saranas,id'],
            'judul' => ['required', 'string', 'max:150'],
            'lokasi' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'prioritas' => ['required', 'in:rendah,sedang,tinggi'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:20480'],
            'duplicate_confirmed' => ['nullable', 'boolean'],
            'latitude' => ['nullable', 'required_with:longitude,location_accuracy_meters', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude,location_accuracy_meters', 'numeric', 'between:-180,180'],
            'location_accuracy_meters' => ['nullable', 'required_with:latitude,longitude', 'numeric', 'min:0', 'max:100000'],
        ]);

        $duplicate = $this->findPossibleDuplicate($validated);
        if ($duplicate !== null && ! ($validated['duplicate_confirmed'] ?? false)) {
            return back()
                ->withInput($request->except(['foto', 'attachments']))
                ->with('duplicate_candidates', [['nomor' => $duplicate->nomor]]);
        }

        $validated['user_id'] = Auth::id();
        $validated['status'] = 'menunggu';
        $validated['nomor'] = 'SP-'.Str::uuid();
        $uploadedPaths = [];
        $photoPath = $request->file('foto')->store('complaints', 'local');

        if ($photoPath === false) {
            throw new RuntimeException('Foto bukti pengaduan gagal disimpan.');
        }
        $uploadedPaths[] = $photoPath;

        $attachments = [];
        try {
            foreach ($request->file('attachments', []) as $attachment) {
                $path = $attachment->store('complaints/attachments', 'local');
                if (! is_string($path)) {
                    throw new RuntimeException('Lampiran pengaduan gagal disimpan.');
                }
                $uploadedPaths[] = $path;
                $attachments[] = [
                    'uploaded_by' => Auth::id(),
                    'path' => $path,
                    'mime_type' => $attachment->getMimeType() ?? 'application/octet-stream',
                    'size' => $attachment->getSize(),
                ];
            }
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $uploadedPath) {
                if (! Storage::disk('local')->delete($uploadedPath)) {
                    report(new RuntimeException('Uploaded complaint file could not be removed after another upload failed.'));
                }
            }

            throw $exception;
        }

        $validated['foto'] = $photoPath;
        unset($validated['attachments'], $validated['duplicate_confirmed']);
        $validated['duplicate_of'] = $duplicate?->id;

        try {
            $complaint = DB::transaction(function () use ($validated, $attachments): Complaint {
                $complaint = Complaint::create($validated);
                $complaint->update([
                    'nomor' => sprintf('SP-%s-%06d', $complaint->created_at->format('Ym'), $complaint->id),
                ]);
                foreach ($attachments as $attachment) {
                    $complaint->attachments()->create($attachment);
                }

                return $complaint;
            });
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $uploadedPath) {
                if (! Storage::disk('local')->delete($uploadedPath)) {
                    report(new RuntimeException('Uploaded complaint file could not be removed after persistence failed.'));
                }
            }

            throw $exception;
        }

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Membuat pengaduan',
            'referensi' => $complaint->id,
        ]);

        Notification::create([
            'user_id' => Auth::id(),
            'complaint_id' => $complaint->id,
            'judul' => 'Pengaduan baru',
            'pesan' => 'Pengaduan Anda telah dikirim dan menunggu penanganan.',
        ]);
        $email->send($user, 'Pengaduan '.$complaint->nomor.' diterima', 'Pengaduan Anda dengan nomor '.$complaint->nomor.' telah diterima dan menunggu verifikasi petugas.');

        User::whereIn('role', ['admin', 'super_admin', 'admin_pengaduan', 'teknisi'])
            ->where('status', 'aktif')
            ->each(function (User $staff) use ($complaint, $email): void {
                Notification::create([
                    'user_id' => $staff->id,
                    'complaint_id' => $complaint->id,
                    'judul' => 'Pengaduan baru',
                    'pesan' => 'Pengaduan '.$complaint->nomor.' menunggu pemeriksaan.',
                ]);
                $email->send($staff, 'Pengaduan baru '.$complaint->nomor, 'Ada pengaduan baru '.$complaint->nomor.' yang menunggu pemeriksaan.');
            });

        $routePrefix = $user->isSuperAdmin() ? 'admin' : ($user->isGuru() ? 'guru' : 'user');

        return redirect()->route($routePrefix.'.complaints.index')->with('success', 'Pengaduan berhasil dikirim.');
    }

    public function edit(Complaint $complaint): View
    {
        $this->authorizeOwnEditable($complaint);

        $categories = Category::query()->orderBy('nama')->get();
        $facilities = Facility::query()->orderBy('nama')->get();

        return view('user.complaints.edit', compact('complaint', 'categories', 'facilities'));
    }

    public function updateOwn(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorizeOwnEditable($complaint);

        $validated = $request->validate([
            'kategori_id' => ['required', 'exists:kategoris,id'],
            'sarana_id' => ['nullable', 'exists:saranas,id'],
            'judul' => ['required', 'string', 'max:150'],
            'lokasi' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'prioritas' => ['required', 'in:rendah,sedang,tinggi'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        if ($request->hasFile('foto')) {
            $photoPath = $request->file('foto')->store('complaints', 'local');

            if (! is_string($photoPath)) {
                throw new RuntimeException('Foto bukti pengaduan gagal disimpan.');
            }

            $validated['foto'] = $photoPath;
        }

        $complaint->update($validated);
        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Mengubah pengaduan',
            'referensi' => $complaint->id,
        ]);

        return redirect()->route('user.complaints.show', $complaint)->with('success', 'Pengaduan berhasil diperbarui.');
    }

    public function cancel(Complaint $complaint): RedirectResponse
    {
        $this->authorizeOwnEditable($complaint);

        $nomor = $complaint->nomor;
        $complaint->delete();
        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Membatalkan pengaduan '.$nomor,
            'referensi' => null,
        ]);

        return redirect()->route('user.complaints.index')->with('success', 'Pengaduan '.$nomor.' dibatalkan.');
    }

    public function show(Complaint $complaint): View
    {
        $user = Auth::user();
        $canManageTechnician = $user?->isSuperAdmin() || $user?->isComplaintAdmin();

        abort_unless(
            $canManageTechnician
                || $user?->isGuru()
                || $complaint->user_id === $user?->id
                || ($user?->isTechnician() && (int) $complaint->technician_id === (int) $user->id),
            404,
        );

        $complaint->load([
            'user',
            'category',
            'facility',
            'technician:id,name,phone,email,position',
            'updates.user',
            'rating',
            'attachments',
        ]);
        $technicians = $canManageTechnician
            ? User::query()->where('role', 'teknisi')->where('status', 'aktif')->orderBy('name')->get()
            : collect();
        $routePrefix = $user?->isGuru() ? 'guru' : ($user?->isComplaintAdmin() ? 'complaint-admin' : 'admin');

        return view('complaints.show', compact('complaint', 'canManageTechnician', 'technicians', 'routePrefix'));
    }

    public function photo(Complaint $complaint): BinaryFileResponse
    {
        $user = Auth::user();
        abort_unless(
            $user instanceof User
                && ($user->isSuperAdmin()
                    || $user->isComplaintAdmin()
                    || $user->isGuru()
                    || $complaint->user_id === $user->id
                    || ($user->isTechnician() && (int) $complaint->technician_id === (int) $user->id)),
            404,
        );
        abort_unless(filled($complaint->foto), 404);
        abort_unless(PrivateFilePath::isSafe($complaint->foto), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($complaint->foto), 404);

        return response()->file($disk->path($complaint->foto));
    }

    public function afterPhoto(Complaint $complaint): BinaryFileResponse
    {
        $user = Auth::user();
        abort_unless(
            $user instanceof User
                && ($user->isSuperAdmin()
                    || $user->isComplaintAdmin()
                    || $user->isGuru()
                    || $complaint->user_id === $user->id
                    || ($user->isTechnician() && (int) $complaint->technician_id === (int) $user->id)),
            404,
        );
        abort_unless(filled($complaint->foto_setelah), 404);
        abort_unless(PrivateFilePath::isSafe($complaint->foto_setelah), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($complaint->foto_setelah), 404);

        return response()->file($disk->path($complaint->foto_setelah));
    }

    public function attachment(ComplaintAttachment $attachment): BinaryFileResponse
    {
        $attachment->loadMissing('complaint');
        $user = Auth::user();
        $complaint = $attachment->complaint;
        abort_unless(
            $user instanceof User
                && ($user->isSuperAdmin()
                    || $user->isComplaintAdmin()
                    || $user->isGuru()
                    || $complaint->user_id === $user->id
                    || ($user->isTechnician() && (int) $complaint->technician_id === (int) $user->id)),
            404,
        );
        abort_unless(PrivateFilePath::isSafe($attachment->path), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->path), 404);

        return response()->file($disk->path($attachment->path));
    }

    public function confirmCompletion(Complaint $complaint): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user !== null && ($user->isUser() || $user->isGuru()), 403);
        abort_unless((int) $complaint->user_id === (int) $user->id, 404);
        abort_unless($complaint->status === 'selesai', 409, 'Pekerjaan belum dilaporkan selesai.');

        DB::transaction(function () use ($complaint, $user): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($lockedComplaint->status === 'selesai', 409, 'Status pekerjaan sudah berubah.');
            abort_if($lockedComplaint->completion_confirmed_at !== null, 409, 'Penyelesaian sudah dikonfirmasi.');
            $lockedComplaint->update(['completion_confirmed_at' => now()]);
            $lockedComplaint->updates()->create([
                'user_id' => $user->id,
                'status' => 'selesai',
                'isi' => 'Pelapor mengonfirmasi pekerjaan telah selesai.',
            ]);
            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => 'Mengonfirmasi penyelesaian pengaduan',
                'referensi' => $lockedComplaint->id,
            ]);
        });

        return back()->with('success', 'Penyelesaian pekerjaan berhasil dikonfirmasi.');
    }

    public function reopen(Request $request, Complaint $complaint): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user !== null && ($user->isUser() || $user->isGuru()), 403);
        abort_unless((int) $complaint->user_id === (int) $user->id, 404);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        DB::transaction(function () use ($complaint, $user, $validated): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            $reopenWindowDays = (int) config('services.sipras.reopen_window_days', 30);
            abort_unless(
                $lockedComplaint->status === 'selesai'
                    && $lockedComplaint->completed_at !== null
                    && $lockedComplaint->completed_at->greaterThanOrEqualTo(now()->subDays($reopenWindowDays)),
                409,
                'Pengaduan hanya dapat dibuka kembali maksimal '.$reopenWindowDays.' hari setelah selesai.',
            );
            $lockedComplaint->update([
                'status' => 'diproses',
                'completion_confirmed_at' => null,
                'reopened_at' => now(),
                'reopened_count' => $lockedComplaint->reopened_count + 1,
                'completed_at' => null,
                'sla_deadline' => now()->addHours($lockedComplaint->slaHours()),
                'sla_breached_at' => null,
                'sla_escalated_at' => null,
                'sla_reminded_at' => null,
            ]);
            $lockedComplaint->workOrder()->update(['status_kerja' => 'diproses']);
            $lockedComplaint->updates()->create([
                'user_id' => $user->id,
                'status' => 'diproses',
                'isi' => 'Pengaduan dibuka kembali oleh pelapor: '.$validated['reason'],
            ]);
            User::query()
                ->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan'])
                ->where('status', 'aktif')
                ->each(fn (User $staff) => Notification::create([
                    'user_id' => $staff->id,
                    'complaint_id' => $lockedComplaint->id,
                    'judul' => 'Pengaduan dibuka kembali',
                    'pesan' => 'Pelapor membuka kembali pengaduan '.$lockedComplaint->nomor.'.',
                ]));
            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => 'Membuka kembali pengaduan',
                'referensi' => $lockedComplaint->id,
            ]);
        });

        return back()->with('success', 'Pengaduan dibuka kembali untuk ditindaklanjuti.');
    }

    public function rate(Request $request, Complaint $complaint): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && ($user->isUser() || $user->isGuru()), 403);
        abort_unless((int) $complaint->user_id === (int) $user->id, 404);
        abort_unless($complaint->status === 'selesai', 409, 'Pengaduan hanya dapat diberi penilaian setelah selesai.');
        abort_unless($complaint->completion_confirmed_at !== null, 409, 'Konfirmasi penyelesaian terlebih dahulu sebelum memberi penilaian.');

        $validated = $request->validate([
            'stars' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);
        abort_if($complaint->rating()->exists(), 409, 'Pengaduan ini sudah diberi penilaian.');

        $complaint->rating()->create([
            'user_id' => $user->id,
            'stars' => $validated['stars'],
            'feedback' => $validated['feedback'] ?? null,
        ]);

        Activity::create([
            'user_id' => $user->id,
            'aktivitas' => 'Memberi penilaian kepuasan untuk pengaduan',
            'referensi' => $complaint->id,
        ]);

        return back()->with('success', 'Terima kasih atas penilaian Anda.');
    }

    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin(), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:menunggu,diverifikasi,diproses,selesai,ditolak'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($complaint, $validated): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            $status = $validated['status'];
            $allowedStatuses = match ($lockedComplaint->status) {
                'menunggu' => ['diverifikasi', 'ditolak'],
                'diverifikasi' => ['diverifikasi', 'diproses', 'ditolak'],
                'diproses' => ['diproses', 'selesai', 'ditolak'],
                'selesai', 'ditolak' => [],
            };
            if (! in_array($status, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Transisi status pengaduan tidak sesuai alur penanganan.',
                ]);
            }
            $statusLabel = match ($status) {
                'menunggu' => 'Menunggu',
                'diverifikasi' => 'Diverifikasi',
                'diproses' => 'Diproses',
                'selesai' => 'Selesai',
                'ditolak' => 'Ditolak',
            };

            $lockedComplaint->update([
                'status' => $status,
                'completed_at' => $status === 'selesai' ? ($lockedComplaint->completed_at ?? now()) : null,
            ]);

            $workOrder = WorkOrder::query()
                ->where('pengaduan_id', $lockedComplaint->id)
                ->lockForUpdate()
                ->first();

            if ($workOrder !== null) {
                $workOrderStatus = match ($status) {
                    'menunggu', 'diverifikasi' => $workOrder->teknisi_id ? 'ditugaskan' : 'menunggu_penugasan',
                    'diproses', 'selesai', 'ditolak' => $status,
                };
                $workOrder->update(['status_kerja' => $workOrderStatus]);
            }

            $lockedComplaint->updates()->create([
                'user_id' => Auth::id(),
                'status' => $status,
                'isi' => ($validated['description'] ?? null) ?: 'Status pengaduan diubah menjadi '.$statusLabel.'.',
            ]);

            Notification::create([
                'user_id' => $lockedComplaint->user_id,
                'complaint_id' => $lockedComplaint->id,
                'judul' => 'Status pengaduan diperbarui',
                'pesan' => 'Pengaduan '.$lockedComplaint->nomor.' sekarang berstatus '.$statusLabel.'.',
            ]);

            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Mengubah status pengaduan',
                'referensi' => $lockedComplaint->id,
            ]);
        });

        return back()->with('success', 'Status pengaduan berhasil diperbarui.');
    }

    public function storeResponse(Request $request, Complaint $complaint): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin() || Auth::user()?->isGuru(), 403);

        $request->validate([
            'isi' => ['required', 'string'],
        ]);

        $complaint->updates()->create([
            'user_id' => Auth::id(),
            'status' => $complaint->status,
            'isi' => $request->isi,
        ]);

        $complaint->update(['response' => $request->isi]);

        Notification::create([
            'user_id' => $complaint->user_id,
            'complaint_id' => $complaint->id,
            'judul' => 'Tanggapan baru',
            'pesan' => $request->isi,
        ]);

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Mengirim tanggapan pengaduan',
            'referensi' => $complaint->id,
        ]);

        return back()->with('success', 'Tanggapan berhasil dikirim.');
    }

    public function destroy(Complaint $complaint): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->isSuperAdmin() || $user?->isComplaintAdmin(), 403);

        $paths = collect([
            $complaint->foto,
            $complaint->foto_setelah,
            ...$complaint->attachments()->pluck('path')->all(),
        ])->filter(fn (?string $path): bool => filled($path))->unique()->values();

        DB::transaction(function () use ($complaint): void {
            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Menghapus pengaduan',
                'referensi' => $complaint->id,
            ]);

            $complaint->delete();
        });

        foreach ($paths as $path) {
            if (! PrivateFilePath::isSafe($path)) {
                report(new RuntimeException('Unsafe complaint file path was not deleted after complaint removal.'));

                continue;
            }

            $disk = Storage::disk('local');

            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('Complaint file could not be removed after complaint deletion.');
            }
        }

        return back()->with('success', 'Pengaduan berhasil dihapus.');
    }

    private function authorizeOwnEditable(Complaint $complaint): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->isUser(), 403);
        abort_unless((int) $complaint->user_id === (int) $user->id, 404);
        abort_unless($complaint->status === 'menunggu', 403);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function findPossibleDuplicate(array $validated): ?Complaint
    {
        $query = Complaint::query()
            ->whereIn('status', ['menunggu', 'diverifikasi', 'diproses'])
            ->where('created_at', '>=', now()->subDays(30))
            ->whereRaw('LOWER(judul) = ?', [mb_strtolower(trim((string) $validated['judul']))]);

        if (filled($validated['sarana_id'] ?? null)) {
            $query->where('sarana_id', $validated['sarana_id']);
        } else {
            $query->whereNull('sarana_id')
                ->whereRaw('LOWER(lokasi) = ?', [mb_strtolower(trim((string) $validated['lokasi']))]);
        }

        return $query->latest()->first();
    }
}
