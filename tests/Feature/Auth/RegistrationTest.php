<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('auth-shell-school-entry', false)
            ->assertSeeText('Akun SIPRAS untuk warga sekolah')
            ->assertSeeText('Pembuatan akun dan validasi data dilakukan oleh admin SMK Informatika Sumedang.')
            ->assertDontSee('name="password"', false);
    }

    public function test_captcha_refresh_returns_a_new_svg_challenge(): void
    {
        $response = $this->postJson(route('captcha.refresh'));
        $image = $response->json('image');

        $response->assertOk()
            ->assertJsonStructure(['image'])
            ->assertSessionHas('auth_captcha_hash');

        $this->assertIsString($image);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $image);
    }

    public function test_public_registration_cannot_create_an_account(): void
    {
        $this->post('/register', [
            'name' => 'Pendaftar Publik',
            'email' => 'public.registration@example.test',
            'role' => 'super_admin',
        ])->assertStatus(405);

        $this->assertDatabaseMissing('users', ['email' => 'public.registration@example.test']);
    }
}
