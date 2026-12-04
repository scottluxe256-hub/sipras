<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleDashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('roleDashboards')]
    public function test_each_supported_role_can_open_only_its_dashboard(string $role, string $dashboardRoute): void
    {
        $user = User::factory()->create([
            'role' => $role,
            'status' => 'aktif',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route($dashboardRoute));

        $this->get(route($dashboardRoute))->assertOk();
    }

    public static function roleDashboards(): array
    {
        return [
            'super admin' => ['super_admin', 'admin.dashboard'],
            'complaint admin' => ['admin_pengaduan', 'complaint-admin.dashboard'],
            'guru' => ['guru', 'guru.dashboard'],
            'student' => ['user', 'user.dashboard'],
            'technician' => ['teknisi', 'teknisi.dashboard'],
            'vice principal' => ['wakasek', 'management.dashboard'],
            'principal' => ['kasek', 'management.dashboard'],
            'treasurer' => ['bendahara', 'management.dashboard'],
        ];
    }

    #[DataProvider('crossRoleDashboardPairs')]
    public function test_role_cannot_open_another_role_dashboard(string $role, string $forbiddenRoute): void
    {
        $user = User::factory()->create([
            'role' => $role,
            'status' => 'aktif',
        ]);

        $this->actingAs($user)
            ->get(route($forbiddenRoute))
            ->assertForbidden();
    }

    public static function crossRoleDashboardPairs(): array
    {
        return [
            'guru cannot open super admin' => ['guru', 'admin.dashboard'],
            'student cannot open guru' => ['user', 'guru.dashboard'],
            'technician cannot open complaint admin' => ['teknisi', 'complaint-admin.dashboard'],
            'complaint admin cannot open super admin' => ['admin_pengaduan', 'admin.dashboard'],
            'treasurer cannot open technician' => ['bendahara', 'teknisi.dashboard'],
            'vice principal cannot open super admin' => ['wakasek', 'admin.dashboard'],
            'principal cannot open complaint admin' => ['kasek', 'complaint-admin.dashboard'],
            'student cannot open management' => ['user', 'management.dashboard'],
            'guru cannot open management' => ['guru', 'management.dashboard'],
            'technician cannot open user' => ['teknisi', 'user.dashboard'],
        ];
    }
}
