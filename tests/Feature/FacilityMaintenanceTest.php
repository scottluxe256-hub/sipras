<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Facility;
use App\Models\FacilityMaintenancePlan;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_maintenance_index(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $facility = $this->createFacility('MT-INDEX');

        FacilityMaintenancePlan::create([
            'facility_id' => $facility->id,
            'created_by' => $admin->id,
            'interval_days' => 30,
            'next_due_at' => now()->addDays(30),
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.maintenance.index'))
            ->assertOk()
            ->assertSeeText('MT-INDEX');
    }

    public function test_admin_can_create_an_active_facility_maintenance_schedule(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $facility = $this->createFacility('MT-001');
        $dueAt = now()->addDays(30)->format('Y-m-d H:i:s');

        $this->actingAs($admin)
            ->post(route('admin.maintenance.store'), [
                'facility_id' => $facility->id,
                'interval_days' => 30,
                'next_due_at' => $dueAt,
                'instructions' => 'Periksa kondisi kabel.',
            ])
            ->assertRedirect(route('admin.maintenance.index'));

        $this->assertDatabaseHas('facility_maintenance_plans', [
            'facility_id' => $facility->id,
            'created_by' => $admin->id,
            'interval_days' => 30,
            'is_active' => true,
            'instructions' => 'Periksa kondisi kabel.',
        ]);
    }

    public function test_changing_a_maintenance_assignment_resets_the_due_reminder(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $currentTechnician = User::factory()->create(['role' => 'teknisi']);
        $nextTechnician = User::factory()->create(['role' => 'teknisi']);
        $facility = $this->createFacility('MT-UPDATE');
        $dueAt = now()->addDays(10)->startOfMinute();
        $plan = FacilityMaintenancePlan::create([
            'facility_id' => $facility->id,
            'assigned_technician_id' => $currentTechnician->id,
            'created_by' => $admin->id,
            'interval_days' => 30,
            'next_due_at' => $dueAt,
            'reminder_sent_at' => now(),
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.maintenance.update', $plan), [
                'facility_id' => $facility->id,
                'assigned_technician_id' => $nextTechnician->id,
                'interval_days' => 30,
                'next_due_at' => $dueAt->format('Y-m-d H:i:s'),
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.maintenance.index'));

        $this->assertDatabaseHas('facility_maintenance_plans', [
            'id' => $plan->id,
            'assigned_technician_id' => $nextTechnician->id,
            'reminder_sent_at' => null,
        ]);
    }

    public function test_student_cannot_manage_maintenance_schedules(): void
    {
        $student = User::factory()->create(['role' => 'user']);

        $this->actingAs($student)
            ->get(route('admin.maintenance.create'))
            ->assertForbidden();
    }

    public function test_technician_can_record_only_an_assigned_maintenance_check(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $facility = $this->createFacility('MT-002');
        $this->travelTo('2026-10-30 10:00:00');
        $plan = FacilityMaintenancePlan::create([
            'facility_id' => $facility->id,
            'assigned_technician_id' => $technician->id,
            'created_by' => $admin->id,
            'interval_days' => 14,
            'next_due_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $this->actingAs($technician)
            ->post(route('teknisi.maintenance.complete', $plan), [
                'condition_after' => 'rusak_ringan',
                'notes' => 'Sakelar longgar dan perlu diganti.',
            ])
            ->assertRedirect(route('teknisi.maintenance.index'));

        $this->assertDatabaseHas('facility_maintenance_logs', [
            'maintenance_plan_id' => $plan->id,
            'performed_by' => $technician->id,
            'condition_after' => 'rusak_ringan',
            'notes' => 'Sakelar longgar dan perlu diganti.',
        ]);
        $this->assertDatabaseHas('facility_maintenance_plans', [
            'id' => $plan->id,
            'next_due_at' => '2026-11-13 10:00:00',
            'reminder_sent_at' => null,
        ]);
        $this->assertDatabaseHas('saranas', [
            'id' => $facility->id,
            'kondisi' => 'rusak_ringan',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $admin->id,
            'judul' => 'Pemeriksaan sarana dicatat',
        ]);
    }

    public function test_technician_cannot_record_a_check_assigned_to_another_technician(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $assignedTechnician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $facility = $this->createFacility('MT-003');
        $plan = FacilityMaintenancePlan::create([
            'facility_id' => $facility->id,
            'assigned_technician_id' => $assignedTechnician->id,
            'created_by' => $admin->id,
            'interval_days' => 30,
            'next_due_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $this->actingAs($otherTechnician)
            ->post(route('teknisi.maintenance.complete', $plan), [
                'condition_after' => 'baik',
                'notes' => 'Pemeriksaan selesai.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('facility_maintenance_logs', [
            'maintenance_plan_id' => $plan->id,
        ]);
    }

    public function test_technician_sees_only_maintenance_schedules_assigned_to_them(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $otherTechnician = User::factory()->create(['role' => 'teknisi']);
        $assignedFacility = $this->createFacility('MT-OWN');
        $otherFacility = $this->createFacility('MT-OTHER');

        foreach ([
            [$assignedFacility, $technician],
            [$otherFacility, $otherTechnician],
        ] as [$facility, $assignedTechnician]) {
            FacilityMaintenancePlan::create([
                'facility_id' => $facility->id,
                'assigned_technician_id' => $assignedTechnician->id,
                'created_by' => $admin->id,
                'interval_days' => 30,
                'next_due_at' => now()->addDay(),
                'is_active' => true,
            ]);
        }

        $this->actingAs($technician)
            ->get(route('teknisi.maintenance.index'))
            ->assertSeeText('MT-OWN')
            ->assertDontSeeText('MT-OTHER');
    }

    public function test_due_maintenance_reminder_is_sent_once_to_active_staff_and_assigned_technician(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'aktif']);
        $technician = User::factory()->create(['role' => 'teknisi', 'status' => 'aktif']);
        $facility = $this->createFacility('MT-004');
        $this->travelTo('2026-10-30 10:00:00');
        $plan = FacilityMaintenancePlan::create([
            'facility_id' => $facility->id,
            'assigned_technician_id' => $technician->id,
            'created_by' => $admin->id,
            'interval_days' => 30,
            'next_due_at' => now()->subHour(),
            'is_active' => true,
        ]);

        $this->artisan('sipras:notify-due-maintenance')->assertSuccessful();
        $this->artisan('sipras:notify-due-maintenance')->assertSuccessful();

        $this->assertSame(2, Notification::query()
            ->where('judul', 'Pemeliharaan sarana jatuh tempo')
            ->count());
        $this->assertDatabaseHas('facility_maintenance_plans', [
            'id' => $plan->id,
            'reminder_sent_at' => '2026-10-30 10:00:00',
        ]);
    }

    public function test_due_maintenance_reminder_is_not_marked_sent_when_no_recipients_are_active(): void
    {
        $facility = $this->createFacility('MT-NO-STAFF');
        $this->travelTo('2026-10-30 10:00:00');
        $plan = FacilityMaintenancePlan::create([
            'facility_id' => $facility->id,
            'interval_days' => 30,
            'next_due_at' => now()->subHour(),
            'is_active' => true,
        ]);

        $this->artisan('sipras:notify-due-maintenance')->assertSuccessful();

        $this->assertDatabaseHas('facility_maintenance_plans', [
            'id' => $plan->id,
            'reminder_sent_at' => null,
        ]);
    }

    private function createFacility(string $code): Facility
    {
        $category = Category::create(['nama' => 'Sarana']);

        return Facility::create([
            'kategori_id' => $category->id,
            'nama' => 'Lampu '.$code,
            'kode' => $code,
            'lokasi' => 'Gedung A',
            'kondisi' => 'baik',
            'jumlah' => 1,
            'status' => 'aktif',
        ]);
    }
}
