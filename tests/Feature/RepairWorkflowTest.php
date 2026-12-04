<?php

namespace Tests\Feature;

use App\Models\AnnualBudget;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\RepairCostRequest;
use App\Models\TechnicianAvailability;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class RepairWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_management_roles_land_on_the_management_dashboard(): void
    {
        $vicePrincipal = User::factory()->create(['role' => 'wakasek', 'status' => 'aktif']);
        $principal = User::factory()->create(['role' => 'kasek', 'status' => 'aktif']);
        $treasurer = User::factory()->create(['role' => 'bendahara', 'status' => 'aktif']);

        $this->actingAs($vicePrincipal)
            ->get(route('dashboard'))
            ->assertRedirect(route('management.dashboard'));

        $this->actingAs($principal)
            ->get(route('management.dashboard'))
            ->assertOk()
            ->assertSeeText('Kepala Sekolah');

        $this->actingAs($treasurer)
            ->get(route('management.reports.index'))
            ->assertOk()
            ->assertSeeText('Pusat Laporan SIPRAS');
    }

    public function test_workflow_dashboards_load_for_admin_management_and_technician_roles(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $treasurer = User::factory()->create(['role' => 'bendahara', 'status' => 'aktif']);

        $this->actingAs($admin)
            ->get(route('admin.dispatcher.index'))
            ->assertOk()
            ->assertSeeText('Monitoring Pengaduan');

        $this->get(route('admin.work-orders.index'))
            ->assertOk()
            ->assertSeeText('Perintah Kerja');

        $this->get(route('admin.budget-requests.index'))
            ->assertOk()
            ->assertSeeText('Pengajuan Biaya');

        $this->get(route('admin.budgets.index'))
            ->assertOk()
            ->assertSeeText('Kontrol Anggaran Perbaikan');

        $this->get(route('admin.procurement.index'))
            ->assertOk()
            ->assertSeeText('Vendor dan Pembelian');

        $this->get(route('admin.faqs.index'))
            ->assertOk()
            ->assertSeeText('Panduan Perawatan dan FAQ');

        $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSeeText('Teknisi');

        $this->get(route('teknisi.work-orders.index'))
            ->assertOk()
            ->assertSeeText('Perintah Kerja');

        $this->actingAs($treasurer)
            ->get(route('management.dashboard'))
            ->assertOk()
            ->assertSeeText('Dashboard Bendahara Sekolah');

        $this->get(route('management.budget-requests.index'))
            ->assertOk()
            ->assertSeeText('Pengajuan Biaya');

        $this->get(route('management.budgets.index'))
            ->assertOk()
            ->assertSeeText('Kontrol Anggaran Perbaikan');

        $this->get(route('management.procurement.index'))
            ->assertOk()
            ->assertSeeText('Vendor dan Pembelian');

        $complaintAdmin = User::factory()->create(['role' => 'admin_pengaduan']);
        $this->actingAs($complaintAdmin)
            ->get(route('complaint-admin.budgets.index'))
            ->assertOk()
            ->assertSeeText('Kontrol Anggaran Perbaikan');

        $this->get(route('complaint-admin.faqs.index'))
            ->assertOk()
            ->assertSeeText('Panduan Perawatan dan FAQ');
    }

    public function test_dispatcher_verifies_complaint_assigns_technician_and_sets_priority_sla(): void
    {
        $this->travelTo('2026-10-20 08:00:00');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-DISPATCH-001');

        $this->actingAs($admin)
            ->patch(route('admin.dispatcher.verify', $complaint), [
                'decision' => 'verify',
                'prioritas' => 'tinggi',
                'technician_id' => $technician->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'diverifikasi',
            'prioritas' => 'tinggi',
            'technician_id' => $technician->id,
            'sla_deadline' => '2026-10-21 08:00:00',
        ]);
        $this->assertDatabaseHas('perintah_kerjas', [
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'ditugaskan',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $technician->id,
            'judul' => 'Perintah kerja baru',
        ]);
    }

    public function test_dispatcher_rejects_unavailable_or_over_capacity_technicians(): void
    {
        $this->travelTo('2026-10-20 08:00:00');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $weekday = now()->dayOfWeek;

        $unavailableTechnician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        TechnicianAvailability::create([
            'technician_id' => $unavailableTechnician->id,
            'weekday' => $weekday,
            'is_available' => false,
            'daily_capacity' => 5,
        ]);
        $unavailableComplaint = $this->createComplaint($reporter, 'SIPRAS-UNAVAILABLE-001');

        $this->actingAs($admin)
            ->patch(route('admin.dispatcher.verify', $unavailableComplaint), [
                'decision' => 'verify',
                'prioritas' => 'sedang',
                'technician_id' => $unavailableTechnician->id,
            ])
            ->assertStatus(409);

        $capacityTechnician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        TechnicianAvailability::create([
            'technician_id' => $capacityTechnician->id,
            'weekday' => $weekday,
            'is_available' => true,
            'daily_capacity' => 1,
        ]);
        $existingComplaint = $this->createComplaint($reporter, 'SIPRAS-CAPACITY-EXISTING', 'diproses');
        WorkOrder::create([
            'pengaduan_id' => $existingComplaint->id,
            'teknisi_id' => $capacityTechnician->id,
            'status_kerja' => 'diproses',
        ]);
        $capacityComplaint = $this->createComplaint($reporter, 'SIPRAS-CAPACITY-NEW');

        $this->patch(route('admin.dispatcher.verify', $capacityComplaint), [
            'decision' => 'verify',
            'prioritas' => 'sedang',
            'technician_id' => $capacityTechnician->id,
        ])->assertStatus(409);

        $this->assertDatabaseHas('pengaduans', ['id' => $unavailableComplaint->id, 'status' => 'menunggu']);
        $this->assertDatabaseHas('pengaduans', ['id' => $capacityComplaint->id, 'status' => 'menunggu']);
        $this->assertDatabaseMissing('perintah_kerjas', ['pengaduan_id' => $capacityComplaint->id]);
    }

    public function test_technician_can_manage_a_weekly_availability_schedule(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $availability = [];
        for ($weekday = 0; $weekday <= 6; $weekday++) {
            $availability[$weekday] = [
                'is_available' => $weekday === 2 ? 1 : 0,
                'available_from' => '09:00',
                'available_until' => '17:00',
                'daily_capacity' => 4,
            ];
        }

        $this->actingAs($technician)
            ->get(route('teknisi.availability.index'))
            ->assertOk()
            ->assertSeeText('Jadwal Ketersediaan');

        $this->put(route('teknisi.availability.update'), ['availability' => $availability])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('technician_availabilities', [
            'technician_id' => $technician->id,
            'weekday' => 2,
            'is_available' => true,
            'available_from' => '09:00',
            'available_until' => '17:00',
            'daily_capacity' => 4,
        ]);
    }

    public function test_technician_availability_rejects_end_times_before_start_times(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $availability = [];
        for ($weekday = 0; $weekday <= 6; $weekday++) {
            $availability[$weekday] = [
                'is_available' => 1,
                'available_from' => '09:00',
                'available_until' => '17:00',
                'daily_capacity' => 4,
            ];
        }
        $availability[2]['available_from'] = '17:00';
        $availability[2]['available_until'] = '09:00';

        $this->actingAs($technician)
            ->put(route('teknisi.availability.update'), ['availability' => $availability])
            ->assertSessionHasErrors('availability.2.available_until');

        $this->assertDatabaseMissing('technician_availabilities', [
            'technician_id' => $technician->id,
            'weekday' => 2,
        ]);
    }

    public function test_student_cannot_dispatch_or_review_cost_requests(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($student, 'SIPRAS-ACCESS-001');
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'status_kerja' => 'butuh_biaya',
        ]);
        $costRequest = RepairCostRequest::create([
            'perintah_kerja_id' => $workOrder->id,
            'pengaduan_id' => $complaint->id,
            'estimasi_biaya' => 125000,
            'rincian_sparepart' => 'Adaptor proyektor',
        ]);

        $this->actingAs($student)
            ->get(route('admin.dispatcher.index'))
            ->assertForbidden();

        $this->patch(route('management.budget-requests.verify', $costRequest))
            ->assertForbidden();
    }

    public function test_repair_cost_submission_follows_treasury_and_principal_approval_before_disbursement(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $treasurer = User::factory()->create(['role' => 'bendahara']);
        $principal = User::factory()->create(['role' => 'kasek']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-COST-001', 'diproses');
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => User::factory()->create(['role' => 'teknisi'])->id,
            'status_kerja' => 'butuh_biaya',
            'kebutuhan_sparepart' => 'Adaptor proyektor',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.budget-requests.store', $workOrder), [
                'estimasi_biaya' => 125000,
                'rincian_sparepart' => 'Adaptor proyektor 1 unit',
            ])
            ->assertRedirect(route('admin.budget-requests.index'));

        $costRequest = RepairCostRequest::query()->firstOrFail();
        $this->assertDatabaseHas('pengajuan_biayas', [
            'id' => $costRequest->id,
            'status_pengajuan' => 'menunggu',
            'estimasi_biaya' => 125000,
            'diajukan_oleh' => $admin->id,
        ]);

        $this->actingAs($principal)
            ->patch(route('management.budget-requests.approve', $costRequest))
            ->assertStatus(409);

        $this->actingAs($treasurer)
            ->patch(route('management.budget-requests.verify', $costRequest))
            ->assertRedirect()
            ->assertSessionHas('success', 'Pengajuan biaya berhasil diverifikasi.');

        $this->actingAs($principal)
            ->patch(route('management.budget-requests.approve', $costRequest))
            ->assertRedirect()
            ->assertSessionHas('success', 'Pengajuan biaya berhasil disetujui.');

        $this->actingAs($treasurer)
            ->patch(route('management.budget-requests.disburse', $costRequest), [
                'foto_nota' => UploadedFile::fake()->image('nota.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Pencairan biaya dan bukti nota berhasil dicatat.');

        $costRequest->refresh();
        $this->assertSame('dicairkan', $costRequest->status_pengajuan);
        $this->assertSame($treasurer->id, $costRequest->dicairkan_oleh);
        Storage::disk('local')->assertExists($costRequest->foto_nota);
        $this->actingAs($treasurer)
            ->get(route('management.budget-requests.receipt', $costRequest))
            ->assertOk();
        $this->assertDatabaseHas('perintah_kerjas', [
            'id' => $workOrder->id,
            'status_kerja' => 'diproses',
        ]);

        $this->actingAs($treasurer)
            ->get(route('management.budget-requests.print', ['status' => 'dicairkan']))
            ->assertOk()
            ->assertSee('window.print()', false)
            ->assertSeeText('Adaptor proyektor 1 unit')
            ->assertSeeText('Rp 125.000');

        $this->get(route('management.budget-requests.pdf', ['status' => 'dicairkan']))
            ->assertDownload()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('management.budget-requests.excel', ['status' => 'dicairkan']))
            ->assertDownload()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_cost_request_links_a_vendor_and_warns_when_it_exceeds_the_annual_budget(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-BUDGET-WARNING', 'diproses');
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => User::factory()->create(['role' => 'teknisi'])->id,
            'status_kerja' => 'butuh_biaya',
        ]);
        $vendor = Vendor::create(['name' => 'Toko Sarana', 'is_active' => true]);
        AnnualBudget::create(['year' => now()->year, 'amount' => 100000]);

        $this->actingAs($admin)
            ->post(route('admin.budget-requests.store', $workOrder), [
                'estimasi_biaya' => 150000,
                'rincian_sparepart' => 'Lampu LED',
                'vendor_id' => $vendor->id,
            ])
            ->assertRedirect(route('admin.budget-requests.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('pengajuan_biayas', [
            'perintah_kerja_id' => $workOrder->id,
            'vendor_id' => $vendor->id,
            'estimasi_biaya' => 150000,
        ]);
    }

    public function test_receipt_is_only_available_to_management_roles_and_missing_files_return_not_found(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $reporter = User::factory()->create(['role' => 'user']);
        $treasurer = User::factory()->create(['role' => 'bendahara', 'status' => 'aktif']);
        $principal = User::factory()->create(['role' => 'kasek', 'status' => 'aktif']);
        $vicePrincipal = User::factory()->create(['role' => 'wakasek', 'status' => 'aktif']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-COST-RECEIPT-001');
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => User::factory()->create(['role' => 'teknisi'])->id,
            'status_kerja' => 'butuh_biaya',
        ]);
        $costRequest = RepairCostRequest::create([
            'perintah_kerja_id' => $workOrder->id,
            'pengaduan_id' => $complaint->id,
            'diajukan_oleh' => $reporter->id,
            'status_pengajuan' => 'dicairkan',
            'foto_nota' => 'repair-receipts/missing.jpg',
            'estimasi_biaya' => 100000,
            'rincian_sparepart' => 'Adaptor proyektor',
        ]);

        $this->actingAs($reporter)
            ->get(route('management.budget-requests.receipt', $costRequest))
            ->assertForbidden();

        $this->actingAs($treasurer)
            ->get(route('management.budget-requests.receipt', $costRequest))
            ->assertNotFound();

        Storage::disk('public')->put('repair-receipts/missing.jpg', 'legacy receipt');

        $this->actingAs($principal)
            ->get(route('management.budget-requests.receipt', $costRequest))
            ->assertOk();

        $this->actingAs($vicePrincipal)
            ->get(route('management.budget-requests.receipt', $costRequest))
            ->assertOk();
    }

    public function test_receipt_denies_guests_and_path_traversal(): void
    {
        Storage::fake('local');
        $reporter = User::factory()->create(['role' => 'user']);
        $treasurer = User::factory()->create(['role' => 'bendahara', 'status' => 'aktif']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-COST-PATH-001');
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => User::factory()->create(['role' => 'teknisi'])->id,
            'status_kerja' => 'butuh_biaya',
        ]);
        $costRequest = RepairCostRequest::create([
            'perintah_kerja_id' => $workOrder->id,
            'pengaduan_id' => $complaint->id,
            'diajukan_oleh' => $reporter->id,
            'status_pengajuan' => 'dicairkan',
            'foto_nota' => '../private-receipt.jpg',
            'estimasi_biaya' => 100000,
            'rincian_sparepart' => 'Adaptor proyektor',
        ]);

        $this->get(route('management.budget-requests.receipt', $costRequest))
            ->assertRedirect(route('login'));

        $this->actingAs($treasurer)
            ->get(route('management.budget-requests.receipt', $costRequest))
            ->assertNotFound();

        Storage::disk('local')->put('private-receipt.jpg', 'must not be served');

        $this->actingAs($treasurer)
            ->get(route('management.budget-requests.receipt', $costRequest))
            ->assertNotFound();
    }

    public function test_receipt_rejects_windows_absolute_and_backslash_paths(): void
    {
        Storage::fake('local');
        $treasurer = User::factory()->create(['role' => 'bendahara', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-COST-PATH-WINDOWS-001');
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => User::factory()->create(['role' => 'teknisi'])->id,
            'status_kerja' => 'butuh_biaya',
        ]);

        foreach ([['repair-receipts\\private.jpg', 'windows backslash'], ['C:\\private.jpg', 'windows absolute'], ['//server/share/private.jpg', 'UNC']] as [$path]) {
            $costRequest = RepairCostRequest::create([
                'perintah_kerja_id' => $workOrder->id,
                'pengaduan_id' => $complaint->id,
                'diajukan_oleh' => $reporter->id,
                'status_pengajuan' => 'dicairkan',
                'foto_nota' => $path,
                'estimasi_biaya' => 100000,
                'rincian_sparepart' => 'Adaptor proyektor',
            ]);

            $this->actingAs($treasurer)
                ->get(route('management.budget-requests.receipt', $costRequest))
                ->assertNotFound();
        }
    }

    public function test_disbursement_failure_removes_uploaded_receipt_and_preserves_records(): void
    {
        Storage::fake('local');
        $treasurer = User::factory()->create(['role' => 'bendahara', 'status' => 'aktif']);
        $principal = User::factory()->create(['role' => 'kasek', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-COST-ROLLBACK-001', 'diproses');
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => User::factory()->create(['role' => 'teknisi'])->id,
            'status_kerja' => 'butuh_biaya',
        ]);
        $costRequest = RepairCostRequest::create([
            'perintah_kerja_id' => $workOrder->id,
            'pengaduan_id' => $complaint->id,
            'diajukan_oleh' => $reporter->id,
            'status_pengajuan' => 'disetujui',
            'disetujui_oleh' => $principal->id,
            'estimasi_biaya' => 100000,
            'rincian_sparepart' => 'Adaptor proyektor',
        ]);

        RepairCostRequest::updating(function (): never {
            throw new RuntimeException('Simulated persistence failure');
        });

        $this->actingAs($treasurer)
            ->patch(route('management.budget-requests.disburse', $costRequest), [
                'foto_nota' => UploadedFile::fake()->image('nota.jpg'),
            ])
            ->assertServerError();

        $costRequest->refresh();
        $this->assertSame('disetujui', $costRequest->status_pengajuan);
        $this->assertNull($costRequest->foto_nota);
        $this->assertSame('butuh_biaya', $workOrder->refresh()->status_kerja);
        Storage::disk('local')->assertDirectoryEmpty('repair-receipts');
    }

    public function test_technician_must_upload_after_photo_and_can_print_the_assigned_work_order(): void
    {
        Storage::fake('local');
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user', 'phone' => '081234567890']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-WORK-001', 'diproses');
        $complaint->update(['technician_id' => $technician->id]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'diproses',
        ]);

        $this->actingAs($technician)
            ->put(route('teknisi.complaints.status', $complaint), [
                'status' => 'selesai',
                'isi' => 'Lampu sudah diganti.',
            ])
            ->assertSessionHasErrors('foto_setelah');

        $this->put(route('teknisi.complaints.status', $complaint), [
            'status' => 'selesai',
            'isi' => 'Lampu sudah diganti.',
            'rincian_tindakan' => 'Mengganti lampu.',
            'foto_setelah' => UploadedFile::fake()->image('hasil.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseHas('perintah_kerjas', [
            'id' => $workOrder->id,
            'status_kerja' => 'selesai',
            'rincian_tindakan' => 'Mengganti lampu.',
        ]);
        $this->assertNotNull($complaint->fresh()->foto_setelah);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $reporter->id,
            'complaint_id' => $complaint->id,
            'judul' => 'Progres perbaikan diperbarui',
        ]);

        $this->get(route('teknisi.work-orders.print', $workOrder))
            ->assertOk()
            ->assertSee('window.print()', false)
            ->assertSeeText('SURAT PERINTAH KERJA PERBAIKAN SARANA DAN PRASARANA')
            ->assertSeeText('Mengganti lampu.');

        $this->get(route('teknisi.work-orders.pdf', $workOrder))
            ->assertDownload()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('teknisi.work-orders.excel', $workOrder))
            ->assertDownload()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $this->actingAs($otherTechnician)
            ->get(route('teknisi.work-orders.pdf', $workOrder))
            ->assertForbidden();

        $this->actingAs($otherTechnician)
            ->get(route('teknisi.work-orders.excel', $workOrder))
            ->assertForbidden();
    }

    public function test_only_the_complaint_owner_can_rate_a_completed_repair_once(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($owner, 'SIPRAS-RATING-001', 'selesai');

        $this->actingAs($otherStudent)
            ->post(route('complaints.rating', $complaint), ['stars' => 5])
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('complaints.rating', $complaint), ['stars' => 5])
            ->assertStatus(409);

        $this->actingAs($owner)
            ->post(route('complaints.confirm-completion', $complaint))
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('complaints.rating', $complaint), ['stars' => 6])
            ->assertSessionHasErrors('stars');

        $this->actingAs($owner)
            ->post(route('complaints.rating', $complaint), [
                'stars' => 5,
                'feedback' => 'Perbaikan cepat dan rapi.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ratings', [
            'pengaduan_id' => $complaint->id,
            'user_id' => $owner->id,
            'stars' => 5,
            'feedback' => 'Perbaikan cepat dan rapi.',
        ]);

        $this->actingAs($owner)
            ->post(route('complaints.rating', $complaint), ['stars' => 4])
            ->assertStatus(409);
    }

    public function test_asset_history_can_be_printed_downloaded_as_pdf_and_exported_to_excel(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $facility = Facility::create([
            'nama' => 'Proyektor kelas',
            'kode' => 'AST-001',
            'lokasi' => 'Ruang kelas 10',
            'kondisi' => 'rusak_ringan',
            'jumlah' => 1,
            'status' => 'aktif',
        ]);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-ASSET-001', 'selesai', 'Proyektor mati');
        $complaint->update(['deskripsi' => 'Proyektor mati']);
        $complaint->update(['sarana_id' => $facility->id]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'status_kerja' => 'selesai',
            'rincian_tindakan' => 'Mengganti kabel daya.',
        ]);
        RepairCostRequest::create([
            'perintah_kerja_id' => $workOrder->id,
            'pengaduan_id' => $complaint->id,
            'estimasi_biaya' => 125000,
            'rincian_sparepart' => 'Kabel daya',
            'status_pengajuan' => 'dicairkan',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.facilities.history.print', $facility))
            ->assertOk()
            ->assertSee('window.print()', false)
            ->assertSeeText('AST-001')
            ->assertSeeText('Proyektor mati')
            ->assertSeeText('Mengganti kabel daya.')
            ->assertSeeText('Kategori:')
            ->assertSeeText('Total Biaya Pemeliharaan yang Sudah Dikeluarkan:')
            ->assertSeeText('Rp 125.000');

        $this->get(route('admin.facilities.history.pdf', $facility))
            ->assertDownload()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin.facilities.history.excel', $facility))
            ->assertDownload()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_sla_command_notifies_staff_once_for_each_overdue_complaint(): void
    {
        $this->travelTo('2026-10-20 10:00:00');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $vicePrincipal = User::factory()->create(['role' => 'wakasek', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-SLA-001', 'diproses');
        $complaint->update(['sla_deadline' => now()->subMinute()]);

        $this->artisan('sipras:notify-overdue-complaints')->assertSuccessful();
        $this->artisan('sipras:notify-overdue-complaints')->assertSuccessful();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'sla_breached_at' => '2026-10-20 10:00:00',
        ]);
        $this->assertSame(1, DB::table('notifikasis')->where('user_id', $admin->id)->where('judul', 'SLA pengaduan terlewati')->count());
        $this->assertSame(1, DB::table('notifikasis')->where('user_id', $vicePrincipal->id)->where('judul', 'SLA pengaduan terlewati')->count());
    }

    public function test_sla_command_sends_due_reminders_once_and_escalates_severe_overdue_complaints(): void
    {
        $this->travelTo('2026-10-20 10:00:00');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $vicePrincipal = User::factory()->create(['role' => 'wakasek', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user']);
        $upcomingComplaint = $this->createComplaint($reporter, 'SIPRAS-SLA-REMINDER', 'diproses');
        $upcomingComplaint->update(['sla_deadline' => now()->addHours(12)]);
        $escalatedComplaint = $this->createComplaint($reporter, 'SIPRAS-SLA-ESCALATE', 'diproses');
        $escalatedComplaint->update([
            'sla_deadline' => now()->subHours(25),
            'sla_breached_at' => now()->subHours(24),
        ]);

        $this->artisan('sipras:notify-overdue-complaints')->assertSuccessful();
        $this->artisan('sipras:notify-overdue-complaints')->assertSuccessful();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $upcomingComplaint->id,
            'sla_reminded_at' => '2026-10-20 10:00:00',
        ]);
        $this->assertDatabaseHas('pengaduans', [
            'id' => $escalatedComplaint->id,
            'sla_escalated_at' => '2026-10-20 10:00:00',
        ]);
        $this->assertSame(1, DB::table('notifikasis')
            ->where('user_id', $admin->id)
            ->where('judul', 'SLA pengaduan mendekati batas')
            ->count());
        $this->assertSame(1, DB::table('notifikasis')
            ->where('user_id', $vicePrincipal->id)
            ->where('judul', 'Eskalasi SLA pengaduan')
            ->count());
        $this->assertSame(0, DB::table('notifikasis')
            ->where('user_id', $admin->id)
            ->where('judul', 'Eskalasi SLA pengaduan')
            ->count());
    }

    public function test_sla_command_ignores_waiting_and_rejected_complaints(): void
    {
        $this->travelTo('2026-10-20 10:00:00');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user']);
        $waitingComplaint = $this->createComplaint($reporter, 'SIPRAS-SLA-WAITING', 'menunggu');
        $rejectedComplaint = $this->createComplaint($reporter, 'SIPRAS-SLA-REJECTED', 'ditolak');
        $waitingComplaint->update(['sla_deadline' => now()->subMinute()]);
        $rejectedComplaint->update(['sla_deadline' => now()->subMinute()]);

        $this->artisan('sipras:notify-overdue-complaints')->assertSuccessful();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $waitingComplaint->id,
            'sla_breached_at' => null,
        ]);
        $this->assertDatabaseHas('pengaduans', [
            'id' => $rejectedComplaint->id,
            'sla_breached_at' => null,
        ]);
        $this->assertSame(0, DB::table('notifikasis')
            ->where('user_id', $admin->id)
            ->where('judul', 'SLA pengaduan terlewati')
            ->count());
    }

    public function test_sla_command_does_not_mark_a_complaint_breached_without_active_staff_to_notify(): void
    {
        $this->travelTo('2026-10-20 10:00:00');
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, 'SIPRAS-SLA-NO-STAFF', 'diproses');
        $complaint->update(['sla_deadline' => now()->subMinute()]);

        $this->artisan('sipras:notify-overdue-complaints')->assertSuccessful();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'sla_breached_at' => null,
        ]);
    }

    private function createComplaint(User $reporter, string $number, string $status = 'menunggu', string $title = 'Sarana perlu diperbaiki'): Complaint
    {
        $id = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => $number,
            'judul' => $title,
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Kerusakan perlu diperiksa.',
            'status' => $status,
            'prioritas' => 'sedang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Complaint::findOrFail($id);
    }
}
