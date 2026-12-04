<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispatcherBulkTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_verify_assigns_one_complaint_per_technician_until_their_task_finishes(): void
    {
        $admin = User::factory()->create(['role' => 'admin_pengaduan', 'status' => 'aktif']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user', 'status' => 'aktif']);

        $complaints = collect(range(1, 2))->map(fn (int $index) => Complaint::query()->create([
            'user_id' => $reporter->id,
            'nomor' => 'TBD-BULK-'.$index,
            'judul' => 'Kerusakan '.$index,
            'lokasi' => 'Ruang '.$index,
            'deskripsi' => 'Detail kerusakan '.$index,
            'status' => 'menunggu',
        ]));

        $this->actingAs($admin)
            ->post(route('complaint-admin.dispatcher.bulk'), [
                'complaint_ids' => $complaints->pluck('id')->all(),
                'decision' => 'verify',
                'prioritas' => 'sedang',
                'technician_id' => $technician->id,
                'catatan' => 'Diproses bersama.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', '1 pengaduan berhasil diproses. 1 pengaduan gagal diproses.');

        $this->assertSame(
            1,
            Complaint::query()->where('technician_id', $technician->id)->count(),
        );
        $this->assertSame(
            1,
            Notification::query()->where('user_id', $technician->id)->count(),
        );
        $this->assertSame(1, Notification::query()->where('user_id', $reporter->id)->count());
    }
}
