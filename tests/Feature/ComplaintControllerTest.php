<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\Notification;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_cannot_assign_a_technician(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $complaintId = $this->createComplaint(User::factory()->create(['role' => 'user']));
        Complaint::query()->findOrFail($complaintId)->update(['status' => 'diverifikasi']);

        $this->actingAs($teacher)
            ->patch('/guru/complaints/'.$complaintId.'/technician', [
                'technician_id' => $technician->id,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'technician_id' => null,
        ]);
    }

    public function test_staff_cannot_move_completed_complaint_back_to_processing(): void
    {
        $staff = User::factory()->create(['role' => 'admin_pengaduan']);
        $complaintId = $this->createComplaint(User::factory()->create(['role' => 'user']));
        $complaint = Complaint::query()->findOrFail($complaintId);
        $complaint->update([
            'status' => 'selesai',
            'completed_at' => now(),
        ]);

        $this->actingAs($staff)
            ->put(route('complaints.updateStatus', $complaintId), [
                'status' => 'diproses',
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'selesai',
        ]);
    }

    public function test_student_cannot_view_another_students_complaint(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $complaintId = $this->createComplaint($otherStudent);

        $this->actingAs($student)
            ->get(route('complaints.show', $complaintId))
            ->assertNotFound();
    }

    public function test_student_can_search_and_filter_only_their_own_complaints(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        DB::table('pengaduans')->insert([
            [
                'user_id' => $student->id,
                'nomor' => 'FILTER-001',
                'judul' => 'Lampu koridor',
                'lokasi' => 'Koridor',
                'deskripsi' => 'Lampu padam.',
                'status' => 'diproses',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $student->id,
                'nomor' => 'FILTER-002',
                'judul' => 'Lampu kelas',
                'lokasi' => 'Kelas',
                'deskripsi' => 'Lampu padam.',
                'status' => 'menunggu',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $otherStudent->id,
                'nomor' => 'FILTER-003',
                'judul' => 'Lampu aula',
                'lokasi' => 'Aula',
                'deskripsi' => 'Lampu padam.',
                'status' => 'diproses',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($student)
            ->get(route('user.complaints.index', ['search' => 'Lampu', 'status' => 'diproses']))
            ->assertSeeText('Lampu koridor')
            ->assertDontSeeText('Lampu kelas')
            ->assertDontSeeText('Lampu aula')
            ->assertSee('value="Lampu"', false);
    }

    public function test_admin_role_uses_the_admin_sidebar_on_complaint_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $complaintId = $this->createComplaint(User::factory()->create(['role' => 'user']));

        $this->actingAs($admin)
            ->get(route('admin.complaints.index'))
            ->assertSee('id="adminSidebar"', false)
            ->assertSeeText('Tim Teknisi & Penugasan');

        $this->get(route('complaints.show', $complaintId))
            ->assertSee('id="adminSidebar"', false)
            ->assertSeeText('Tim Teknisi & Penugasan');
    }

    public function test_student_cannot_change_complaint_status(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $complaintId = $this->createComplaint($student);

        $this->actingAs($student)
            ->put(route('complaints.updateStatus', $complaintId), ['status' => 'selesai'])
            ->assertForbidden();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'menunggu',
        ]);
    }

    public function test_completion_timestamp_is_set_when_staff_completes_an_active_complaint(): void
    {
        $staff = User::factory()->create(['role' => 'admin_pengaduan']);
        $complaintId = $this->createComplaint(User::factory()->create(['role' => 'user']));
        $technician = User::factory()->create(['role' => 'teknisi']);
        Complaint::query()->findOrFail($complaintId)->update([
            'status' => 'diproses',
            'technician_id' => $technician->id,
        ]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaintId,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'ditugaskan',
        ]);
        $this->travelTo('2026-10-30 10:00:00');

        $this->actingAs($staff)
            ->put(route('complaints.updateStatus', $complaintId), ['status' => 'selesai'])
            ->assertRedirect();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'completed_at' => '2026-10-30 10:00:00',
        ]);
        $this->assertDatabaseHas('perintah_kerjas', [
            'id' => $workOrder->id,
            'status_kerja' => 'selesai',
        ]);

    }

    public function test_student_cannot_send_a_response_to_a_complaint(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $complaintId = $this->createComplaint($student);

        $this->actingAs($student)
            ->post(route('complaints.response', $complaintId), ['isi' => 'Sudah diperbaiki'])
            ->assertForbidden();

        $this->assertDatabaseMissing('tanggapans', [
            'pengaduan_id' => $complaintId,
        ]);
    }

    public function test_admin_can_delete_a_complaint_and_the_action_is_logged(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $complaintId = $this->createComplaint(User::factory()->create(['role' => 'user']));

        $this->actingAs($admin)
            ->from(route('admin.complaints.index'))
            ->delete(route('admin.complaints.destroy', $complaintId))
            ->assertRedirect(route('admin.complaints.index'));

        $this->assertSoftDeleted('pengaduans', ['id' => $complaintId]);
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $admin->id,
            'aktivitas' => 'Menghapus pengaduan',
            'referensi' => (string) $complaintId,
        ]);
    }

    public function test_staff_can_mark_a_complaint_as_verified(): void
    {
        $staff = User::factory()->create(['role' => 'admin_pengaduan']);
        $complaintId = $this->createComplaint(User::factory()->create(['role' => 'user']));

        $this->actingAs($staff)
            ->put(route('complaints.updateStatus', $complaintId), ['status' => 'diverifikasi']);

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaintId,
            'status' => 'diverifikasi',
        ]);
    }

    public function test_status_change_notifies_the_reporter_and_is_always_added_to_history(): void
    {
        $staff = User::factory()->create(['role' => 'admin_pengaduan']);
        $student = User::factory()->create(['role' => 'user']);
        $complaintId = $this->createComplaint($student);
        Complaint::query()->findOrFail($complaintId)->update(['status' => 'diverifikasi']);

        $this->actingAs($staff)
            ->put(route('complaints.updateStatus', $complaintId), [
                'status' => 'diproses',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tanggapans', [
            'pengaduan_id' => $complaintId,
            'user_id' => $staff->id,
            'status' => 'diproses',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $student->id,
            'judul' => 'Status pengaduan diperbarui',
        ]);
    }

    public function test_staff_can_send_a_response_that_students_can_read(): void
    {
        $staff = User::factory()->create(['role' => 'admin_pengaduan']);
        $student = User::factory()->create(['role' => 'user']);
        $complaintId = $this->createComplaint($student);

        $this->actingAs($staff)
            ->get(route('complaints.show', $complaintId))
            ->assertSee(route('complaints.response', $complaintId))
            ->assertSee('Tanggapan Pengaduan');

        $this->post(route('complaints.response', $complaintId), [
            'isi' => 'Perbaikan dijadwalkan besok.',
        ])->assertRedirect();

        $this->assertDatabaseHas('tanggapans', [
            'pengaduan_id' => $complaintId,
            'user_id' => $staff->id,
            'isi' => 'Perbaikan dijadwalkan besok.',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $student->id,
            'judul' => 'Tanggapan baru',
            'pesan' => 'Perbaikan dijadwalkan besok.',
        ]);
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $staff->id,
            'aktivitas' => 'Mengirim tanggapan pengaduan',
            'referensi' => (string) $complaintId,
        ]);

        $this->actingAs($student)
            ->get(route('complaints.show', $complaintId))
            ->assertSeeText('Perbaikan dijadwalkan besok.')
            ->assertDontSee('name="isi"', false);
    }

    public function test_staff_can_select_the_verified_status_on_complaint_details(): void
    {
        $staff = User::factory()->create(['role' => 'admin_pengaduan']);
        $complaintId = $this->createComplaint(User::factory()->create(['role' => 'user']));

        $this->actingAs($staff)
            ->get(route('complaints.show', $complaintId))
            ->assertSee('value="diverifikasi"', false);
    }

    public function test_only_staff_can_see_technician_contact_details_on_a_complaint(): void
    {
        $staff = User::factory()->create(['role' => 'admin_pengaduan']);
        $student = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create([
            'role' => 'teknisi',
            'phone' => '081234567890',
        ]);
        $complaintId = $this->createComplaint($student);
        DB::table('pengaduans')->where('id', $complaintId)->update([
            'status' => 'diverifikasi',
            'technician_id' => $technician->id,
        ]);

        $this->actingAs($staff)
            ->get(route('complaints.show', $complaintId))
            ->assertOk()
            ->assertSeeText($technician->phone)
            ->assertSee('name="technician_id"', false);

        $this->actingAs($student)
            ->get(route('complaints.show', $complaintId))
            ->assertDontSeeText($technician->phone)
            ->assertDontSeeText($technician->email);
    }

    public function test_technicians_can_only_view_complaints_assigned_to_them(): void
    {
        $student = User::factory()->create([
            'role' => 'user',
            'phone' => '089876543210',
        ]);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $complaintId = $this->createComplaint($student);
        DB::table('pengaduans')->where('id', $complaintId)->update(['technician_id' => $technician->id]);

        $this->actingAs($otherTechnician)
            ->get(route('complaints.show', $complaintId))
            ->assertNotFound();

        $this->actingAs($technician)
            ->get(route('complaints.show', $complaintId))
            ->assertOk()
            ->assertSeeText('Kursi kelas rusak')
            ->assertDontSeeText($student->phone)
            ->assertDontSeeText($student->email);
    }

    public function test_student_can_submit_a_complaint_with_a_priority(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'user']);
        User::factory()->create(['role' => 'super_admin', 'status' => 'aktif']);
        User::factory()->create(['role' => 'guru', 'status' => 'aktif']);
        $category = Category::create(['nama' => 'Fasilitas']);

        $response = $this->actingAs($student)->post(route('user.complaints.store'), array_merge([
            'kategori_id' => $category->id,
            'judul' => 'Kipas ruang kelas rusak',
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Kipas tidak dapat dinyalakan.',
            'prioritas' => 'tinggi',
        ], $this->complaintEvidence()));

        $response->assertRedirect(route('user.complaints.index'));
        $this->assertDatabaseHas('pengaduans', [
            'user_id' => $student->id,
            'judul' => 'Kipas ruang kelas rusak',
            'prioritas' => 'tinggi',
            'status' => 'menunggu',
        ]);
        $complaint = Complaint::query()->where('judul', 'Kipas ruang kelas rusak')->firstOrFail();
        Storage::disk('local')->assertExists($complaint->foto);
        Storage::disk('public')->assertMissing($complaint->foto);
        $this->assertSame(1, Notification::whereIn('user_id', User::whereIn('role', ['super_admin', 'guru'])->pluck('id'))->count());
    }

    public function test_teacher_can_submit_an_independent_complaint(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'guru']);
        $category = Category::create(['nama' => 'Fasilitas']);

        $this->actingAs($teacher)
            ->get(route('guru.complaints.create'))
            ->assertOk()
            ->assertSeeText('Form Pengaduan')
            ->assertSee('capture="environment"', false)
            ->assertDontSee('name="location_accuracy_meters"', false)
            ->assertDontSee('navigator.geolocation.getCurrentPosition', false);

        $this->post(route('guru.complaints.store'), array_merge([
            'kategori_id' => $category->id,
            'judul' => 'Papan tulis ruang guru rusak',
            'lokasi' => 'Ruang Guru',
            'deskripsi' => 'Papan tulis perlu diperbaiki.',
            'prioritas' => 'sedang',
        ], $this->complaintEvidence()))->assertRedirect(route('guru.complaints.index'));

        $this->assertDatabaseHas('pengaduans', [
            'user_id' => $teacher->id,
            'judul' => 'Papan tulis ruang guru rusak',
            'status' => 'menunggu',
        ]);
    }

    public function test_admin_can_create_a_complaint_from_the_admin_dashboard(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $category = Category::create(['nama' => 'Fasilitas']);

        $this->actingAs($admin)
            ->get(route('admin.complaints.create'))
            ->assertSee('action="'.route('admin.complaints.store').'"', false);

        $this->post(route('admin.complaints.store'), array_merge([
            'kategori_id' => $category->id,
            'judul' => 'Lampu ruang administrasi rusak',
            'lokasi' => 'Ruang administrasi',
            'deskripsi' => 'Lampu tidak dapat dinyalakan.',
            'prioritas' => 'sedang',
        ], $this->complaintEvidence()))->assertRedirect(route('admin.complaints.index'));

        $this->assertDatabaseHas('pengaduans', [
            'user_id' => $admin->id,
            'judul' => 'Lampu ruang administrasi rusak',
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $admin->id,
            'aktivitas' => 'Membuat pengaduan',
        ]);
    }

    public function test_regular_user_cannot_submit_a_complaint_through_the_admin_route(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);

        $this->actingAs($user)
            ->post(route('admin.complaints.store'), [
                'kategori_id' => $category->id,
                'judul' => 'Pengaduan tidak sah',
                'lokasi' => 'Ruang kelas',
                'deskripsi' => 'Percobaan kirim melalui endpoint admin.',
                'prioritas' => 'rendah',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('pengaduans', [
            'judul' => 'Pengaduan tidak sah',
        ]);
    }

    public function test_complaints_submitted_in_the_same_second_receive_unique_numbers(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);
        $payload = [
            'kategori_id' => $category->id,
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Perlu diperiksa.',
            'prioritas' => 'sedang',
        ];

        $this->travelTo(now());
        $firstResponse = $this->actingAs($student)->post(route('user.complaints.store'), array_merge($payload, ['judul' => 'Laporan pertama'], $this->complaintEvidence()));
        $secondResponse = $this->post(route('user.complaints.store'), array_merge($payload, ['judul' => 'Laporan kedua'], $this->complaintEvidence()));
        $this->travelBack();

        $firstResponse->assertRedirect(route('user.complaints.index'));
        $secondResponse->assertRedirect(route('user.complaints.index'));
        $this->assertSame(2, Complaint::query()->distinct('nomor')->count('nomor'));
    }

    public function test_complaint_submission_requires_a_photo_but_allows_manual_location_without_gps(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);

        $this->actingAs($student)
            ->from(route('user.complaints.create'))
            ->post(route('user.complaints.store'), [
                'kategori_id' => $category->id,
                'judul' => 'Laporan tanpa bukti',
                'lokasi' => 'Ruang kelas',
                'deskripsi' => 'Belum ada foto dan koordinat.',
                'prioritas' => 'sedang',
            ])
            ->assertRedirect(route('user.complaints.create'))
            ->assertSessionHasErrors(['foto'])
            ->assertSessionDoesntHaveErrors(['latitude', 'longitude', 'location_accuracy_meters']);

        $this->assertDatabaseMissing('pengaduans', ['judul' => 'Laporan tanpa bukti']);
    }

    public function test_student_can_submit_a_complaint_with_manual_location_without_gps(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);

        $this->actingAs($student)
            ->post(route('user.complaints.store'), [
                'kategori_id' => $category->id,
                'judul' => 'Lampu ruang kelas mati',
                'lokasi' => 'Gedung A, lantai 2, ruang 4',
                'deskripsi' => 'Lampu tidak menyala.',
                'prioritas' => 'sedang',
                'foto' => UploadedFile::fake()->image('evidence.jpg'),
            ])
            ->assertRedirect(route('user.complaints.index'));

        $this->assertDatabaseHas('pengaduans', [
            'user_id' => $student->id,
            'judul' => 'Lampu ruang kelas mati',
            'lokasi' => 'Gedung A, lantai 2, ruang 4',
            'latitude' => null,
            'longitude' => null,
            'sla_deadline' => null,
        ]);
    }

    public function test_duplicate_complaint_requires_confirmation_and_records_the_original_ticket(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);
        $original = Complaint::create([
            'user_id' => $student->id,
            'kategori_id' => $category->id,
            'nomor' => 'DUPLICATE-001',
            'judul' => 'Lampu ruang kelas mati',
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Lampu tidak menyala.',
            'status' => 'menunggu',
        ]);
        $payload = [
            'kategori_id' => $category->id,
            'judul' => 'Lampu ruang kelas mati',
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Lampu masih tidak menyala.',
            'prioritas' => 'sedang',
        ];

        $this->actingAs($student)
            ->from(route('user.complaints.create'))
            ->post(route('user.complaints.store'), array_merge($payload, $this->complaintEvidence()))
            ->assertRedirect(route('user.complaints.create'))
            ->assertSessionHas('duplicate_candidates', [['nomor' => 'DUPLICATE-001']]);

        $this->assertDatabaseMissing('pengaduans', ['duplicate_of' => $original->id]);

        $this->post(route('user.complaints.store'), array_merge($payload, [
            'duplicate_confirmed' => '1',
        ], $this->complaintEvidence()))
            ->assertRedirect(route('user.complaints.index'));

        $this->assertDatabaseHas('pengaduans', [
            'judul' => 'Lampu ruang kelas mati',
            'duplicate_of' => $original->id,
        ]);
    }

    public function test_complaint_attachments_are_private_to_the_reporter(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);

        $this->actingAs($student)
            ->post(route('user.complaints.store'), [
                'kategori_id' => $category->id,
                'judul' => 'Pintu ruang kelas rusak',
                'lokasi' => 'Ruang kelas X',
                'deskripsi' => 'Pintu sulit ditutup.',
                'prioritas' => 'sedang',
                'foto' => UploadedFile::fake()->image('bukti-utama.jpg'),
                'attachments' => [UploadedFile::fake()->image('detail.png')],
            ])
            ->assertRedirect(route('user.complaints.index'));

        $attachment = ComplaintAttachment::query()->firstOrFail();
        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($otherStudent)
            ->get(route('complaints.attachments.show', $attachment))
            ->assertNotFound();

        $this->actingAs($student)
            ->get(route('complaints.attachments.show', $attachment))
            ->assertOk();
    }

    public function test_failed_complaint_creation_removes_the_uploaded_photo(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);
        Event::listen('eloquent.created: '.Complaint::class, static function (): void {
            throw new \RuntimeException('Simulated complaint persistence failure.');
        });

        $this->actingAs($student)
            ->post(route('user.complaints.store'), [
                'kategori_id' => $category->id,
                'judul' => 'Laporan gagal disimpan',
                'lokasi' => 'Ruang kelas',
                'deskripsi' => 'Foto harus dibersihkan jika penyimpanan gagal.',
                'prioritas' => 'sedang',
                'foto' => UploadedFile::fake()->image('evidence.jpg'),
            ])
            ->assertServerError();

        $this->assertDatabaseMissing('pengaduans', ['judul' => 'Laporan gagal disimpan']);
        $this->assertSame([], Storage::disk('local')->allFiles('complaints'));
    }

    public function test_complaint_detail_does_not_show_location_validation(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'user']);
        $complaintId = $this->createComplaint($student);

        $this->actingAs($student)
            ->get(route('complaints.show', $complaintId))
            ->assertOk()
            ->assertDontSeeText('Belum diverifikasi')
            ->assertDontSeeText('Validasi lokasi');
    }

    public function test_only_the_reporter_and_school_reviewers_can_view_private_complaint_photos(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $admin = User::factory()->create(['role' => 'admin']);
        $complaintAdmin = User::factory()->create(['role' => 'admin_pengaduan']);
        $assignedTechnician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $complaintId = $this->createComplaint($student);
        DB::table('pengaduans')->where('id', $complaintId)->update(['technician_id' => $assignedTechnician->id]);
        $photoPath = UploadedFile::fake()->image('evidence.png')->store('complaints', 'local');
        $afterPhotoPath = UploadedFile::fake()->image('after.png')->store('completed-repairs', 'local');
        DB::table('pengaduans')->where('id', $complaintId)->update([
            'foto' => $photoPath,
            'foto_setelah' => $afterPhotoPath,
        ]);

        $this->get(route('complaints.photo', $complaintId))
            ->assertRedirect(route('login'));

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertRedirect(route('login'));

        $this->actingAs($student)
            ->get(route('complaints.photo', $complaintId))
            ->assertOk();

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertOk();

        $this->actingAs($otherStudent)
            ->get(route('complaints.photo', $complaintId))
            ->assertNotFound();

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertNotFound();

        $this->actingAs($otherTechnician)
            ->get(route('complaints.photo', $complaintId))
            ->assertNotFound();

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertNotFound();

        $this->actingAs($teacher)
            ->get(route('complaints.photo', $complaintId))
            ->assertOk();

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('complaints.photo', $complaintId))
            ->assertOk();

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertOk();

        $this->actingAs($complaintAdmin)
            ->get(route('complaints.photo', $complaintId))
            ->assertOk();

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertOk();

        $this->actingAs($assignedTechnician)
            ->get(route('complaints.photo', $complaintId))
            ->assertOk();

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertOk();

        $this->actingAs($student)
            ->get(route('complaints.show', $complaintId))
            ->assertSee(route('complaints.photo', $complaintId))
            ->assertSeeText('Foto bukti');
    }

    public function test_missing_private_complaint_photos_return_not_found(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'user']);
        $complaintId = $this->createComplaint($student);
        DB::table('pengaduans')->where('id', $complaintId)->update([
            'foto' => 'complaints/missing.jpg',
            'foto_setelah' => 'completed-repairs/missing.jpg',
        ]);

        $this->actingAs($student)
            ->get(route('complaints.photo', $complaintId))
            ->assertNotFound();

        $this->get(route('complaints.after-photo', $complaintId))
            ->assertNotFound();
    }

    /**
     * @return array{foto: UploadedFile, latitude: float, longitude: float, location_accuracy_meters: float}
     */
    private function complaintEvidence(float $latitude = -6.86, float $longitude = 107.92, float $accuracy = 10): array
    {
        return [
            'foto' => UploadedFile::fake()->image('evidence.jpg'),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'location_accuracy_meters' => $accuracy,
        ];
    }

    private function createComplaint(User $user): int
    {
        return DB::table('pengaduans')->insertGetId([
            'user_id' => $user->id,
            'nomor' => 'SIPRAS-'.fake()->unique()->numerify('##########'),
            'judul' => 'Kursi kelas rusak',
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Kursi perlu diperbaiki.',
            'status' => 'menunggu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
