<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicComplaintTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        static $trackingIp = 100;

        $this->withServerVariables([
            'REMOTE_ADDR' => '198.51.100.'.++$trackingIp,
        ]);
    }

    public function test_tracking_with_matching_ticket_and_nis_shows_only_public_status(): void
    {
        $student = User::factory()->create([
            'role' => 'user',
            'nis' => '12345678',
        ]);

        $complaint = Complaint::query()->create([
            'user_id' => $student->id,
            'nomor' => 'TBD-'.$student->id,
            'judul' => 'RAHASIA JUDUL PENGADUAN',
            'lokasi' => 'RAHASIA LOKASI',
            'deskripsi' => 'RAHASIA DESKRIPSI',
            'status' => 'diproses',
        ]);

        $ticketNumber = sprintf('SP-%s-%06d', now()->format('Ym'), $complaint->id);
        $complaint->update(['nomor' => $ticketNumber]);

        $this->post(route('complaints.track'), [
            'nomor' => $ticketNumber,
            'jenis_identitas' => 'nis',
            'identitas' => '12345678',
        ])
            ->assertOk()
            ->assertSee($ticketNumber)
            ->assertSee('Diproses')
            ->assertSee('WIB')
            ->assertDontSee('RAHASIA JUDUL PENGADUAN')
            ->assertDontSee('RAHASIA LOKASI')
            ->assertDontSee('RAHASIA DESKRIPSI');
    }

    public function test_tracking_with_wrong_nis_returns_the_same_generic_not_found_response(): void
    {
        $student = User::factory()->create([
            'role' => 'user',
            'nis' => '12345678',
        ]);

        $complaint = Complaint::query()->create([
            'user_id' => $student->id,
            'nomor' => 'TBD-'.$student->id,
            'judul' => 'RAHASIA JUDUL PENGADUAN',
            'lokasi' => 'RAHASIA LOKASI',
            'deskripsi' => 'RAHASIA DESKRIPSI',
            'status' => 'diproses',
        ]);
        $ticketNumber = sprintf('SP-%s-%06d', now()->format('Ym'), $complaint->id);
        $complaint->update(['nomor' => $ticketNumber]);

        $response = $this->post(route('complaints.track'), [
            'nomor' => $ticketNumber,
            'jenis_identitas' => 'nis',
            'identitas' => '87654321',
        ]);

        $response->assertOk()
            ->assertSee('Tiket tidak ditemukan')
            ->assertDontSee('RAHASIA JUDUL PENGADUAN')
            ->assertDontSee('RAHASIA LOKASI')
            ->assertDontSee('RAHASIA DESKRIPSI');
    }

    public function test_tracking_with_wrong_ticket_returns_the_same_generic_not_found_response(): void
    {
        $response = $this->post(route('complaints.track'), [
            'nomor' => 'SP-209901-999999',
            'jenis_identitas' => 'nis',
            'identitas' => '12345678',
        ]);

        $response->assertOk()
            ->assertSee('Tiket tidak ditemukan')
            ->assertDontSee('RAHASIA');
    }

    public function test_tracking_with_matching_ticket_and_phone_identity(): void
    {
        $student = User::factory()->create([
            'role' => 'user',
            'phone' => '081234567890',
        ]);

        $complaint = Complaint::query()->create([
            'user_id' => $student->id,
            'nomor' => 'TBD-'.$student->id,
            'judul' => 'Meja rusak',
            'lokasi' => 'Ruang 1',
            'deskripsi' => 'Meja patah.',
            'status' => 'menunggu',
        ]);
        $complaint->update(['nomor' => sprintf('SP-%s-%06d', now()->format('Ym'), $complaint->id)]);

        $this->post(route('complaints.track'), [
            'nomor' => $complaint->nomor,
            'jenis_identitas' => 'telepon',
            'identitas' => '081234567890',
        ])
            ->assertOk()
            ->assertSee($complaint->nomor)
            ->assertDontSee('Tiket tidak ditemukan');
    }

    public function test_tracking_with_matching_ticket_and_email_identity(): void
    {
        $student = User::factory()->create([
            'role' => 'user',
            'email' => 'siswa@example.test',
        ]);

        $complaint = Complaint::query()->create([
            'user_id' => $student->id,
            'nomor' => 'TBD-'.$student->id,
            'judul' => 'Kursi rusak',
            'lokasi' => 'Ruang 2',
            'deskripsi' => 'Kursi goyang.',
            'status' => 'diproses',
        ]);
        $complaint->update(['nomor' => sprintf('SP-%s-%06d', now()->format('Ym'), $complaint->id)]);

        $this->post(route('complaints.track'), [
            'nomor' => $complaint->nomor,
            'jenis_identitas' => 'email',
            'identitas' => 'SISWA@example.test',
        ])
            ->assertOk()
            ->assertSee($complaint->nomor)
            ->assertDontSee('Tiket tidak ditemukan');
    }
}
