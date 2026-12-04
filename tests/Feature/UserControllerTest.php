<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_student_page_uses_guru_layout_and_exposes_student_actions(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $student = User::factory()->create(['role' => 'user', 'name' => 'Siswa Uji']);

        $this->actingAs($guru)
            ->get(route('guru.students.index'))
            ->assertViewIs('guru.students.index')
            ->assertSeeText('Siswa Uji')
            ->assertSee(route('guru.students.create'))
            ->assertSee(route('guru.students.edit', $student));
    }

    public function test_admin_teacher_and_student_pages_offer_the_correct_impersonation_action(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertSee(route('impersonate', $user));

        $this->get(route('admin.students.index'))
            ->assertSee(route('impersonate', $user));
    }

    public function test_admin_user_list_shows_accounts_across_roles(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'name' => 'Admin Internal']);
        User::factory()->create(['role' => 'admin_pengaduan', 'name' => 'Petugas Aduan']);
        User::factory()->create(['role' => 'bendahara', 'name' => 'Bendahara Internal']);
        User::factory()->create(['role' => 'guru', 'name' => 'Guru Tampil']);
        User::factory()->create(['role' => 'user', 'name' => 'Siswa Tampil']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertSeeText('Admin Internal')
            ->assertSeeText('Petugas Aduan')
            ->assertSeeText('Bendahara Internal')
            ->assertSeeText('Guru Tampil')
            ->assertSeeText('Siswa Tampil');

        $this->get(route('admin.users.index', ['role' => 'bendahara']))
            ->assertSeeText('Bendahara Internal')
            ->assertDontSeeText('Petugas Aduan');
    }

    public function test_admin_can_manage_staff_accounts_without_affecting_super_admin_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $staff = User::factory()->create([
            'role' => 'bendahara',
            'name' => 'Bendahara Lama',
            'email' => 'bendahara.lama@example.test',
        ]);
        $otherAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertSee(route('admin.users.edit', $staff))
            ->assertSee(route('admin.users.toggle-status', $staff))
            ->assertDontSee(route('admin.users.edit', $otherAdmin));

        $this->put(route('admin.users.update', $staff), [
            'name' => 'Bendahara Baru',
            'email' => 'bendahara.baru@example.test',
            'nis' => null,
            'nisn' => null,
            'nip' => '1987654321',
            'class' => null,
            'major' => null,
            'position' => 'Bendahara Sekolah',
            'phone' => '081234567890',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Bendahara Baru',
            'email' => 'bendahara.baru@example.test',
            'nip' => '1987654321',
        ]);

        $this->get(route('admin.users.edit', $otherAdmin))->assertNotFound();

        $this->delete(route('admin.users.destroy', $otherAdmin))->assertNotFound();
    }

    public function test_admin_can_open_create_form_with_all_eight_roles(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $response = $this->actingAs($admin)->get(route('admin.users.create'));

        $response->assertSee('name="role"', false);
        foreach (User::ROLE_OPTIONS as $role => $label) {
            $response->assertSee('value="'.$role.'"', false)
                ->assertSeeText($label);
        }
    }

    public function test_admin_can_create_a_user_profile_and_activity_record(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Pengguna Uji',
                'email' => 'pengguna.uji@example.test',
                'role' => 'user',
                'nis' => '1234567890',
                'nip' => '19990101001',
                'major' => 'Matematika',
                'position' => 'Wali Kelas',
                'phone' => '081234567890',
                'password' => 'password-aman',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'pengguna.uji@example.test')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertSame('1234567890', $user->nis);
        $this->assertSame('19990101001', $user->nip);
        $this->assertSame('Matematika', $user->major);
        $this->assertSame('Wali Kelas', $user->position);
        $this->assertTrue($user->must_change_password);
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $admin->id,
            'aktivitas' => 'Menambahkan akun Siswa: Pengguna Uji',
            'referensi' => (string) $user->id,
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $admin->id,
            'judul' => 'Akun baru',
        ]);
    }

    public function test_admin_can_create_accounts_for_all_eight_roles(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        foreach (User::ROLE_OPTIONS as $role => $label) {
            $email = $role.'.account@example.test';

            $this->actingAs($admin)
                ->post(route('admin.users.store'), [
                    'name' => $label.' Uji',
                    'email' => $email,
                    'role' => $role,
                    'nis' => $role === 'user' ? '1234567890' : null,
                    'password' => 'password-aman',
                ])
                ->assertRedirect(route('admin.users.index'));

            $createdUser = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $createdUser->role);
            $this->assertTrue($createdUser->must_change_password);
        }

        $createdSuperAdmin = User::where('email', 'admin.account@example.test')->firstOrFail();

        $this->actingAs($createdSuperAdmin)
            ->from(route('profile.edit'))
            ->put(route('password.update'), [
                'current_password' => 'password-aman',
                'password' => 'password-baru-aman',
                'password_confirmation' => 'password-baru-aman',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($createdSuperAdmin->fresh())
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_non_admin_cannot_create_a_privileged_account(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)
            ->post(route('admin.users.store'), [
                'name' => 'Admin Baru',
                'email' => 'admin.baru@example.test',
                'role' => 'admin',
                'password' => 'password-aman',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'admin.baru@example.test']);
    }

    public function test_student_account_requires_nis(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Siswa Tanpa NIS',
                'email' => 'siswa.tanpa.nis@example.test',
                'role' => 'user',
                'password' => 'password-aman',
            ])
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('nis');

        $this->assertDatabaseMissing('users', ['email' => 'siswa.tanpa.nis@example.test']);
    }

    public function test_teacher_can_create_a_student_with_school_identifiers_and_activity(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($teacher)
            ->post(route('guru.students.store'), [
                'name' => 'Siswa Uji',
                'email' => 'siswa.uji@example.test',
                'nis' => '2024000001',
                'nisn' => '0099912345',
                'class' => 'X RPL',
                'major' => 'Rekayasa Perangkat Lunak',
                'phone' => '081234567890',
                'password' => 'password-aman',
            ])
            ->assertRedirect(route('guru.students.index'));

        $student = User::where('email', 'siswa.uji@example.test')->firstOrFail();
        $this->assertSame('user', $student->role);
        $this->assertSame('2024000001', $student->nis);
        $this->assertSame('0099912345', $student->nisn);
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $teacher->id,
            'aktivitas' => 'Menambahkan Siswa: Siswa Uji',
            'referensi' => (string) $student->id,
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $admin->id,
            'judul' => 'Pengguna baru',
        ]);
    }

    public function test_admin_student_list_exposes_detail_edit_status_reset_and_impersonation_actions(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'user', 'name' => 'Siswa Lengkap']);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertSeeText('Siswa Lengkap')
            ->assertSee(route('admin.students.show', $student))
            ->assertSee(route('admin.students.edit', $student))
            ->assertSee(route('admin.students.toggle-status', $student))
            ->assertSee(route('admin.students.reset-password', $student))
            ->assertSee(route('impersonate', $student));
    }

    public function test_guru_can_toggle_student_status_but_cannot_change_user_roles(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $student = User::factory()->create(['role' => 'user', 'status' => 'aktif']);

        $this->actingAs($guru)
            ->post(route('guru.students.toggle-status', $student))
            ->assertRedirect();

        $this->assertSame('nonaktif', $student->fresh()->status);

        $this->actingAs($guru)
            ->put(route('guru.students.update', $student), [
                'name' => 'Siswa Diperbarui',
                'email' => 'siswa.diperbarui@example.test',
                'nis' => '2024000002',
                'class' => 'XI RPL',
                'major' => 'RPL',
                'phone' => '081234567891',
                'role' => 'super_admin',
            ])
            ->assertRedirect(route('guru.students.index'));

        $this->assertSame('Siswa Diperbarui', $student->fresh()->name);
        $this->assertSame('siswa.diperbarui@example.test', $student->fresh()->email);
        $this->assertSame('XI RPL', $student->fresh()->class);
        $this->assertSame('user', $student->fresh()->role);
    }

    public function test_admin_can_impersonate_a_student_and_return_from_the_student_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $student = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->post(route('impersonate', $student))
            ->assertRedirect(route('user.dashboard'));

        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $admin->id,
            'aktivitas' => 'Admin masuk sebagai Siswa: '.$student->name,
            'referensi' => (string) $student->id,
        ]);
        $this->assertAuthenticatedAs($student);
        $this->get(route('user.dashboard'))->assertSeeText('Kembali ke Admin');

        $this->post(route('leave-impersonation'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_impersonate_a_technician_and_return_from_the_technician_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $technician = User::factory()->create(['role' => 'teknisi']);

        $this->actingAs($admin)
            ->post(route('impersonate', $technician))
            ->assertRedirect(route('teknisi.dashboard'));

        $this->assertAuthenticatedAs($technician);
        $this->get(route('teknisi.dashboard'))->assertSeeText('Kembali ke Admin');

        $this->post(route('leave-impersonation'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_open_a_legacy_teacher_dashboard_and_return_to_admin(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertSee(route('impersonate', $teacher))
            ->assertSeeText('Lihat dashboard Guru');

        $this->post(route('impersonate', $teacher))
            ->assertRedirect(route('guru.dashboard'));

        $this->assertAuthenticatedAs($teacher);
        $this->get(route('guru.dashboard'))->assertSeeText('Kembali ke Admin');

        $this->post(route('leave-impersonation'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_password_reset_sends_a_reset_link_without_changing_the_password(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create([
            'role' => 'user',
            'password' => bcrypt('original-password'),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.reset-password', $user))
            ->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertTrue(password_verify('original-password', $user->fresh()->password));
    }

    public function test_guru_cannot_delete_a_student_with_complaint_history(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $student = User::factory()->create(['role' => 'user']);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $student->id,
            'nomor' => 'HISTORY-001',
            'judul' => 'Pengaduan harus dipertahankan',
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Data laporan siswa.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($guru)
            ->from(route('guru.students.index'))
            ->delete(route('guru.students.destroy', $student))
            ->assertRedirect(route('guru.students.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($student->fresh());
        $this->assertDatabaseHas('pengaduans', ['id' => $complaintId]);
    }

    public function test_deactivated_account_is_logged_out_on_its_next_authenticated_request(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user', 'status' => 'aktif']);

        $this->actingAs($admin)
            ->post(route('admin.students.toggle-status', $user))
            ->assertRedirect();

        $user->refresh();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_legacy_inactive_status_is_logged_out_on_its_next_authenticated_request(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'inactive']);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
