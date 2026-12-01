# 00 — Kesiapan lokal

Jalankan sebelum skenario yang bergantung pada komponen terkait. Status awal setiap kasus **Belum diuji**.

| ID | Langkah | Lulus jika | Cek jika gagal |
| --- | --- | --- | --- |
| ENV-01 | Buka Docker Desktop dan jalankan `docker ps --filter name=openwa-api`. Dari PowerShell jalankan `Invoke-RestMethod http://localhost:2785/api/health/ready` | Container berjalan dan readiness memberi HTTP 200 | Jika Docker CLI tidak terhubung, cek engine dan izin akun. Jika API gagal, cek port yang dipublikasikan dan log startup container |
| ENV-02 | Jalankan `Test-NetConnection 127.0.0.1 -Port 5432`. Lalu login lewat HeidiSQL ke DB ITSM dengan pengguna uji | TCP sukses dan login DB berhasil | TCP gagal: cek proses PostgreSQL dan port di Laragon. TCP lolos tetapi login gagal: cek nama DB, user dan autentikasi |
| ENV-03 | Dari folder Laravel, jalankan `php artisan migrate:status` menggunakan konfigurasi DB uji | Laravel dapat mengakses PostgreSQL dan migrasi yang dibutuhkan sudah diterapkan | Cek `pdo_pgsql`, env Laravel, config cache, nama DB dan izin |
| ENV-04 | Buka halaman FINAL FigCraft, jalankan Present dan klik alur WhatsApp hingga Ditutup | Layar tujuan dapat dicapai dan status mengikuti alur demo | Cek titik mulai Present, hotspot dan tautan antar-frame. Catat sebagai uji simulasi |

Pada pemeriksaan terdahulu OpenWA pernah siap dan PostgreSQL sempat menolak koneksi. Ulangi pemeriksaan untuk mendapatkan status sesi ini. ENV-03 terblokir sampai aplikasi Laravel tersedia.
