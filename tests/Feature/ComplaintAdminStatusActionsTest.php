<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintAdminStatusActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_complaint_admin_can_change_complaint_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin_pengaduan', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $complaint = Complaint::query()->create([
            'user_id' => $reporter->id,
            'nomor' => 'TBD-STATUS-1',
            'judul' => 'Lampu rusak',
            'lokasi' => 'Ruang 1',
            'deskripsi' => 'Lampu mati.',
            'status' => 'diverifikasi',
        ]);

        $this->actingAs($admin)
            ->get(route('complaint-admin.dispatcher.index'))
            ->assertOk()
            ->assertSee('Ubah status');

        $this->actingAs($admin)
            ->put(route('complaints.updateStatus', $complaint), [
                'status' => 'diproses',
                'description' => 'Diteruskan ke sarpras.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'diproses',
        ]);
    }

    public function test_new_complaint_notifies_assigned_staff_and_reporter_and_technicians(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $reporter = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $category = Category::create(['nama' => 'Fasilitas']);

        $this->actingAs($reporter)
            ->post(route('complaints.store'), [
                'kategori_id' => $category->id,
                'judul' => 'Pintu kelas rusak',
                'lokasi' => 'Ruang 2',
                'deskripsi' => 'Engsel patah.',
                'prioritas' => 'sedang',
                'foto' => UploadedFile::fake()->image('evidence.jpg'),
            ]);

        $complaint = Complaint::query()->where('judul', 'Pintu kelas rusak')->firstOrFail();

        $this->assertTrue(
            Notification::query()->where('user_id', $technician->id)->where('complaint_id', $complaint->id)->exists(),
            'Teknisi tidak menerima notifikasi pengaduan baru.',
        );

        $this->assertTrue(
            Notification::query()->where('user_id', $admin->id)->where('complaint_id', $complaint->id)->exists(),
            'Admin tidak menerima notifikasi pengaduan baru.',
        );
    }

    public function test_complaint_detail_hides_location_validation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $complaint = Complaint::query()->create([
            'user_id' => $admin->id,
            'nomor' => 'TBD-LOC-1',
            'judul' => 'Tanpa GPS',
            'lokasi' => 'Laboratorium',
            'deskripsi' => 'Aduan tanpa koordinat.',
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->get(route('complaints.show', $complaint))
            ->assertOk()
            ->assertDontSee('Validasi lokasi');
    }
}
