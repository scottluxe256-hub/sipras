# SIPRAS Audit and Repair Report

## 1. Ringkasan Kondisi Proyek

SIPRAS memiliki struktur Laravel yang lengkap, role, middleware, API berbasis token, dashboard, pengaduan, penugasan, laporan, sparepart, anggaran, pemeliharaan, dan notifikasi. Baseline awal memiliki 286 test lulus. Audit lanjutan menemukan pelanggaran hak akses dan transisi status pada alur penugasan yang sudah diperbaiki.

## 2. Daftar Kekurangan

| Modul | Kondisi | Masalah | Prioritas | Solusi |
|---|---|---|---:|---|
| Penugasan Guru | Tidak aman | Guru dapat menugaskan teknisi melalui route web dan API | P0 | Hapus route web Guru dan batasi controller assignment pada Super Admin/Admin Pengaduan |
| Status Pengaduan | Tidak konsisten | Staff dapat memindahkan pengaduan selesai kembali ke proses atau melewati alur status | P0/P1 | Tambahkan guard transisi status pada web dan API |
| Notifikasi | Salah tujuan | Pengaduan Admin dapat diarahkan ke route Super Admin dan teknisi dapat kehilangan ID pengaduan | P1 | Gunakan route berdasarkan role dengan complaint ID |
| API Anggaran | Identitas tidak tepat | `Auth::id()` pada request API dapat tidak merepresentasikan token pengguna | P1 | Gunakan `$request->user()->id` |
| API Pengadaan | Identitas tidak tepat | `recorded_by` dapat berasal dari identitas web yang tidak aktif pada konteks API | P1 | Gunakan `$request->user()->id` |
| Test Kontraksi | Pemisalan lama | Beberapa test lama mengizinkan Guru menugaskan dan staff membalik status selesai | P1 | Perbarui test menjadi kontrak least-privilege |

## 3. Daftar Perbaikan

File yang diubah:

- `app/Http/Controllers/ComplaintController.php`
- `app/Http/Controllers/NotificationController.php`
- `app/Http/Controllers/TechnicianController.php`
- `app/api/Controllers/ApiAnnualBudgetController.php`
- `app/api/Controllers/ApiComplaintController.php`
- `app/api/Controllers/ApiProcurementController.php`
- `app/api/Controllers/ApiTechnicianController.php`
- `routes/web.php`
- `tests/Feature/ComplaintControllerTest.php`
- `tests/Feature/SiprasApiTest.php`
- `tests/Feature/TechnicianAssignmentAccessTest.php`

Perbaikan utama:

- Guru tidak lagi memiliki route atau controller action penugasan teknisi.
- Penugasan hanya tersedia untuk Super Admin dan Admin Pengaduan.
- Status staff dibatasi untuk transisi:
  - `menunggu` -> `diverifikasi` atau `ditolak`
  - `diverifikasi` -> `diproses` atau `ditolak`
  - `diproses` -> `selesai` atau `ditolak`
  - `selesai` dan `ditolak` tidak dapat dibalik melalui endpoint status umum.
- Penerusan notifikasi menggunakan route role yang benar.
- API anggaran dan pengadaan mencatat aktor dari pengguna token API.
- Tampilan detail pengaduan membedakan hak kelola teknisi dari hak lihat Guru.

## 4. Perubahan Database

Tidak ada migration atau perubahan schema database yang dilakukan. Integritas tabel dan relasi lama dipertahankan.

## 5. Hasil Pengujian

| Pengujian | Hasil | Keterangan |
|---|---|---|
| Baseline PHPUnit | Lulus 286/286 | 2133 assertion |
| Regression authorization dan workflow | Lulus 5/5 | 12 assertion |
| Pengujian PHP syntax | Lulus | Controller inti dan route tidak ada error sintaks |
| Final PHPUnit | Lulus 289/289 | 2134 assertion |
| Composer audit | Tidak dijalankan | Perintah Composer tidak tersedia di PATH shell Windows |

## 6. Fitur yang Sudah Selesai Teruji

- Login, active-user middleware, dan rate limiting yang telah tercakup test.
- Kepemilikan pengaduan siswa.
- Detail dan lampiran pengaduan berbatasan hak akses.
- Penugasan teknisi oleh role berwenang.
- Larangan penugasan Guru.
- Transisi status umum yang konsisten.
- Notifikasi dan riwayat status.
- Dashboard, laporan, API, sparepart, anggaran, dan alur pemeliharaan yang ada dalam suite.

## 7. Fitur yang Belum Selesai

Audit ini tidak mengubah modul keuangan atau LAN/deployment secara destruktif. Langkah berikut:

- Jalankan `composer audit` pada environment yang memiliki Composer di PATH.
- Verifikasi UI dan fungsi lewat browser desktop/mobile.
- Siapkan SOP backup/restore LAN dan uji pemulihan nyata.
- Lengkapi dokumentasi UKOM dan skenario demonstrasi aktual.
- Konfirmasi desain status jika ada kebutuhan staff mengubah status yang sudah ditolak atau selesai.

## 8. Panduan Menjalankan Aplikasi

```powershell
php artisan serve
php artisan test --compact
npm run build
```

Untuk server Laragon, pastikan virtual host mengarah ke folder `public`, database dan `.env` sudah dikonfigurasi, serta folder storage dapat ditulis.

## 9. Kesiapan UKOM

**Penilaian: Siap dengan catatan.**

Alasan: P0/P1 hak akses dan alur status inti telah diperbaiki serta 289 test lulus. Demo LAN, backup/restore nyata, dan dokumentasi UKOM masih memerlukan verifikasi operasional tambahan.
