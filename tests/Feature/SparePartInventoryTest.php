<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\SparePart;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SparePartInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_spare_part_and_receive_stock_with_movement_history(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'aktif']);

        $this->actingAs($admin)
            ->post(route('admin.spare-parts.store'), [
                'code' => 'SP-001',
                'name' => 'Kabel HDMI',
                'unit' => 'buah',
                'opening_stock' => 3,
                'minimum_stock' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $part = SparePart::query()->firstOrFail();
        $this->post(route('admin.spare-parts.receive', $part), ['quantity' => 4])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('spare_parts', ['id' => $part->id, 'stock' => 7]);
        $this->assertDatabaseCount('spare_part_movements', 2);
    }

    public function test_assigned_technician_can_record_usage_and_stock_cannot_go_below_zero(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $workOrder = $this->createWorkOrder($technician);
        $part = SparePart::create([
            'code' => 'SP-002',
            'name' => 'Adaptor',
            'unit' => 'buah',
            'stock' => 5,
            'minimum_stock' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($technician)
            ->post(route('teknisi.work-orders.spare-parts.store', $workOrder), [
                'spare_part_id' => $part->id,
                'quantity' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('spare_parts', ['id' => $part->id, 'stock' => 3]);
        $this->assertDatabaseHas('work_order_spare_parts', [
            'work_order_id' => $workOrder->id,
            'spare_part_id' => $part->id,
            'quantity' => 2,
        ]);

        $this->post(route('teknisi.work-orders.spare-parts.store', $workOrder), [
            'spare_part_id' => $part->id,
            'quantity' => 4,
        ])->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('spare_parts', ['id' => $part->id, 'stock' => 3]);
        $this->assertDatabaseCount('spare_part_movements', 1);
    }

    public function test_unprivileged_user_cannot_manage_inventory(): void
    {
        $student = User::factory()->create(['role' => 'user', 'status' => 'aktif']);

        $this->actingAs($student)
            ->get(route('admin.spare-parts.index'))
            ->assertForbidden();
    }

    private function createWorkOrder(User $technician): WorkOrder
    {
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::create([
            'user_id' => $reporter->id,
            'nomor' => 'SP-202611-000001',
            'judul' => 'Perbaikan proyektor',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Tidak menyala.',
            'status' => 'diproses',
            'technician_id' => $technician->id,
        ]);

        return WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'diproses',
        ]);
    }
}
