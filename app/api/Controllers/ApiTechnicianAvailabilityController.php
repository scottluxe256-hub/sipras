<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\TechnicianAvailability;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiTechnicianAvailabilityController extends Controller
{
    public function index(Request $request, ?User $technician = null): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor->isSuperAdmin() || $actor->isTechnician(), 403);
        $technician ??= $actor;
        abort_unless($technician->isTechnician(), 404);
        abort_unless($actor->isSuperAdmin() || $actor->is($technician), 403);
        $availability = $technician->availabilities->keyBy('weekday');
        $week = collect(range(0, 6))->map(function (int $weekday) use ($availability): array {
            $item = $availability->get($weekday);

            return [
                'weekday' => $weekday,
                'is_available' => $item?->is_available ?? true,
                'available_from' => $item?->available_from,
                'available_until' => $item?->available_until,
                'daily_capacity' => $item?->daily_capacity ?? 5,
            ];
        });

        return response()->json(['data' => [
            'technician' => ['id' => $technician->id, 'name' => $technician->name],
            'availability' => $week,
            'active_work_orders' => $technician->workOrders()->whereIn('status_kerja', ['ditugaskan', 'diproses', 'butuh_biaya'])->count(),
        ]]);
    }

    public function update(Request $request, ?User $technician = null): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor->isSuperAdmin() || $actor->isTechnician(), 403);
        $technician ??= $actor;
        abort_unless($technician->isTechnician(), 404);
        abort_unless($actor->isSuperAdmin() || $actor->is($technician), 403);
        $validated = $request->validate([
            'availability' => ['required', 'array', 'size:7'],
            'availability.*.is_available' => ['nullable', 'boolean'],
            'availability.*.available_from' => ['nullable', 'date_format:H:i'],
            'availability.*.available_until' => ['nullable', 'date_format:H:i'],
            'availability.*.daily_capacity' => ['required', 'integer', 'between:0,30'],
        ]);
        foreach ($validated['availability'] as $schedule) {
            if (
                filled($schedule['available_from'] ?? null)
                && filled($schedule['available_until'] ?? null)
                && $schedule['available_until'] <= $schedule['available_from']
            ) {
                abort(422, 'Jam selesai ketersediaan harus setelah jam mulai.');
            }
        }

        DB::transaction(function () use ($validated, $actor, $technician): void {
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

        return $this->index($request, $technician);
    }
}
