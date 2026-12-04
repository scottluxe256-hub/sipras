<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TechnicianReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_dashboard_shows_completed_repair_history_separately_from_active_work(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user', 'name' => 'Pelapor A']);
        $completedId = $this->createComplaint($technician, $reporter, 'REPORT-DONE-001', 'selesai');
        $this->createComplaint($technician, $reporter, 'REPORT-ACTIVE-001', 'diproses');
        DB::table('tanggapans')->insert([
            'pengaduan_id' => $completedId,
            'user_id' => $technician->id,
            'status' => 'diproses',
            'isi' => 'Komponen pengganti sudah dipasang.',
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);
        DB::table('tanggapans')->insert([
            'pengaduan_id' => $completedId,
            'user_id' => $technician->id,
            'status' => 'selesai',
            'isi' => 'Perbaikan sudah tuntas dan sudah diuji.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSeeText('Daftar Pengaduan')
            ->assertSeeText('Riwayat Pengaduan Selesai')
            ->assertSeeText('REPORT-ACTIVE-001')
            ->assertSeeText('REPORT-DONE-001')
            ->assertSeeText('Komponen pengganti sudah dipasang.')
            ->assertSeeText('Perbaikan sudah tuntas dan sudah diuji.')
            ->assertSee(route('teknisi.report.pdf'))
            ->assertViewHas('completedRepairs', function ($completedRepairs): bool {
                return $completedRepairs->getCollection()->pluck('nomor')->all() === ['REPORT-DONE-001'];
            });
    }

    public function test_technician_can_download_a_pdf_of_only_their_completed_repairs(): void
    {
        $this->travelTo('2026-10-04 10:00:00');
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $this->createComplaint($technician, $reporter, 'REPORT-PDF-DONE', 'selesai');
        $this->createComplaint($technician, $reporter, 'REPORT-PDF-ACTIVE', 'diproses');

        $response = $this->actingAs($technician)
            ->get(route('teknisi.report.pdf'))
            ->assertDownload('sipras-laporan-perbaikan-teknisi-'.$technician->id.'-2026-10-04-100000.pdf')
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_super_admin_can_download_a_technicians_completed_repair_report(): void
    {
        $this->travelTo('2026-10-04 10:00:00');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $this->createComplaint($technician, $reporter, 'REPORT-ADMIN-DONE', 'selesai');

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.technicians.report.pdf', $technician))
            ->assertDownload('sipras-laporan-perbaikan-teknisi-'.$technician->id.'-2026-10-04-100000.pdf')
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_teacher_cannot_download_any_technician_repair_report(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $technician = User::factory()->create(['role' => 'teknisi']);

        $this->actingAs($teacher)
            ->get(route('teknisi.report.pdf'))
            ->assertForbidden();

        $this->get(route('admin.technicians.report.pdf', $technician))
            ->assertForbidden();
    }

    public function test_technician_cannot_download_another_technicians_report(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);

        $this->actingAs($technician)
            ->get(route('admin.technicians.report.pdf', $otherTechnician))
            ->assertForbidden();
    }

    private function createComplaint(User $technician, User $reporter, string $number, string $status): int
    {
        return DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => $number,
            'judul' => 'Laporan '.$number,
            'lokasi' => 'Ruang praktik',
            'deskripsi' => 'Deskripsi '.$number,
            'status' => $status,
            'technician_id' => $technician->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
