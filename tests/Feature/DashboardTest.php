<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_reports_from_all_users(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $reporter = User::factory()->create(['role' => 'siswa']);
        $this->createReport($reporter, 'SIPRAS-ADMIN-001', 'Laporan seluruh sekolah');
        $this->createReport($admin, 'SIPRAS-ADMIN-002', 'Laporan admin', 'diproses');
        $this->createReport($reporter, 'SIPRAS-ADMIN-003', 'Laporan diverifikasi', 'diverifikasi');
        $this->createReport($reporter, 'SIPRAS-ADMIN-004', 'Laporan ditolak', 'ditolak');
        $this->createReport($reporter, 'SIPRAS-ADMIN-005', 'Laporan selesai', 'selesai');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertSeeText('Laporan seluruh sekolah')
            ->assertSeeText('Riwayat Pengaduan Terbaru')
            ->assertSeeText('Pengaduan masuk per bulan')
            ->assertSeeText('Status seluruh pengaduan')
            ->assertSeeText('Pengaduan menurut kategori')
            ->assertSeeText('Akun pengguna menurut peran')
            ->assertSeeText('selama 6 bulan terakhir')
            ->assertSee('href="'.route('admin.dashboard').'#complaint-history"', false)
            ->assertViewHas('counts', fn ($counts): bool => (int) $counts->total === 5
                && (int) $counts->menunggu === 1
                && (int) $counts->diverifikasi === 1
                && (int) $counts->diproses === 1
                && (int) $counts->selesai === 1
                && (int) $counts->ditolak === 1);
    }

    public function test_student_dashboard_only_shows_their_own_reports(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);
        $otherStudent = User::factory()->create(['role' => 'siswa']);
        $this->createReport($student, 'SIPRAS-STUDENT-001', 'Laporan milik saya');
        $this->createReport($otherStudent, 'SIPRAS-STUDENT-002', 'Laporan milik orang lain', 'selesai');

        $this->actingAs($student)
            ->get(route('user.dashboard'))
            ->assertSeeText('Laporan milik saya')
            ->assertSeeText('Riwayat Pengaduan Saya')
            ->assertSeeText('Jumlah laporan Anda yang dibuat setiap bulan selama 6 bulan terakhir.')
            ->assertSee('href="'.route('user.complaints.index').'"', false)
            ->assertDontSeeText('Laporan milik orang lain')
            ->assertDontSeeText('Pengaduan menurut kategori')
            ->assertViewHas('counts', fn ($counts): bool => (int) $counts->total === 1
                && (int) $counts->menunggu === 1
                && (int) $counts->diverifikasi === 0
                && (int) $counts->selesai === 0
                && (int) $counts->ditolak === 0);
    }

    public function test_guru_dashboard_includes_every_complaint_status_in_its_summary(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $student = User::factory()->create(['role' => 'siswa']);
        $this->createReport($student, 'SIPRAS-GURU-001', 'Laporan menunggu', 'menunggu');
        $this->createReport($student, 'SIPRAS-GURU-002', 'Laporan diverifikasi', 'diverifikasi');
        $this->createReport($student, 'SIPRAS-GURU-003', 'Laporan diproses', 'diproses');
        $this->createReport($student, 'SIPRAS-GURU-004', 'Laporan selesai', 'selesai');
        $this->createReport($student, 'SIPRAS-GURU-005', 'Laporan ditolak', 'ditolak');

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertSeeText('Laporan selesai')
            ->assertSeeText('Riwayat Pengaduan Sekolah')
            ->assertSee('href="'.route('guru.dashboard').'#complaint-history"', false)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['baru'] === 1
                && $stats['diverifikasi'] === 1
                && $stats['diproses'] === 1
                && $stats['selesai'] === 1
                && $stats['ditolak'] === 1);
    }

    public function test_guru_dashboard_surfaces_actionable_complaints_and_own_reports(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $otherGuru = User::factory()->create(['role' => 'guru']);
        $student = User::factory()->create(['role' => 'siswa']);
        $this->travelTo('2026-11-30 12:00:00');

        $this->createReport($student, 'SIPRAS-NEED-001', 'Aduan baru siswa', 'menunggu');
        DB::table('pengaduans')->where('nomor', 'SIPRAS-NEED-001')->update([
            'user_id' => $student->id, 'sla_deadline' => now()->addDay(),
        ]);

        $this->createReport($guru, 'SIPRAS-NEED-002', 'Aduan selesai belum dikonfirmasi', 'selesai');
        DB::table('pengaduans')->where('nomor', 'SIPRAS-NEED-002')->update([
            'user_id' => $guru->id, 'completed_at' => now(), 'completion_confirmed_at' => null,
        ]);

        $this->createReport($guru, 'SIPRAS-NEED-003', 'Aduan guru lewat SLA', 'diproses');
        DB::table('pengaduans')->where('nomor', 'SIPRAS-NEED-003')->update([
            'user_id' => $guru->id, 'sla_deadline' => now()->subHour(),
        ]);

        $this->createReport($otherGuru, 'SIPRAS-NEED-004', 'Aduan guru lain', 'diproses');

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSeeText('Butuh Perhatian Guru')
            ->assertViewHas('stats', fn (array $stats): bool => $stats['butuhTindakan'] === 3
                && $stats['slaTerlewati'] === 1)
            ->assertViewHas('ownComplaints', fn ($own): bool => $own->count() === 2
                && $own->pluck('nomor')->sort()->values()->all() === ['SIPRAS-NEED-002', 'SIPRAS-NEED-003'])
            ->assertViewHas('attentionComplaints', fn ($attention): bool => $attention->pluck('nomor')->contains('SIPRAS-NEED-001'));
    }

    public function test_guru_complaint_navigation_uses_one_entry_for_list_and_creation(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('guru.complaints.index'))
            ->assertSee('href="'.route('guru.complaints.index').'"', false)
            ->assertSee('href="'.route('guru.complaints.create').'"', false)
            ->assertSeeText('Kirim Pengaduan');
    }

    public function test_admin_dashboard_builds_chart_datasets_from_database_records(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Laboratorium']);
        $this->createReport($student, 'SIPRAS-CHART-001', 'Laporan grafik', 'diproses', $category->id);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertViewHas('charts', fn (array $charts): bool => in_array('Laboratorium', $charts['categories']['labels'], true)
                && in_array('Pengguna', $charts['roles']['labels'], true)
                && $charts['statuses']['values'][array_search('Diproses', $charts['statuses']['labels'], true)] === 1
                && $charts['monthly']['values'][5] === 1);
    }

    public function test_sla_metrics_count_only_overdue_complaints_being_processed(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'user']);
        $this->travelTo('2026-10-20 10:00:00');

        foreach (['diproses', 'menunggu', 'ditolak'] as $index => $status) {
            DB::table('pengaduans')->insert([
                'user_id' => $student->id,
                'nomor' => 'SLA-METRIC-00'.($index + 1),
                'judul' => 'Tiket '.$status,
                'lokasi' => 'Ruang kelas',
                'deskripsi' => 'Uji metrik SLA.',
                'status' => $status,
                'sla_deadline' => now()->subMinute(),
                'created_at' => now()->subDays(2),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertViewHas('stats', fn (array $stats): bool => $stats['slaTerlewati'] === 1);

        $this->get(route('admin.reports.index'))
            ->assertViewHas('summary', fn (array $summary): bool => $summary['sla_terlewati'] === 1);
    }

    public function test_admin_dashboard_handles_completed_complaints_with_and_without_completion_time(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'user']);
        $this->travelTo('2026-11-02 12:00:00');

        $this->createReport($student, 'RESOLUTION-001', 'Selesai dengan waktu', 'selesai');
        $this->createReport($student, 'RESOLUTION-002', 'Selesai tanpa waktu', 'selesai');

        $withTime = Complaint::where('nomor', 'RESOLUTION-001')->firstOrFail();
        $withTime->update([
            'completed_at' => now(),
        ]);
        DB::table('pengaduans')
            ->where('id', $withTime->id)
            ->update(['created_at' => now()->subHours(5)]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['rataPenyelesaianJam'] !== null
                && $stats['rataPenyelesaianJam'] >= 4.9
                && $stats['rataPenyelesaianJam'] <= 5.1);
    }

    public function test_admin_print_report_includes_all_filtered_rows_not_only_the_current_page(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'siswa']);

        foreach (range(1, 21) as $number) {
            DB::table('pengaduans')->insert([
                'user_id' => $student->id,
                'nomor' => sprintf('PRINT-%03d', $number),
                'judul' => 'Laporan cetak '.$number,
                'lokasi' => 'Ruang kelas',
                'deskripsi' => 'Ringkasan laporan.',
                'status' => 'menunggu',
                'created_at' => now()->subMinutes(21 - $number),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['print' => 1, 'status' => 'menunggu']))
            ->assertOk()
            ->assertSeeText('PRINT-001')
            ->assertSeeText('PRINT-021')
            ->assertSeeText('Total pengaduan sesuai filter: 21');
    }

    public function test_admin_print_report_shows_the_result_range_with_report_details(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'siswa']);
        $this->createReport($student, 'SIPRAS-PRINT-001', 'Kursi laboratorium rusak');
        $this->createReport($student, 'SIPRAS-PRINT-002', 'Laporan selesai', 'selesai');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['print' => 1, 'status' => 'menunggu']))
            ->assertOk()
            ->assertSeeText('Rincian Pengaduan')
            ->assertSeeText('Data terbaru sesuai filter.')
            ->assertSeeText('1–1 dari 1')
            ->assertSeeText('SIPRAS-PRINT-001')
            ->assertSeeText('Kursi laboratorium rusak')
            ->assertSeeText('Ruang kelas X')
            ->assertDontSeeText('SIPRAS-PRINT-002')
            ->assertDontSeeText('Laporan selesai');
    }

    public function test_guru_report_uses_guru_layout_and_pdf_download_route(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('guru.reports.index'))
            ->assertViewHas('layout', 'layouts.guru')
            ->assertSeeText('Guru Dashboard')
            ->assertDontSeeText('SIPRAS IFSU')
            ->assertSee(route('guru.reports.pdf'));
    }

    public function test_technician_accounts_have_a_dedicated_dashboard(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi']);

        $this->actingAs($technician)
            ->get('/teknisi/dashboard')
            ->assertOk()
            ->assertSeeText('Tugas Perbaikan')
            ->assertSee('href="'.route('teknisi.dashboard').'#complaint-history"', false);
    }

    public function test_admin_can_assign_a_technician_and_the_assigned_technician_can_complete_the_task(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $this->createReport($student, 'SIPRAS-ADMIN-TECH', 'Proyektor perlu diperbaiki', 'diverifikasi');
        $complaintId = DB::table('pengaduans')->where('nomor', 'SIPRAS-ADMIN-TECH')->value('id');

        $this->actingAs($admin)
            ->patch(route('admin.complaints.technician', $complaintId), ['technician_id' => $technician->id])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'technician_id' => $technician->id,
            'status' => 'diverifikasi',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $technician->id,
            'judul' => 'Tugas perbaikan baru',
        ]);
        $this->get(route('complaints.show', $complaintId))
            ->assertSeeText($technician->name)
            ->assertSee('name="technician_id"', false);

        $this->post(route('impersonate', $technician))
            ->assertRedirect(route('teknisi.dashboard'));

        $this->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSeeText('Proyektor perlu diperbaiki')
            ->assertSeeText('Kembali ke Admin');

        $this->put(route('teknisi.complaints.status', $complaintId), [
            'status' => 'selesai',
            'isi' => 'Proyektor sudah diperbaiki.',
            'foto_setelah' => UploadedFile::fake()->image('hasil-perbaikan.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'technician_id' => $technician->id,
            'status' => 'selesai',
        ]);
        $this->assertDatabaseHas('tanggapans', [
            'pengaduan_id' => $complaintId,
            'user_id' => $technician->id,
            'isi' => 'Proyektor sudah diperbaiki.',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $student->id,
            'judul' => 'Progres perbaikan diperbarui',
        ]);
    }

    public function test_only_admin_and_guru_can_view_technician_contacts(): void
    {
        $technician = User::factory()->create([
            'role' => 'teknisi',
            'phone' => '081234567890',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get('/admin/technicians')
            ->assertOk()
            ->assertSeeText($technician->phone);

        $this->actingAs(User::factory()->create(['role' => 'guru']))
            ->get('/guru/technicians')
            ->assertOk()
            ->assertSeeText($technician->phone)
            ->assertDontSeeText('Tugas berjalan')
            ->assertDontSeeText('Antrean Penugasan Teknisi')
            ->assertDontSeeText('Pilih teknisi aktif');

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/admin/technicians')
            ->assertForbidden();
    }

    public function test_staff_can_create_technician_accounts_but_students_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $payload = [
            'name' => 'Teknisi Gedung A',
            'email' => 'teknisi.gedung-a@example.test',
            'phone' => '081234567891',
            'position' => 'Teknisi Listrik',
            'password' => 'safe-password-123',
            'password_confirmation' => 'safe-password-123',
        ];

        $this->actingAs($admin)
            ->post(route('admin.technicians.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'teknisi.gedung-a@example.test',
            'role' => 'teknisi',
            'phone' => '081234567891',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->post(route('admin.technicians.store'), $payload)
            ->assertForbidden();
    }

    public function test_staff_can_assign_a_complaint_and_only_its_technician_can_update_it(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'guru']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $student = User::factory()->create(['role' => 'user']);
        $this->createReport($student, 'SIPRAS-TECH-001', 'Kursi laboratorium rusak', 'diverifikasi');
        $complaintId = DB::table('pengaduans')->where('nomor', 'SIPRAS-TECH-001')->value('id');

        $this->actingAs($admin)
            ->patch(route('admin.complaints.technician', $complaintId), ['technician_id' => $technician->id])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'technician_id' => $technician->id,
        ]);

        $this->actingAs($otherTechnician)
            ->put('/teknisi/complaints/'.$complaintId.'/status', ['status' => 'selesai', 'isi' => 'Sudah diperbaiki.'])
            ->assertNotFound();

        $this->actingAs($technician)
            ->put('/teknisi/complaints/'.$complaintId.'/status', ['status' => 'diproses', 'isi' => 'Perbaikan dimulai.'])
            ->assertRedirect();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'diproses',
            'technician_id' => $technician->id,
        ]);
        $this->assertDatabaseHas('tanggapans', [
            'pengaduan_id' => $complaintId,
            'user_id' => $technician->id,
            'isi' => 'Perbaikan dimulai.',
        ]);

        $this->put(route('teknisi.complaints.status', $complaintId), [
            'status' => 'selesai',
            'isi' => 'Kursi sudah diperbaiki.',
            'foto_setelah' => UploadedFile::fake()->image('hasil-perbaikan.jpg'),
        ])->assertRedirect();

        $this->put(route('teknisi.complaints.status', $complaintId), [
            'status' => 'diproses',
            'isi' => 'Mencoba membuka ulang tugas.',
        ])->assertNotFound();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'selesai',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $admin->id,
            'judul' => 'Perbaikan selesai — perlu ditinjau',
        ]);
        $this->assertDatabaseMissing('notifikasis', [
            'user_id' => $guru->id,
            'judul' => 'Perbaikan selesai — perlu ditinjau',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $student->id,
            'judul' => 'Progres perbaikan diperbarui',
        ]);

        $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertSeeText('Kursi laboratorium rusak');
    }

    public function test_technician_cannot_work_on_a_report_before_staff_verifies_it(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $student = User::factory()->create(['role' => 'user']);
        $this->createReport($student, 'SIPRAS-TECH-PENDING', 'Laporan menunggu verifikasi');
        $complaintId = DB::table('pengaduans')->where('nomor', 'SIPRAS-TECH-PENDING')->value('id');

        $this->actingAs($admin)
            ->patch(route('admin.complaints.technician', $complaintId), ['technician_id' => $technician->id])
            ->assertNotFound();

        DB::table('pengaduans')->where('id', $complaintId)->update(['technician_id' => $technician->id]);

        $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertSeeText('Menunggu verifikasi')
            ->assertDontSeeText('Simpan progres');

        $this->put(route('teknisi.complaints.status', $complaintId), [
            'status' => 'diproses',
            'isi' => 'Belum boleh dikerjakan.',
        ])->assertNotFound();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'menunggu',
            'technician_id' => $technician->id,
        ]);
    }

    public function test_assigned_technician_cannot_reopen_a_rejected_complaint(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $student = User::factory()->create(['role' => 'user']);
        $this->createReport($student, 'SIPRAS-TECH-REJECTED', 'Laporan ditolak', 'ditolak');
        $complaintId = DB::table('pengaduans')->where('nomor', 'SIPRAS-TECH-REJECTED')->value('id');
        DB::table('pengaduans')->where('id', $complaintId)->update(['technician_id' => $technician->id]);

        $this->actingAs($admin)
            ->patch(route('admin.complaints.technician', $complaintId), ['technician_id' => $technician->id])
            ->assertNotFound();

        $this->actingAs($technician)
            ->put(route('teknisi.complaints.status', $complaintId), [
                'status' => 'diproses',
                'isi' => 'Mencoba membuka laporan ditolak.',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'ditolak',
        ]);

        $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertSeeText('Laporan ditolak')
            ->assertDontSeeText('Simpan progres');
    }

    private function createReport(User $user, string $number, string $title, string $status = 'menunggu', ?int $categoryId = null): void
    {
        DB::table('pengaduans')->insert([
            'user_id' => $user->id,
            'kategori_id' => $categoryId,
            'nomor' => $number,
            'judul' => $title,
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Fasilitas perlu diperiksa.',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
