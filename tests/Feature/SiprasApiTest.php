<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\FacilityMaintenancePlan;
use App\Models\Notification;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SiprasApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_cannot_assign_a_technician_through_the_api(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $complaint = Complaint::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'nomor' => 'SP-API-ASSIGN-001',
            'judul' => 'Lampu padam',
            'lokasi' => 'Kelas',
            'deskripsi' => 'Lampu tidak menyala.',
            'status' => 'diverifikasi',
        ]);
        $token = $this->issueApiToken($teacher);

        $this->withToken($token)
            ->patchJson('/api/v1/complaints/'.$complaint->id.'/assignment', [
                'technician_id' => $technician->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'technician_id' => null,
        ]);
    }

    public function test_api_request_without_bearer_token_returns_a_generic_authentication_error(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Token tidak disertakan.',
            ]);
    }

    public function test_login_returns_a_bearer_token_that_can_be_revoked(): void
    {
        $user = User::factory()->create([
            'email' => 'api.user@example.test',
            'password' => Hash::make('password-aman'),
            'role' => 'guru',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password-aman',
            'device_name' => 'Postman',
        ])->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonMissingPath('data.user.password');

        $token = $response->json('data.token');
        $this->assertDatabaseHas('api_access_tokens', [
            'user_id' => $user->id,
            'name' => 'Postman',
            'token_hash' => hash('sha256', $token),
        ]);

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_students_and_teachers_can_log_in_with_their_school_identifiers(): void
    {
        $student = User::factory()->create([
            'role' => 'user',
            'nis' => '2024000001',
        ]);
        $teacher = User::factory()->create([
            'role' => 'guru',
            'nip' => '19990101001',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'identifier' => '2024000001',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.id', $student->id);

        $this->postJson('/api/v1/auth/login', [
            'identifier' => '19990101001',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.id', $teacher->id);
    }

    public function test_mobile_can_update_profile_and_password_using_the_web_account(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'nama.lama@example.test',
            'password' => Hash::make('password-lama'),
            'email_verified_at' => now(),
        ]);
        $token = $this->issueApiToken($user);

        $this->withToken($token)
            ->patchJson('/api/v1/profile', [
                'name' => 'Nama Baru',
                'email' => 'nama.baru@example.test',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.email', 'nama.baru@example.test')
            ->assertJsonMissingPath('data.password');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'email' => 'nama.baru@example.test',
            'email_verified_at' => null,
        ]);

        $this->withToken($token)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'password-lama',
                'password' => 'password-baru-aman',
                'password_confirmation' => 'password-baru-aman',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('password-baru-aman', $user->fresh()->password));
        $this->assertDatabaseMissing('api_access_tokens', ['user_id' => $user->id]);
    }

    public function test_required_password_change_blocks_mobile_features_until_password_is_updated(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password-sementara'),
            'must_change_password' => true,
        ]);
        $token = $this->issueApiToken($user);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password-sementara',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.must_change_password', true);

        $this->withToken($token)
            ->getJson('/api/v1/notifications')
            ->assertForbidden()
            ->assertJsonPath('code', 'password_change_required');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.must_change_password', true);

        $this->withToken($token)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'password-sementara',
                'password' => 'password-baru-aman',
                'password_confirmation' => 'password-baru-aman',
            ])
            ->assertOk();

        $this->assertFalse($user->fresh()->must_change_password);
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_mobile_notifications_are_private_and_can_be_marked_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = Notification::create([
            'user_id' => $user->id,
            'judul' => 'Pembaruan pengaduan',
            'pesan' => 'Status diperbarui.',
        ]);
        $otherNotification = Notification::create([
            'user_id' => $otherUser->id,
            'judul' => 'Pribadi',
            'pesan' => 'Notifikasi pengguna lain.',
        ]);
        $token = $this->issueApiToken($user);

        $this->withToken($token)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('meta.unread_count', 1)
            ->assertJsonPath('data.0.id', $notification->id);

        $this->withToken($token)
            ->postJson('/api/v1/notifications/'.$otherNotification->id.'/read')
            ->assertNotFound();

        $this->withToken($token)
            ->postJson('/api/v1/notifications/'.$notification->id.'/read')
            ->assertOk();

        Notification::create([
            'user_id' => $user->id,
            'judul' => 'Pengingat',
            'pesan' => 'Notifikasi lain.',
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/notifications/read-all')
            ->assertOk();

        $this->assertSame(0, $user->notifications()->whereNull('dibaca_pada')->count());
    }

    public function test_admin_can_retrieve_the_api_dashboard_with_a_bearer_token(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $token = $this->issueApiToken($admin);

        $this->withToken($token)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'users' => ['user', 'teknisi'],
                    'pengaduan' => ['total', 'menunggu', 'diverifikasi', 'diproses', 'selesai', 'ditolak'],
                    'sarana_prasarana',
                    'kategori',
                ],
            ]);
    }

    public function test_student_cannot_retrieve_the_api_dashboard(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $token = $this->issueApiToken($student);

        $this->withToken($token)
            ->getJson('/api/v1/dashboard')
            ->assertForbidden();
    }

    public function test_user_can_submit_complaints_admin_can_assign_them_and_user_cannot_manage_technicians(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $category = Category::create(['nama' => 'Fasilitas']);
        $userToken = $this->issueApiToken($user);
        $adminToken = $this->issueApiToken($admin);

        $this->withToken($userToken)
            ->postJson('/api/v1/complaints', [
                'kategori_id' => $category->id,
                'judul' => 'Pengaduan tanpa bukti',
                'lokasi' => 'Ruang Guru',
                'deskripsi' => 'Foto dan GPS belum disertakan.',
                'prioritas' => 'sedang',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto']);

        $this->withToken($userToken)
            ->post('/api/v1/complaints', [
                'kategori_id' => $category->id,
                'judul' => 'Kipas ruang guru rusak',
                'lokasi' => 'Ruang Guru',
                'deskripsi' => 'Kipas tidak berputar.',
                'prioritas' => 'sedang',
                'foto' => UploadedFile::fake()->image('evidence.png'),
                'latitude' => -6.86,
                'longitude' => 107.92,
                'location_accuracy_meters' => 10,
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.status', 'menunggu');

        $complaint = Complaint::query()->where('judul', 'Kipas ruang guru rusak')->firstOrFail();
        Storage::disk('local')->assertExists($complaint->foto);
        $complaint->update(['status' => 'diverifikasi']);

        $this->withToken($adminToken)
            ->patchJson('/api/v1/complaints/'.$complaint->id.'/assignment', [
                'technician_id' => $technician->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'technician_id' => $technician->id,
        ]);
        $this->assertDatabaseHas('perintah_kerjas', [
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'ditugaskan_oleh' => $admin->id,
            'status_kerja' => 'ditugaskan',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $technician->id,
            'judul' => 'Tugas perbaikan baru',
        ]);

        $this->withToken($userToken)
            ->postJson('/api/v1/technicians', [
                'name' => 'Teknisi Baru',
                'email' => 'teknisi.baru@example.test',
                'phone' => '081234567890',
                'password' => 'password-aman',
                'password_confirmation' => 'password-aman',
            ])
            ->assertForbidden();
    }

    public function test_user_cannot_update_or_delete_facilities_through_the_api(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);
        $facility = Facility::create([
            'kategori_id' => $category->id,
            'nama' => 'Proyektor Lama',
            'kode' => 'API-READONLY-001',
            'lokasi' => 'Ruang kelas',
            'kondisi' => 'baik',
            'jumlah' => 1,
            'status' => 'aktif',
        ]);
        $token = $this->issueApiToken($user);

        $this->withToken($token)
            ->putJson('/api/v1/facilities/'.$facility->id, ['nama' => 'Proyektor Diubah Guru'])
            ->assertForbidden();

        $this->withToken($token)
            ->deleteJson('/api/v1/facilities/'.$facility->id)
            ->assertForbidden();

        $this->assertDatabaseHas('saranas', [
            'id' => $facility->id,
            'nama' => 'Proyektor Lama',
            'kode' => 'API-READONLY-001',
        ]);
    }

    public function test_super_admin_can_update_and_delete_facilities_through_the_api(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $category = Category::create(['nama' => 'Fasilitas']);
        $facility = Facility::create([
            'kategori_id' => $category->id,
            'nama' => 'Proyektor Lama',
            'kode' => 'API-ADMIN-001',
            'lokasi' => 'Ruang kelas',
            'kondisi' => 'baik',
            'jumlah' => 1,
            'status' => 'aktif',
        ]);
        $token = $this->issueApiToken($admin);

        $this->withToken($token)
            ->putJson('/api/v1/facilities/'.$facility->id, ['nama' => 'Proyektor Baru'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Proyektor Baru');

        $this->assertDatabaseHas('saranas', [
            'id' => $facility->id,
            'nama' => 'Proyektor Baru',
        ]);

        $this->withToken($token)
            ->deleteJson('/api/v1/facilities/'.$facility->id)
            ->assertOk();

        $this->assertDatabaseMissing('saranas', ['id' => $facility->id]);
    }

    public function test_mobile_can_manage_facility_photos_and_asset_metadata_with_admin_authorization(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $category = Category::create(['nama' => 'Elektronik']);
        $token = $this->issueApiToken($admin);

        $created = $this->withToken($token)
            ->post('/api/v1/facilities', [
                'kategori_id' => $category->id,
                'nama' => 'Proyektor Mobile',
                'kode' => 'MOBILE-ASSET-001',
                'lokasi' => 'Ruang 1',
                'kondisi' => 'baik',
                'jumlah' => 2,
                'status' => 'aktif',
                'acquisition_date' => '2024-01-15',
                'warranty_expires_at' => '2027-01-15',
                'acquisition_cost' => 4500000,
                'latitude' => -6.2,
                'longitude' => 106.8,
                'foto' => UploadedFile::fake()->image('proyektor.jpg'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.acquisition_cost', 4500000)
            ->assertJsonPath('data.kategori_id', $category->id);

        $facilityId = $created->json('data.id');
        $oldPhotoPath = $created->json('data.foto');
        Storage::disk('public')->assertExists($oldPhotoPath);

        $updated = $this->withToken($token)
            ->post('/api/v1/facilities/'.$facilityId, [
                '_method' => 'PUT',
                'nama' => 'Proyektor Mobile Baru',
                'kode' => 'MOBILE-ASSET-001',
                'lokasi' => 'Ruang 2',
                'kondisi' => 'rusak_ringan',
                'jumlah' => 1,
                'status' => 'aktif',
                'foto' => UploadedFile::fake()->image('proyektor-baru.jpg'),
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Proyektor Mobile Baru');

        Storage::disk('public')->assertMissing($oldPhotoPath);
        $newPhotoPath = $updated->json('data.foto');

        $this->withToken($token)
            ->deleteJson('/api/v1/facilities/'.$facilityId)
            ->assertOk();
        Storage::disk('public')->assertMissing($newPhotoPath);
    }

    public function test_student_cannot_retrieve_the_technician_directory_through_the_api(): void
    {
        $student = User::factory()->create(['role' => 'user']);

        $this->withToken($this->issueApiToken($student))
            ->getJson('/api/v1/technicians')
            ->assertForbidden();
    }

    public function test_admin_can_retrieve_the_technician_directory_for_assignments(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create([
            'role' => 'teknisi',
            'email' => 'teknisi.directory@example.test',
            'phone' => '081234567890',
        ]);

        $this->withToken($this->issueApiToken($admin))
            ->getJson('/api/v1/technicians')
            ->assertOk()
            ->assertJsonPath('data.0.id', $technician->id)
            ->assertJsonPath('data.0.email', 'teknisi.directory@example.test')
            ->assertJsonPath('data.0.phone', '081234567890');
    }

    public function test_teachers_can_view_only_active_technicians_like_the_web_directory(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $activeTechnician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        User::factory()->create(['role' => 'teknisi', 'status' => 'nonaktif']);

        $this->withToken($this->issueApiToken($teacher))
            ->getJson('/api/v1/technicians')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeTechnician->id);
    }

    public function test_complaint_admin_can_assign_active_technicians_but_teacher_cannot(): void
    {
        $reporter = User::factory()->create(['role' => 'user']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $complaintAdmin = User::factory()->create(['role' => 'admin_pengaduan']);
        $firstTechnician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $secondTechnician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $complaint = $this->createComplaint($reporter, $firstTechnician);

        $this->withToken($this->issueApiToken($teacher))
            ->patchJson('/api/v1/complaints/'.$complaint->id.'/assignment', [
                'technician_id' => $firstTechnician->id,
            ])
            ->assertForbidden();

        $this->withToken($this->issueApiToken($complaintAdmin))
            ->patchJson('/api/v1/complaints/'.$complaint->id.'/assignment', [
                'technician_id' => $secondTechnician->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'technician_id' => $secondTechnician->id,
        ]);
    }

    public function test_technicians_only_see_their_assigned_complaints(): void
    {
        $assignedTechnician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $assignedComplaint = $this->createComplaint($reporter, $assignedTechnician);
        $unassignedComplaint = $this->createComplaint($reporter, $otherTechnician);

        $this->withToken($this->issueApiToken($assignedTechnician))
            ->getJson('/api/v1/complaints')
            ->assertOk()
            ->assertJsonFragment(['id' => $assignedComplaint->id])
            ->assertJsonMissing(['id' => $unassignedComplaint->id]);

        $this->withToken($this->issueApiToken($assignedTechnician))
            ->getJson('/api/v1/complaints/'.$unassignedComplaint->id)
            ->assertNotFound();

        $this->withToken($this->issueApiToken($assignedTechnician))
            ->getJson('/api/v1/complaints/'.$assignedComplaint->id)
            ->assertOk()
            ->assertJsonMissingPath('data.user.email');
    }

    public function test_teacher_can_create_complaints_and_view_the_shared_complaint_list(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'guru']);
        $reporter = User::factory()->create(['role' => 'user']);
        $otherComplaint = $this->createComplaint($reporter, User::factory()->create(['role' => 'teknisi']));
        $category = Category::create(['nama' => 'Fasilitas']);

        $this->withToken($this->issueApiToken($teacher))
            ->post('/api/v1/complaints', [
                'kategori_id' => $category->id,
                'judul' => 'Pintu kelas macet',
                'lokasi' => 'Ruang X',
                'deskripsi' => 'Pintu sulit dibuka.',
                'prioritas' => 'rendah',
                'foto' => UploadedFile::fake()->image('pintu.png'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $this->withToken($this->issueApiToken($teacher))
            ->getJson('/api/v1/complaints')
            ->assertOk()
            ->assertJsonFragment(['id' => $otherComplaint->id]);
    }

    public function test_api_complaint_does_not_require_or_expose_gps_location(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);
        $token = $this->issueApiToken($user);

        $this->withToken($token)
            ->post('/api/v1/complaints', [
                'kategori_id' => $category->id,
                'judul' => 'Lokasi manual',
                'lokasi' => 'Gedung A lantai 2',
                'deskripsi' => 'Lampu tidak menyala.',
                'prioritas' => 'sedang',
                'foto' => UploadedFile::fake()->image('bukti.png'),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonMissingPath('data.latitude')
            ->assertJsonMissingPath('data.foto');
    }

    public function test_failed_api_complaint_creation_removes_the_uploaded_photo(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Fasilitas']);
        Event::listen('eloquent.created: '.Complaint::class, static function (): void {
            throw new \RuntimeException('Simulated complaint persistence failure.');
        });

        $this->withToken($this->issueApiToken($user))
            ->post('/api/v1/complaints', [
                'kategori_id' => $category->id,
                'judul' => 'Laporan API gagal disimpan',
                'lokasi' => 'Ruang kelas',
                'deskripsi' => 'Foto harus dibersihkan jika penyimpanan gagal.',
                'prioritas' => 'sedang',
                'foto' => UploadedFile::fake()->image('evidence.png'),
            ], ['Accept' => 'application/json'])
            ->assertServerError();

        $this->assertDatabaseMissing('pengaduans', ['judul' => 'Laporan API gagal disimpan']);
        $this->assertSame([], Storage::disk('local')->allFiles('complaints'));
    }

    public function test_api_assigned_technician_must_attach_after_photo_to_complete_work(): void
    {
        Storage::fake('local');
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, $technician);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'diproses',
        ]);
        $token = $this->issueApiToken($technician);
        $this->travelTo('2026-10-30 10:00:00');

        $this->withToken($token)
            ->patchJson('/api/v1/complaints/'.$complaint->id.'/status', [
                'status' => 'selesai',
                'isi' => 'Lampu sudah diperbaiki.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto_setelah']);

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'diverifikasi',
            'completed_at' => null,
            'foto_setelah' => null,
        ]);

        $this->withToken($token)
            ->patch('/api/v1/complaints/'.$complaint->id.'/status', [
                'status' => 'selesai',
                'isi' => 'Lampu sudah diperbaiki.',
                'rincian_tindakan' => 'Mengganti lampu.',
                'foto_setelah' => UploadedFile::fake()->image('hasil.png'),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'selesai',
            'completed_at' => '2026-10-30 10:00:00',
        ]);
        $this->assertDatabaseHas('perintah_kerjas', [
            'id' => $workOrder->id,
            'status_kerja' => 'selesai',
            'rincian_tindakan' => 'Mengganti lampu.',
        ]);
        $this->assertDatabaseHas('tanggapans', [
            'pengaduan_id' => $complaint->id,
            'user_id' => $technician->id,
            'status' => 'selesai',
            'isi' => 'Lampu sudah diperbaiki.',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $reporter->id,
            'complaint_id' => $complaint->id,
            'judul' => 'Progres perbaikan diperbarui',
        ]);
        Storage::disk('local')->assertExists($complaint->fresh()->foto_setelah);
    }

    public function test_api_assignment_rejects_a_closed_complaint_without_creating_work_history(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $complaint = $this->createComplaint(User::factory()->create(['role' => 'user']), $technician);
        $complaint->update(['status' => 'selesai', 'technician_id' => null]);

        $this->withToken($this->issueApiToken($admin))
            ->patchJson('/api/v1/complaints/'.$complaint->id.'/assignment', [
                'technician_id' => $technician->id,
            ])
            ->assertConflict();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'selesai',
            'technician_id' => null,
        ]);
        $this->assertDatabaseMissing('perintah_kerjas', ['pengaduan_id' => $complaint->id]);
        $this->assertDatabaseMissing('tanggapans', ['pengaduan_id' => $complaint->id]);
        $this->assertDatabaseMissing('notifikasis', [
            'complaint_id' => $complaint->id,
            'judul' => 'Tugas perbaikan baru',
        ]);
    }

    public function test_api_technician_cannot_update_work_waiting_for_budget_approval(): void
    {
        Storage::fake('local');
        $technician = User::factory()->create(['role' => 'teknisi']);
        $complaint = $this->createComplaint(User::factory()->create(['role' => 'user']), $technician);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'butuh_biaya',
        ]);

        $this->withToken($this->issueApiToken($technician))
            ->patch('/api/v1/complaints/'.$complaint->id.'/status', [
                'status' => 'selesai',
                'isi' => 'Sudah selesai.',
                'foto_setelah' => UploadedFile::fake()->image('hasil.png'),
            ], ['Accept' => 'application/json'])
            ->assertConflict();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'diverifikasi',
            'completed_at' => null,
        ]);
        $this->assertDatabaseHas('perintah_kerjas', [
            'id' => $workOrder->id,
            'status_kerja' => 'butuh_biaya',
        ]);
        $this->assertDatabaseMissing('tanggapans', [
            'pengaduan_id' => $complaint->id,
            'status' => 'selesai',
        ]);
    }

    public function test_api_complaint_responses_do_not_expose_private_photo_paths_or_gps_coordinates(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, $technician);
        $complaint->update([
            'foto' => 'complaints/private.jpg',
            'foto_setelah' => 'completed-repairs/private.jpg',
            'latitude' => -6.86,
            'longitude' => 107.92,
            'location_accuracy_meters' => 10,
        ]);
        $token = $this->issueApiToken($reporter);

        $this->withToken($token)
            ->getJson('/api/v1/complaints')
            ->assertOk()
            ->assertJsonMissingPath('data.0.foto')
            ->assertJsonMissingPath('data.0.foto_setelah')
            ->assertJsonMissingPath('data.0.latitude')
            ->assertJsonMissingPath('data.0.longitude')
            ->assertJsonMissingPath('data.0.location_accuracy_meters');

        $this->withToken($token)
            ->getJson('/api/v1/complaints/'.$complaint->id)
            ->assertOk()
            ->assertJsonMissingPath('data.foto')
            ->assertJsonMissingPath('data.foto_setelah')
            ->assertJsonMissingPath('data.latitude')
            ->assertJsonMissingPath('data.longitude')
            ->assertJsonMissingPath('data.user.email')
            ->assertJsonMissingPath('data.user.nis')
            ->assertJsonMissingPath('data.technician.phone');
    }

    public function test_mobile_can_view_complaint_photos_only_when_authorized(): void
    {
        Storage::fake('local');
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, $technician);
        $complaint->update([
            'foto' => 'complaints/private.jpg',
            'foto_setelah' => 'completed-repairs/private.jpg',
        ]);
        Storage::disk('local')->put('complaints/private.jpg', 'private evidence');
        Storage::disk('local')->put('completed-repairs/private.jpg', 'private result');

        $photoResponse = $this->withToken($this->issueApiToken($reporter))
            ->get('/api/v1/complaints/'.$complaint->id.'/photo')
            ->assertOk();
        $this->assertSame('private evidence', $photoResponse->baseResponse->getFile()->getContent());

        $afterPhotoResponse = $this->withToken($this->issueApiToken($reporter))
            ->get('/api/v1/complaints/'.$complaint->id.'/after-photo')
            ->assertOk();
        $this->assertSame('private result', $afterPhotoResponse->baseResponse->getFile()->getContent());

        $this->withToken($this->issueApiToken($otherStudent))
            ->getJson('/api/v1/complaints/'.$complaint->id.'/photo')
            ->assertNotFound();
    }

    public function test_mobile_users_can_rate_their_own_completed_complaints_once(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $complaint = $this->createComplaint($reporter, $technician);
        $complaint->update(['status' => 'selesai', 'completed_at' => now()]);

        $this->withToken($this->issueApiToken($otherStudent))
            ->postJson('/api/v1/complaints/'.$complaint->id.'/rating', [
                'stars' => 5,
                'feedback' => 'Sangat baik.',
            ])
            ->assertNotFound();

        $this->withToken($this->issueApiToken($reporter))
            ->postJson('/api/v1/complaints/'.$complaint->id.'/rating', [
                'stars' => 5,
                'feedback' => 'Sangat baik.',
            ])
            ->assertStatus(409);

        $reporterToken = $this->issueApiToken($reporter);
        $this->withToken($reporterToken)
            ->postJson('/api/v1/complaints/'.$complaint->id.'/confirm-completion')
            ->assertOk();

        $this->withToken($reporterToken)
            ->postJson('/api/v1/complaints/'.$complaint->id.'/confirm-completion')
            ->assertStatus(409);

        $this->withToken($reporterToken)
            ->postJson('/api/v1/complaints/'.$complaint->id.'/rating', [
                'stars' => 5,
                'feedback' => 'Sangat baik.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.stars', 5)
            ->assertJsonPath('data.feedback', 'Sangat baik.');

        $this->withToken($reporterToken)
            ->postJson('/api/v1/complaints/'.$complaint->id.'/rating', [
                'stars' => 4,
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('ratings', [
            'pengaduan_id' => $complaint->id,
            'user_id' => $reporter->id,
            'stars' => 5,
        ]);
    }

    public function test_mobile_reporter_can_reopen_a_recently_completed_complaint_with_a_reason(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $reporter = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $complaint = $this->createComplaint($reporter, $technician);
        $complaint->update([
            'status' => 'selesai',
            'completed_at' => now()->subDays(2),
            'completion_confirmed_at' => now()->subDay(),
        ]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'selesai',
        ]);
        $reporterToken = $this->issueApiToken($reporter);

        $this->withToken($this->issueApiToken($otherStudent))
            ->postJson('/api/v1/complaints/'.$complaint->id.'/reopen', ['reason' => 'Masalah masih ada.'])
            ->assertNotFound();

        $this->withToken($reporterToken)
            ->postJson('/api/v1/complaints/'.$complaint->id.'/reopen', ['reason' => 'Masalah masih ada setelah digunakan.'])
            ->assertOk();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'diproses',
            'completion_confirmed_at' => null,
            'reopened_count' => 1,
        ]);
        $this->assertDatabaseHas('perintah_kerjas', [
            'id' => $workOrder->id,
            'status_kerja' => 'diproses',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $admin->id,
            'complaint_id' => $complaint->id,
            'judul' => 'Pengaduan dibuka kembali',
        ]);
    }

    public function test_student_cannot_view_another_students_complaint_by_mutated_id(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $complaint = $this->createComplaint($owner, $technician);

        $this->withToken($this->issueApiToken($otherStudent))
            ->getJson('/api/v1/complaints/'.$complaint->id)
            ->assertNotFound();

        $this->assertModelExists($complaint);
    }

    public function test_unassigned_technician_cannot_update_anothers_complaint_status(): void
    {
        Storage::fake('local');
        $assignedTechnician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $complaint = $this->createComplaint(User::factory()->create(['role' => 'user']), $assignedTechnician);
        $complaint->update(['status' => 'diproses']);

        $this->withToken($this->issueApiToken($otherTechnician))
            ->patchJson('/api/v1/complaints/'.$complaint->id.'/status', [
                'status' => 'diproses',
                'isi' => 'Percobaan perubahan tidak sah.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'status' => 'diproses',
            'technician_id' => $assignedTechnician->id,
        ]);
        $this->assertDatabaseMissing('tanggapans', [
            'pengaduan_id' => $complaint->id,
            'isi' => 'Percobaan perubahan tidak sah.',
        ]);
    }

    public function test_super_admin_can_manage_technician_account_through_api(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $token = $this->issueApiToken($admin);

        $this->withToken($token)
            ->postJson('/api/v1/technicians', [
                'name' => 'Teknisi API',
                'email' => 'teknisi.api@example.test',
                'phone' => '081234567890',
                'position' => 'Teknisi Listrik',
                'password' => 'password-aman',
                'password_confirmation' => 'password-aman',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'teknisi');

        $technician = User::query()->where('email', 'teknisi.api@example.test')->firstOrFail();
        $this->assertSame('teknisi', $technician->role);
        $technicianToken = $this->issueApiToken($technician);

        $this->withToken($token)
            ->patchJson('/api/v1/technicians/'.$technician->id, [
                'name' => 'Teknisi Diperbarui',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Teknisi Diperbarui');

        $this->assertDatabaseHas('users', [
            'id' => $technician->id,
            'name' => 'Teknisi Diperbarui',
            'role' => 'teknisi',
        ]);

        $this->withToken($technicianToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_admin_can_create_user_accounts_but_cannot_create_admin_accounts_through_api(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->withToken($this->issueApiToken($admin))
            ->postJson('/api/v1/users', [
                'name' => 'Pengguna API',
                'email' => 'pengguna.api@example.test',
                'role' => 'user',
                'nis' => '20249999',
                'class' => 'X RPL',
                'password' => 'password-aman',
                'password_confirmation' => 'password-aman',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('data.must_change_password', true);

        $this->assertDatabaseHas('users', [
            'email' => 'pengguna.api@example.test',
            'role' => 'user',
            'must_change_password' => true,
        ]);
        $createdUser = User::query()->where('email', 'pengguna.api@example.test')->firstOrFail();
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $admin->id,
            'referensi' => (string) $createdUser->id,
        ]);

        $this->withToken($this->issueApiToken($admin))
            ->postJson('/api/v1/users', [
                'name' => 'Akun Admin Ilegal',
                'email' => 'admin.ilegal@example.test',
                'role' => 'super_admin',
                'password' => 'password-aman',
                'password_confirmation' => 'password-aman',
            ])
            ->assertUnprocessable();

        $this->withToken($this->issueApiToken($user))
            ->postJson('/api/v1/users', [
                'name' => 'Pengguna Lain',
                'email' => 'pengguna.lain@example.test',
                'role' => 'user',
                'nis' => '20249999',
                'class' => 'X RPL',
                'password' => 'password-aman',
                'password_confirmation' => 'password-aman',
            ])
            ->assertForbidden();
    }

    public function test_mobile_maintenance_follows_web_role_scopes_and_records_completed_checks(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $facility = Facility::create([
            'nama' => 'Proyektor Lab',
            'kode' => 'API-MT-001',
            'lokasi' => 'Lab',
            'kondisi' => 'baik',
            'jumlah' => 1,
            'status' => 'aktif',
        ]);
        $plan = FacilityMaintenancePlan::create([
            'facility_id' => $facility->id,
            'assigned_technician_id' => $technician->id,
            'created_by' => $admin->id,
            'interval_days' => 30,
            'next_due_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $technicianToken = $this->issueApiToken($technician);

        $this->withToken($technicianToken)
            ->getJson('/api/v1/maintenance')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.facility.kode', 'API-MT-001');

        $this->withToken($this->issueApiToken($otherTechnician))
            ->getJson('/api/v1/maintenance')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($technicianToken)
            ->postJson('/api/v1/maintenance/'.$plan->id.'/complete', [
                'condition_after' => 'rusak_ringan',
                'notes' => 'Kabel daya perlu diperiksa.',
            ])
            ->assertOk()
            ->assertJsonPath('data.logs.0.notes', 'Kabel daya perlu diperiksa.');

        $this->assertDatabaseHas('facility_maintenance_logs', [
            'maintenance_plan_id' => $plan->id,
            'performed_by' => $technician->id,
            'condition_after' => 'rusak_ringan',
        ]);
        $this->assertDatabaseHas('saranas', [
            'id' => $facility->id,
            'kondisi' => 'rusak_ringan',
        ]);
    }

    public function test_mobile_repair_cost_approval_matches_treasurer_and_principal_workflow(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $treasurer = User::factory()->create(['role' => 'bendahara']);
        $principal = User::factory()->create(['role' => 'kasek']);
        $complaint = $this->createComplaint($admin, $technician);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'ditugaskan_oleh' => $admin->id,
            'status_kerja' => 'butuh_biaya',
        ]);

        $technicianToken = $this->issueApiToken($technician);
        $this->withToken($technicianToken)
            ->getJson('/api/v1/work-orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $workOrder->id);

        $response = $this->withToken($technicianToken)
            ->postJson('/api/v1/work-orders/'.$workOrder->id.'/repair-cost-requests', [
                'estimasi_biaya' => 125000,
                'rincian_sparepart' => 'Penggantian kabel dan konektor.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status_pengajuan', 'menunggu');

        $requestId = $response->json('data.id');
        $this->withToken($this->issueApiToken($treasurer))
            ->patchJson('/api/v1/repair-cost-requests/'.$requestId.'/verify')
            ->assertOk();
        $this->assertDatabaseHas('pengajuan_biayas', [
            'id' => $requestId,
            'status_pengajuan' => 'diverifikasi',
            'diverifikasi_oleh' => $treasurer->id,
        ]);

        $this->withToken($this->issueApiToken($principal))
            ->patchJson('/api/v1/repair-cost-requests/'.$requestId.'/approve')
            ->assertOk();
        $this->assertDatabaseHas('pengajuan_biayas', [
            'id' => $requestId,
            'status_pengajuan' => 'disetujui',
            'disetujui_oleh' => $principal->id,
        ]);

        $this->withToken($this->issueApiToken($treasurer))
            ->patch('/api/v1/repair-cost-requests/'.$requestId.'/disburse', [
                'foto_nota' => UploadedFile::fake()->image('nota.png'),
            ], ['Accept' => 'application/json'])
            ->assertOk();
        $this->assertDatabaseHas('pengajuan_biayas', [
            'id' => $requestId,
            'status_pengajuan' => 'dicairkan',
            'dicairkan_oleh' => $treasurer->id,
        ]);
        $this->assertDatabaseHas('perintah_kerjas', [
            'id' => $workOrder->id,
            'status_kerja' => 'diproses',
        ]);
    }

    public function test_api_user_mutation_requires_super_admin_and_preserves_unmodified_records_on_forbidden_id_change(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create([
            'role' => 'user',
            'name' => 'Siswa Asli',
            'email' => 'siswa.asli@example.test',
            'nis' => '2024000101',
        ]);
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->withToken($this->issueApiToken($teacher))
            ->getJson('/api/v1/users/'.$student->id)
            ->assertForbidden();

        $this->withToken($this->issueApiToken($teacher))
            ->putJson('/api/v1/users/'.$student->id, [
                'name' => 'Siswa Diubah Tidak Sah',
                'email' => 'siswa.diubah@example.test',
                'nis' => '2024000102',
            ])
            ->assertForbidden();

        $this->withToken($this->issueApiToken($admin))
            ->getJson('/api/v1/users/'.$student->id)
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.name', 'Siswa Asli');

        $this->withToken($this->issueApiToken($admin))
            ->putJson('/api/v1/users/'.$student->id, [
                'name' => 'Siswa Diubah',
                'email' => 'siswa.diubah@example.test',
                'nis' => '2024000102',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Siswa Diubah');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Siswa Diubah',
            'email' => 'siswa.diubah@example.test',
        ]);

        $this->withToken($this->issueApiToken($admin))
            ->getJson('/api/v1/users/'.$teacher->id)
            ->assertNotFound();

        $this->withToken($this->issueApiToken($admin))
            ->deleteJson('/api/v1/users/'.$student->id)
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $student->id]);
    }

    private function issueApiToken(User $user): string
    {
        $plainTextToken = Str::random(64);
        DB::table('api_access_tokens')->insert([
            'user_id' => $user->id,
            'name' => 'feature-test',
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $plainTextToken;
    }

    public function test_super_admin_can_manage_categories_but_categories_in_use_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'user']);
        $token = $this->issueApiToken($admin);

        $created = $this->withToken($token)
            ->postJson('/api/v1/categories', [
                'nama' => 'Perangkat Kelas',
                'deskripsi' => 'Peralatan yang digunakan di kelas.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Perangkat Kelas');

        $categoryId = $created->json('data.id');
        $this->withToken($token)
            ->putJson('/api/v1/categories/'.$categoryId, [
                'nama' => 'Perangkat Belajar',
                'deskripsi' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Perangkat Belajar');

        $facility = Facility::create([
            'nama' => 'Proyektor Uji',
            'kode' => 'CAT-TEST-001',
            'lokasi' => 'Ruang Uji',
            'kondisi' => 'baik',
            'jumlah' => 1,
            'status' => 'aktif',
            'kategori_id' => $categoryId,
        ]);

        $this->withToken($token)
            ->deleteJson('/api/v1/categories/'.$categoryId)
            ->assertStatus(409);

        $this->withToken($this->issueApiToken($student))
            ->postJson('/api/v1/categories', ['nama' => 'Tidak Diizinkan'])
            ->assertForbidden();

        $this->assertDatabaseHas('saranas', ['id' => $facility->id, 'kategori_id' => $categoryId]);
    }

    public function test_web_authorized_staff_can_send_complaint_response_from_mobile(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $reporter = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $complaint = $this->createComplaint($reporter, $technician);

        $this->withToken($this->issueApiToken($teacher))
            ->postJson('/api/v1/complaints/'.$complaint->id.'/response', [
                'isi' => 'Pengaduan sedang ditinjau oleh petugas.',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Tanggapan berhasil dikirim.');

        $this->assertDatabaseHas('pengaduans', [
            'id' => $complaint->id,
            'response' => 'Pengaduan sedang ditinjau oleh petugas.',
        ]);
        $this->assertDatabaseHas('tanggapans', [
            'pengaduan_id' => $complaint->id,
            'user_id' => $teacher->id,
            'isi' => 'Pengaduan sedang ditinjau oleh petugas.',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $reporter->id,
            'complaint_id' => $complaint->id,
            'judul' => 'Tanggapan baru',
        ]);

        $this->withToken($this->issueApiToken($reporter))
            ->postJson('/api/v1/complaints/'.$complaint->id.'/response', [
                'isi' => 'Tanggapan tidak sah.',
            ])
            ->assertForbidden();
    }

    private function createComplaint(User $reporter, User $technician): Complaint
    {
        return Complaint::query()->create([
            'user_id' => $reporter->id,
            'nomor' => 'SP-'.Str::uuid(),
            'judul' => 'Pengaduan untuk teknisi '.$technician->id,
            'lokasi' => 'Ruang Lab',
            'deskripsi' => 'Perlu diperiksa.',
            'status' => 'diverifikasi',
            'prioritas' => 'sedang',
            'technician_id' => $technician->id,
        ]);
    }
}
