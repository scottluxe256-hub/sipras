<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Facility;
use App\Models\FacilityMaintenancePlan;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacilityMaintenanceController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $canManagePlans = $user?->isSuperAdmin() || $user?->isComplaintAdmin();
        $plans = FacilityMaintenancePlan::query()
            ->with([
                'facility:id,nama,kode,lokasi,kondisi',
                'technician:id,name',
                'logs' => fn (HasMany $query) => $query->with('performer:id,name')->latest('performed_at')->limit(5),
            ])
            ->when(
                $user?->isTechnician(),
                fn (Builder $query) => $query->where('assigned_technician_id', $user->id),
            )
            ->orderBy('is_active', 'desc')
            ->orderBy('next_due_at')
            ->paginate(15);
        $routePrefix = $this->routePrefix();

        return view('maintenance.index', compact('plans', 'routePrefix', 'canManagePlans'));
    }

    public function create(): View
    {
        $this->authorizePlanManagement();
        $plan = new FacilityMaintenancePlan([
            'interval_days' => 30,
            'next_due_at' => now()->addDays(30),
            'is_active' => true,
        ]);
        $facilities = Facility::query()->where('status', 'aktif')->orderBy('nama')->get(['id', 'nama', 'kode', 'lokasi']);
        $technicians = $this->activeTechnicians();

        return view('maintenance.form', [
            'plan' => $plan,
            'facilities' => $facilities,
            'technicians' => $technicians,
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizePlanManagement();
        $validated = $this->validatedPlan($request);
        $validated['created_by'] = Auth::id();

        $plan = FacilityMaintenancePlan::create($validated);
        Activity::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Membuat jadwal pemeliharaan sarana '.$plan->facility->kode,
            'referensi' => $plan->id,
        ]);

        return redirect()->route($this->routePrefix().'.maintenance.index')->with('success', 'Jadwal pemeliharaan berhasil dibuat.');
    }

    public function edit(FacilityMaintenancePlan $plan): View
    {
        $this->authorizePlanManagement();
        $facilities = Facility::query()
            ->where('status', 'aktif')
            ->orWhereKey($plan->facility_id)
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode', 'lokasi']);
        $technicians = $this->activeTechnicians();

        return view('maintenance.form', [
            'plan' => $plan,
            'facilities' => $facilities,
            'technicians' => $technicians,
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function update(Request $request, FacilityMaintenancePlan $plan): RedirectResponse
    {
        $this->authorizePlanManagement();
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
            'user_id' => Auth::id(),
            'aktivitas' => 'Memperbarui jadwal pemeliharaan sarana '.$plan->facility->kode,
            'referensi' => $plan->id,
        ]);

        return redirect()->route($this->routePrefix().'.maintenance.index')->with('success', 'Jadwal pemeliharaan berhasil diperbarui.');
    }

    public function complete(Request $request, FacilityMaintenancePlan $plan): RedirectResponse
    {
        $user = Auth::user();
        abort_unless(
            $user instanceof User
                && ($user->isSuperAdmin()
                    || $user->isComplaintAdmin()
                    || ($user->isTechnician() && (int) $plan->assigned_technician_id === (int) $user->id)),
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
                ->each(function (User $staff) use ($lockedPlan, $user, $validated): void {
                    Notification::create([
                        'user_id' => $staff->id,
                        'judul' => 'Pemeriksaan sarana dicatat',
                        'pesan' => $user->name.' mencatat pemeriksaan '.$lockedPlan->facility->kode.'. Kondisi: '.$validated['condition_after'].'.',
                    ]);
                });
        });

        return redirect()->route($this->routePrefix().'.maintenance.index')->with('success', 'Hasil pemeriksaan tersimpan dan jadwal berikutnya dibuat.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPlan(Request $request, ?FacilityMaintenancePlan $plan = null): array
    {
        return $request->validate([
            'facility_id' => [
                'required',
                Rule::exists('saranas', 'id')->where(fn ($query) => $query->where('status', 'aktif')),
                Rule::unique('facility_maintenance_plans', 'facility_id')->ignore($plan?->id),
            ],
            'assigned_technician_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'teknisi')->where('status', 'aktif')),
            ],
            'interval_days' => ['required', 'integer', 'between:1,3650'],
            'next_due_at' => ['required', 'date', ...($plan === null ? ['after_or_equal:today'] : [])],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]) + ['is_active' => $plan === null || $request->boolean('is_active')];
    }

    private function authorizePlanManagement(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin(), 403);
    }

    private function activeTechnicians(): Collection
    {
        return User::query()
            ->where('role', 'teknisi')
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function routePrefix(): string
    {
        $user = Auth::user();

        return $user?->isComplaintAdmin()
            ? 'complaint-admin'
            : ($user?->isTechnician() ? 'teknisi' : ($user?->isManagement() ? 'management' : 'admin'));
    }
}
