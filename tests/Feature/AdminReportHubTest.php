<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_report_hub_lists_report_types_recipients_and_export_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create([
            'role' => 'teknisi',
            'name' => 'Teknisi Sarpras',
        ]);
        $facility = Facility::create([
            'nama' => 'Proyektor Lab',
            'kode' => 'AST-001',
            'lokasi' => 'Laboratorium Komputer',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSeeText('Pusat Laporan SIPRAS')
            ->assertSeeText('Rekap Pengaduan Sarpras')
            ->assertSeeText('Wakasek Sarpras, diteruskan kepada Kepala Sekolah')
            ->assertSeeText('Laporan Pengajuan Biaya Perbaikan')
            ->assertSeeText('Bendahara Sekolah untuk verifikasi, lalu Kepala Sekolah untuk persetujuan')
            ->assertSee(route('admin.budget-requests.print'))
            ->assertSee(route('admin.budget-requests.pdf'))
            ->assertSee(route('admin.budget-requests.excel'))
            ->assertSeeText('Riwayat Pemeliharaan Aset')
            ->assertSeeText($facility->nama)
            ->assertSee(route('admin.facilities.history.print', $facility))
            ->assertSee(route('admin.facilities.history.pdf', $facility))
            ->assertSee(route('admin.facilities.history.excel', $facility))
            ->assertSeeText('Surat Perintah Kerja')
            ->assertSee(route('admin.work-orders.index'))
            ->assertSeeText('Laporan Kinerja Teknisi')
            ->assertSee(route('admin.technicians.index'))
            ->assertSee(route('admin.technicians.report.pdf', $technician));
    }

    public function test_management_report_hub_only_shows_report_types_available_to_management(): void
    {
        $manager = User::factory()->create(['role' => 'kasek']);
        $facility = Facility::create([
            'nama' => 'Kursi Kelas',
            'kode' => 'AST-002',
            'lokasi' => 'Ruang Kelas',
        ]);

        $this->actingAs($manager)
            ->get(route('management.reports.index'))
            ->assertOk()
            ->assertSeeText('Laporan Pengajuan Biaya Perbaikan')
            ->assertSee(route('management.budget-requests.excel'))
            ->assertSeeText('Riwayat Pemeliharaan Aset')
            ->assertSee(route('management.facilities.history.pdf', $facility))
            ->assertDontSeeText('Surat Perintah Kerja')
            ->assertDontSeeText('Laporan Kinerja Teknisi');
    }
}
