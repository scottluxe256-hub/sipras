<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_authentication_routes_are_unavailable(): void
    {
        $this->get('/auth/google/redirect')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
        $this->get('/auth/google/complete')->assertNotFound();
        $this->post('/auth/google/complete')->assertNotFound();
    }

    public function test_legacy_google_linked_students_can_use_the_normal_school_dashboard(): void
    {
        $student = User::factory()->create([
            'role' => 'user',
            'nis' => null,
            'class' => null,
            'major' => null,
            'phone' => null,
        ]);
        $student->forceFill(['google_id' => 'legacy-google-account'])->save();

        $this->actingAs($student)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSeeText('Dashboard');
    }
}
