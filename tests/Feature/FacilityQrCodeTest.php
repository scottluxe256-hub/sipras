<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityQrCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_download_facility_qr_code(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $facility = $this->facility();

        $response = $this->actingAs($admin)->get(route('admin.facilities.qr', $facility));

        $response->assertOk();
        $this->assertStringContainsString('image/svg+xml', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $response->getContent());
    }

    public function test_non_admin_cannot_download_facility_qr_code(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $facility = $this->facility();

        $this->actingAs($guru)
            ->get(route('admin.facilities.qr', $facility))
            ->assertForbidden();
    }

    public function test_public_scan_page_opens_for_active_facility(): void
    {
        $facility = $this->facility();

        $this->get(route('facilities.scan', $facility->kode))
            ->assertOk()
            ->assertSeeText($facility->nama)
            ->assertSeeText($facility->kode);
    }

    public function test_public_scan_page_is_not_found_for_inactive_facility(): void
    {
        $facility = $this->facility(['status' => 'nonaktif']);

        $this->get(route('facilities.scan', $facility->kode))->assertNotFound();
    }

    private function facility(array $attributes = []): Facility
    {
        $category = Category::create(['nama' => 'Elektronik']);

        return Facility::create(array_merge([
            'kategori_id' => $category->id,
            'nama' => 'Proyektor Ruang A',
            'kode' => 'PRJ-A-'.uniqid(),
            'lokasi' => 'Ruang A',
            'kondisi' => 'baik',
            'jumlah' => 1,
            'status' => 'aktif',
        ], $attributes));
    }
}
