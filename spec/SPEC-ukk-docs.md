# Spec: UKK Deliverables Documentation — V1

## Objective
Menyiapkan semua dokumen dan artefak yang diminta soal UKK secara lengkap dan dapat ditunjukkan saat pemeriksaan.

## Tech Stack
Markdown sumber, Word/PDF, screenshot aplikasi, database `.sql`, dan folder proyek.

## Commands
- Database export: sesuai skrip/console MySQL atau file `database/sipras.sql`
- Test: `php artisan test --compact`
- Build: `npm run build`

## Project Structure
- `docs/sipras/` — dokumen hasil aplikasi
- `database/sipras.sql` — snapshot database
- `spec/` — dokumen perancangan teknis
- `public/` — aset screenshot bila disimpan sebagai deliverable

## Code Style
Dokumen berbahasa Indonesia, bernomor/berjudul, dengan tabel rancangan dan screenshot berkualitas terbaca.

## Testing Strategy
Buat checklist uji login, CRUD, pencarian, workflow utama, laporan, dan responsif. Simpan bukti screenshot dan status hasil.

## Boundaries
- Always: dokumentasikan fakta hasil pengujian, jangan hanya menulis sukses.
- Ask first: menambah data dummy produksi yang mengandung identitas pribadi.
- Never: memasukkan password atau credential rahasia ke dokumentasi.

## Success Criteria
- Tersedia dokumentasi flowchart, ERD, dan rancangan database.
- Tersedia dokumentasi hasil: deskripsi, fitur, screenshot, dan hasil pengujian.
- Tersedia database SQL berisi skema serta data awal yang mendukung demo.
- Folder proyek dapat menjalankan aplikasi dan didemonstrasikan.

## Out of Scope (Deferred)
- Pengunggahan ke Google Drive dan submission final dilakukan peserta/penguji.

## Open Questions
- Template Word/PDF dari sekolah tidak diberikan; format akan mengikuti standar PDF/Word UKK.
