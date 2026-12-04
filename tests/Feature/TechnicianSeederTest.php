<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Facility;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TechnicianSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sipras.super_admin_password' => 'test-super-admin-password']);
    }

    public function test_development_seeder_adds_technician_categories_and_facilities_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::where('email', config('services.sipras.super_admin_email'))->firstOrFail();
        $superAdmin->forceFill(['password' => Hash::make('rotated-test-password')])->save();
        $this->seed(DatabaseSeeder::class);

        $superAdmin->refresh();
        $this->assertTrue(Hash::check('rotated-test-password', $superAdmin->password));

        $technician = User::where('email', 'teknisi@sipras.test')->firstOrFail();

        $this->assertSame('teknisi', $technician->role);
        $this->assertDatabaseHas('kategoris', ['nama' => 'Penerangan dan Listrik']);
        $this->assertDatabaseHas('saranas', ['kode' => 'EL-001', 'nama' => 'Lampu Ruang Kelas']);
        $this->assertSame(1, Category::where('nama', 'Penerangan dan Listrik')->count());
        $this->assertGreaterThanOrEqual(18, User::where('role', 'user')->count());
        $this->assertGreaterThanOrEqual(6, User::where('role', 'teknisi')->count());
        $this->assertGreaterThanOrEqual(26, Facility::count());
        $this->assertDatabaseCount('pengaduans', 0);

        $teachers = User::where('role', 'user')->whereNotNull('nip')->get();
        $students = User::where('role', 'user')->whereNotNull('nis')->get();
        $allowedMajors = ['Rekayasa Perangkat Lunak', 'Desain Komunikasi Visual'];

        $this->assertTrue($teachers->every(
            fn (User $teacher): bool => in_array($teacher->major, $allowedMajors, true)
        ));
        $this->assertTrue($students->every(
            fn (User $student): bool => in_array($student->major, $allowedMajors, true)
                && preg_match('/^(X|XI|XII) (RPL|DKV)$/', (string) $student->class) === 1
        ));
        $this->assertDatabaseMissing('users', ['email' => 'guru.tkj@sipras.test']);
        $this->assertDatabaseMissing('users', ['email' => 'siswa.tkj@sipras.test']);
        $this->assertDatabaseMissing('users', ['email' => 'siswa.tkj2@sipras.test']);
        $this->assertDatabaseMissing('users', ['email' => 'siswa.tkj3@sipras.test']);
        $this->assertDatabaseHas('saranas', ['kode' => 'FR-002', 'lokasi' => 'Ruang Kelas XI RPL']);
    }
}
