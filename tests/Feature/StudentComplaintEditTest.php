<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentComplaintEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_edit_a_complaint_while_it_is_waiting_for_verification(): void
    {
        $student = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $category = Category::query()->create(['nama' => 'Elektronik', 'deskripsi' => 'Peralatan listrik']);
        $complaint = Complaint::query()->create([
            'user_id' => $student->id,
            'kategori_id' => $category->id,
            'nomor' => 'SP-TEST-EDIT',
            'judul' => 'Judul lama',
            'lokasi' => 'Ruang 1',
            'deskripsi' => 'Deskripsi lama.',
            'status' => 'menunggu',
        ]);

        $this->actingAs($student)
            ->get(route('user.complaints.edit', $complaint))
            ->assertOk()
            ->assertSeeText('Edit Pengaduan');

        $this->actingAs($student)
            ->put(route('user.complaints.update', $complaint), [
                'kategori_id' => $category->id,
                'judul' => 'Judul baru',
                'lokasi' => 'Ruang 2',
                'deskripsi' => 'Deskripsi baru.',
                'prioritas' => 'tinggi',
            ])
            ->assertRedirect(route('user.complaints.show', $complaint));

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'judul' => 'Judul baru',
            'lokasi' => 'Ruang 2',
            'prioritas' => 'tinggi',
        ]);
    }

    public function test_student_can_cancel_a_complaint_while_it_is_still_waiting(): void
    {
        $student = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $complaint = Complaint::query()->create([
            'user_id' => $student->id,
            'nomor' => 'SP-TEST-CANCEL',
            'judul' => 'Akan dibatalkan',
            'lokasi' => 'Ruang 3',
            'deskripsi' => 'Tidak jadi.',
            'status' => 'menunggu',
        ]);

        $this->actingAs($student)
            ->delete(route('user.complaints.destroy', $complaint))
            ->assertRedirect(route('user.complaints.index'));

        $this->assertSoftDeleted('pengaduans', ['id' => $complaint->id]);
    }

    public function test_student_cannot_edit_a_complaint_after_it_was_verified(): void
    {
        $student = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $complaint = Complaint::query()->create([
            'user_id' => $student->id,
            'nomor' => 'SP-TEST-LOCKED',
            'judul' => 'Sudah diverifikasi',
            'lokasi' => 'Ruang 4',
            'deskripsi' => 'Tidak boleh diubah.',
            'status' => 'diverifikasi',
        ]);

        $this->actingAs($student)
            ->get(route('user.complaints.edit', $complaint))
            ->assertForbidden();
    }

    public function test_another_student_cannot_edit_someone_elses_complaint(): void
    {
        $owner = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $other = User::factory()->create(['role' => 'user', 'status' => 'aktif']);
        $complaint = Complaint::query()->create([
            'user_id' => $owner->id,
            'nomor' => 'SP-TEST-OTHER',
            'judul' => 'Milik orang lain',
            'lokasi' => 'Ruang 5',
            'deskripsi' => 'Rahasia.',
            'status' => 'menunggu',
        ]);

        $this->actingAs($other)
            ->get(route('user.complaints.edit', $complaint))
            ->assertNotFound();
    }
}
