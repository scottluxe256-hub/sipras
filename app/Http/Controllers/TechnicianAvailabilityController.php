<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\TechnicianAvailability;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TechnicianAvailabilityController extends Controller
{
    public function index(?User $user = null): View
    {
        $actor = Auth::user();
        abort_unless($actor !== null && ($actor->isSuperAdmin() || $actor->isTechnician()), 403);
        $technician = $user ?? $actor;
        abort_unless($technician->isTechnician(), 404);
        abort_unless($actor->isSuperAdmin() || $actor->is($technician), 403);
        $technician->load('availabilities');
        $activeWorkOrders = $technician->workOrders()->whereIn('status_kerja', ['ditugaskan', 'diproses', 'butuh_biaya'])->count();

        return view('technicians.availability', compact('technician', 'activeWorkOrders'));
    }

    public function update(Request $request, ?User $user = null): RedirectResponse
    {
        $actor = Auth::user();
        abort_unless($actor !== null && ($actor->isSuperAdmin() || $actor->isTechnician()), 403);
        $technician = $user ?? $actor;
        abort_unless($technician->isTechnician(), 404);
        abort_unless($actor->isSuperAdmin() || $actor->is($technician), 403);
        $validated = $request->validate([
            'availability' => ['required', 'array', 'size:7'],
            'availability.*.is_available' => ['nullable', 'boolean'],
            'availability.*.available_from' => ['nullable', 'date_format:H:i'],
            'availability.*.available_until' => ['nullable', 'date_format:H:i', 'after:availability.*.available_from'],
            'availability.*.daily_capacity' => ['required', 'integer', 'between:0,30'],
        ]);

        DB::transaction(function () use ($validated, $technician, $actor): void {
            foreach ($validated['availability'] as $weekday => $schedule) {
                TechnicianAvailability::updateOrCreate(
                    ['technician_id' => $technician->id, 'weekday' => (int) $weekday],
                    [
                        'is_available' => (bool) ($schedule['is_available'] ?? false),
                        'available_from' => $schedule['available_from'] ?? null,
                        'available_until' => $schedule['available_until'] ?? null,
                        'daily_capacity' => $schedule['daily_capacity'],
                    ],
                );
            }
            Activity::create([
                'user_id' => $actor->id,
                'aktivitas' => 'Memperbarui jadwal ketersediaan teknisi',
                'referensi' => $technician->id,
            ]);
        });

        return back()->with('success', 'Jadwal ketersediaan teknisi berhasil disimpan.');
    }
}
