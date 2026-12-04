<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UserImportControllerTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = ['nama', 'email', 'role', 'nomor_hp', 'nis', 'nisn', 'nip', 'kelas', 'jurusan', 'jabatan', 'password'];

    public function test_admin_imports_student_teacher_and_technician_accounts_from_xlsx(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->post(route('admin.users.import.store'), [
                'file' => $this->workbook([
                    ['Pengguna XLSX', 'pengguna.xlsx@example.test', 'user', '081234567890', '1234567890', '', '', 'X RPL', 'RPL', '', 'password-aman'],
                    ['Guru XLSX', 'guru.xlsx@example.test', 'guru', '081234567892', '', '', '19990101001', '', '', 'Guru', 'password-aman'],
                    ['Teknisi XLSX', 'teknisi.xlsx@example.test', 'teknisi', '081234567891', '', '', '', '', '', 'Teknisi', 'password-aman'],
                ]),
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', '3 akun berhasil diimpor.');

        $this->assertDatabaseHas('users', [
            'email' => 'pengguna.xlsx@example.test',
            'role' => 'user',
            'nis' => '1234567890',
            'must_change_password' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'teknisi.xlsx@example.test',
            'role' => 'teknisi',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'guru.xlsx@example.test',
            'role' => 'guru',
            'nip' => '19990101001',
        ]);
    }

    public function test_import_allows_a_student_without_a_phone_and_requires_a_password_change(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->post(route('admin.users.import.store'), [
                'file' => $this->workbook([
                    ['Siswa Uji', 'siswa.24251269@example.com', 'user', '', '24251269', '', '', 'XII RPL 2', 'RPL', '', 'SandiAwal1234'],
                ]),
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', '1 akun berhasil diimpor.');

        $student = User::query()->where('nis', '24251269')->firstOrFail();

        $this->assertNull($student->phone);
        $this->assertTrue($student->must_change_password);

        $this->actingAs($student)
            ->get(route('user.dashboard'))
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($student)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSeeText('Kata sandi ini masih sementara');
    }

    public function test_import_rejects_admin_role_without_creating_any_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->from(route('admin.users.import'))
            ->post(route('admin.users.import.store'), [
                'file' => $this->workbook([
                    ['Pengguna Valid', 'valid.xlsx@example.test', 'user', '081234567890', '1234567890', '', '', 'X RPL', 'RPL', '', 'password-aman'],
                    ['Admin Terlarang', 'admin.xlsx@example.test', 'admin', '081234567891', '', '', '', '', '', '', 'password-aman'],
                ]),
            ])
            ->assertRedirect(route('admin.users.import'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('users', ['email' => 'valid.xlsx@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'admin.xlsx@example.test']);
    }

    public function test_import_rejects_school_identifier_duplicates_across_nis_and_nisn_without_partial_writes(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->from(route('admin.users.import'))
            ->post(route('admin.users.import.store'), [
                'file' => $this->workbook([
                    ['Pengguna Satu', 'satu.xlsx@example.test', 'user', '081234567890', '1234567890', '0987654321', '', 'X RPL', 'RPL', '', 'password-aman'],
                    ['Pengguna Dua', 'dua.xlsx@example.test', 'user', '081234567891', '0987654321', '1122334455', '', 'X RPL', 'RPL', '', 'password-aman'],
                ]),
            ])
            ->assertRedirect(route('admin.users.import'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('users', ['email' => 'satu.xlsx@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'dua.xlsx@example.test']);
    }

    public function test_import_rejects_a_teacher_without_a_nip_without_creating_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->from(route('admin.users.import'))
            ->post(route('admin.users.import.store'), [
                'file' => $this->workbook([
                    ['Guru Tanpa NIP', 'guru.tanpa.nip@example.test', 'guru', '081234567892', '', '', '', '', '', 'Guru', 'password-aman'],
                ]),
            ])
            ->assertRedirect(route('admin.users.import'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('users', ['email' => 'guru.tanpa.nip@example.test']);
    }

    public function test_import_rejects_a_student_without_a_nis_without_creating_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->from(route('admin.users.import'))
            ->post(route('admin.users.import.store'), [
                'file' => $this->workbook([
                    ['Siswa Tanpa NIS', 'siswa.tanpa.nis@example.test', 'user', '081234567890', '', '', '', 'X RPL', 'RPL', '', 'password-aman'],
                ]),
            ])
            ->assertRedirect(route('admin.users.import'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('users', ['email' => 'siswa.tanpa.nis@example.test']);
    }

    public function test_non_admin_cannot_import_accounts(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('admin.users.import.store'), [])
            ->assertForbidden();
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function workbook(array $rows): File
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([self::HEADERS, ...$rows], null, 'A1');

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        if (! is_string($content)) {
            throw new \RuntimeException('Failed to generate XLSX test file.');
        }

        return File::createWithContent('accounts.xlsx', $content);
    }
}
