<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_sidebar_links_to_pages_available_to_that_role(): void
    {
        $roleNavigation = [
            'super_admin' => [
                'dashboard' => 'admin.dashboard',
                'sidebarRoutes' => [
                    'admin.dashboard',
                    'admin.complaints.index',
                    'admin.dispatcher.index',
                    'notifications.index',
                    'admin.facilities.index',
                    'admin.categories.index',
                    'admin.users.index',
                    'admin.technicians.index',
                    'admin.work-orders.index',
                    'admin.budget-requests.index',
                    'admin.reports.index',
                    'profile.edit',
                ],
                'sidebarLabels' => [
                    'Tim Teknisi & Penugasan',
                    'Sarana & Prasarana',
                    'Data Pengguna',
                ],
            ],
            'admin_pengaduan' => [
                'dashboard' => 'complaint-admin.dashboard',
                'sidebarRoutes' => [
                    'complaint-admin.dashboard',
                    'complaint-admin.complaints.index',
                    'complaint-admin.dispatcher.index',
                    'complaint-admin.work-orders.index',
                    'complaint-admin.budget-requests.index',
                    'complaint-admin.reports.index',
                    'notifications.index',
                    'profile.edit',
                ],
                'sidebarLabels' => [
                    'Dashboard Monitoring',
                    'Verifikasi & Disposisi',
                ],
            ],
            'guru' => [
                'dashboard' => 'guru.dashboard',
                'sidebarRoutes' => [
                    'guru.dashboard',
                    'guru.complaints.index',
                    'guru.students.index',
                    'guru.technicians.index',
                    'guru.facilities.index',
                    'guru.reports.index',
                    'profile.edit',
                ],
                'sidebarLabels' => [
                    'Data Siswa',
                    'Tim Teknisi',
                    'Sarana & Prasarana',
                ],
            ],
            'user' => [
                'dashboard' => 'user.dashboard',
                'sidebarRoutes' => [
                    'user.dashboard',
                    'user.complaints.create',
                    'user.complaints.index',
                    'profile.edit',
                ],
                'sidebarLabels' => [
                    'Buat Pengaduan',
                    'Riwayat Pengaduan',
                ],
            ],
            'teknisi' => [
                'dashboard' => 'teknisi.dashboard',
                'sidebarRoutes' => [
                    'teknisi.dashboard',
                    'teknisi.work-orders.index',
                    'teknisi.budget-requests.index',
                    'profile.edit',
                ],
                'sidebarLabels' => [
                    'Tugas Perbaikan',
                    'Perintah Kerja',
                    'Pengajuan Biaya',
                ],
            ],
            'bendahara' => [
                'dashboard' => 'management.dashboard',
                'sidebarRoutes' => [
                    'management.dashboard',
                    'management.reports.index',
                    'management.budget-requests.index',
                    'profile.edit',
                ],
                'sidebarLabels' => [
                    'Pengajuan Biaya',
                ],
            ],
            'wakasek' => [
                'dashboard' => 'management.dashboard',
                'sidebarRoutes' => [
                    'management.dashboard',
                    'management.reports.index',
                    'management.budget-requests.index',
                    'profile.edit',
                ],
                'sidebarLabels' => [
                    'Laporan',
                ],
            ],
            'kasek' => [
                'dashboard' => 'management.dashboard',
                'sidebarRoutes' => [
                    'management.dashboard',
                    'management.reports.index',
                    'management.budget-requests.index',
                    'profile.edit',
                ],
                'sidebarLabels' => [
                    'Laporan',
                ],
            ],
        ];

        foreach ($roleNavigation as $role => $navigation) {
            $user = User::factory()->create(['role' => $role]);

            $dashboard = $this->actingAs($user)->get(route($navigation['dashboard']));

            $dashboard->assertOk();

            foreach ($navigation['sidebarRoutes'] as $routeName) {
                $dashboard->assertSee('href="'.route($routeName).'"', false);

                $this->get(route($routeName))->assertOk();
            }

            foreach ($navigation['sidebarLabels'] as $label) {
                $dashboard->assertSeeText($label);
            }
        }
    }

    public function test_sidebar_does_not_show_administrative_links_to_other_roles(): void
    {
        $complaintAdmin = User::factory()->create(['role' => 'admin_pengaduan']);
        $guru = User::factory()->create(['role' => 'guru']);
        $student = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create(['role' => 'teknisi']);
        $manager = User::factory()->create(['role' => 'bendahara']);

        $this->actingAs($complaintAdmin)
            ->get(route('complaint-admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.users.index'))
            ->assertDontSee(route('admin.categories.index'));

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.dashboard'))
            ->assertDontSee(route('management.dashboard'));

        $this->actingAs($student)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.dashboard'))
            ->assertDontSee(route('management.dashboard'));

        $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.dashboard'))
            ->assertDontSee(route('management.dashboard'));

        $this->actingAs($manager)
            ->get(route('management.dashboard'))
            ->assertOk()
            ->assertSee('id="managementSidebar"', false)
            ->assertSee('data-bs-target="#managementSidebar"', false)
            ->assertDontSee(route('admin.dashboard'))
            ->assertDontSee(route('complaint-admin.dashboard'));
    }

    public function test_non_admin_roles_cannot_open_admin_only_navigation_destinations(): void
    {
        $restrictedRoutes = [
            'admin_pengaduan',
            'guru',
            'user',
            'teknisi',
            'bendahara',
            'wakasek',
            'kasek',
        ];
        $adminOnlyRoute = route('admin.users.index');

        foreach ($restrictedRoutes as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get($adminOnlyRoute)
                ->assertForbidden();
        }
    }
}
