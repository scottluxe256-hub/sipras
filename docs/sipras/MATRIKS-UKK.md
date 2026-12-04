# Matriks Pemenuhan Soal UKK 2026/2027

## Identitas Aplikasi

- Nama aplikasi: SIPRAS
- Nama lengkap: Sistem Informasi Pengaduan dan Pemeliharaan Sarana Prasarana
- Satuan pendidikan: SMK Informatika Sumedang
- Konsentrasi: Rekayasa Perangkat Lunak
- Framework: Laravel 13 dan Bootstrap 5
- Database: MySQL 8.0

## Matriks Syarat

| No | Syarat UKK | Status | Bukti |
|---|---|---|---|
| 1 | Login dan logout | Terpenuhi | Route autentikasi, profil role, logout, dan tes `SiprasAuthTest` |
| 2 | Dashboard/halaman utama | Terpenuhi | Landing page dan dashboard berbeda untuk setiap role |
| 3 | CRUD data | Terpenuhi | Pengguna, siswa, sarana, kategori, inventaris, teknisi, maintenance, dan data pendukung |
| 4 | Fitur utama sesuai judul | Terpenuhi | Pengaduan, verifikasi, disposisi, work order, sparepart, pemeliharaan, anggaran, procurement |
| 5 | Pencarian data | Terpenuhi | Filter pencarian pada dashboard, pengaduan, sarana, pengguna, laporan, dan tabel data |
| 6 | Laporan/rekapitulasi | Terpenuhi | Halaman laporan serta cetak/PDF/Excel work order, aset, anggaran, dan pengajuan biaya |
| 7 | Tampilan rapi dan mudah digunakan | Terpenuhi | Layout Bootstrap, sidebar role, tabel, form, alert, navigasi cepat, dan bukti tampilan desktop/ponsel |
| 8 | Flowchart | Terpenuhi | `flowchart-sipras.pdf` dan `flowchart-sipras.drawio` |
| 9 | ERD | Terpenuhi | `erd-sipras.pdf` dan `erd-sipras.drawio` |
| 10 | Rancangan database | Terpenuhi | ERD, `database/sipras.sql`, dan data tabel pada database live |
| 11 | Database berisi data awal | Terpenuhi | SQL hasil dump live beserta seeder/demo account |
| 12 | Pengujian login dan pengelolaan data | Terpenuhi | Feature test Laravel untuk auth, role, CRUD, pengaduan, work order, sparepart, laporan |
| 13 | Dokumentasi hasil aplikasi | Terpenuhi | `dokumentasi-hasil-sipras.pdf`, 40 screenshot desktop/ponsel, dan matriks ini |

## Bukti Pengujian

| Area | Hasil |
|---|---|
| Full suite | 312 tes: 304 lolos, 8 dilewati; 2.185 assertion |
| Authentication | Lolos |
| Role dashboard | 18 tes lolos |
| User controller | 19 tes lolos |
| Category/facility | Lolos |
| Complaint controller | 29 tes lolos |
| Repair workflow | 20 tes lolos |
| Spare part inventory | 3 tes lolos |
| Procurement management | 4 tes lolos |
| Admin report hub | 2 tes lolos |
| Sidebar navigation | 3 tes lolos |
| Vite production build | Lolos |

## Artefak

- Perancangan: `flowchart-sipras.pdf`, `flowchart-sipras.drawio`, `erd-sipras.pdf`, `erd-sipras.drawio`
- Database: `../database/sipras.sql`
- Hasil aplikasi: `dokumentasi-hasil-sipras.pdf` dan `panduan-sipras.pdf`
- Screenshot: 40 gambar pasangan desktop (1024×768) dan ponsel (390×844) di `screenshots/hasil-*.png`
- Akun demonstrasi: `AKUN-DEMO.md`
- Spesifikasi implementasi: `../../spec/`

## Catatan untuk Demonstrasi

1. Jalankan `php artisan serve` atau melalui Laragon.
2. Gunakan akun pada `AKUN-DEMO.md`.
3. Tunjukkan login/logout pada awal demo.
4. Tunjukkan dashboard sesuai role.
5. Tunjukkan satu alur lengkap: pengaduan -> verifikasi -> penugasan -> work order -> selesai.
6. Tunjukkan pencarian/filter, CRUD master data, rekap/laporan, dan cetak/PDF/Excel.
7. Gunakan SQL dan seeder untuk memulihkan data awal bila database perlu diperbarui.

## Catatan Bukti Tampilan

- Halaman Work Order Admin berhasil dibuka dengan HTTP 200; screenshot desktop yang sebelumnya berisi error telah diganti.
- Screenshot ponsel login menampilkan panel pengenalan pada area layar pertama. Dokumen tidak menyatakan seluruh formulir login terlihat pada gambar tersebut.
