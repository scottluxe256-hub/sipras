<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithCaptcha;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use InteractsWithCaptcha;
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('auth-shell-school-entry', false)
            ->assertSee('auth-panel-login')
            ->assertSee('NIS / NIP / Email')
            ->assertDontSee('Google')
            ->assertDontSee('Ingat saya');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->withSession($this->captchaSession())->post('/login', [
            'identifier' => $user->email,
            'password' => 'password',
            'captcha' => 'AbCde',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $user->id,
            'aktivitas' => 'Siswa login',
            'referensi' => 'dashboard',
        ]);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->withSession($this->captchaSession())->post('/login', [
            'identifier' => $user->email,
            'password' => 'wrong-password',
            'captcha' => 'AbCde',
        ]);

        $this->assertGuest();
    }

    public function test_students_can_authenticate_with_their_nis(): void
    {
        $student = User::factory()->create([
            'role' => 'user',
            'nis' => '2024000001',
        ]);

        $this->withSession($this->captchaSession())
            ->post(route('login'), [
                'identifier' => '2024000001',
                'password' => 'password',
                'captcha' => 'AbCde',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($student);
    }

    public function test_teachers_can_authenticate_with_their_nip(): void
    {
        $teacher = User::factory()->create([
            'role' => 'guru',
            'nip' => '19990101001',
        ]);

        $this->withSession($this->captchaSession())
            ->post(route('login'), [
                'identifier' => '19990101001',
                'password' => 'password',
                'captcha' => 'AbCde',
            ])
            ->assertRedirect(route('guru.dashboard', absolute: false));

        $this->assertAuthenticatedAs($teacher);
    }

    public function test_login_rejects_an_invalid_captcha_before_authentication(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->withSession($this->captchaSession('Wrong'))
            ->post(route('login'), [
                'identifier' => $user->email,
                'password' => 'password',
                'captcha' => 'AbCde',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'captcha' => 'Kode captcha tidak sesuai. Silakan coba kode yang baru.',
            ]);

        $this->assertGuest();
    }

    public function test_login_does_not_create_a_persistent_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->withSession($this->captchaSession())
            ->post(route('login'), [
                'identifier' => $user->email,
                'password' => 'password',
                'captcha' => 'AbCde',
                'remember' => '1',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_deactivated_users_are_logged_out_with_the_required_message(): void
    {
        /** @var User $user */
        $user = User::factory()->createOne(['status' => 'nonaktif']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'identifier' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_login_requires_school_identifier_and_password_with_specific_messages(): void
    {
        $this->from(route('login'))
            ->withSession($this->captchaSession())
            ->post(route('login'), ['identifier' => '', 'password' => '', 'captcha' => 'AbCde'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'identifier' => 'NIS, NIP, atau email wajib diisi.',
                'password' => 'Password wajib diisi.',
            ]);
    }

    public function test_users_can_logout(): void
    {
        /** @var User $user */
        $user = User::factory()->createOne();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('aktivitass', [
            'user_id' => $user->id,
            'aktivitas' => 'Pengguna logout',
            'referensi' => 'dashboard',
        ]);
    }
}
