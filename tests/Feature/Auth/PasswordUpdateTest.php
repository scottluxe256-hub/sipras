<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_changing_a_temporary_password_restores_normal_account_access(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->must_change_password);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk();
    }

    public function test_updating_password_revokes_all_api_tokens_for_that_user_only(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $userTokenHash = hash('sha256', 'user-token');
        $otherTokenHash = hash('sha256', 'other-user-token');

        DB::table('api_access_tokens')->insert([
            [
                'user_id' => $user->id,
                'name' => 'current device',
                'token_hash' => $userTokenHash,
                'expires_at' => now()->addDays(10),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $otherUser->id,
                'name' => 'other device',
                'token_hash' => $otherTokenHash,
                'expires_at' => now()->addDays(10),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('api_access_tokens', ['token_hash' => $userTokenHash]);
        $this->assertDatabaseHas('api_access_tokens', ['token_hash' => $otherTokenHash]);
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');
    }
}
