<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LandingReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_links_to_a_separate_ticket_search_page(): void
    {
        $this->get(route('home'))
            ->assertSeeText('Cari Pengaduan')
            ->assertDontSee('tracking-number', false)
            ->assertDontSee('<span class="eyebrow">SMK Informatika Sumedang</span>', false);

        $this->get(route('complaints.track.form'))
            ->assertSeeText('Cari pengaduan Anda')
            ->assertSeeText('Nomor tiket')
            ->assertSeeText('Identitas pelapor')
            ->assertSee('name="nomor"', false)
            ->assertSee('name="jenis_identitas"', false)
            ->assertSee('name="identitas"', false);
    }

    public function test_public_privacy_policy_explains_the_data_shown_and_used_for_notifications(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSeeText('Kebijakan Privasi SIPRAS')
            ->assertSeeText('nomor tiket dan identitas pelapor')
            ->assertSeeText('Notifikasi pihak ketiga')
            ->assertSeeText('info@smkifsu.sch.id');
    }

    public function test_homepage_shows_only_sanitized_status_and_date_for_the_six_latest_reports(): void
    {
        $student = User::factory()->create(['name' => 'Nama Pelapor Rahasia']);
        $this->travelTo('2026-10-03 10:00:00');

        foreach (range(1, 7) as $number) {
            DB::table('pengaduans')->insert([
                'user_id' => $student->id,
                'nomor' => sprintf('PUBLIC-%03d', $number),
                'judul' => sprintf('Laporan publik %d', $number),
                'lokasi' => 'Ruang kelas',
                'deskripsi' => 'Deskripsi privat pelapor.',
                'status' => 'menunggu',
                'created_at' => now()->addSeconds($number),
                'updated_at' => now()->addSeconds($number),
            ]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Pengaduan fasilitas')
            ->assertDontSeeText('Laporan publik 1')
            ->assertDontSeeText('Laporan publik 7')
            ->assertDontSeeText('Ruang kelas')
            ->assertDontSeeText('Nama Pelapor Rahasia')
            ->assertDontSeeText('Deskripsi privat pelapor.')
            ->assertSeeText('Kebijakan Privasi')
            ->assertSeeText('Admin Pengaduan')
            ->assertSeeText('Jam Operasional')
            ->assertSeeText('Senin–Jumat, 07.00–15.00 WIB');
    }

    public function test_public_ticket_tracking_requires_the_ticket_number_and_reporter_nis(): void
    {
        $reporter = User::factory()->create([
            'name' => 'Pelapor Privat',
            'nis' => '1234567890',
        ]);
        $this->travelTo('2026-10-03 10:00:00');
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SP-12345678-1234-1234-1234-123456789012',
            'judul' => 'Detail privat',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Deskripsi privat.',
            'status' => 'diproses',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ticketNumber = Complaint::findOrFail($complaintId)->nomor;
        $this->assertMatchesRegularExpression('/^SP-202610-\d{6}$/', $ticketNumber);

        $this->post(route('complaints.track'), [
            'nomor' => strtolower($ticketNumber),
            'jenis_identitas' => 'nis',
            'identitas' => '1234567890',
        ])
            ->assertOk()
            ->assertSeeText($ticketNumber)
            ->assertSeeText('Diproses')
            ->assertDontSeeText('Pelapor Privat')
            ->assertDontSeeText('Detail privat')
            ->assertDontSeeText('Deskripsi privat.');
    }

    public function test_public_ticket_tracking_does_not_reveal_status_for_a_wrong_nis(): void
    {
        $reporter = User::factory()->create(['nis' => '1234567890']);
        $this->travelTo('2026-10-03 10:00:00');
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $reporter->id,
            'nomor' => 'SP-12345678-1234-1234-1234-123456789012',
            'judul' => 'Detail privat',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Deskripsi privat.',
            'status' => 'diproses',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ticketNumber = Complaint::findOrFail($complaintId)->nomor;

        $this->post(route('complaints.track'), [
            'nomor' => $ticketNumber,
            'jenis_identitas' => 'nis',
            'identitas' => '0000000000',
        ])
            ->assertOk()
            ->assertSeeText('Tiket tidak ditemukan')
            ->assertDontSeeText('Diproses')
            ->assertDontSeeText('Detail privat');
    }

    public function test_admin_can_open_a_filtered_print_ready_report(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['name' => 'Siswa Pengadu']);
        $this->travelTo('2026-10-03 10:00:00');

        DB::table('pengaduans')->insert([
            [
                'user_id' => $student->id,
                'nomor' => 'PDF-001',
                'judul' => '=HYPERLINK("http://example.invalid","klik")',
                'lokasi' => 'Lab komputer',
                'deskripsi' => 'Deskripsi yang tidak diekspor.',
                'status' => 'selesai',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $student->id,
                'nomor' => 'PDF-002',
                'judul' => 'Laporan menunggu',
                'lokasi' => 'Perpustakaan',
                'deskripsi' => 'Laporan lain.',
                'status' => 'menunggu',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'selesai', 'print' => 1]))
            ->assertOk()
            ->assertViewHas('printMode', true)
            ->assertSee('window.print()', false)
            ->assertSeeText('YAYASAN PENDIDIKAN SUMEDANG')
            ->assertSeeText('SEKOLAH MENENGAH KEJURUAN')
            ->assertSeeText('(SMK) INFORMATIKA SUMEDANG')
            ->assertSeeText('REKAYASA PERANGKAT LUNAK - DESAIN KOMUNIKASI VISUAL')
            ->assertSeeText('TERAKREDITASI - A (UNGGUL) SK-BAN-S/M Nomor: 1466/BAN-SM/SK/2022')
            ->assertSeeText('Web: www.smkifsu.sch.id - E-mail: info@smkifsu.sch.id')
            ->assertSeeText('Jl. Angkrek Situ No. 19 Telp. (0261) 202767 Sumedang')
            ->assertSeeText('Sumedang, 3 Oktober 2026')
            ->assertSeeText('Tatang Suryana, S.Ag., M.Pd.')
            ->assertSeeText('Siswa Pengadu')
            ->assertSeeText('PDF-001')
            ->assertDontSeeText('PDF-002')
            ->assertSeeText('Deskripsi yang tidak diekspor.');
    }

    public function test_admin_can_print_a_filtered_report_from_the_report_page(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'selesai']))
            ->assertSee(route('admin.reports.index', ['status' => 'selesai', 'print' => 1]));
    }

    public function test_admin_can_download_a_filtered_pdf_report(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['name' => 'Siswa PDF']);
        $this->travelTo('2026-10-03 10:00:00');

        DB::table('pengaduans')->insert([
            [
                'user_id' => $student->id,
                'nomor' => 'PDF-DOWNLOAD-001',
                'judul' => 'Laporan selesai untuk PDF',
                'lokasi' => 'Lab komputer',
                'deskripsi' => 'Detail laporan.',
                'status' => 'selesai',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $student->id,
                'nomor' => 'PDF-DOWNLOAD-002',
                'judul' => 'Laporan yang tidak sesuai filter',
                'lokasi' => 'Perpustakaan',
                'deskripsi' => 'Laporan lain.',
                'status' => 'menunggu',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.pdf', ['status' => 'selesai']))
            ->assertDownload('sipras-laporan-2026-10-03-100000.pdf')
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_students_cannot_open_staff_print_ready_reports(): void
    {
        $student = User::factory()->create(['role' => 'user']);

        $this->actingAs($student)
            ->get(route('admin.reports.index', ['print' => 1]))
            ->assertForbidden();

        $this->get(route('admin.reports.pdf'))
            ->assertForbidden();

        $this->get(route('admin.reports.excel'))
            ->assertForbidden();
    }

    public function test_admin_can_download_a_filtered_excel_report_as_literal_text(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['name' => 'Pelapor Excel']);
        $this->travelTo('2026-10-03 10:00:00');

        DB::table('pengaduans')->insert([
            [
                'user_id' => $student->id,
                'nomor' => 'EXCEL-001',
                'judul' => '=HYPERLINK("http://example.invalid","klik")',
                'lokasi' => 'Lab komputer',
                'deskripsi' => 'Detail laporan.',
                'status' => 'selesai',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $student->id,
                'nomor' => 'EXCEL-002',
                'judul' => 'Laporan selesai lain',
                'lokasi' => 'Perpustakaan',
                'deskripsi' => 'Laporan lain.',
                'status' => 'selesai',
                'created_at' => now()->subMinute(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $student->id,
                'nomor' => 'EXCEL-003',
                'judul' => 'Laporan menunggu',
                'lokasi' => 'Ruang kelas',
                'deskripsi' => 'Laporan berbeda status.',
                'status' => 'menunggu',
                'created_at' => now()->subMinutes(2),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.excel', ['search' => 'EXCEL-001', 'status' => 'selesai']))
            ->assertDownload('sipras-laporan-2026-10-03-100000.xlsx')
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'sipras-report-');
        try {
            $this->assertNotFalse(file_put_contents($path, $response->streamedContent()));
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame('1', $sheet->getCell('A2')->getValue());
            $this->assertSame('EXCEL-001', $sheet->getCell('B2')->getValue());
            $this->assertSame('=HYPERLINK("http://example.invalid","klik")', $sheet->getCell('G2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('G2')->getDataType());
            $this->assertSame(2, $sheet->getHighestRow());

            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_guru_cannot_add_a_facility(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->post(route('guru.facilities.store'), [
                'nama' => 'Proyektor Ruang A',
                'kode' => 'PRJ-R-A-001',
                'lokasi' => 'Ruang A',
                'kondisi' => 'baik',
                'jumlah' => 1,
                'status' => 'aktif',
                'deskripsi' => 'Proyektor untuk pembelajaran.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('saranas', ['kode' => 'PRJ-R-A-001']);
    }

    public function test_students_cannot_open_facility_creation(): void
    {
        $student = User::factory()->create(['role' => 'user']);

        $this->actingAs($student)
            ->get(route('guru.facilities.create'))
            ->assertForbidden();
    }
}
