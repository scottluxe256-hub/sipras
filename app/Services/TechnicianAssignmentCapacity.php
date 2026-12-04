<?php

namespace App\Services;

use App\Models\TechnicianAvailability;
use App\Models\User;
use App\Models\WorkOrder;

class TechnicianAssignmentCapacity
{
    public function canAccept(User $technician, ?int $existingComplaintId = null): bool
    {
        $availability = TechnicianAvailability::query()
            ->where('technician_id', $technician->id)
            ->where('weekday', now()->dayOfWeek)
            ->first();

        if ($availability !== null && ! $availability->is_available) {
            return false;
        }

        $assignedToday = WorkOrder::query()
            ->where('teknisi_id', $technician->id)
            ->whereDate('created_at', today())
            ->when($existingComplaintId, fn ($query) => $query->where('pengaduan_id', '!=', $existingComplaintId))
            ->count();

        if ($availability !== null && $assignedToday >= $availability->daily_capacity) {
            return false;
        }

        return ! $this->hasOpenTask($technician, $existingComplaintId);
    }

    private function hasOpenTask(User $technician, ?int $excludingComplaintId = null): bool
    {
        return $technician->assignedComplaints()
            ->whereIn('status', ['menunggu', 'diverifikasi', 'diproses', 'butuh_biaya'])
            ->when($excludingComplaintId, fn ($query) => $query->where('pengaduans.id', '!=', $excludingComplaintId))
            ->exists();
    }
}
