# Spec: UKK UI Polish — V1

## Objective
Merapikan dashboard dan seluruh tampilan utama agar konsisten, responsif, mudah digunakan, dan siap didemonstrasikan.

## Tech Stack
Bootstrap 5, Vite, Blade, Font Awesome/Bootstrap Icons lokal, Chart.js lokal.

## Commands
- Build: `npm run build`
- Dev: `npm run dev`
- Laravel: `php artisan serve`
- Test: `php artisan test --compact`

## Project Structure
- `resources/views/layouts/` — shell per role
- `resources/views/components/` — komponen bersama
- `resources/views/admin/dashboard.blade.php`
- `resources/css/` dan `resources/js/`
- `public/vendor/` — aset lokal

## Code Style
Gunakan komponen/partial yang sudah ada, Bootstrap utility yang konsisten, gap/flex/grid untuk tata letak, dan aset lokal tanpa CDN.

## Testing Strategy
Verifikasi build Vite, rendering desktop/mobile, navigasi, error form, tabel responsif, modal, dan log browser bila tersedia.

## Boundaries
- Always: pertahankan behavior dan role; gunakan teks Indonesian; responsif tanpa memecah navigasi.
- Ask first: mengganti framework CSS atau redesign arsitektur layout.
- Never: menambah CDN bergantung internet atau menghapus fallback aset.

## Success Criteria
- Dashboard semua role tidak overflow pada desktop maupun mobile.
- Sidebar/topbar memiliki navigasi jelas dan breadcrumb/status halaman konsisten.
- Tabel memiliki pencarian, aksi, empty state, dan aksi utama yang mudah ditemukan.
- Login, form, alert, modal, dan tombol hapus memiliki tampilan konsisten.

## Out of Scope (Deferred)
- Rebrand logo besar dan perubahan desain yang tidak berpengaruh pada keberfungsian.

## Open Questions
- Referensi gambar hanya menunjukkan phpMyAdmin, bukan target visual final; target adalah UI aplikasi SIPRAS yang sudah konsisten.

