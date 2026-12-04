<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Complaint;
use App\Models\Notification;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\TechnicianAssignmentCapacity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ApiTechnicianController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isGuru(), 403);

        $technicians = User::query()
            ->where('role', 'teknisi')
            ->when(
                $user->isGuru() || $user->isComplaintAdmin(),
                fn ($query) => $query->where('status', 'aktif'),
            )
            ->withCount('assignedComplaints')
            ->orderBy('name')
            ->paginate(20);

        return response()->json([
            'data' => $technicians->getCollection()->map(fn (User $technician): array => $this->technicianData($technician)),
            'meta' => [
                'current_page' => $technicians->currentPage(),
                'last_page' => $technicians->lastPage(),
                'per_page' => $technicians->perPage(),
                'total' => $technicians->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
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
            'user_id' => $request->user()->id,
            'aktivitas' => 'Menambahkan teknisi: '.$technician->name,
            'referensi' => $technician->id,
        ]);

        return response()->json(['data' => $this->technicianData($technician)], 201);
    }

    public function update(Request $request, User $technician): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_unless($technician->isTechnician(), 404);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($technician->id)->whereNull('deleted_at')],
            'phone' => ['sometimes', 'required', 'digits_between:10,13'],
            'position' => ['sometimes', 'nullable', 'string', 'max:100'],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'status' => ['sometimes', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $updated = DB::transaction(function () use ($request, $technician, $validated): bool {
            $lockedTechnician = User::query()->lockForUpdate()->findOrFail($technician->id);
            abort_unless($lockedTechnician->isTechnician(), 404);

            if (($validated['status'] ?? null) === 'nonaktif'
                && $lockedTechnician->assignedComplaints()->whereIn('status', ['diverifikasi', 'diproses'])->exists()) {
                return false;
            }

            $lockedTechnician->fill(collect($validated)->except(['password'])->all());

            if (filled($validated['password'] ?? null)) {
                $lockedTechnician->password = Hash::make($validated['password']);
            }

            $lockedTechnician->save();

            if (filled($validated['password'] ?? null) || ($validated['status'] ?? null) === 'nonaktif') {
                DB::table('api_access_tokens')->where('user_id', $lockedTechnician->id)->delete();
            }

            Activity::create([
                'user_id' => $request->user()->id,
                'aktivitas' => 'Memperbarui akun teknisi: '.$lockedTechnician->name,
                'referensi' => $lockedTechnician->id,
            ]);

            return true;
        });

        if (! $updated) {
            return response()->json(['message' => 'Tugaskan ulang pekerjaan teknisi yang masih berjalan sebelum menonaktifkan akun.'], 409);
        }

        return response()->json(['data' => $this->technicianData($technician->fresh())]);
    }

    public function destroy(Request $request, User $technician): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_unless($technician->isTechnician(), 404);

        if ($technician->assignedComplaints()->exists()) {
            return response()->json(['message' => 'Akun teknisi memiliki riwayat tugas. Nonaktifkan akun agar riwayat tetap tersimpan.'], 409);
        }

        Activity::create([
            'user_id' => $request->user()->id,
            'aktivitas' => 'Menghapus akun teknisi: '.$technician->name,
            'referensi' => $technician->id,
        ]);

        $technician->delete();

        return response()->json(['message' => 'Akun teknisi berhasil dihapus.']);
    }

    public function assign(Request $request, Complaint $complaint, TechnicianAssignmentCapacity $assignmentCapacity): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin(), 403);

        $validated = $request->validate([
            'technician_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', 'teknisi')
                    ->where('status', 'aktif')),
            ],
        ]);

        DB::transaction(function () use ($complaint, $validated, $assignmentCapacity, $user): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless(
                in_array($lockedComplaint->status, ['diverifikasi', 'diproses'], true),
                409,
                'Pengaduan harus diverifikasi sebelum ditugaskan.',
            );

            $technician = User::query()
                ->whereKey($validated['technician_id'])
                ->where('role', 'teknisi')
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();
            abort_if($technician === null, 409, 'Teknisi tidak lagi aktif untuk menerima tugas.');
            abort_if(
                ! $assignmentCapacity->canAccept($technician, $lockedComplaint->id),
                409,
                'Teknisi sedang tidak tersedia atau kapasitas penugasannya hari ini sudah penuh.',
            );

            $message = 'Pengaduan ditugaskan kepada teknisi '.$technician->name.'.';
            $lockedComplaint->update(['technician_id' => $technician->id]);
            WorkOrder::updateOrCreate(
                ['pengaduan_id' => $lockedComplaint->id],
                [
                    'teknisi_id' => $technician->id,
                    'ditugaskan_oleh' => $user->id,
                    'status_kerja' => 'ditugaskan',
                ],
            );
            $lockedComplaint->updates()->create([
                'user_id' => $user->id,
                'status' => $lockedComplaint->status,
                'isi' => $message,
            ]);
            Notification::create([
                'user_id' => $technician->id,
                'complaint_id' => $lockedComplaint->id,
                'judul' => 'Tugas perbaikan baru',
                'pesan' => 'Pengaduan '.$lockedComplaint->nomor.' ditugaskan kepada Anda.',
            ]);
            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => $message,
                'referensi' => $lockedComplaint->id,
            ]);
        });

        return response()->json(['message' => 'Teknisi berhasil ditugaskan.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function technicianData(User $technician): array
    {
        return [
            'id' => $technician->id,
            'name' => $technician->name,
            'email' => $technician->email,
            'phone' => $technician->phone,
            'position' => $technician->position,
            'role' => $technician->role,
            'status' => $technician->status,
            'assigned_complaints_count' => $technician->assigned_complaints_count ?? $technician->assignedComplaints()->count(),
        ];
    }
}
