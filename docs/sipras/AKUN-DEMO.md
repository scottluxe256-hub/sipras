# Akun Demo SIPRAS — per Peran

Dipakai untuk demonstrasi ke guru dan penguji UJIKOM. Password di bawah **hanya untuk akun demo lokal**; jangan dipakai di server produksi.

## Akun yang bisa dipakai sekarang

| Peran | Email / Username | Password | Dashboard |
|---|---|---|---|
| Super Admin (kontrol penuh) | `ikhwan@gmail.com` | `Sipras2026Demo` | `/admin/dashboard` |
| Admin Pengaduan | `admin.pengaduan@sipras.test` | `password` | `/complaint-admin/dashboard` |
| Guru | `guru.rpl@sipras.test` | `password` | `/guru/dashboard` |
| Teknisi | `teknisi@sipras.test` | `password` | `/teknisi/dashboard` |
| Wakasek Sarpras | `wakasek@sipras.test` | `password` | `/management/dashboard` |
| Kepala Sekolah | `kasek@sipras.test` | `password` | `/management/dashboard` |
| Bendahara | `bendahara@sipras.test` | `password` | `/management/dashboard` |
| Siswa | `siswa@sipras.test` | `password` | `/user/dashboard` |

Catatan:
- Login pakai **NIS** juga bisa untuk siswa, **NIP** untuk guru — atau langsung email di atas.
- `guru@sipras.test` juga ada dan berperan `user` (siswa). Pakai `guru.rpl@sipras.test` untuk peran Guru.
- Kalau akun demo dibuat ulang dengan `php artisan db:seed`, password kembali ke nilai di tabel ini (kecuali Super Admin, yang mengikuti `SIPRAS_SUPER_ADMIN_PASSWORD` di `.env`).
- Akun demo lama `uat.*@sipras.local` tidak dipakai lagi.

## Cara membuat ulang

```
php artisan db:seed
```

Seeder demo hanya jalan saat `APP_ENV=local` atau `testing`.
