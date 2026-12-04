<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_google_profile_photo_is_used_when_no_uploaded_photo_exists(): void
    {
        $avatarUrl = 'https://lh3.googleusercontent.com/a/profile-avatar';
        $user = User::factory()->create(['google_avatar_url' => $avatarUrl]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($avatarUrl, false);
    }

    public function test_profile_page_uses_the_matching_role_dashboard_layout(): void
    {
        foreach ([
            'admin' => 'admin.dashboard',
            'teknisi' => 'teknisi.dashboard',
            'user' => 'user.dashboard',
        ] as $role => $dashboardRoute) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('profile.edit'))
                ->assertOk()
                ->assertSee(route($dashboardRoute));
        }
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_user_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $photoPath = $user->fresh()->profile_photo_path;

        $this->assertNotNull($photoPath);
        Storage::disk('public')->assertExists($photoPath);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_user_with_complaint_history_cannot_delete_their_account(): void
    {
        $user = User::factory()->create();
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $user->id,
            'nomor' => 'PROFILE-HISTORY-001',
            'judul' => 'Riwayat pengaduan',
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Data harus tetap tersimpan.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', ['password' => 'password'])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertModelExists($user->fresh());
        $this->assertDatabaseHas('pengaduans', ['id' => $complaintId]);
    }

    public function test_database_restricts_deleting_an_account_with_complaints(): void
    {
        $user = User::factory()->create();
        DB::table('pengaduans')->insert([
            'user_id' => $user->id,
            'nomor' => 'PROFILE-RESTRICT-001',
            'judul' => 'Riwayat harus dipertahankan',
            'lokasi' => 'Ruang kelas X',
            'deskripsi' => 'Data laporan siswa.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        $user->forceDelete();
    }
}
