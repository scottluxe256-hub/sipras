<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Complaint;
use App\Models\Notification;
use App\Models\User;
use App\Services\EmailNotifier;
use App\Services\TechnicianAssignmentCapacity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DispatcherController extends Controller
{
    public function index(): View
    {
        $complaints = Complaint::query()
            ->with(['user:id,name', 'facility:id,nama,lokasi', 'technician:id,name'])
            ->whereIn('status', ['menunggu', 'diverifikasi', 'diproses'])
            ->orderByRaw('CASE WHEN sla_deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sla_deadline')
            ->latest()
            ->paginate(25);
        $technicians = User::query()
            ->where('role', 'teknisi')
            ->where('status', 'aktif')
            ->select(['id', 'name'])
            ->with(['availabilities' => fn ($query) => $query->where('weekday', now()->dayOfWeek)])
            ->withCount(['workOrders as assigned_today_count' => fn ($query) => $query->whereDate('created_at', today())])
            ->orderBy('name')
            ->get();

        $routePrefix = Auth::user()?->isComplaintAdmin() ? 'complaint-admin' : 'admin';

        $openStatuses = ['menunggu', 'diverifikasi', 'diproses'];

        $stats = [
            'menunggu' => Complaint::query()->where('status', 'menunggu')->count(),
            'diverifikasi' => Complaint::query()->where('status', 'diverifikasi')->count(),
            'diproses' => Complaint::query()->where('status', 'diproses')->count(),
            'selesaiBulanIni' => Complaint::query()
                ->where('status', 'selesai')
                ->whereBetween('completed_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'slaTerlewati' => Complaint::query()
                ->whereNotNull('sla_deadline')
                ->where('sla_deadline', '<', now())
                ->whereIn('status', ['diverifikasi', 'diproses'])
                ->count(),
            'belumDitugaskan' => Complaint::query()
                ->whereIn('status', ['diverifikasi', 'diproses'])
                ->whereNull('technician_id')
                ->count(),
            'perluVerifikasiHariIni' => Complaint::query()
                ->where('status', 'menunggu')
                ->whereDate('created_at', today())
                ->count(),
        ];

        $monthlyLabels = [];
        $monthlyValues = [];
        $monthStart = now()->startOfMonth()->subMonths(5);

        for ($monthOffset = 0; $monthOffset < 6; $monthOffset++) {
            $month = $monthStart->copy()->addMonths($monthOffset);
            $monthlyLabels[] = $month->format('M Y');
            $monthlyValues[] = Complaint::query()
                ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->count();
        }

        $statusCounts = Complaint::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $charts = [
            'monthly' => ['labels' => $monthlyLabels, 'values' => $monthlyValues],
            'statuses' => [
                'labels' => ['Diajukan', 'Diverifikasi', 'Diproses', 'Selesai', 'Ditolak'],
                'values' => [
                    (int) ($statusCounts['menunggu'] ?? 0),
                    (int) ($statusCounts['diverifikasi'] ?? 0),
                    (int) ($statusCounts['diproses'] ?? 0),
                    (int) ($statusCounts['selesai'] ?? 0),
                    (int) ($statusCounts['ditolak'] ?? 0),
                ],
            ],
        ];

        return view('admin.dispatcher.index', compact('complaints', 'technicians', 'routePrefix', 'stats', 'charts'));
    }

    public function verify(Request $request, Complaint $complaint, TechnicianAssignmentCapacity $assignmentCapacity, EmailNotifier $email): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin(), 403);
        abort_unless($complaint->status === 'menunggu', 404);
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['verify', 'reject'])],
            'prioritas' => ['required_if:decision,verify', 'nullable', Rule::in(['rendah', 'sedang', 'tinggi'])],
            'technician_id' => [
                'nullable',
                Rule::requiredIf($request->input('decision') === 'verify'),
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'teknisi')->where('status', 'aktif')),
            ],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        $isVerified = $validated['decision'] === 'verify';
        $priority = $validated['prioritas'] ?? 'sedang';
        $slaHours = (int) (config('services.sipras.sla_hours.'.$priority) ?? 72);
        $technicianId = $validated['technician_id'] ?? null;

        DB::transaction(function () use ($complaint, $isVerified, $priority, $slaHours, $technicianId, $validated, $assignmentCapacity): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($lockedComplaint->status === 'menunggu', 409, 'Pengaduan sudah ditinjau oleh petugas lain.');
            $technician = $isVerified
                ? User::query()
                    ->whereKey($technicianId)
                    ->where('role', 'teknisi')
                    ->where('status', 'aktif')
                    ->lockForUpdate()
                    ->first()
                : null;
            abort_if($isVerified && $technician === null, 409, 'Teknisi tidak lagi aktif untuk menerima tugas.');
            abort_if(
                $isVerified && ! $assignmentCapacity->canAccept($technician, $lockedComplaint->id),
                409,
                'Teknisi sedang tidak tersedia atau kapasitas penugasannya hari ini sudah penuh.',
            );
            $status = $isVerified ? 'diverifikasi' : 'ditolak';
            $lockedComplaint->update([
                'status' => $status,
                'prioritas' => $priority,
                'technician_id' => $technician?->id,
                'handled_by' => Auth::id(),
                'sla_deadline' => $isVerified ? now()->addHours($slaHours) : null,
                'completed_at' => null,
            ]);
            $lockedComplaint->updates()->create([
                'user_id' => Auth::id(),
                'status' => $status,
                'isi' => $validated['catatan'] ?? ($isVerified ? 'Pengaduan diverifikasi dan ditugaskan ke teknisi.' : 'Pengaduan ditolak oleh petugas sarpras.'),
            ]);

            if ($isVerified) {
                $lockedComplaint->workOrder()->updateOrCreate([], [
                    'teknisi_id' => $technician->id,
                    'ditugaskan_oleh' => Auth::id(),
                    'status_kerja' => 'ditugaskan',
                ]);
                Notification::create([
                    'user_id' => $technician->id,
                    'complaint_id' => $lockedComplaint->id,
                    'judul' => 'Perintah kerja baru',
                    'pesan' => 'Anda menerima tugas '.$lockedComplaint->nomor.' dengan SLA '.$slaHours.' jam.',
                ]);
            }

            Notification::create([
                'user_id' => $lockedComplaint->user_id,
                'complaint_id' => $lockedComplaint->id,
                'judul' => $isVerified ? 'Pengaduan diverifikasi' : 'Pengaduan ditolak',
                'pesan' => $isVerified
                    ? 'Pengaduan '.$lockedComplaint->nomor.' diverifikasi dan dijadwalkan untuk ditangani.'
                    : 'Pengaduan '.$lockedComplaint->nomor.' ditolak setelah pemeriksaan.',
            ]);
            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => $isVerified ? 'Memverifikasi dan mendisposisi pengaduan' : 'Menolak pengaduan',
                'referensi' => $lockedComplaint->id,
            ]);
        });

        if ($isVerified && $technicianId) {
            $technician = User::findOrFail($technicianId);
            $email->send($technician, 'Perintah kerja '.$complaint->nomor, 'Anda menerima tugas perbaikan '.$complaint->nomor.'. Prioritas '.$priority.', batas SLA '.$slaHours.' jam.');
        }
        $reporter = $complaint->user;
        if ($reporter) {
            $email->send($reporter, 'Pembaruan pengaduan '.$complaint->nomor, 'Pengaduan '.$complaint->nomor.($isVerified ? ' telah diverifikasi dan akan dikerjakan.' : ' ditolak setelah pemeriksaan.'));
        }

        return back()->with('success', $isVerified ? 'Pengaduan diverifikasi dan ditugaskan.' : 'Pengaduan berhasil ditolak.');
    }

    public function bulkVerify(Request $request, TechnicianAssignmentCapacity $assignmentCapacity, EmailNotifier $email): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin(), 403);

        $validated = $request->validate([
            'complaint_ids' => ['required', 'array', 'min:1', 'max:50'],
            'complaint_ids.*' => ['integer', 'exists:pengaduans,id'],
            'decision' => ['required', Rule::in(['verify', 'reject'])],
            'prioritas' => ['required_if:decision,verify', 'nullable', Rule::in(['rendah', 'sedang', 'tinggi'])],
            'technician_id' => [
                'nullable',
                Rule::requiredIf($request->input('decision') === 'verify'),
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'teknisi')->where('status', 'aktif')),
            ],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $complaints = Complaint::query()
            ->whereIn('id', $validated['complaint_ids'])
            ->where('status', 'menunggu')
            ->get();

        if ($complaints->isEmpty()) {
            return back()->withErrors(['complaint_ids' => 'Tidak ada pengaduan berstatus menunggu yang dipilih.']);
        }

        $processed = 0;
        $failed = 0;

        foreach ($complaints as $complaint) {
            try {
                $this->verify($request, $complaint, $assignmentCapacity, $email);
                $processed++;
            } catch (\Throwable $exception) {
                report($exception);
                $failed++;
            }
        }

        $message = $processed.' pengaduan berhasil diproses.';

        if ($failed > 0) {
            $message .= ' '.$failed.' pengaduan gagal diproses.';
        }

        return back()->with('success', $message);
    }
}
