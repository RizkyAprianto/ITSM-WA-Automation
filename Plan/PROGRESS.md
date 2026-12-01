# Progres — Helpdesk CISO

| Status | Pekerjaan | Bukti atau keterangan |
| --- | --- | --- |
| Selesai | Rancangan kebutuhan dan alur tiket | Proposal dan rancangan antarmuka tersedia |
| Selesai | Prototipe interaktif | FigCraft memperlihatkan alur WhatsApp sampai tiket ditutup, termasuk lampiran dan notifikasi |
| Terverifikasi sebelumnya | OpenWA lokal | Container `openwa-api` pernah `healthy` dengan `DATABASE_TYPE=sqlite`. Swagger di `localhost:2785/api/docs` menyajikan v0.32.1 |
| Terverifikasi sebelumnya | Peralatan PHP | Laragon memiliki PHP 8.3.30, Composer dan driver `pdo_pgsql` |
| Selesai | PostgreSQL lokal | ENV-02 lulus pada PostgreSQL Laragon 18.2. Login TCP dan hak membuat tabel di `itsm_helpdesk` terverifikasi untuk `itsm_app`. Lihat [Progres Sprint 1](PROGRESS_1.md) |
| Belum terverifikasi | Sesi WhatsApp testing | Form pembuatan sesi `admin-helpdesk` terlihat. Status `READY` dan penerimaan pesan perlu dicek |
| Selesai (1.2) | Fondasi Laravel | Laravel 13 di `Laravel-ITSM`, migrasi PostgreSQL dan seed data fiktif selesai. ENV-03 lulus. Lihat [Progres Sprint 1](PROGRESS_1.md) |
| Belum terverifikasi | UAT, latensi dan uji end-to-end nyata | Perlu pengujian aktual. Hasil klik FigCraft hanya berlaku untuk simulasi |

## Urutan implementasi

- [x] Pastikan PostgreSQL lokal bisa menerima koneksi.
- [x] Siapkan database dan pengguna khusus ITSM, lalu uji login (Sprint 1 tugas 1.1).
- [x] Inisialisasi Laravel, siapkan env lokal, migrasi PostgreSQL dan seed data fiktif.
- [ ] Implementasikan login dan kebijakan akses Admin/Petugas pada Sprint 2.
- [ ] Verifikasi sesi WhatsApp nomor uji sudah `READY`. Rekam satu contoh payload teks dan satu payload lampiran yang disamarkan.
- [ ] Implementasikan adaptor, webhook, HMAC, validasi pegawai, deduplikasi, lampiran privat dan pembuatan tiket.
- [ ] Implementasikan dashboard, otorisasi Admin/Petugas, riwayat, rekap dan worker notifikasi.
- [ ] Jalankan uji black-box, replay webhook, kegagalan gateway, dan alur WhatsApp sampai Ditutup. Catat hasil praktikum serta pengukuran waktu.
- [ ] Jalankan uji kegunaan/UAT sesuai rancangan dan dokumentasikan umpan balik yang benar-benar diterima.

Rujukan kerja: [PRD](PRD.md), [Arsitektur](ARCHITECTURE.md), [Database](DATABASE.md), [Panduan agen](AGENT.md).
