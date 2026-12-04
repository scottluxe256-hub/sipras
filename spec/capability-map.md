# Capability Map: SIPRAS UKK 2026/2027

| Module id | Responsibility | Depends on |
|---|---|---|
| identity-auth | Login, logout, session, reset credentials, role-based access | - |
| admin-crud | CRUD data pengguna, kategori, fasilitas, vendor, dan master data | identity-auth |
| workflow-core | Pengaduan, pemeliharaan, work order, sparepart, anggaran, dan procurement | identity-auth, admin-crud |
| reporting | Pencarian, rekapitulasi, cetak/PDF, dan riwayat aset | workflow-core |
| ukku-polish | Dashboard, layout responsif, konsistensi navigasi, dan notifikasi UI | identity-auth, workflow-core |
| ukk-docs | Flowchart, ERD, rancangan database, screenshot, dan laporan pengujian | identity-auth, admin-crud, workflow-core, reporting, ukku-polish |

Build order: `identity-auth` -> `admin-crud` -> `workflow-core` -> `reporting` -> `ukku-polish` -> `ukk-docs`

