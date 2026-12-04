<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComplaintAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_complaint_admin_has_a_separate_dashboard_and_can_open_reports(): void
    {
        $complaintAdmin = User::factory()->create([
            'role' => 'admin_pengaduan',
            'status' => 'aktif',
        ]);

        $this->actingAs($complaintAdmin)
            ->get(route('complaint-admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Monitoring Pengaduan');

        $this->actingAs($complaintAdmin)
            ->get(route('complaint-admin.reports.index', ['print' => 1]))
            ->assertOk();

        $this->get(route('complaint-admin.reports.index'))
            ->assertOk()
            ->assertSee(route('complaint-admin.budget-requests.print'))
            ->assertSee(route('complaint-admin.budget-requests.pdf'))
            ->assertSee(route('complaint-admin.budget-requests.excel'));
    }

    public function test_complaint_admin_can_assign_a_technician_to_a_verified_complaint(): void
    {
        $complaintAdmin = User::factory()->create([
            'role' => 'admin_pengaduan',
            'status' => 'aktif',
        ]);
        $reporter = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create([
            'role' => 'teknisi',
            'status' => 'aktif',
        ]);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SP-202610-000032',
            'judul' => 'Kipas rusak',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Kipas tidak berputar.',
            'status' => 'diverifikasi',
            'prioritas' => 'sedang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $complaint = Complaint::findOrFail($complaintId);

        $this->actingAs($complaintAdmin)
            ->patch(route('complaint-admin.complaints.technician', $complaint), [
                'technician_id' => $technician->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'technician_id' => $technician->id,
        ]);
        $this->assertDatabaseHas('perintah_kerjas', [
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'ditugaskan',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $technician->id,
            'judul' => 'Tugas perbaikan baru',
        ]);
    }

    public function test_complaint_admin_work_order_actions_use_complaint_admin_routes(): void
    {
        $complaintAdmin = User::factory()->create([
            'role' => 'admin_pengaduan',
            'status' => 'aktif',
        ]);
        $reporter = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create([
            'role' => 'teknisi',
            'status' => 'aktif',
        ]);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SP-202610-000033',
            'judul' => 'Proyektor rusak',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Proyektor tidak menyala.',
            'status' => 'diproses',
            'prioritas' => 'sedang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaintId,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'butuh_biaya',
        ]);

        $this->actingAs($complaintAdmin)
            ->get(route('complaint-admin.work-orders.index'))
            ->assertOk()
            ->assertSee(route('complaint-admin.work-orders.print', $workOrder))
            ->assertSee(route('complaint-admin.work-orders.pdf', $workOrder))
            ->assertSee(route('complaint-admin.work-orders.excel', $workOrder))
            ->assertSee(route('complaint-admin.budget-requests.create', $workOrder));
    }
}
