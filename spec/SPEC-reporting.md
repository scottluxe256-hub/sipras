# Spec: Search and Reporting — V1

## Objective
Menampilkan pencarian dan rekapitulasi data yang dapat dipahami serta diekspor/cetak untuk demonstrasi UKK.

## Tech Stack
Laravel 13, Blade, Dompdf, spreadsheet library existing, Bootstrap 5.

## Commands
- Build: `npm run build`
- Test: `php artisan test --compact`

## Project Structure
- `app/Http/Controllers/ReportController.php`
- `resources/views/admin/reports.blade.php`
- `resources/views/reports/`
- `tests/Feature/`

## Code Style
Gunakan query/filter terkontrol, eager loading bila perlu, dan partial Blade untuk konten cetak.

## Testing Strategy
Uji filter pencarian, periode laporan, akses per role, dan format hasil PDF/Excel/cetak.

## Boundaries
- Always: batasi laporan berdasarkan role dan gunakan nilai filter yang tervalidasi.
- Ask first: mengganti library laporan atau format eksternal.
- Never: mengubah data aplikasi saat membuat laporan.

## Success Criteria
- Pencarian mengembalikan data yang relevan dan kosong dengan pesan yang jelas.
- Rekap menampilkan total/status sesuai filter.
- PDF dan cetak terbaca serta tidak memotong data penting pada format umum.

## Out of Scope (Deferred)
- Dashboard BI realtime dan grafik lintas data kompleks.

## Open Questions
- Format laporan final mengikuti export existing; tidak ada template baru dari penguji.

