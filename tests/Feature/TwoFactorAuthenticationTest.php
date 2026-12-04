<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_enable_and_confirm_two_factor(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($user)
            ->get(route('two-factor.show'))
            ->assertOk()
            ->assertSeeText('Autentikasi dua faktor');

        $this->actingAs($user)
            ->post(route('two-factor.enable'))
            ->assertRedirect()
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasTwoFactorEnabled());

        $code = $this->currentCode($user->two_factor_secret);

        $this->actingAs($user)
            ->post(route('two-factor.confirm'), ['code' => $code])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_wrong_code_does_not_activate_two_factor(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($user)->post(route('two-factor.enable'));

        $this->actingAs($user)
            ->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_user_with_two_factor_must_pass_challenge_before_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $totp = app(TotpService::class);

        $user->forceFill([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_recovery_codes' => $totp->generateRecoveryCodes(),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('two-factor.challenge'));

        $this->actingAs($user)
            ->post(route('two-factor.verify'), ['code' => $this->currentCode($user->two_factor_secret)])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_recovery_code_can_be_used_once(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $totp = app(TotpService::class);
        $codes = $totp->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($user)
            ->post(route('two-factor.verify'), ['code' => $codes[0]])
            ->assertRedirect(route('dashboard'));

        $this->assertCount(count($codes) - 1, $user->fresh()->two_factor_recovery_codes);
    }

    public function test_user_can_disable_two_factor_with_password(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $totp = app(TotpService::class);

        $user->forceFill([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_recovery_codes' => $totp->generateRecoveryCodes(),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($user)
            ->withSession(['two_factor_verified_user_id' => $user->id])
            ->post(route('two-factor.disable'), ['password' => 'password'])
            ->assertRedirect(route('two-factor.show'))
            ->assertSessionHas('status');

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_two_factor_secret_is_encrypted_at_rest(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($user)->post(route('two-factor.enable'));

        $raw = (string) \DB::table('users')->where('id', $user->id)->value('two_factor_secret');

        $this->assertNotSame('', $raw);
        $this->assertStringNotContainsString($user->fresh()->two_factor_secret, $raw);
    }

    private function currentCode(string $secret): string
    {
        $reflection = new \ReflectionMethod(TotpService::class, 'codeAt');
        $reflection->setAccessible(true);

        return $reflection->invoke(app(TotpService::class), $secret, (int) floor(time() / 30));
    }
}
