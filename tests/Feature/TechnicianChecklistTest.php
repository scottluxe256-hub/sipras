<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TechnicianChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_a_work_order_creates_a_default_checklist_that_the_assigned_technician_can_tick(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $complaint = Complaint::query()->create([
            'user_id' => $reporter->id,
            'nomor' => 'SP-TEST-CHECKLIST',
            'judul' => 'Lampu kelas mati',
            'lokasi' => 'Ruang 3',
            'deskripsi' => 'Lampu tidak menyala.',
            'status' => 'diproses',
            'technician_id' => $technician->id,
        ]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'diproses',
        ]);

        $this->assertDatabaseCount('work_order_checklists', count(WorkOrder::DEFAULT_CHECKLIST));

        $this->actingAs($technician)
            ->get(route('teknisi.work-orders.index'))
            ->assertOk()
            ->assertSeeText('Periksa kerusakan');

        $item = $workOrder->checklistItems()->firstOrFail();

        $this->actingAs($technician)
            ->patch(route('teknisi.work-orders.checklist', [$workOrder, $item]), ['is_done' => 1])
            ->assertRedirect();

        $this->assertNotNull($item->fresh()->completed_at);
    }

    public function test_another_technician_cannot_tick_someone_elses_checklist(): void
    {
        $owner = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $other = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $complaint = Complaint::query()->create([
            'user_id' => $reporter->id,
            'nomor' => 'SP-TEST-CHECKLIST-2',
            'judul' => 'Pintu macet',
            'lokasi' => 'Ruang 4',
            'deskripsi' => 'Pintu tidak bisa ditutup.',
            'status' => 'diproses',
            'technician_id' => $owner->id,
        ]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $owner->id,
            'status_kerja' => 'diproses',
        ]);
        $item = $workOrder->checklistItems()->firstOrFail();

        $this->actingAs($other)
            ->patch(route('teknisi.work-orders.checklist', [$workOrder, $item]), ['is_done' => 1])
            ->assertNotFound();

        $this->assertNull($item->fresh()->completed_at);
    }
}
