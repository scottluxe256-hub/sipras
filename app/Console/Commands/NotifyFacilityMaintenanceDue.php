<?php

namespace App\Console\Commands;

use App\Models\FacilityMaintenancePlan;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('sipras:notify-due-maintenance')]
#[Description('Notify technicians and staff about due facility maintenance')]
class NotifyFacilityMaintenanceDue extends Command
{
    public function handle(): int
    {
        FacilityMaintenancePlan::query()
            ->where('is_active', true)
            ->where('next_due_at', '<=', now())
            ->whereNull('reminder_sent_at')
            ->chunkById(100, function ($plans): void {
                foreach ($plans as $plan) {
                    DB::transaction(function () use ($plan): void {
                        $lockedPlan = FacilityMaintenancePlan::query()
                            ->with('facility:id,nama,kode')
                            ->lockForUpdate()
                            ->find($plan->id);

                        if (
                            ! $lockedPlan
                            || ! $lockedPlan->is_active
                            || $lockedPlan->reminder_sent_at
                            || $lockedPlan->next_due_at->isFuture()
                        ) {
                            return;
                        }

                        $recipients = User::query()
                            ->where('status', 'aktif')
                            ->where(function ($query) use ($lockedPlan): void {
                                $query->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan'])
                                    ->when($lockedPlan->assigned_technician_id, fn ($query, int $technicianId) => $query->orWhereKey($technicianId));
                            })
                            ->get();

                        if ($recipients->isEmpty()) {
                            return;
                        }

                        foreach ($recipients as $recipient) {
                            Notification::create([
                                'user_id' => $recipient->id,
                                'judul' => 'Pemeliharaan sarana jatuh tempo',
                                'pesan' => 'Jadwal pemeliharaan '.$lockedPlan->facility->kode.' — '.$lockedPlan->facility->nama.' sudah jatuh tempo dan memerlukan pemeriksaan.',
                            ]);
                        }

                        $lockedPlan->update(['reminder_sent_at' => now()]);
                    });
                }
            });

        return self::SUCCESS;
    }
}
