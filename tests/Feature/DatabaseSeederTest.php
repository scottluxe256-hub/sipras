<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithCaptcha;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use InteractsWithCaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sipras.super_admin_password' => 'test-super-admin-password']);
    }

    public function test_seeding_preserves_existing_users_and_creates_requested_super_admin(): void
    {
        $existingUser = User::factory()->create();

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertModelExists($existingUser->fresh());

        $superAdmin = User::where('email', 'ikhwan@gmail.com')->firstOrFail();

        $this->assertSame('admin', $superAdmin->role);
        $this->assertTrue(Hash::check('test-super-admin-password', $superAdmin->password));
        $this->assertSame(1, User::where('email', 'ikhwan@gmail.com')->count());
        $this->assertDatabaseCount('pengaduans', 0);

        $this->withSession($this->captchaSession())->post(route('login'), [
            'identifier' => 'ikhwan@gmail.com',
            'password' => 'test-super-admin-password',
            'captcha' => 'AbCde',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($superAdmin);
        $this->assertGreaterThanOrEqual(5, Faq::where('is_published', true)->count());
    }

    public function test_reseeding_does_not_reset_the_super_admin_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::where('email', 'ikhwan@gmail.com')->firstOrFail();
        $superAdmin->update(['password' => 'user-chosen-strong-password']);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check('user-chosen-strong-password', $superAdmin->fresh()->password));
    }

    public function test_seeding_requires_an_explicit_super_admin_password(): void
    {
        config([
            'services.sipras.super_admin_password' => null,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('password of at least 12 characters');

        $this->app->make(DatabaseSeeder::class)->run();
    }

    public function test_seeding_rejects_a_short_super_admin_password(): void
    {
        config([
            'services.sipras.super_admin_password' => 'short',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('password of at least 12 characters');

        $this->app->make(DatabaseSeeder::class)->run();
    }

    public function test_non_local_seeding_does_not_create_demo_accounts_or_school_data(): void
    {
        $this->app['env'] = 'staging';

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'ikhwan@gmail.com', 'role' => 'admin']);
        $this->assertDatabaseMissing('users', ['email' => 'siswa@sipras.test']);
        $this->assertDatabaseCount('kategoris', 0);
        $this->assertDatabaseCount('saranas', 0);
    }
}
