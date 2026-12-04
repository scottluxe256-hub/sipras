<?php

namespace App\Console\Commands;

use App\Models\Complaint;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('sipras:notify-overdue-complaints')]
#[Description('Notify school staff about upcoming and overdue complaint SLAs')]
class NotifyOverdueComplaints extends Command
{
    public function handle(): int
    {
        Complaint::query()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '>', now())
            ->where('sla_deadline', '<=', now()->addDay())
            ->whereNull('sla_reminded_at')
            ->whereIn('status', ['diverifikasi', 'diproses'])
            ->chunkById(100, function ($complaints): void {
                foreach ($complaints as $complaint) {
                    $this->notifyComplaint($complaint, 'sla_reminded_at', 'SLA pengaduan mendekati batas', 'mendekati batas SLA dan memerlukan tindak lanjut.');
                }
            });

        Complaint::query()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->whereNull('sla_breached_at')
            ->whereIn('status', ['diverifikasi', 'diproses'])
            ->chunkById(100, function ($complaints): void {
                foreach ($complaints as $complaint) {
                    $this->notifyComplaint($complaint, 'sla_breached_at', 'SLA pengaduan terlewati', 'melewati batas SLA dan memerlukan tindak lanjut.');
                }
            });

        Complaint::query()
            ->whereNotNull('sla_breached_at')
            ->where('sla_deadline', '<=', now()->subDay())
            ->whereNull('sla_escalated_at')
            ->whereIn('status', ['diverifikasi', 'diproses'])
            ->chunkById(100, function ($complaints): void {
                foreach ($complaints as $complaint) {
                    $this->notifyComplaint($complaint, 'sla_escalated_at', 'Eskalasi SLA pengaduan', 'terlambat lebih dari 24 jam dan perlu dieskalasikan.');
                }
            });

        return self::SUCCESS;
    }

    private function notifyComplaint(Complaint $complaint, string $timestampColumn, string $title, string $message): void
    {
        DB::transaction(function () use ($complaint, $timestampColumn, $title, $message): void {
            $lockedComplaint = Complaint::query()->lockForUpdate()->find($complaint->id);
            if (! $lockedComplaint || $lockedComplaint->{$timestampColumn} !== null) {
                return;
            }

            if ($timestampColumn === 'sla_breached_at' && ! $lockedComplaint->isSlaOverdue()) {
                return;
            }

            $staffMembers = User::query()
                ->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan', 'wakasek', 'kasek'])
                ->where('status', 'aktif')
                ->when($timestampColumn === 'sla_escalated_at', fn ($query) => $query->whereIn('role', ['super_admin', 'admin_pengaduan', 'wakasek', 'kasek']))
                ->get();

            if ($staffMembers->isEmpty()) {
                return;
            }

            foreach ($staffMembers as $staff) {
                Notification::create([
                    'user_id' => $staff->id,
                    'complaint_id' => $lockedComplaint->id,
                    'judul' => $title,
                    'pesan' => 'Pengaduan '.$lockedComplaint->nomor.' '.$message,
                ]);
            }

            $lockedComplaint->update([$timestampColumn => now()]);
        });
    }
}
