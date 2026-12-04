<?php

namespace Tests\Feature;

use App\Models\ProcurementRecord;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_treasurer_can_update_vendor_and_view_its_purchase_history(): void
    {
        $treasurer = User::factory()->create(['role' => 'bendahara', 'status' => 'aktif']);
        $vendor = Vendor::create(['name' => 'Toko Awal', 'is_active' => true]);
        $record = ProcurementRecord::create([
            'vendor_id' => $vendor->id,
            'description' => 'Cat tembok',
            'amount' => 150000,
            'purchased_at' => today(),
        ]);

        $this->actingAs($treasurer)
            ->get(route('management.procurement.vendors.show', $vendor))
            ->assertOk()
            ->assertSeeText('Cat tembok')
            ->assertSeeText('Toko Awal');

        $this->actingAs($treasurer)
            ->put(route('management.procurement.vendors.update', $vendor), [
                'name' => 'Toko Baru',
                'contact_name' => 'Pak Budi',
                'phone' => '081200000001',
                'email' => 'toko@example.test',
                'address' => 'Jl. Sekolah 1',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('vendors', ['id' => $vendor->id, 'name' => 'Toko Baru', 'contact_name' => 'Pak Budi', 'is_active' => true]);
        $this->assertDatabaseHas('procurement_records', ['id' => $record->id]);
    }

    public function test_super_admin_can_update_and_delete_a_procurement_record(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $vendor = Vendor::create(['name' => 'Toko Bangunan', 'is_active' => true]);
        $record = ProcurementRecord::create([
            'vendor_id' => $vendor->id,
            'description' => 'Semen 10 sak',
            'amount' => 650000,
            'purchased_at' => today(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.procurement.update', $record), [
                'vendor_id' => $vendor->id,
                'description' => 'Semen 12 sak',
                'amount' => 780000,
                'purchased_at' => today()->toDateString(),
            ])
            ->assertRedirect(route('admin.procurement.index'));

        $this->assertDatabaseHas('procurement_records', [
            'id' => $record->id,
            'description' => 'Semen 12 sak',
            'amount' => 780000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.procurement.destroy', $record))
            ->assertRedirect();

        $this->assertDatabaseMissing('procurement_records', ['id' => $record->id]);
    }

    public function test_vendor_with_history_is_deactivated_instead_of_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $vendor = Vendor::create(['name' => 'Toko Lama', 'is_active' => true]);
        ProcurementRecord::create([
            'vendor_id' => $vendor->id,
            'description' => 'Pipa',
            'amount' => 200000,
            'purchased_at' => today(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.procurement.vendors.destroy', $vendor))
            ->assertRedirect();

        $this->assertDatabaseHas('vendors', ['id' => $vendor->id, 'is_active' => false]);
    }

    public function test_non_finance_roles_cannot_manage_procurement(): void
    {
        $teacher = User::factory()->create(['role' => 'guru', 'status' => 'aktif']);
        $vendor = Vendor::create(['name' => 'Toko Rahasia', 'is_active' => true]);

        $this->actingAs($teacher)
            ->get(route('management.procurement.vendors.show', $vendor))
            ->assertForbidden();
    }
}
