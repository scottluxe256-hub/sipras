# Spec: Identity and Authentication — V1

## Objective
Pastikan pengguna dapat masuk dan keluar dengan aman, serta hanya mengakses fitur sesuai perannya.

## Tech Stack
Laravel 13, PHP 8.3, MySQL/SQLite, Bootstrap 5, Vite, session-based authentication.

## Commands
- Build: `npm run build`
- Dev: `php artisan serve`
- Test: `php artisan test --compact`
- Lint PHP: `vendor/bin/pint --format agent`

## Project Structure
- `app/Http/Controllers/Auth/` — autentikasi
- `app/Http/Middleware/` — pembatasan akses
- `resources/views/auth/` — tampilan login dan reset
- `tests/Feature/` — pengujian login dan otorisasi

## Code Style
Gunakan route/model/controller Laravel yang sudah ada, `abort_unless` pada aksi sensitif, dan Blade component untuk pola berulang.

## Testing Strategy
Gunakan PHPUnit feature tests. Pengujian mencakup login valid/gagal, logout, sesi, dan pembatasan akses lintas role.

## Boundaries
- Always: lindungi seluruh aksi tulis, validasi input, catat aktivitas autentikasi.
- Ask first: mengubah mekanisme auth atau menambah dependency auth.
- Never: menaruh kredensial, meniadakan middleware/policy, atau menghapus tes gagal.

## Success Criteria
- Semua peran dapat login dan logout.
- Pengguna lintas role tidak dapat membuka URL role lain.
- Login gagal dan logout tetap menghasilkan respons yang aman dan konsisten.

## Out of Scope (Deferred)
- SSO dan OAuth sebagai V2.
- 2FA bukan perubahan inti UKK kecuali sudah tersedia dan tetap berfungsi.

## Open Questions
- Akun demo/final untuk demonstrasi masih mengikuti data seeder saat ini.

