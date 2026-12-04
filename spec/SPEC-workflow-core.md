# Spec: Core Facility Workflow — V1

## Objective
Menjamin alur utama pengaduan sarana berjalan dari pelaporan hingga selesai, termasuk verifikasi, work order, pemeliharaan, sparepart, dan anggaran.

## Tech Stack
Laravel 13, Eloquent, queue/scheduler untuk notifikasi, Bootstrap 5.

## Commands
- Test: `php artisan test --compact`
- Queue check: `php artisan queue:work --once`
- Schedule check: `php artisan schedule:list`

## Project Structure
- `app/Http/Controllers/ComplaintController.php`
- `app/Http/Controllers/DispatcherController.php`
- `app/Http/Controllers/WorkOrderController.php`
- `app/Http/Controllers/FacilityMaintenanceController.php`
- `app/Http/Controllers/SparePartController.php`
- `app/Http/Controllers/ProcurementController.php`
- `resources/views/` — alur per role
- `tests/Feature/` — workflow dan otorisasi

## Code Style
Pertahankan pola status/proses, policy, dan relasi model yang sudah ada. Tidak menambahkan implementasi paralel untuk status yang sama.

## Testing Strategy
Feature tests berfokus pada transisi status, assignment teknisi, kebutuhan sparepart, bukti penyelesaian, dan pengajuan anggaran.

## Boundaries
- Always: validasi state transition, jaga relasi stok/biaya, dan otorisasi per aksi.
- Ask first: mengubah enum/status atau aturan stok/anggaran.
- Never: memperbolehkan teknisi menyelesaikan work order tanpa bukti wajib bila aturan itu berlaku.

## Success Criteria
- Pengaduan dapat dibuat, ditinjau, diteruskan, dikerjakan, diselesaikan, dan dilacak.
- Pemakaian sparepart tidak membuat stok negatif.
- Pengajuan biaya mengikuti verifikasi yang ada dan tidak dapat dilewati user tanpa hak.

## Out of Scope (Deferred)
- Integrasi pembayaran/vendor eksternal, WhatsApp multi-provider, dan aplikasi native.

## Open Questions
- Alur demonstrasi akan memakai data seeder yang sudah tersedia atau seeder khusus UKK; keputusan ditentukan saat verifikasi.

