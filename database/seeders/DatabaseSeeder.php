<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminPassword = config('services.sipras.super_admin_password');
        if (! is_string($superAdminPassword) || mb_strlen($superAdminPassword) < 12) {
            throw new \RuntimeException('Set SIPRAS_SUPER_ADMIN_PASSWORD to a password of at least 12 characters before seeding.');
        }

        User::firstOrCreate(['email' => config('services.sipras.super_admin_email')], [
            'name' => 'Admin SIPRAS',
            'password' => Hash::make($superAdminPassword),
            'role' => 'admin',
            'status' => 'aktif',
            'phone' => '081234567890',
        ]);

        foreach ([
            ['Apa itu SIPRAS?', 'SIPRAS adalah Sistem Informasi Pengaduan Sarana dan Prasarana milik SMK Informatika Sumedang.', 1],
            ['Siapa yang dapat menggunakan SIPRAS?', 'Siswa dan guru dapat membuat pengaduan, Admin Pengaduan memeriksa dan menugaskan perbaikan, lalu teknisi memperbarui progres tugas.', 2],
            ['Bagaimana cara membuat pengaduan?', 'Masuk dengan akun sekolah, pilih menu Buat Pengaduan, lalu lengkapi kategori, sarana atau lokasi, deskripsi, dan foto bukti jika diminta.', 3],
            ['Bagaimana cara melihat status pengaduan?', 'Gunakan menu Riwayat Pengaduan pada akun Anda untuk melihat status dan pembaruan laporan.', 4],
            ['Siapa yang mengelola pengaduan?', 'Admin Pengaduan memverifikasi laporan dan mengoordinasikan penanganan bersama teknisi sesuai kewenangan akun.', 5],
        ] as [$question, $answer, $sortOrder]) {
            Faq::updateOrCreate(
                ['question' => $question],
                ['answer' => $answer, 'sort_order' => $sortOrder, 'is_published' => true]
            );
        }

        if (! app()->environment('local', 'testing')) {
            return;
        }

        User::updateOrCreate(['email' => 'guru@sipras.test'], [
            'name' => 'Guru SIPRAS',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'aktif',
            'nip' => '198001012023',
            'phone' => '081111111111',
            'major' => 'Rekayasa Perangkat Lunak',
        ]);

        User::updateOrCreate(['email' => 'siswa@sipras.test'], [
            'name' => 'Siswa SIPRAS',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'aktif',
            'nis' => '2024001',
            'class' => 'XII RPL',
            'major' => 'Rekayasa Perangkat Lunak',
            'phone' => '082222222222',
        ]);

        User::updateOrCreate(['email' => config('services.sipras.technician_email')], [
            'name' => 'Teknisi SIPRAS',
            'password' => Hash::make(config('services.sipras.technician_password')),
            'role' => 'teknisi',
            'status' => 'aktif',
            'position' => 'Teknisi Sarana dan Prasarana',
            'phone' => '081333333333',
        ]);

        foreach ([
            ['admin.pengaduan@sipras.test', 'Admin Pengaduan SIPRAS', 'admin_pengaduan', 'Pengelola Laporan'],
            ['wakasek@sipras.test', 'Wakasek Sarpras SIPRAS', 'wakasek', 'Wakil Kepala Sekolah Sarpras'],
            ['kasek@sipras.test', 'Kepala Sekolah SIPRAS', 'kasek', 'Kepala Sekolah'],
            ['bendahara@sipras.test', 'Bendahara SIPRAS', 'bendahara', 'Bendahara Sekolah'],
        ] as [$email, $name, $role, $position]) {
            $staff = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => $role,
                'status' => 'aktif',
                'position' => $position,
                'phone' => '085861064437',
            ]);
            // Demo accounts must be login-ready for UAT; skip the forced-reset gate.
            $staff->forceFill(['must_change_password' => false])->save();
        }

        foreach ([
            'guru.tkj@sipras.test' => 'guru.rpl2@sipras.test',
            'guru.akl@sipras.test' => 'guru.dkv2@sipras.test',
            'guru.umum@sipras.test' => 'guru.rpl3@sipras.test',
            'siswa.tkj@sipras.test' => 'siswa.dkv3@sipras.test',
            'siswa.akl@sipras.test' => 'siswa.rpl4@sipras.test',
            'siswa.tkj2@sipras.test' => 'siswa.rpl5@sipras.test',
            'siswa.akl2@sipras.test' => 'siswa.dkv4@sipras.test',
            'siswa.umum@sipras.test' => 'siswa.rpl6@sipras.test',
            'siswa.tkj3@sipras.test' => 'siswa.dkv5@sipras.test',
        ] as $legacyEmail => $schoolEmail) {
            $legacyUser = User::query()->where('email', $legacyEmail)->first();
            $schoolUser = User::query()->where('email', $schoolEmail)->first();

            if ($legacyUser && ! $schoolUser) {
                $legacyUser->update(['email' => $schoolEmail]);
            }
        }

        foreach ([
            ['guru.rpl@sipras.test', 'Guru RPL SIPRAS', '198001012024', 'Rekayasa Perangkat Lunak', '081111111112'],
            ['guru.rpl2@sipras.test', 'Guru RPL 2 SIPRAS', '198001012025', 'Rekayasa Perangkat Lunak', '081111111113'],
            ['guru.dkv@sipras.test', 'Guru DKV SIPRAS', '198001012026', 'Desain Komunikasi Visual', '081111111114'],
            ['guru.dkv2@sipras.test', 'Guru DKV 2 SIPRAS', '198001012027', 'Desain Komunikasi Visual', '081111111115'],
            ['guru.rpl3@sipras.test', 'Guru RPL 3 SIPRAS', '198001012028', 'Rekayasa Perangkat Lunak', '081111111116'],
        ] as [$email, $name, $nip, $major, $phone]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => 'user',
                'status' => 'aktif',
                'nip' => $nip,
                'phone' => $phone,
                'major' => $major,
            ]);
        }

        foreach ([
            ['siswa.rpl@sipras.test', 'Siswa RPL SIPRAS', '2024002', 'X RPL', '082222222223'],
            ['siswa.dkv3@sipras.test', 'Siswa DKV 3 SIPRAS', '2024003', 'XI DKV', '082222222224'],
            ['siswa.dkv@sipras.test', 'Siswa DKV SIPRAS', '2024004', 'XII DKV', '082222222225'],
            ['siswa.rpl4@sipras.test', 'Siswa RPL 4 SIPRAS', '2024005', 'X RPL', '082222222226'],
            ['siswa.rpl2@sipras.test', 'Siswa RPL 2 SIPRAS', '2024006', 'XI RPL', '082222222227'],
            ['siswa.rpl5@sipras.test', 'Siswa RPL 5 SIPRAS', '2024007', 'XII RPL', '082222222228'],
            ['siswa.dkv2@sipras.test', 'Siswa DKV 2 SIPRAS', '2024008', 'XI DKV', '082222222229'],
            ['siswa.dkv4@sipras.test', 'Siswa DKV 4 SIPRAS', '2024009', 'XI DKV', '082222222230'],
            ['siswa.rpl3@sipras.test', 'Siswa RPL 3 SIPRAS', '2024010', 'XII RPL', '082222222231'],
            ['siswa.rpl6@sipras.test', 'Siswa RPL 6 SIPRAS', '2024011', 'X RPL', '082222222232'],
            ['siswa.dkv5@sipras.test', 'Siswa DKV 5 SIPRAS', '2024012', 'XII DKV', '082222222233'],
        ] as [$email, $name, $nis, $class, $phone]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => 'user',
                'status' => 'aktif',
                'nis' => $nis,
                'class' => $class,
                'major' => str_ends_with($class, 'RPL')
                    ? 'Rekayasa Perangkat Lunak'
                    : 'Desain Komunikasi Visual',
                'phone' => $phone,
            ]);
        }

        foreach ([
            ['teknisi.elektronik@sipras.test', 'Teknisi Elektronik SIPRAS', 'Teknisi Elektronik', '081333333334'],
            ['teknisi.sarana@sipras.test', 'Teknisi Sarana SIPRAS', 'Teknisi Bangunan dan Sarana', '081333333335'],
            ['teknisi.jaringan@sipras.test', 'Teknisi Jaringan SIPRAS', 'Teknisi Jaringan dan Komputer', '081333333336'],
            ['teknisi.listrik@sipras.test', 'Teknisi Listrik SIPRAS', 'Teknisi Kelistrikan', '081333333337'],
            ['teknisi.air@sipras.test', 'Teknisi Sanitasi SIPRAS', 'Teknisi Air dan Sanitasi', '081333333338'],
        ] as [$email, $name, $position, $phone]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => 'teknisi',
                'status' => 'aktif',
                'position' => $position,
                'phone' => $phone,
            ]);
        }

        $categoryDescriptions = [
            'Fasilitas' => 'Pengaduan fasilitas sekolah secara umum.',
            'Furnitur dan Kelas' => 'Meja, kursi, papan tulis, pintu, dan perlengkapan ruang kelas.',
            'Teknologi Informasi' => 'Komputer, jaringan, printer, dan perangkat laboratorium.',
            'Teknologi Pembelajaran' => 'Proyektor, layar, speaker, dan perangkat pembelajaran.',
            'Penerangan dan Listrik' => 'Lampu, sakelar, stopkontak, dan instalasi listrik.',
            'Sanitasi dan Air' => 'Toilet, wastafel, keran, saluran air, dan kebersihan.',
            'Keamanan dan Akses' => 'Kunci, gerbang, pagar, jalur akses, dan keselamatan fasilitas.',
            'Fasilitas Umum' => 'Koridor, halaman, ruang bersama, dan fasilitas sekolah lainnya.',
        ];
        $categories = [];

        foreach ($categoryDescriptions as $name => $description) {
            $categories[$name] = Category::updateOrCreate(['nama' => $name], ['deskripsi' => $description]);
        }

        $facilityDefinitions = [
            ['LAB-001', 'Laboratorium Komputer', 'Teknologi Informasi', 'Gedung A · Laboratorium Komputer', 'rusak_ringan', 'Laboratorium komputer utama sekolah.'],
            ['EL-001', 'Lampu Ruang Kelas', 'Penerangan dan Listrik', 'Ruang Kelas XI RPL', 'rusak_ringan', 'Lampu dan sakelar ruang belajar.'],
            ['FR-001', 'Meja dan Kursi Ruang Kelas', 'Furnitur dan Kelas', 'Ruang Kelas XII RPL', 'rusak_ringan', 'Perabot untuk kegiatan belajar.'],
            ['SAN-001', 'Toilet dan Wastafel', 'Sanitasi dan Air', 'Toilet Gedung A', 'rusak_ringan', 'Fasilitas sanitasi siswa dan guru.'],
            ['PRJ-001', 'Proyektor Kelas', 'Teknologi Pembelajaran', 'Ruang Kelas X RPL', 'baik', 'Perangkat presentasi pembelajaran.'],
            ['SEC-001', 'Pintu dan Kunci Ruangan', 'Keamanan dan Akses', 'Koridor Gedung A', 'baik', 'Akses dan keamanan ruangan sekolah.'],
            ['PUB-001', 'Koridor dan Halaman', 'Fasilitas Umum', 'Area Sekolah', 'baik', 'Area sirkulasi umum sekolah.'],
            ['FAN-001', 'Kipas Angin Kelas', 'Penerangan dan Listrik', 'Ruang Kelas X RPL', 'rusak_ringan', 'Kipas angin untuk kenyamanan ruang kelas.'],
            ['NET-001', 'Jaringan Wi-Fi Sekolah', 'Teknologi Informasi', 'Gedung A · Lantai 2', 'baik', 'Titik akses jaringan nirkabel sekolah.'],
            ['SAN-002', 'Saluran Air Wudhu', 'Sanitasi dan Air', 'Mushola Sekolah', 'rusak_ringan', 'Saluran air dan keran area wudhu.'],
            ['FR-002', 'Papan Tulis Kelas', 'Furnitur dan Kelas', 'Ruang Kelas XI RPL', 'baik', 'Papan tulis untuk kegiatan pembelajaran.'],
            ['PRJ-002', 'Speaker Ruang Kelas', 'Teknologi Pembelajaran', 'Ruang Kelas XII DKV', 'baik', 'Speaker pendukung perangkat pembelajaran.'],
            ['SEC-002', 'Lampu Darurat Koridor', 'Keamanan dan Akses', 'Koridor Gedung B', 'baik', 'Penerangan darurat di jalur akses sekolah.'],
            ['PUB-002', 'Tempat Sampah Area Umum', 'Fasilitas Umum', 'Halaman Sekolah', 'baik', 'Tempat sampah untuk menjaga kebersihan area umum.'],
            ['CMP-001', 'Printer Tata Usaha', 'Teknologi Informasi', 'Ruang Tata Usaha', 'rusak_ringan', 'Printer dokumen administrasi sekolah.'],
            ['EL-002', 'Stopkontak Laboratorium', 'Penerangan dan Listrik', 'Laboratorium Komputer Gedung A', 'baik', 'Stopkontak untuk perangkat praktikum.'],
            ['FR-003', 'Lemari Perpustakaan', 'Furnitur dan Kelas', 'Perpustakaan', 'baik', 'Lemari penyimpanan koleksi buku.'],
            ['SAN-003', 'Wastafel Kantin', 'Sanitasi dan Air', 'Kantin Sekolah', 'baik', 'Wastafel dan saluran air area kantin.'],
            ['PRJ-003', 'Layar Proyektor Aula', 'Teknologi Pembelajaran', 'Aula Sekolah', 'baik', 'Layar proyektor untuk kegiatan sekolah.'],
            ['SEC-003', 'Kunci Gerbang Samping', 'Keamanan dan Akses', 'Gerbang Samping', 'baik', 'Kunci akses gerbang samping sekolah.'],
            ['PUB-003', 'Bangku Taman Sekolah', 'Fasilitas Umum', 'Taman Sekolah', 'baik', 'Bangku area taman dan ruang terbuka.'],
            ['EL-003', 'Instalasi Lampu Perpustakaan', 'Penerangan dan Listrik', 'Perpustakaan', 'baik', 'Pencahayaan ruang baca perpustakaan.'],
            ['NET-002', 'Switch Jaringan Gedung B', 'Teknologi Informasi', 'Ruang Server Gedung B', 'baik', 'Switch jaringan utama untuk Gedung B.'],
            ['FR-004', 'Meja Baca Perpustakaan', 'Furnitur dan Kelas', 'Perpustakaan', 'baik', 'Meja baca untuk pengunjung perpustakaan.'],
            ['SAN-004', 'Saluran Air Kantin', 'Sanitasi dan Air', 'Kantin Sekolah', 'baik', 'Saluran air bersih dan pembuangan kantin.'],
            ['SEC-004', 'CCTV Koridor Utama', 'Keamanan dan Akses', 'Koridor Utama', 'baik', 'Kamera pemantau keamanan koridor.'],
            ['PUB-004', 'Papan Informasi Sekolah', 'Fasilitas Umum', 'Lobi Sekolah', 'baik', 'Papan informasi dan pengumuman sekolah.'],
        ];
        foreach ($facilityDefinitions as [$code, $name, $categoryName, $location, $condition, $description]) {
            Facility::updateOrCreate(['kode' => $code], [
                'kategori_id' => $categories[$categoryName]->id,
                'nama' => $name,
                'lokasi' => $location,
                'kondisi' => $condition,
                'jumlah' => 1,
                'status' => 'aktif',
                'deskripsi' => $description,
            ]);
        }

    }
}
