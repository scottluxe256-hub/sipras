<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TechnicianAssignmentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_cannot_manage_technician_accounts(): void
    {
        /** @var User $teacher */
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)
            ->get(route('guru.technicians.index'))
            ->assertSeeText('Kontak dan Beban Tugas')
            ->assertDontSeeText('Buat akun teknisi');

        $this->actingAs($teacher)
            ->post(route('guru.technicians.store'))
            ->assertForbidden();
    }

    public function test_super_admin_can_update_and_delete_an_unused_technician_account(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create([
            'role' => 'teknisi',
            'name' => 'Teknisi Lama',
            'email' => 'teknisi.lama@example.test',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.technicians.edit', $technician))
            ->assertOk()
            ->assertSeeText('Edit Akun Teknisi');

        $this->put(route('admin.technicians.update', $technician), [
            'name' => 'Teknisi Baru',
            'email' => 'teknisi.baru@example.test',
            'phone' => '081234567890',
            'position' => 'Teknisi Listrik',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect(route('admin.technicians.index'));

        $technician->refresh();
        $this->assertSame('Teknisi Baru', $technician->name);
        $this->assertTrue(Hash::check('password-baru', $technician->password));

        $this->post(route('admin.technicians.toggle-status', $technician))
            ->assertSessionHas('success');
        $this->assertSame('nonaktif', $technician->fresh()->status);

        $this->delete(route('admin.technicians.destroy', $technician))
            ->assertRedirect(route('admin.technicians.index'));
        $this->assertSoftDeleted('users', ['id' => $technician->id]);
    }

    public function test_admin_must_reassign_open_work_before_disabling_a_technician(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user']);
        DB::table('pengaduans')->insert([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-ACTIVE-ASSIGNMENT',
            'judul' => 'Perbaikan pintu kelas',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Pintu macet.',
            'status' => 'diproses',
            'technician_id' => $technician->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->post(route('admin.technicians.toggle-status', $technician))
            ->assertSessionHas('error');

        $this->assertSame('aktif', $technician->fresh()->status);
    }

    public function test_teacher_cannot_assign_a_technician_or_see_assignment_actions(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'name' => 'Admin Tidak Ditugaskan']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-TEACHER-ASSIGNMENT',
            'judul' => 'Perbaikan lampu laboratorium',
            'lokasi' => 'Laboratorium',
            'deskripsi' => 'Lampu perlu diperiksa.',
            'status' => 'diverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.technicians.index'))
            ->assertSeeText($technician->name)
            ->assertDontSeeText($superAdmin->name);

        $this->actingAs($teacher)
            ->get(route('guru.complaints.show', $complaintId))
            ->assertOk()
            ->assertDontSeeText('Tugaskan teknisi');

        $this->actingAs($teacher)
            ->patch('/guru/complaints/'.$complaintId.'/technician', [
                'technician_id' => $superAdmin->id,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'technician_id' => null,
        ]);

    }

    public function test_technician_status_update_rolls_back_and_removes_photo_after_database_failure(): void
    {
        Storage::fake('local');
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-ROLLBACK-001',
            'judul' => 'Perbaikan lampu',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Lampu mati.',
            'status' => 'diproses',
            'technician_id' => $technician->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Event::listen('eloquent.updated: '.Complaint::class, static function (): void {
            throw new \RuntimeException('Simulated complaint update failure.');
        });

        $this->actingAs($technician)
            ->put(route('teknisi.complaints.status', $complaintId), [
                'status' => 'selesai',
                'isi' => 'Lampu sudah diperbaiki.',
                'foto_setelah' => UploadedFile::fake()->image('hasil-perbaikan.jpg'),
            ])
            ->assertServerError();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'diproses',
            'foto_setelah' => null,
            'completed_at' => null,
        ]);
        $this->assertDatabaseMissing('perintah_kerjas', ['pengaduan_id' => $complaintId]);
        $this->assertDatabaseMissing('tanggapans', ['pengaduan_id' => $complaintId]);
        $this->assertSame([], Storage::disk('local')->allFiles('completed-repairs'));
    }

    public function test_teacher_cannot_open_the_technician_dashboard(): void
    {
        /** @var User $teacher */
        $teacher = User::factory()->create(['role' => 'guru']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-TEACHER-MONITOR',
            'judul' => 'Laporan uji akses guru',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Laporan untuk uji akses.',
            'status' => 'diproses',
            'technician_id' => $technician->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($teacher)
            ->get(route('teknisi.dashboard'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('admin.technicians.dashboard', $technician))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->put(route('admin.technicians.complaints.status', [$technician, $complaintId]), [
                'status' => 'selesai',
                'isi' => 'Tidak boleh dilakukan guru.',
            ])
            ->assertForbidden();
    }

    public function test_super_admin_can_open_the_technician_dashboard(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->get(route('teknisi.dashboard'))
            ->assertOk();
    }

    public function test_super_admin_can_manage_assigned_work_from_a_technician_dashboard(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi', 'name' => 'Teknisi Pantauan']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi', 'name' => 'Teknisi Lain']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-MONITOR-001',
            'judul' => 'Perbaikan jendela kelas',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Jendela perlu diperbaiki.',
            'status' => 'diproses',
            'technician_id' => $technician->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherComplaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-MONITOR-002',
            'judul' => 'Perbaikan meja kelas',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Meja perlu diperbaiki.',
            'status' => 'diproses',
            'technician_id' => $otherTechnician->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.technicians.dashboard', $technician))
            ->assertOk()
            ->assertSeeText('Kelola Dashboard Teknisi')
            ->assertSeeText('Teknisi Pantauan')
            ->assertSeeText('Perbaikan jendela kelas')
            ->assertSeeText('Simpan progres')
            ->assertSee('action="'.route('admin.technicians.complaints.status', [$technician, $complaintId]).'"', false);

        $this->put(route('admin.technicians.complaints.status', [$technician, $complaintId]), [
            'status' => 'selesai',
            'isi' => 'Sudah diperbaiki.',
            'foto_setelah' => UploadedFile::fake()->image('hasil-perbaikan.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'selesai',
            'technician_id' => $technician->id,
        ]);
        $this->assertDatabaseHas('tanggapans', [
            'pengaduan_id' => $complaintId,
            'user_id' => $superAdmin->id,
            'status' => 'selesai',
            'isi' => 'Sudah diperbaiki.',
        ]);
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $superAdmin->id,
            'referensi' => $complaintId,
            'aktivitas' => 'Super Admin memperbarui tugas teknisi Teknisi Pantauan menjadi selesai',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $reporter->id,
            'judul' => 'Progres perbaikan diperbarui',
        ]);

        $this->put(route('admin.technicians.complaints.status', [$technician, $otherComplaintId]), [
            'status' => 'selesai',
            'isi' => 'Admin tidak menargetkan teknisi yang benar.',
        ])->assertNotFound();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $otherComplaintId,
            'status' => 'diproses',
            'technician_id' => $otherTechnician->id,
        ]);
    }

    public function test_super_admin_can_assign_a_ready_report_from_the_combined_team_page(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        /** @var User $technician */
        $technician = User::factory()->create(['role' => 'teknisi']);
        /** @var User $reporter */
        $reporter = User::factory()->create(['role' => 'siswa']);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-ASSIGN-001',
            'judul' => 'Perbaikan proyektor kelas',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Proyektor tidak menyala.',
            'status' => 'diverifikasi',
            'prioritas' => 'sedang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.technicians.index'))
            ->assertSeeText('Antrean Penugasan Teknisi')
            ->assertSeeText('Perbaikan proyektor kelas')
            ->assertSeeText($technician->name);

        $this->actingAs($superAdmin)
            ->patch(route('admin.complaints.technician', $complaintId), [
                'technician_id' => $technician->id,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'technician_id' => $technician->id,
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $technician->id,
            'judul' => 'Tugas perbaikan baru',
            'pesan' => 'Pengaduan SIPRAS-ASSIGN-001 ditugaskan kepada Anda.',
        ]);

        $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertSeeText('Perbaikan proyektor kelas')
            ->assertSeeText('SIPRAS-ASSIGN-001');
    }

    public function test_admin_navigation_has_one_combined_technician_link(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        /** @var User $teacher */
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($superAdmin)
            ->get(route('admin.technicians.index'))
            ->assertSeeText('Tim Teknisi & Penugasan')
            ->assertSeeText('Antrean Penugasan Teknisi')
            ->assertDontSeeText('Dashboard Teknisi');

        $this->actingAs($teacher)
            ->get(route('guru.dashboard'))
            ->assertDontSee('href="'.route('teknisi.dashboard').'"', false);

        $this->actingAs($teacher)
            ->get(route('guru.technicians.index'))
            ->assertSeeText('Lihat kontak teknisi aktif')
            ->assertDontSeeText('Antrean Penugasan Teknisi')
            ->assertDontSeeText('Dashboard Teknisi');
    }

    public function test_technician_with_open_task_cannot_be_reassigned_until_repair_finishes(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        /** @var User $busyTechnician */
        $busyTechnician = User::factory()->create(['role' => 'teknisi']);
        /** @var User $reporter */
        $reporter = User::factory()->create(['role' => 'user']);

        $busyComplaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-BUSY-ASSIGNMENT',
            'judul' => 'Pintu kelas rusak',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Pintu macet.',
            'status' => 'diproses',
            'technician_id' => $busyTechnician->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $newComplaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-NEW-ASSIGNMENT',
            'judul' => 'Lampu ruang guru mati',
            'lokasi' => 'Ruang guru',
            'deskripsi' => 'Lampu mati.',
            'status' => 'diverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.complaints.technician', $newComplaintId), [
                'technician_id' => $busyTechnician->id,
            ])
            ->assertStatus(409);

        $this->assertDatabaseMissing('pengaduans', [
            'id' => $newComplaintId,
            'technician_id' => $busyTechnician->id,
        ]);

        $this->actingAs($busyTechnician)
            ->put(route('teknisi.complaints.status', $busyComplaintId), [
                'status' => 'selesai',
                'isi' => 'Pintu sudah diperbaiki.',
                'foto_setelah' => UploadedFile::fake()->image('pintu-ok.jpg'),
            ])
            ->assertSessionHas('success');

        $this->actingAs($superAdmin)
            ->patch(route('admin.complaints.technician', $newComplaintId), [
                'technician_id' => $busyTechnician->id,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pengaduans', [
            'id' => $newComplaintId,
            'technician_id' => $busyTechnician->id,
        ]);
    }

    public function test_assignment_queue_hides_complaints_once_technician_assigned(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        /** @var User $technician */
        $technician = User::factory()->create(['role' => 'teknisi']);
        /** @var User $reporter */
        $reporter = User::factory()->create(['role' => 'user']);

        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-QUEUE-ASSIGN',
            'judul' => 'Printer TU macet',
            'lokasi' => 'Ruang TU',
            'deskripsi' => 'Printer macet.',
            'status' => 'diverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.technicians.index'))
            ->assertSeeText('Printer TU macet');

        $this->actingAs($superAdmin)
            ->patch(route('admin.complaints.technician', $complaintId), [
                'technician_id' => $technician->id,
            ])
            ->assertSessionHas('success');

        $this->actingAs($superAdmin)
            ->get(route('admin.technicians.index'))
            ->assertDontSeeText('Printer TU macet');
    }

    public function test_work_order_pdf_includes_after_photo_when_available(): void
    {
        Storage::fake('local');

        /** @var User $superAdmin */
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        /** @var User $technician */
        $technician = User::factory()->create(['role' => 'teknisi']);
        /** @var User $reporter */
        $reporter = User::factory()->create(['role' => 'user']);

        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SIPRAS-WO-PHOTO',
            'judul' => 'Lampu koridor mati',
            'lokasi' => 'Koridor',
            'deskripsi' => 'Lampu mati.',
            'status' => 'selesai',
            'technician_id' => $technician->id,
            'foto' => 'complaints/kerusakan.png',
            'foto_setelah' => 'completed-repairs/hasil.png',
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Storage::disk('local')->put('complaints/kerusakan.png', 'kerusakan');
        Storage::disk('local')->put('completed-repairs/hasil.png', 'hasil');

        $workOrderId = DB::table('perintah_kerjas')->insertGetId([
            'pengaduan_id' => $complaintId,
            'teknisi_id' => $technician->id,
            'ditugaskan_oleh' => $superAdmin->id,
            'status_kerja' => 'selesai',
            'tgl_penanganan' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.work-orders.pdf', ['workOrder' => $workOrderId]))
            ->assertOk();
    }
}
