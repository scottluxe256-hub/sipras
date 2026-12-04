<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\Notification;
use App\Models\Rating;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\PrivateFilePath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ApiComplaintController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['menunggu', 'diverifikasi', 'diproses', 'selesai', 'ditolak'])],
            'search' => ['nullable', 'string', 'max:120'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
            'prioritas' => ['nullable', Rule::in(['rendah', 'sedang', 'tinggi'])],
            'teknisi_id' => ['nullable', 'integer', 'exists:users,id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);
        $user = $request->user();
        $complaints = Complaint::query()
            ->with(['user:id,name', 'category:id,nama', 'facility:id,nama', 'technician:id,name'])
            ->when($user->isTechnician(), fn ($query) => $query->where('technician_id', $user->id))
            ->when(
                ! $user->isSuperAdmin() && ! $user->isComplaintAdmin() && ! $user->isGuru() && ! $user->isTechnician(),
                fn ($query) => $query->where('user_id', $user->id),
            )
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($complaintQuery) => $complaintQuery
                    ->where('judul', 'like', '%'.$search.'%')
                    ->orWhere('nomor', 'like', '%'.$search.'%')
                    ->orWhere('lokasi', 'like', '%'.$search.'%'),
            ))
            ->when($filters['kategori_id'] ?? null, fn ($query, int $categoryId) => $query->where('kategori_id', $categoryId))
            ->when($filters['prioritas'] ?? null, fn ($query, string $priority) => $query->where('prioritas', $priority))
            ->when($filters['teknisi_id'] ?? null, fn ($query, int $technicianId) => $query->where('technician_id', $technicianId))
            ->when($filters['dari'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['sampai'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(20);

        $complaints->getCollection()->each(fn (Complaint $complaint) => $this->hidePrivateComplaintData($complaint));

        return response()->json([
            'data' => $complaints->items(),
            'meta' => [
                'current_page' => $complaints->currentPage(),
                'last_page' => $complaints->lastPage(),
                'per_page' => $complaints->perPage(),
                'total' => $complaints->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isUser() || $request->user()->isGuru() || $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'kategori_id' => ['required', 'exists:kategoris,id'],
            'sarana_id' => ['nullable', 'exists:saranas,id'],
            'judul' => ['required', 'string', 'max:150'],
            'lokasi' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:10000'],
            'prioritas' => ['required', Rule::in(['rendah', 'sedang', 'tinggi'])],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:20480'],
            'duplicate_confirmed' => ['nullable', 'boolean'],
        ]);

        $duplicate = $this->findPossibleDuplicate($validated);
        if ($duplicate !== null && ! ($validated['duplicate_confirmed'] ?? false)) {
            return response()->json([
                'message' => 'Ditemukan pengaduan serupa dalam 30 hari terakhir.',
                'duplicate_candidate' => [
                    'id' => $duplicate->id,
                    'nomor' => $duplicate->nomor,
                    'judul' => $duplicate->judul,
                    'status' => $duplicate->status,
                ],
            ], 409);
        }

        $validated['user_id'] = $request->user()->id;
        $validated['status'] = 'menunggu';
        $validated['nomor'] = 'SP-'.Str::uuid();
        $photoPath = $request->file('foto')->store('complaints', 'local');

        if (! is_string($photoPath)) {
            throw new RuntimeException('Foto bukti pengaduan gagal disimpan.');
        }

        $validated['foto'] = $photoPath;
        $uploadedPaths = [$photoPath];
        $attachments = [];
        try {
            foreach ($request->file('attachments', []) as $attachment) {
                $path = $attachment->store('complaints/attachments', 'local');
                if (! is_string($path)) {
                    throw new RuntimeException('Lampiran pengaduan gagal disimpan.');
                }
                $uploadedPaths[] = $path;
                $attachments[] = [
                    'uploaded_by' => $request->user()->id,
                    'path' => $path,
                    'mime_type' => $attachment->getMimeType() ?? 'application/octet-stream',
                    'size' => $attachment->getSize(),
                ];
            }
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    report(new RuntimeException('Uploaded complaint file could not be removed after another upload failed.'));
                }
            }
            throw $exception;
        }
        unset($validated['attachments'], $validated['duplicate_confirmed']);
        $validated['duplicate_of'] = $duplicate?->id;

        try {
            $complaint = DB::transaction(function () use ($validated, $request, $attachments): Complaint {
                $complaint = Complaint::create($validated);
                $complaint->update([
                    'nomor' => sprintf('SP-%s-%06d', $complaint->created_at->format('Ym'), $complaint->id),
                ]);
                foreach ($attachments as $attachment) {
                    $complaint->attachments()->create($attachment);
                }

                Activity::create([
                    'user_id' => $request->user()->id,
                    'aktivitas' => 'Membuat pengaduan',
                    'referensi' => $complaint->id,
                ]);
                Notification::create([
                    'user_id' => $request->user()->id,
                    'complaint_id' => $complaint->id,
                    'judul' => 'Pengaduan baru',
                    'pesan' => 'Pengaduan Anda telah dikirim dan menunggu penanganan.',
                ]);

                User::query()
                    ->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan', 'teknisi'])
                    ->where('status', 'aktif')
                    ->each(fn (User $staff) => Notification::create([
                        'user_id' => $staff->id,
                        'complaint_id' => $complaint->id,
                        'judul' => 'Pengaduan baru',
                        'pesan' => 'Pengaduan '.$complaint->nomor.' menunggu pemeriksaan.',
                    ]));

                return $complaint;
            });
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    report(new RuntimeException('Uploaded complaint file could not be removed after persistence failed.'));
                }
            }

            throw $exception;
        }

        return response()->json([
            'data' => $this->hidePrivateComplaintData(
                $complaint->load(['user:id,name', 'category:id,nama', 'facility:id,nama', 'attachments']),
            ),
        ], 201);
    }

    public function show(Request $request, Complaint $complaint): JsonResponse
    {
        $user = $request->user();
        $canView = $user->isSuperAdmin()
            || $user->isComplaintAdmin()
            || $user->isGuru()
            || (int) $complaint->user_id === (int) $user->id
            || ($user->isTechnician() && (int) $complaint->technician_id === (int) $user->id);

        abort_unless($canView, 404);

        $relations = [
            'user:id,name',
            'category:id,nama',
            'facility:id,nama',
            'technician:id,name',
            'updates.user:id,name,role',
            'rating:id,pengaduan_id,user_id,stars,feedback',
            'attachments:id,pengaduan_id,mime_type,size,created_at',
            'workOrder.sparePartUsages.sparePart:id,code,name,unit',
        ];

        return response()->json([
            'data' => $this->hidePrivateComplaintData($complaint->load($relations)),
        ]);
    }

    public function attachment(Request $request, ComplaintAttachment $attachment): BinaryFileResponse
    {
        $complaint = $attachment->complaint;
        abort_unless($complaint instanceof Complaint, 404);
        $this->authorizeComplaintPhoto($request, $complaint, $attachment->path);

        return response()->file(Storage::disk('local')->path($attachment->path), [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Complaint $complaint): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isComplaintAdmin(), 403);
        $paths = collect([
            $complaint->foto,
            $complaint->foto_setelah,
            ...$complaint->attachments()->pluck('path')->all(),
        ])->filter(fn (?string $path): bool => filled($path))->unique()->values();
        DB::transaction(function () use ($request, $complaint): void {
            Activity::create([
                'user_id' => $request->user()->id,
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
            if (Storage::disk('local')->exists($path) && ! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('Complaint file could not be removed after complaint deletion.');
            }
        }

        return response()->json(['message' => 'Pengaduan berhasil dihapus.']);
    }

    public function photo(Request $request, Complaint $complaint): BinaryFileResponse
    {
        $this->authorizeComplaintPhoto($request, $complaint, $complaint->foto);

        return response()->file(Storage::disk('local')->path($complaint->foto));
    }

    public function afterPhoto(Request $request, Complaint $complaint): BinaryFileResponse
    {
        $this->authorizeComplaintPhoto($request, $complaint, $complaint->foto_setelah);

        return response()->file(Storage::disk('local')->path($complaint->foto_setelah));
    }

    public function confirmCompletion(Request $request, Complaint $complaint): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isUser() || $user->isGuru(), 403);
        abort_unless((int) $complaint->user_id === (int) $user->id, 404);

        DB::transaction(function () use ($complaint, $user): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($lockedComplaint->status === 'selesai', 409, 'Pekerjaan belum dilaporkan selesai.');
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

        return response()->json(['message' => 'Penyelesaian pekerjaan berhasil dikonfirmasi.']);
    }

    public function reopen(Request $request, Complaint $complaint): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isUser() || $user->isGuru(), 403);
        abort_unless((int) $complaint->user_id === (int) $user->id, 404);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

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

        return response()->json(['message' => 'Pengaduan dibuka kembali untuk ditindaklanjuti.']);
    }

    public function rate(Request $request, Complaint $complaint): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isUser() || $user->isGuru(), 403);
        abort_unless((int) $complaint->user_id === (int) $user->id, 404);
        abort_unless($complaint->status === 'selesai', 409, 'Pengaduan hanya dapat diberi penilaian setelah selesai.');
        abort_unless($complaint->completion_confirmed_at !== null, 409, 'Konfirmasi penyelesaian terlebih dahulu sebelum memberi penilaian.');

        $validated = $request->validate([
            'stars' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if($complaint->rating()->exists(), 409, 'Pengaduan ini sudah diberi penilaian.');

        $rating = DB::transaction(function () use ($complaint, $user, $validated): Rating {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($lockedComplaint->status === 'selesai', 409, 'Pengaduan hanya dapat diberi penilaian setelah selesai.');
            abort_unless($lockedComplaint->completion_confirmed_at !== null, 409, 'Konfirmasi penyelesaian terlebih dahulu sebelum memberi penilaian.');
            abort_if($lockedComplaint->rating()->exists(), 409, 'Pengaduan ini sudah diberi penilaian.');

            $rating = $lockedComplaint->rating()->create([
                'user_id' => $user->id,
                'stars' => $validated['stars'],
                'feedback' => $validated['feedback'] ?? null,
            ]);

            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => 'Memberi penilaian kepuasan untuk pengaduan',
                'referensi' => $lockedComplaint->id,
            ]);

            return $rating;
        });

        return response()->json(['data' => $rating], 201);
    }

    public function storeResponse(Request $request, Complaint $complaint): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor->isSuperAdmin() || $actor->isComplaintAdmin() || $actor->isGuru(), 403);

        $validated = $request->validate([
            'isi' => ['required', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($actor, $complaint, $validated): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            $lockedComplaint->updates()->create([
                'user_id' => $actor->id,
                'status' => $lockedComplaint->status,
                'isi' => $validated['isi'],
            ]);
            $lockedComplaint->update(['response' => $validated['isi']]);

            Notification::create([
                'user_id' => $lockedComplaint->user_id,
                'complaint_id' => $lockedComplaint->id,
                'judul' => 'Tanggapan baru',
                'pesan' => $validated['isi'],
            ]);
            Activity::create([
                'user_id' => $actor->id,
                'aktivitas' => 'Mengirim tanggapan pengaduan',
                'referensi' => $lockedComplaint->id,
            ]);
        });

        return response()->json(['message' => 'Tanggapan berhasil dikirim.']);
    }

    public function updateStatus(Request $request, Complaint $complaint): JsonResponse
    {
        $user = $request->user();
        $isAssignedTechnician = $user->isTechnician() && (int) $complaint->technician_id === (int) $user->id;
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin() || $isAssignedTechnician, 403);

        if ($isAssignedTechnician && ! in_array($complaint->status, ['diverifikasi', 'diproses'], true)) {
            return response()->json(['message' => 'Hanya tugas yang sedang berjalan yang dapat diperbarui.'], 409);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in($isAssignedTechnician ? ['diproses', 'selesai'] : ['menunggu', 'diverifikasi', 'diproses', 'selesai', 'ditolak'])],
            'isi' => [$isAssignedTechnician ? 'required' : 'nullable', 'string', 'max:2000'],
            'foto_setelah' => [
                Rule::requiredIf(
                    $isAssignedTechnician
                    && $request->input('status') === 'selesai'
                    && ! filled($complaint->foto_setelah),
                ),
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'tgl_penanganan' => ['nullable', 'date'],
            'rincian_tindakan' => ['nullable', 'string', 'max:5000'],
            'kebutuhan_sparepart' => ['nullable', 'string', 'max:5000'],
        ]);
        $photoPath = null;

        if ($request->hasFile('foto_setelah')) {
            $photoPath = $request->file('foto_setelah')->store('completed-repairs', 'local');

            if (! is_string($photoPath)) {
                throw new RuntimeException('Foto hasil perbaikan gagal disimpan.');
            }
        }

        try {
            $updatedComplaint = DB::transaction(function () use ($complaint, $request, $validated, $photoPath): Complaint {
                $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
                $actor = $request->user();
                $isStillAssignedTechnician = $actor->isTechnician()
                    && (int) $lockedComplaint->technician_id === (int) $actor->id;

                abort_unless(
                    $actor->isSuperAdmin()
                    || $actor->isComplaintAdmin()
                    || $isStillAssignedTechnician,
                    403,
                );

                if ($isStillAssignedTechnician && ! in_array($lockedComplaint->status, ['diverifikasi', 'diproses'], true)) {
                    abort(409, 'Hanya tugas yang sedang berjalan yang dapat diperbarui.');
                }

                $workOrder = WorkOrder::query()
                    ->where('pengaduan_id', $lockedComplaint->id)
                    ->lockForUpdate()
                    ->first();

                if ($isStillAssignedTechnician && $workOrder?->status_kerja === 'butuh_biaya') {
                    abort(409, 'Perintah kerja menunggu proses pengajuan dan pencairan biaya.');
                }

                $status = $validated['status'];
                if (! $isStillAssignedTechnician) {
                    $allowedStatuses = match ($lockedComplaint->status) {
                        'menunggu' => ['diverifikasi', 'ditolak'],
                        'diverifikasi' => ['diverifikasi', 'diproses', 'ditolak'],
                        'diproses' => ['diproses', 'selesai', 'ditolak'],
                        'selesai', 'ditolak' => [],
                    };
                    abort_unless(
                        in_array($status, $allowedStatuses, true),
                        409,
                        'Transisi status pengaduan tidak sesuai alur penanganan.',
                    );
                }
                $message = $validated['isi'] ?? 'Status pengaduan diperbarui menjadi '.$status.'.';
                $isCompleted = $status === 'selesai';

                $lockedComplaint->update([
                    'status' => $status,
                    'foto_setelah' => $photoPath ?? $lockedComplaint->foto_setelah,
                    'completed_at' => $isCompleted ? ($lockedComplaint->completed_at ?? now()) : null,
                ]);

                if ($isStillAssignedTechnician) {
                    WorkOrder::updateOrCreate(
                        ['pengaduan_id' => $lockedComplaint->id],
                        [
                            'teknisi_id' => $actor->id,
                            'tgl_penanganan' => $validated['tgl_penanganan'] ?? now()->toDateString(),
                            'rincian_tindakan' => $validated['rincian_tindakan'] ?? $message,
                            'kebutuhan_sparepart' => $validated['kebutuhan_sparepart'] ?? null,
                            'status_kerja' => $isCompleted ? 'selesai' : 'diproses',
                        ],
                    );
                } elseif ($workOrder !== null) {
                    $workOrderStatus = match ($status) {
                        'menunggu', 'diverifikasi' => $workOrder->teknisi_id ? 'ditugaskan' : 'menunggu_penugasan',
                        'diproses', 'selesai', 'ditolak' => $status,
                    };
                    $workOrder->update(['status_kerja' => $workOrderStatus]);
                }

                $lockedComplaint->updates()->create([
                    'user_id' => $actor->id,
                    'status' => $status,
                    'isi' => $message,
                ]);
                Notification::create([
                    'user_id' => $lockedComplaint->user_id,
                    'complaint_id' => $lockedComplaint->id,
                    'judul' => $isStillAssignedTechnician ? 'Progres perbaikan diperbarui' : 'Status pengaduan diperbarui',
                    'pesan' => $isStillAssignedTechnician
                        ? 'Tugas perbaikan '.$lockedComplaint->nomor.' diperbarui: '.($isCompleted ? 'Selesai.' : 'Sedang diproses.')
                        : 'Pengaduan '.$lockedComplaint->nomor.' sekarang berstatus '.$status.'.',
                ]);

                if ($isCompleted) {
                    User::query()
                        ->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan'])
                        ->where('status', 'aktif')
                        ->each(fn (User $staff) => Notification::create([
                            'user_id' => $staff->id,
                            'complaint_id' => $lockedComplaint->id,
                            'judul' => 'Perbaikan selesai — perlu ditinjau',
                            'pesan' => 'Pengaduan '.$lockedComplaint->nomor.' telah dilaporkan selesai: '.$message,
                        ]));
                }

                Activity::create([
                    'user_id' => $actor->id,
                    'aktivitas' => 'Mengubah status pengaduan',
                    'referensi' => $lockedComplaint->id,
                ]);

                return $lockedComplaint->fresh()->load(['technician:id,name']);
            });
        } catch (Throwable $exception) {
            if (is_string($photoPath) && ! Storage::disk('local')->delete($photoPath)) {
                report(new RuntimeException('Uploaded repair photo could not be removed after the status update failed.'));
            }

            throw $exception;
        }

        return response()->json(['data' => $this->hidePrivateComplaintData($updatedComplaint)]);
    }

    private function hidePrivateComplaintData(Complaint $complaint): Complaint
    {
        $complaint->setAttribute('has_foto', filled($complaint->foto));
        $complaint->setAttribute('has_foto_setelah', filled($complaint->foto_setelah));
        $complaint->setAttribute(
            'can_reopen',
            $complaint->status === 'selesai'
                && $complaint->completed_at !== null
                && $complaint->completed_at->greaterThanOrEqualTo(now()->subDays(30)),
        );
        $complaint->setAttribute(
            'sla_state',
            $complaint->sla_escalated_at !== null ? 'escalated'
                : ($complaint->sla_breached_at !== null ? 'breached'
                    : ($complaint->sla_reminded_at !== null ? 'reminded' : 'on_track')),
        );
        $complaint->setAttribute('can_delete', auth()->user()?->isSuperAdmin() || auth()->user()?->isComplaintAdmin());
        if ($complaint->relationLoaded('attachments')) {
            $complaint->setAttribute('attachments', $complaint->attachments->map(fn ($attachment): array => [
                'id' => $attachment->id,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
                'created_at' => $attachment->created_at?->toISOString(),
            ])->values());
            $complaint->unsetRelation('attachments');
        }

        return $complaint->makeHidden([
            'foto',
            'foto_setelah',
            'latitude',
            'longitude',
            'location_accuracy_meters',
        ]);
    }

    private function authorizeComplaintPhoto(Request $request, Complaint $complaint, ?string $path): void
    {
        $user = $request->user();
        abort_unless(
            $user->isSuperAdmin()
            || $user->isComplaintAdmin()
            || $user->isGuru()
            || (int) $complaint->user_id === (int) $user->id
            || ($user->isTechnician() && (int) $complaint->technician_id === (int) $user->id),
            404,
        );
        abort_unless(PrivateFilePath::isSafe($path), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);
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
