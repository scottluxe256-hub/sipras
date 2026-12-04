<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Complaint;
use App\Models\Notification;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\EmailNotifier;
use App\Services\TechnicianAssignmentCapacity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class TechnicianController extends Controller
{
    public function index(): View
    {
        $user = $this->authenticatedUser();
        $canManageTechnicians = $user->isSuperAdmin();
        $technicians = User::query()
            ->where('role', 'teknisi')
            ->when($user->isGuru(), fn ($query) => $query->where('status', 'aktif'))
            ->withCount('assignedComplaints')
            ->orderBy('name')
            ->paginate(12, ['*'], 'technicians_page')
            ->withQueryString();
        $isGuru = $user->isGuru();
        $layout = $isGuru ? 'layouts.guru' : 'layouts.admin';
        $routePrefix = $isGuru ? 'guru' : 'admin';
        $availableComplaints = collect();
        $assignableTechnicians = collect();
        $assignmentStats = [];

        if ($canManageTechnicians) {
            $availableComplaints = Complaint::query()
                ->with(['user:id,name', 'technician:id,name'])
                ->whereIn('status', ['diverifikasi', 'diproses'])
                ->whereNull('technician_id')
                ->latest()
                ->paginate(12, ['*'], 'assignments_page');
            $assignableTechnicians = User::query()
                ->where('role', 'teknisi')
                ->where('status', 'aktif')
                ->orderBy('name')
                ->get(['id', 'name', 'role']);
        }

        if ($canManageTechnicians) {
            $assignmentStats = [
                'menunggu' => Complaint::query()->whereIn('status', ['diverifikasi', 'diproses'])->whereNotNull('technician_id')->count(),
                'belumDitugaskan' => Complaint::query()->where('status', 'diverifikasi')->whereNull('technician_id')->count(),
                'selesai' => Complaint::query()->where('status', 'selesai')->whereNotNull('technician_id')->count(),
            ];
        }

        return view('technicians.index', compact(
            'assignableTechnicians',
            'assignmentStats',
            'availableComplaints',
            'canManageTechnicians',
            'layout',
            'routePrefix',
            'technicians',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->authenticatedUser()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'digits_between:10,13'],
            'position' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $technician = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'position' => $validated['position'] ?? 'Teknisi Sarana dan Prasarana',
            'password' => Hash::make($validated['password']),
            'role' => 'teknisi',
            'status' => 'aktif',
        ]);

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menambahkan teknisi: '.$technician->name,
            'referensi' => $technician->id,
        ]);

        return back()->with('success', 'Akun teknisi berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->isSuperAdmin(), 403);
        abort_unless($user->isTechnician(), 404);

        return view('technicians.edit', ['technician' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->isSuperAdmin(), 403);
        abort_unless($user->isTechnician(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'digits_between:10,13'],
            'position' => ['nullable', 'string', 'max:100'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'position' => $validated['position'] ?? null,
        ]);

        if (filled($validated['password'] ?? null)) {
            $user->password = Hash::make($validated['password']);
            DB::table('api_access_tokens')->where('user_id', $user->id)->delete();
        }

        $user->save();

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Memperbarui akun teknisi: '.$user->name,
            'referensi' => $user->id,
        ]);

        return redirect()->route('admin.technicians.index')->with('success', 'Akun teknisi berhasil diperbarui.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->isSuperAdmin(), 403);
        abort_unless($user->isTechnician(), 404);

        $updated = DB::transaction(function () use ($user, $actor): bool {
            $lockedTechnician = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($lockedTechnician->isTechnician(), 404);

            if ($lockedTechnician->status === 'aktif'
                && $lockedTechnician->assignedComplaints()->whereIn('status', ['diverifikasi', 'diproses'])->exists()) {
                return false;
            }

            $lockedTechnician->status = $lockedTechnician->status === 'aktif' ? 'nonaktif' : 'aktif';
            $lockedTechnician->save();

            if ($lockedTechnician->status !== 'aktif') {
                DB::table('api_access_tokens')->where('user_id', $lockedTechnician->id)->delete();
            }

            Activity::create([
                'user_id' => $actor->id,
                'aktivitas' => $lockedTechnician->status === 'aktif' ? 'Mengaktifkan akun teknisi' : 'Menonaktifkan akun teknisi',
                'referensi' => $lockedTechnician->id,
            ]);

            return true;
        });

        if (! $updated) {
            return back()->with('error', 'Tugaskan ulang pekerjaan teknisi yang masih berjalan sebelum menonaktifkan akun.');
        }

        return back()->with('success', 'Status akun teknisi berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->isSuperAdmin(), 403);
        abort_unless($user->isTechnician(), 404);

        if ($user->assignedComplaints()->exists()) {
            return back()->with('error', 'Akun teknisi memiliki riwayat tugas. Nonaktifkan akun agar riwayat tetap tersimpan.');
        }

        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menghapus akun teknisi: '.$user->name,
            'referensi' => $user->id,
        ]);

        $user->delete();

        return redirect()->route('admin.technicians.index')->with('success', 'Akun teknisi berhasil dihapus.');
    }

    public function dashboard(): View
    {
        return $this->renderDashboard($this->authenticatedUser(), false);
    }

    public function monitorDashboard(User $user): View
    {
        abort_unless($this->authenticatedUser()->isSuperAdmin(), 403);
        abort_unless($user->isTechnician(), 404);

        return $this->renderDashboard($user, true);
    }

    private function renderDashboard(User $technician, bool $isMonitoring): View
    {
        $actor = $this->authenticatedUser();
        $complaints = $technician->assignedComplaints()
            ->where('status', '!=', 'selesai')
            ->with(['user', 'category', 'facility'])
            ->latest()
            ->paginate(12);
        $completedRepairs = $technician->assignedComplaints()
            ->where('status', 'selesai')
            ->with([
                'user:id,name',
                'category:id,nama',
                'facility:id,nama',
                'updates' => fn ($query) => $query->with('user:id,name')->orderBy('created_at')->orderBy('id'),
            ])
            ->latest('updated_at')
            ->paginate(10, ['*'], 'completed_page')
            ->withQueryString();
        $availableComplaints = collect();
        $assignableTechnicians = collect();

        if ($actor->isSuperAdmin()) {
            $availableComplaints = Complaint::query()
                ->with(['user', 'technician'])
                ->whereIn('status', ['diverifikasi', 'diproses'])
                ->whereNull('technician_id')
                ->latest()
                ->paginate(12, ['*'], 'assignments_page');
            $assignableTechnicians = User::query()
                ->where('role', 'teknisi')
                ->where('status', 'aktif')
                ->orderBy('name')
                ->get(['id', 'name', 'role']);
        }
        $stats = [
            'total' => $technician->assignedComplaints()->count(),
            'menunggu' => $technician->assignedComplaints()->whereIn('status', ['menunggu', 'diverifikasi'])->count(),
            'diproses' => $technician->assignedComplaints()->where('status', 'diproses')->count(),
            'selesai' => $technician->assignedComplaints()->where('status', 'selesai')->count(),
        ];

        return view('technicians.dashboard', [
            'availableComplaints' => $availableComplaints,
            'assignableTechnicians' => $assignableTechnicians,
            'complaints' => $complaints,
            'completedRepairs' => $completedRepairs,
            'dashboardTechnician' => $technician,
            'isMonitoring' => $isMonitoring,
            'stats' => $stats,
        ]);
    }

    public function downloadMyReport(): Response
    {
        $technician = $this->authenticatedUser();
        abort_unless($technician->isTechnician() || $technician->isSuperAdmin(), 403);

        return $this->completedRepairReport($technician);
    }

    public function downloadTechnicianReport(User $user): Response
    {
        abort_unless($this->authenticatedUser()->isSuperAdmin(), 403);
        abort_unless($user->isTechnician(), 404);

        return $this->completedRepairReport($user);
    }

    private function completedRepairReport(User $technician): Response
    {
        $complaints = $technician->assignedComplaints()
            ->where('status', 'selesai')
            ->with([
                'user:id,name',
                'category:id,nama',
                'facility:id,nama',
                'updates' => fn ($query) => $query->with('user:id,name')->orderBy('created_at')->orderBy('id'),
            ])
            ->latest('updated_at')
            ->get();
        $generatedAt = now();
        $reportLogos = [
            'ifsu' => $this->inlineReportLogo('ifsu-logo.png'),
            'yps' => $this->inlineReportLogo('yps-logo.png'),
        ];

        return Pdf::loadView('technicians.report-pdf', compact('complaints', 'generatedAt', 'technician', 'reportLogos'))
            ->setPaper('a4', 'portrait')
            ->download('sipras-laporan-perbaikan-teknisi-'.$technician->id.'-'.$generatedAt->format('Y-m-d-His').'.pdf');
    }

    private function inlineReportLogo(string $filename): string
    {
        $image = file_get_contents(public_path('images/'.$filename));

        if ($image === false) {
            throw new RuntimeException('Logo laporan tidak dapat dibaca: '.$filename);
        }

        return 'data:image/png;base64,'.base64_encode($image);
    }

    public function assign(Request $request, Complaint $complaint, TechnicianAssignmentCapacity $assignmentCapacity): RedirectResponse
    {
        $user = $this->authenticatedUser();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin(), 403);
        abort_unless(in_array($complaint->status, ['diverifikasi', 'diproses'], true), 404);
        $assignableRoles = ['teknisi'];

        $validated = $request->validate([
            'technician_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', $assignableRoles)->where('status', 'aktif')),
            ],
        ]);
        DB::transaction(function () use ($complaint, $validated, $user, $assignmentCapacity): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless(
                in_array($lockedComplaint->status, ['diverifikasi', 'diproses'], true),
                409,
                'Pengaduan tidak lagi dapat ditugaskan.',
            );

            $technician = isset($validated['technician_id'])
                ? User::query()
                    ->whereKey($validated['technician_id'])
                    ->where('role', 'teknisi')
                    ->where('status', 'aktif')
                    ->lockForUpdate()
                    ->first()
                : null;
            abort_if(isset($validated['technician_id']) && $technician === null, 409, 'Teknisi tidak lagi aktif untuk menerima tugas.');
            abort_if(
                $technician !== null && ! $assignmentCapacity->canAccept($technician, $lockedComplaint->id),
                409,
                'Teknisi sedang tidak tersedia atau kapasitas penugasannya hari ini sudah penuh.',
            );

            $assignmentMessage = $technician
                ? 'Pengaduan ditugaskan kepada teknisi '.$technician->name.'.'
                : 'Penugasan teknisi pengaduan dibatalkan.';
            $lockedComplaint->update(['technician_id' => $technician?->id]);
            WorkOrder::updateOrCreate(
                ['pengaduan_id' => $lockedComplaint->id],
                [
                    'teknisi_id' => $technician?->id,
                    'ditugaskan_oleh' => $user->id,
                    'status_kerja' => $technician ? 'ditugaskan' : 'menunggu_penugasan',
                ],
            );
            $lockedComplaint->updates()->create([
                'user_id' => $user->id,
                'status' => $lockedComplaint->status,
                'isi' => $assignmentMessage,
            ]);

            if ($technician) {
                Notification::create([
                    'user_id' => $technician->id,
                    'complaint_id' => $lockedComplaint->id,
                    'judul' => 'Tugas perbaikan baru',
                    'pesan' => 'Pengaduan '.$lockedComplaint->nomor.' ditugaskan kepada Anda.',
                ]);
            }

            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => $assignmentMessage,
                'referensi' => $lockedComplaint->id,
            ]);
        });

        return back()->with('success', 'Penugasan teknisi berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        $technician = $this->authenticatedUser();
        abort_unless($technician->isTechnician() || $technician->isSuperAdmin(), 403);

        return $this->processStatusUpdate($request, $complaint, $technician, $technician);
    }

    public function monitorUpdateStatus(Request $request, User $user, Complaint $complaint): RedirectResponse
    {
        $actor = $this->authenticatedUser();
        abort_unless($actor->isSuperAdmin(), 403);
        abort_unless($user->isTechnician(), 404);

        return $this->processStatusUpdate($request, $complaint, $user, $actor);
    }

    private function processStatusUpdate(Request $request, Complaint $complaint, User $technician, User $actor): RedirectResponse
    {
        abort_unless((int) $complaint->technician_id === (int) $technician->id, 404);
        abort_unless(in_array($complaint->status, ['diverifikasi', 'diproses'], true), 404);
        abort_if($complaint->workOrder()->where('status_kerja', 'butuh_biaya')->exists(), 409, 'Perintah kerja menunggu proses pengajuan dan pencairan biaya.');

        $validated = $request->validate([
            'status' => ['required', Rule::in(['diproses', 'butuh_biaya', 'selesai'])],
            'isi' => ['required', 'string', 'max:2000'],
            'tgl_penanganan' => ['nullable', 'date'],
            'rincian_tindakan' => ['nullable', 'string', 'max:5000'],
            'kebutuhan_sparepart' => ['nullable', 'string', 'max:5000'],
            'foto_setelah' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        if ($validated['status'] === 'selesai' && ! $request->hasFile('foto_setelah') && ! $complaint->foto_setelah) {
            return back()->withErrors(['foto_setelah' => 'Unggah foto bukti setelah perbaikan sebelum menyelesaikan tugas.']);
        }

        $photoPath = null;

        if ($request->hasFile('foto_setelah')) {
            $photoPath = $request->file('foto_setelah')->store('completed-repairs', 'local');

            if (! is_string($photoPath)) {
                throw new RuntimeException('Foto hasil perbaikan gagal disimpan.');
            }

            $validated['foto_setelah'] = $photoPath;
        }
        $technicianName = $technician->name;
        $complaintStatus = $validated['status'] === 'selesai' ? 'selesai' : 'diproses';
        $workOrderStatus = match ($validated['status']) {
            'selesai' => 'selesai',
            'butuh_biaya' => 'butuh_biaya',
            default => 'diproses',
        };
        try {
            DB::transaction(function () use ($complaint, $validated, $technicianName, $actor, $technician, $complaintStatus, $workOrderStatus, $photoPath): void {
                $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
                abort_unless((int) $lockedComplaint->technician_id === (int) $technician->id, 404);
                abort_unless(in_array($lockedComplaint->status, ['diverifikasi', 'diproses'], true), 404);

                $workOrder = WorkOrder::query()
                    ->where('pengaduan_id', $lockedComplaint->id)
                    ->lockForUpdate()
                    ->first();
                abort_if($workOrder?->status_kerja === 'butuh_biaya', 409, 'Perintah kerja menunggu proses pengajuan dan pencairan biaya.');

                if ($validated['status'] === 'selesai' && $photoPath === null && ! filled($lockedComplaint->foto_setelah)) {
                    throw ValidationException::withMessages([
                        'foto_setelah' => 'Unggah foto bukti setelah perbaikan sebelum menyelesaikan tugas.',
                    ]);
                }

                $lockedComplaint->update([
                    'status' => $complaintStatus,
                    'foto_setelah' => $photoPath ?? $lockedComplaint->foto_setelah,
                    'completed_at' => $complaintStatus === 'selesai' ? ($lockedComplaint->completed_at ?? now()) : null,
                ]);
                WorkOrder::updateOrCreate(
                    ['pengaduan_id' => $lockedComplaint->id],
                    [
                        'teknisi_id' => $technician->id,
                        'tgl_penanganan' => $validated['tgl_penanganan'] ?? now()->toDateString(),
                        'rincian_tindakan' => $validated['rincian_tindakan'] ?? $validated['isi'],
                        'kebutuhan_sparepart' => $validated['kebutuhan_sparepart'] ?? null,
                        'status_kerja' => $workOrderStatus,
                    ],
                );
                $lockedComplaint->updates()->create([
                    'user_id' => $actor->id,
                    'status' => $complaintStatus,
                    'isi' => $validated['isi'],
                ]);
                $actorDescription = $actor->isSuperAdmin() && $actor->id !== $technician->id
                    ? ' oleh Super Admin '.$actor->name
                    : '';
                Notification::create([
                    'user_id' => $lockedComplaint->user_id,
                    'complaint_id' => $lockedComplaint->id,
                    'judul' => 'Progres perbaikan diperbarui',
                    'pesan' => 'Tugas perbaikan '.$lockedComplaint->nomor.' diperbarui: '.match ($validated['status']) {
                        'selesai' => 'Selesai',
                        'butuh_biaya' => 'Menunggu pengajuan biaya',
                        default => 'Sedang diproses',
                    }.$actorDescription.'.',
                ]);

                if ($complaintStatus === 'selesai') {
                    User::query()
                        ->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan'])
                        ->where('status', 'aktif')
                        ->each(function (User $staff) use ($lockedComplaint, $technicianName, $validated, $actor): void {
                            $reportedBy = $actor->id === $lockedComplaint->technician_id
                                ? $technicianName
                                : 'Super Admin '.$actor->name.' atas nama '.$technicianName;
                            Notification::create([
                                'user_id' => $staff->id,
                                'complaint_id' => $lockedComplaint->id,
                                'judul' => 'Perbaikan selesai — perlu ditinjau',
                                'pesan' => $reportedBy.' melaporkan pengaduan '.$lockedComplaint->nomor.' sudah diperbaiki: '.$validated['isi'],
                            ]);
                        });
                }

                Activity::create([
                    'user_id' => $actor->id,
                    'aktivitas' => $actor->id !== $technician->id
                        ? 'Super Admin memperbarui tugas teknisi '.$technicianName.($validated['status'] === 'selesai' ? ' menjadi selesai' : '')
                        : ($validated['status'] === 'selesai'
                        ? 'Melaporkan perbaikan selesai'
                        : 'Memperbarui progres perbaikan'),
                    'referensi' => $lockedComplaint->id,
                ]);
            });
        } catch (Throwable $exception) {
            if (is_string($photoPath) && ! Storage::disk('local')->delete($photoPath)) {
                report(new RuntimeException('Uploaded repair photo could not be removed after the status update failed.'));
            }

            throw $exception;
        }

        if ($complaintStatus === 'selesai') {
            $complaint->loadMissing('user');
            if ($complaint->user) {
                app(EmailNotifier::class)->send($complaint->user, 'Perbaikan '.$complaint->nomor.' selesai', 'Perbaikan untuk pengaduan '.$complaint->nomor.' telah selesai. Silakan cek hasilnya dan beri penilaian di SIPRAS.');
            }
        }

        $message = $validated['status'] === 'selesai'
            ? 'Perbaikan selesai dilaporkan. Admin telah menerima notifikasi.'
            : 'Progres perbaikan berhasil diperbarui.';

        return back()->with('success', $message);
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
