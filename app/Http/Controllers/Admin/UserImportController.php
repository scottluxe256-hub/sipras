<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserImportController extends Controller
{
    private const HEADERS = ['nama', 'email', 'role', 'nomor_hp', 'nis', 'nisn', 'nip', 'kelas', 'jurusan', 'jabatan', 'password'];

    public function create(): View
    {
        return view('admin.users.import');
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Akun SIPRAS');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:K1');
        $sheet->getStyle('A1:K1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:K1')->getFill()->setFillType('solid')->getStartColor()->setRGB('173B70');
        $sheet->getStyle('A2:K501')->getNumberFormat()->setFormatCode('@');

        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setWidth(20);
        }

        return response()->streamDownload(
            static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
                $spreadsheet->disconnectWorksheets();
            },
            'template-akun-sipras.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validatedFile = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:5120'],
        ]);

        $path = $validatedFile['file']->getRealPath();
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);

        try {
            $worksheetInfo = $reader->listWorksheetInfo($path);
        } catch (SpreadsheetReaderException $exception) {
            report($exception);
            throw ValidationException::withMessages(['file' => 'Berkas XLSX tidak dapat dibaca. Unduh template SIPRAS dan coba lagi.']);
        }

        if (
            count($worksheetInfo) !== 1
            || $worksheetInfo[0]['totalRows'] > 501
            || $worksheetInfo[0]['totalColumns'] > count(self::HEADERS)
        ) {
            throw ValidationException::withMessages(['file' => 'Impor harus berisi satu sheet dengan maksimal 500 akun dan 11 kolom.']);
        }

        try {
            $spreadsheet = $reader->load($path);
        } catch (SpreadsheetReaderException $exception) {
            report($exception);
            throw ValidationException::withMessages(['file' => 'Berkas XLSX rusak atau tidak valid. Unduh template SIPRAS dan coba lagi.']);
        }

        $rows = $spreadsheet->getActiveSheet()->toArray(null, false, false, false);
        $headers = array_map(static fn (mixed $header): string => mb_strtolower(trim((string) $header)), $rows[0] ?? []);

        if ($headers !== self::HEADERS) {
            $spreadsheet->disconnectWorksheets();
            throw ValidationException::withMessages(['file' => 'Urutan kolom tidak sesuai. Gunakan template akun SIPRAS tanpa mengubah nama kolom.']);
        }

        $accounts = [];
        $errors = [];
        $seenEmails = [];
        $seenSchoolIds = [];
        $seenNips = [];

        foreach (array_slice($rows, 1, 500, true) as $rowIndex => $cells) {
            $values = array_map(
                static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '',
                array_pad($cells, count(self::HEADERS), ''),
            );

            if (count(array_filter($values, static fn (string $value): bool => $value !== '')) === 0) {
                continue;
            }

            $account = array_combine(self::HEADERS, array_slice($values, 0, count(self::HEADERS)));
            $account['email'] = mb_strtolower($account['email']);
            $rowNumber = $rowIndex + 1;
            $validator = Validator::make($account, [
                'nama' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
                'role' => ['required', Rule::in(['user', 'guru', 'teknisi', 'bendahara', 'wakasek', 'kasek'])],
                'nomor_hp' => [$account['role'] === 'user' ? 'nullable' : 'required', 'digits_between:10,13'],
                'nis' => [$account['role'] === 'user' ? 'required' : 'nullable', 'string', 'max:10', Rule::unique('users', 'nis')->whereNull('deleted_at'), Rule::unique('users', 'nisn')->whereNull('deleted_at')],
                'nisn' => ['nullable', 'digits:10', Rule::unique('users', 'nisn')->whereNull('deleted_at'), Rule::unique('users', 'nis')->whereNull('deleted_at')],
                'nip' => [$account['role'] === 'guru' ? 'required' : 'nullable', 'string', 'max:50', Rule::unique('users', 'nip')->whereNull('deleted_at')],
                'kelas' => ['nullable', 'string', 'max:50'],
                'jurusan' => ['nullable', 'string', 'max:100'],
                'jabatan' => ['nullable', 'string', 'max:100'],
                'password' => ['required', Rules\Password::defaults()],
            ], [
                'role.in' => 'Role impor hanya boleh user, guru, teknisi, bendahara, wakasek, atau kasek.',
                'nomor_hp.digits_between' => 'Nomor HP harus terdiri dari 10 sampai 13 angka.',
                'nis.max' => 'NIS maksimal 10 karakter.',
                'nis.required' => 'Akun siswa wajib memiliki NIS.',
                'nip.required' => 'Akun guru wajib memiliki NIP.',
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = 'Baris '.$rowNumber.': '.$message;
                }

                continue;
            }

            if (isset($seenEmails[$account['email']])) {
                $errors[] = 'Baris '.$rowNumber.': Email sudah digunakan pada baris '.$seenEmails[$account['email']].' di file ini.';

                continue;
            }

            $rowErrorCount = count($errors);
            $duplicateSchoolId = null;

            foreach ([$account['nis'], $account['nisn']] as $schoolId) {
                if ($schoolId !== '' && isset($seenSchoolIds[$schoolId])) {
                    $duplicateSchoolId = $schoolId;
                    break;
                }
            }

            if ($account['nis'] !== '' && $account['nisn'] !== '' && $account['nis'] === $account['nisn']) {
                $errors[] = 'Baris '.$rowNumber.': NIS dan NISN harus berbeda.';
            } elseif ($duplicateSchoolId !== null) {
                $errors[] = 'Baris '.$rowNumber.': NIS/NISN sudah digunakan pada baris '.$seenSchoolIds[$duplicateSchoolId].' di file ini.';
            } elseif ($account['nip'] !== '' && isset($seenNips[$account['nip']])) {
                $errors[] = 'Baris '.$rowNumber.': NIP sudah digunakan pada baris '.$seenNips[$account['nip']].' di file ini.';
            }

            if (count($errors) > $rowErrorCount) {
                continue;
            }

            $seenEmails[$account['email']] = $rowNumber;
            foreach ([$account['nis'], $account['nisn']] as $schoolId) {
                if ($schoolId !== '') {
                    $seenSchoolIds[$schoolId] = $rowNumber;
                }
            }
            if ($account['nip'] !== '') {
                $seenNips[$account['nip']] = $rowNumber;
            }
            $accounts[] = $account;
        }

        $spreadsheet->disconnectWorksheets();

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        if ($accounts === []) {
            throw ValidationException::withMessages(['file' => 'Tidak ada baris akun yang dapat diimpor.']);
        }

        DB::transaction(function () use ($accounts): void {
            foreach ($accounts as $account) {
                User::create([
                    'name' => $account['nama'],
                    'email' => $account['email'],
                    'role' => $account['role'],
                    'phone' => $account['nomor_hp'] ?: null,
                    'nis' => $account['nis'] ?: null,
                    'nisn' => $account['nisn'] ?: null,
                    'nip' => $account['nip'] ?: null,
                    'class' => $account['kelas'] ?: null,
                    'major' => $account['jurusan'] ?: null,
                    'position' => $account['jabatan'] ?: null,
                    'password' => $account['password'],
                    'status' => 'aktif',
                    'must_change_password' => true,
                ]);
            }

            Activity::create([
                'user_id' => request()->user()->id,
                'aktivitas' => 'Mengimpor '.$this->accountSummary($accounts).' dari XLSX',
                'referensi' => 'user-import',
            ]);
        });

        return redirect()->route('admin.users.index')
            ->with('success', count($accounts).' akun berhasil diimpor.');
    }

    /**
     * @param  list<array<string, string>>  $accounts
     */
    private function accountSummary(array $accounts): string
    {
        $counts = array_count_values(array_column($accounts, 'role'));

        return ($counts['user'] ?? 0).' siswa, '.($counts['guru'] ?? 0).' guru, '.($counts['teknisi'] ?? 0).' teknisi, dan '
            .(($counts['bendahara'] ?? 0) + ($counts['wakasek'] ?? 0) + ($counts['kasek'] ?? 0)).' pengelola';
    }
}
