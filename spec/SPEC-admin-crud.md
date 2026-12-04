# Spec: Master Data CRUD — V1

## Objective
Menyiapkan pengelolaan data master yang lengkap dengan tambah, tampil, ubah, hapus, pencarian, validasi, dan otorisasi.

## Tech Stack
Laravel 13, Eloquent, MySQL/SQLite, Bootstrap 5.

## Commands
- Build: `npm run build`
- Test target: `php artisan test --compact --filter=<FeatureTestName>`
- Full test: `php artisan test --compact`

## Project Structure
- `app/Http/Controllers/Admin/`, `app/Http/Controllers/` — CRUD
- `app/Models/` — data master
- `resources/views/admin/` — daftar dan form
- `database/migrations/` dan `database/seeders/` — skema serta data awal
- `tests/Feature/` — regresi CRUD

## Code Style
Ikuti pola controller, validation, route binding, dan Flash message yang telah ada. Hindari SQL mentah pada Blade.

## Testing Strategy
Feature tests untuk create/read/update/delete, pencarian, validasi gagal, dan kontrol role pada masing-masing data master.

## Boundaries
- Always: gunakan primary key/relasi, validasi server-side, dan konfirmasi hapus.
- Ask first: perubahan skema database atau relasi antar tabel.
- Never: hapus data berelasi tanpa aturan bisnis yang eksplisit atau akses tanpa otorisasi.

## Success Criteria
- Setiap master data penting memiliki tampil, tambah, ubah, hapus, dan pencarian.
- Hapus tidak menghasilkan error untuk entitas berelasi yang dilindungi.
- Pesan validasi dan status aksi terlihat jelas.

## Out of Scope (Deferred)
- Bulk edit dan import lanjutan selain fitur existing yang sudah stabil.

## Open Questions
- Master data mana yang menjadi prioritas demonstrasi ditentukan oleh alur UKK, bukan dibuat baru tanpa kebutuhan.

