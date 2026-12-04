# SIPRAS

Sistem Informasi Pengaduan dan Pemeliharaan Sarana Prasarana — SMK Informatika Sumedang.

Laravel 13 · PHP 8.3 · MySQL/SQLite · Bootstrap 5 · Vite

## Fitur

| Modul | Peran | Ringkasan |
|---|---|---|
| Pengaduan | siswa, guru | Ajukan, edit selama `menunggu`, batalkan, lacak dengan nomor tiket, konfirmasi selesai, buka kembali, beri rating |
| Verifikasi & Disposisi | admin_pengaduan | Tinjau, tetapkan prioritas + SLA, tujukan teknisi, verifikasi massal |
| Penugasan | super_admin, admin_pengaduan | Batasi kapasitas harian teknisi, pantau ketersediaan |
| Perintah Kerja | teknisi | Checklist pekerjaan, pemakaian sparepart, unggah bukti setelah |
| Pemeliharaan Sarana | super_admin, admin_pengaduan, teknisi | Jadwal berkala, log pemeriksaan, pengingat jatuh tempo |
| Inventaris Sparepart | super_admin, admin_pengaduan | Stok masuk/keluar, peringatan stok minim, riwayat pergerakan |
| Anggaran & Pengadaan | bendahara, kasek | Pagu tahunan, pengajuan biaya (verifikasi → setujui → cairkan), vendor, pembelian |
| Laporan | semua peran | PDF, Excel, cetak; riwayat aset, perintah kerja, pengajuan biaya |
| API Mobile | semua peran | `/api/v1` token bearer, paritas fitur inti |
| Notifikasi | semua peran | In-app, pengingat SLA otomatis |

## Peran

`super_admin`, `admin_pengaduan`, `guru`, `teknisi`, `bendahara`, `wakasek`, `kasek`, `user`.

Setiap peran punya prefix rute sendiri (`/admin`, `/complaint-admin`, `/guru`, `/teknisi`, `/management`, `/user`) dan layout sidebar terpisah.

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve
```

### Konfigurasi wajib `.env`

| Kunci | Keterangan |
|---|---|
| `APP_URL` | Dipakai sebagai origin CORS tunggal — isi persis URL produksi |
| `DB_*` | MySQL di produksi; SQLite `:memory:` dipakai otomatis saat tes |
| `QUEUE_CONNECTION` | Harus `database`; worker wajib berjalan (lihat di bawah) |
| `MAIL_*` | Dibutuhkan untuk reset password lewat email |
| `SIPRAS_SCHOOL_LATITUDE` / `LONGITUDE` | Kosong = verifikasi lokasi dinonaktifkan (`unverified`) |
| `SIPRAS_SLA_HOURS_TINGGI` / `_SEDANG` / `_RENDAH` | Default 24 / 72 / 168 jam |
| `SIPRAS_REOPEN_WINDOW_DAYS` | Default 30 hari |
| `TRUSTED_PROXIES` | Isi IP/CIDR reverse proxy nyata, jangan `*` |

## Operasional produksi

Tiga proses ini **wajib** berjalan. Tanpa mereka, notifikasi dan pengingat tidak pernah terkirim.

```bash
# 1. Queue worker — memproses notifikasi dan pengingat
php artisan queue:work --tries=3 --timeout=60

# 2. Scheduler — SLA tiap 15 menit, pemeliharaan jatuh tempo tiap 07:00
php artisan schedule:run    # daftarkan di cron: * * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1

# 3. Web server (Laragon/Apache) — document root HARUS menunjuk ke public/
```

Supervisor contoh untuk queue worker:

```ini
[program:sipras-worker]
command=php /var/www/sipras/artisan queue:work --tries=3 --timeout=60 --sleep=3
numprocs=1
autostart=true
autorestart=true
user=www-data
```

Pemeriksaan cepat setelah deploy:

```bash
php artisan queue:work --once   # buktikan worker menelan satu job
php artisan schedule:list       # pastikan 2 jadwal terdaftar
php artisan about               # konfirmasi cache/config/driver
```

## Tes

```bash
php artisan test --compact
vendor/bin/pint --format agent
```

Suite memakai SQLite in-memory (`phpunit.xml`), jadi tidak butuh MySQL.

## Aset frontend

Bootstrap, Font Awesome, Bootstrap Icons, dan Chart.js **di-vendor lokal** di `public/vendor/`. Dashboard tetap tampil normal di jaringan LAN tanpa internet. Jangan ganti ke CDN.

Setelah mengubah CSS/JS: `npm run build`.

## Keamanan

- Setiap aksi tulis dilindungi `abort_unless` di controller, bukan hanya `role:` middleware atau sembunyian tombol di view.
- Login gagal, login sukses, dan logout dicatat ke tabel `aktivitass` beserta IP.
- Path privat (`foto`, lampiran, nota) disajikan lewat endpoint ber-otorisasi; `public/.htaccess` memblokir akses langsung ke `storage/repair-receipts`.
- `composer audit` dan `npm audit` bersih per 2026-11-29.

## Struktur

```
app/Http/Controllers/     controller web per modul
app/api/Controllers/      controller API v1 (token bearer)
app/Models/               model Eloquent (nama tabel Indonesia)
resources/views/          Blade per peran + laporan cetak/PDF
public/vendor/            aset frontend lokal untuk LAN
```
