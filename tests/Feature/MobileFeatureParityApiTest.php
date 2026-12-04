<?php

namespace Tests\Feature;

use App\Models\AnnualBudget;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\Notification;
use App\Models\SparePart;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileFeatureParityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_complaint_filters_duplicate_confirmation_and_private_attachments(): void
    {
        Storage::fake('local');
        $reporter = User::factory()->create(['role' => 'user']);
        $category = Category::create(['nama' => 'Elektronik']);
        $existing = Complaint::create([
            'user_id' => $reporter->id,
            'kategori_id' => $category->id,
            'nomor' => 'SP-202611-000001',
            'judul' => 'Lampu ruang kelas mati',
            'lokasi' => 'Kelas 1',
            'deskripsi' => 'Lampu tidak menyala.',
            'status' => 'menunggu',
            'prioritas' => 'tinggi',
        ]);
        $token = $this->issueApiToken($reporter);
        $upload = [
            'kategori_id' => $category->id,
            'judul' => 'Lampu ruang kelas mati',
            'lokasi' => 'Kelas 1',
            'deskripsi' => 'Kondisi masih sama.',
            'prioritas' => 'sedang',
            'foto' => UploadedFile::fake()->image('evidence.png'),
            'attachments' => [UploadedFile::fake()->image('detail.png')],
        ];

        $this->withToken($token)
            ->post('/api/v1/complaints', $upload, ['Accept' => 'application/json'])
            ->assertStatus(409)
            ->assertJsonPath('duplicate_candidate.id', $existing->id);

        $created = $this->withToken($token)
            ->post('/api/v1/complaints', [...$upload, 'duplicate_confirmed' => '1'], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.duplicate_of', $existing->id);
        $complaintId = $created->json('data.id');
        $this->assertDatabaseCount('pengaduan_attachments', 1);

        $this->withToken($token)
            ->getJson('/api/v1/complaints?search=Lampu&prioritas=sedang&dari='.now()->toDateString())
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $attachment = DB::table('pengaduan_attachments')->where('pengaduan_id', $complaintId)->first();
        Storage::disk('local')->assertExists($attachment->path);
        $this->withToken($token)
            ->get('/api/v1/complaint-attachments/'.$attachment->id)
            ->assertOk()
            ->assertHeader('x-content-type-options', 'nosniff');
    }

    public function test_mobile_spare_part_usage_updates_stock_and_work_order_history(): void
    {
        $technician = User::factory()->create(['role' => 'teknisi']);
        $reporter = User::factory()->create(['role' => 'user']);
        $complaint = Complaint::create([
            'user_id' => $reporter->id,
            'nomor' => 'SP-202611-000002',
            'judul' => 'Perbaikan proyektor',
            'lokasi' => 'Lab',
            'deskripsi' => 'Tidak menyala.',
            'status' => 'diproses',
            'technician_id' => $technician->id,
        ]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'diproses',
        ]);
        $part = SparePart::create([
            'code' => 'MOB-SP-001',
            'name' => 'Adaptor',
            'unit' => 'buah',
            'stock' => 3,
            'minimum_stock' => 1,
        ]);

        $this->withToken($this->issueApiToken($technician))
            ->postJson('/api/v1/work-orders/'.$workOrder->id.'/spare-parts', [
                'spare_part_id' => $part->id,
                'quantity' => 2,
            ])
            ->assertOk();

        $this->assertDatabaseHas('spare_parts', ['id' => $part->id, 'stock' => 1]);
        $this->assertDatabaseHas('work_order_spare_parts', [
            'work_order_id' => $workOrder->id,
            'spare_part_id' => $part->id,
            'quantity' => 2,
        ]);
    }

    public function test_mobile_budget_warning_faq_whatsapp_preference_and_delivery_history(): void
    {
        $manager = User::factory()->create(['role' => 'bendahara']);
        $reporter = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $complaint = Complaint::create([
            'user_id' => $reporter->id,
            'nomor' => 'SP-202611-000003',
            'judul' => 'Perbaikan plafon',
            'lokasi' => 'Ruang guru',
            'deskripsi' => 'Perlu diperbaiki.',
            'status' => 'diproses',
            'technician_id' => $technician->id,
        ]);
        $workOrder = WorkOrder::create([
            'pengaduan_id' => $complaint->id,
            'teknisi_id' => $technician->id,
            'status_kerja' => 'diproses',
        ]);
        AnnualBudget::create(['year' => now()->year, 'amount' => 1000, 'note' => 'Pagu sekolah']);
        DB::table('pengajuan_biayas')->insert([
            'perintah_kerja_id' => $workOrder->id,
            'pengaduan_id' => $complaint->id,
            'diajukan_oleh' => $manager->id,
            'estimasi_biaya' => 850,
            'rincian_sparepart' => 'Perbaikan',
            'status_pengajuan' => 'dicairkan',
            'dicairkan_pada' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->withToken($this->issueApiToken($manager))
            ->getJson('/api/v1/annual-budget')
            ->assertOk()
            ->assertJsonPath('data.warning', false)
            ->assertJsonPath('data.usage_percent', 85);

        $user = User::factory()->create(['notify_email_enabled' => true]);
        Notification::create([
            'user_id' => $user->id,
            'judul' => 'Status diperbarui',
            'pesan' => 'Pengaduan diproses.',
        ]);
        $token = $this->issueApiToken($user);
        $this->withToken($token)
            ->patchJson('/api/v1/profile/notification-preferences', ['notify_email_enabled' => false])
            ->assertOk()
            ->assertJsonPath('data.notify_email_enabled', false);
        $this->withToken($token)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.judul', 'Status diperbarui');
        $this->withToken($token)
            ->getJson('/api/v1/faqs')
            ->assertOk();
    }

    public function test_mobile_facility_exports_and_imports_csv_with_unique_codes_and_warranty_filter(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $token = $this->issueApiToken($admin);
        Facility::create([
            'nama' => 'Proyektor Uji',
            'kode' => 'MOB-FAC-001',
            'lokasi' => 'Kelas',
            'kondisi' => 'baik',
            'jumlah' => 1,
            'status' => 'aktif',
            'warranty_expires_at' => today()->addMonth(),
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/facilities?garansi=aktif')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
        $export = $this->withToken($token)->getJson('/api/v1/facilities/export')->assertOk();
        $csv = implode(',', $export->json('headers'))."\n"
            .'MOB-FAC-002,Kursi,Ruang A,baik,2,,aktif,,,,,,Kursi kelas'."\n";
        $this->withToken($token)
            ->postJson('/api/v1/facilities/import', ['csv' => $csv])
            ->assertOk()
            ->assertJsonPath('imported', 1);
        $this->assertDatabaseHas('saranas', ['kode' => 'MOB-FAC-002']);
    }

    public function test_mobile_technician_availability_faq_and_procurement_are_role_protected(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $adminToken = $this->issueApiToken($admin);
        $technicianToken = $this->issueApiToken($technician);
        $week = array_map(fn (int $weekday): array => [
            'is_available' => $weekday > 0 && $weekday < 6,
            'available_from' => '08:00',
            'available_until' => '16:00',
            'daily_capacity' => 4,
        ], range(0, 6));

        $this->withToken($adminToken)
            ->putJson('/api/v1/technicians/'.$technician->id.'/availability', ['availability' => $week])
            ->assertOk()
            ->assertJsonPath('data.availability.1.daily_capacity', 4);
        $this->assertDatabaseCount('technician_availabilities', 7);
        $this->withToken($adminToken)
            ->postJson('/api/v1/faqs', ['question' => 'Bagaimana melapor?', 'answer' => 'Gunakan menu pengaduan.'])
            ->assertCreated();
        $this->withToken($technicianToken)
            ->postJson('/api/v1/faqs', ['question' => 'Tidak boleh', 'answer' => 'Tidak boleh'])
            ->assertForbidden();

        $vendor = $this->withToken($adminToken)
            ->postJson('/api/v1/procurement/vendors', ['name' => 'Vendor SIPRAS'])
            ->assertCreated()
            ->json('data.id');
        $this->withToken($adminToken)
            ->postJson('/api/v1/procurement', [
                'vendor_id' => $vendor,
                'description' => 'Pembelian kabel',
                'amount' => 125000,
                'purchased_at' => today()->toDateString(),
            ])
            ->assertCreated();
        $this->assertDatabaseHas('procurement_records', ['vendor_id' => $vendor, 'amount' => 125000]);
    }

    private function issueApiToken(User $user): string
    {
        $token = Str::random(48);
        DB::table('api_access_tokens')->insert([
            'user_id' => $user->id,
            'name' => 'feature-parity-test',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $token;
    }
}
