<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_limited_per_ip(): void
    {
        for ($attempt = 0; $attempt < 300; $attempt++) {
            $this->get('/privasi')->assertOk();
        }

        $this->get('/privasi')->assertTooManyRequests();
    }

    public function test_public_ticket_tracking_is_limited_per_ip(): void
    {
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->post(route('complaints.track'), [
                'nomor' => 'TIKET-TIDAK-DITEMUKAN',
                'jenis_identitas' => 'nis',
                'identitas' => '0000000000',
            ])->assertOk();
        }

        $this->post(route('complaints.track'), [
            'nomor' => 'TIKET-TIDAK-DITEMUKAN',
            'jenis_identitas' => 'nis',
            'identitas' => '0000000000',
        ])->assertTooManyRequests();
    }

    public function test_login_requests_are_limited_per_identity_and_ip(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post('/login', [
                'identifier' => 'repeated@example.test',
                'password' => 'incorrect',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'identifier' => 'repeated@example.test',
            'password' => 'incorrect',
        ])->assertTooManyRequests();
    }

    public function test_complaint_submissions_are_limited_per_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($user)
                ->post('/complaints', [])
                ->assertRedirect();
        }

        $this->actingAs($user)
            ->post('/complaints', [])
            ->assertTooManyRequests();
    }

    public function test_authenticated_api_requests_are_limited_per_user(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        $token = Str::random(64);

        DB::table('api_access_tokens')->insert([
            'user_id' => $user->id,
            'name' => 'rate-limit-test',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($attempt = 0; $attempt < 120; $attempt++) {
            $this->withToken($token)
                ->getJson('/api/v1/auth/me')
                ->assertOk();
        }

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertTooManyRequests();
    }

    public function test_authenticated_web_requests_are_limited_per_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        for ($attempt = 0; $attempt < 120; $attempt++) {
            $this->actingAs($user)
                ->get('/dashboard')
                ->assertRedirect();
        }

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertTooManyRequests();
    }
}
