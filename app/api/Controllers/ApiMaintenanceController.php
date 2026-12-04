<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\FacilityMaintenancePlan;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApiMaintenanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isTechnician() || $user->isManagement(),
            403,
        );

        $plans = FacilityMaintenancePlan::query()
            ->with([
                'facility:id,nama,kode,lokasi,kondisi',
                'technician:id,name',
                'logs' => fn ($query) => $query->with('performer:id,name')->latest('performed_at')->limit(5),
            ])
            ->when(
                $user->isTechnician(),
                fn ($query) => $query->where('assigned_technician_id', $user->id),
            )
            ->orderByDesc('is_active')
            ->orderBy('next_due_at')
            ->paginate(20);

        return response()->json([
            'data' => $plans->items(),
            'meta' => [
                'current_page' => $plans->currentPage(),
                'last_page' => $plans->lastPage(),
                'per_page' => $plans->perPage(),
                'total' => $plans->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManagement($request);
        $validated = $this->validatedPlan($request);
        $validated['created_by'] = $request->user()->id;
        $plan = FacilityMaintenancePlan::create($validated);

        Activity::create([
            'user_id' => $request->user()->id,
            'aktivitas' => 'Membuat jadwal pemeliharaan sarana '.$plan->facility->kode,
            'referensi' => $plan->id,
        ]);

        return response()->json(['data' => $plan->load(['facility:id,nama,kode,lokasi,kondisi', 'technician:id,name'])], 201);
    }

    public function update(Request $request, FacilityMaintenancePlan $plan): JsonResponse
    {
        $this->authorizeManagement($request);
        $validated = $this->validatedPlan($request, $plan);

        if (
            $plan->next_due_at->ne($validated['next_due_at'])
            || (int) $plan->assigned_technician_id !== (int) ($validated['assigned_technician_id'] ?? 0)
            || $plan->is_active !== $validated['is_active']
        ) {
            $validated['reminder_sent_at'] = null;
        }

        $plan->update($validated);
        Activity::create([
            'user_id' => $request->user()->id,
            'aktivitas' => 'Memperbarui jadwal pemeliharaan sarana '.$plan->facility->kode,
            'referensi' => $plan->id,
        ]);

        return response()->json([
            'data' => $plan->fresh()->load(['facility:id,nama,kode,lokasi,kondisi', 'technician:id,name']),
        ]);
    }

    public function complete(Request $request, FacilityMaintenancePlan $plan): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isSuperAdmin()
                || $user->isComplaintAdmin()
                || ($user->isTechnician() && (int) $plan->assigned_technician_id === (int) $user->id),
            403,
        );
        $validated = $request->validate([
            'condition_after' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
            'notes' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($plan, $validated, $user): void {
            $lockedPlan = FacilityMaintenancePlan::query()->lockForUpdate()->findOrFail($plan->id);
            abort_unless($lockedPlan->is_active, 409, 'Jadwal pemeliharaan ini sudah dinonaktifkan.');
            $performedAt = now();
            $lockedPlan->logs()->create([
                'performed_by' => $user->id,
                'scheduled_for' => $lockedPlan->next_due_at,
                'performed_at' => $performedAt,
                'condition_after' => $validated['condition_after'],
                'notes' => $validated['notes'],
            ]);
            $lockedPlan->update([
                'next_due_at' => $performedAt->copy()->addDays($lockedPlan->interval_days),
                'reminder_sent_at' => null,
            ]);
            $lockedPlan->facility()->update(['kondisi' => $validated['condition_after']]);
            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => 'Mencatat pemeriksaan pemeliharaan sarana '.$lockedPlan->facility->kode,
                'referensi' => $lockedPlan->id,
            ]);

            User::query()
                ->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan'])
                ->where('status', 'aktif')
                ->each(fn (User $staff) => Notification::create([
                    'user_id' => $staff->id,
                    'judul' => 'Pemeriksaan sarana dicatat',
                    'pesan' => $user->name.' mencatat pemeriksaan '.$lockedPlan->facility->kode.'. Kondisi: '.$validated['condition_after'].'.',
                ]));
        });

        return response()->json([
            'message' => 'Hasil pemeriksaan tersimpan.',
            'data' => $plan->fresh()->load(['facility:id,nama,kode,lokasi,kondisi', 'technician:id,name', 'logs.performer:id,name']),
        ]);
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isComplaintAdmin(), 403);
    }

    private function validatedPlan(Request $request, ?FacilityMaintenancePlan $plan = null): array
    {
        $prefix = $plan ? 'sometimes' : 'required';
        $validated = $request->validate([
            'facility_id' => [
                $prefix,
                Rule::exists('saranas', 'id')->where(fn ($query) => $query->where('status', 'aktif')),
                Rule::unique('facility_maintenance_plans', 'facility_id')->ignore($plan?->id),
            ],
            'assigned_technician_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'teknisi')->where('status', 'aktif')),
            ],
            'interval_days' => [$prefix, 'integer', 'between:1,3650'],
            'next_due_at' => [$prefix, 'date', ...($plan === null ? ['after_or_equal:today'] : [])],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($plan === null) {
            $validated['is_active'] = true;
        } else {
            $validated = array_replace([
                'facility_id' => $plan->facility_id,
                'assigned_technician_id' => $plan->assigned_technician_id,
                'interval_days' => $plan->interval_days,
                'next_due_at' => $plan->next_due_at,
                'instructions' => $plan->instructions,
                'is_active' => $plan->is_active,
            ], $validated);
            if ($request->has('is_active')) {
                $validated['is_active'] = $request->boolean('is_active');
            }
        }

        return $validated;
    }
}
