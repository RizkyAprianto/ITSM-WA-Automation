# Arsitektur — Helpdesk CISO

## Lingkungan

| Komponen | Development lokal | Rancangan lingkungan uji |
| --- | --- | --- |
| Aplikasi dan dashboard | PHP, Laravel, Blade dan CSS di Laragon | Nginx dan PHP-FPM di Docker Compose |
| Database ITSM dan antrean | PostgreSQL di Laragon, Laravel database queue | PostgreSQL dan worker Laravel di Docker Compose |
| Gateway | OpenWA v0.32.1 di Docker, SQLite, satu sesi WhatsApp uji | OpenWA terisolasi, diakses melalui adaptor |
| Lampiran tiket | Penyimpanan privat Laravel | Volume privat yang hanya diakses aplikasi |

Gunakan direktori aplikasi Laravel tersendiri sebagai saudara `OpenWA-main`. Di Windows, Laravel mengakses OpenWA dari `http://127.0.0.1:2785` selama pemetaan port default dipakai. Container OpenWA mengakses server Laravel melalui `http://host.docker.internal:<port>/api/webhook/whatsapp`. Server Laravel harus mendengarkan pada antarmuka yang dapat dijangkau container. Masukkan hanya host penerima yang diperlukan ke `SSRF_ALLOWED_HOSTS` jika diblokir proteksi tujuan internal. Verifikasi HTTP dari masing-masing sisi sebelum memasangkan webhook. Di lingkungan Compose bersama, gunakan nama layanan Laravel pada jaringan internal.

## Alur permintaan

1. Daftarkan `message.received` pada sesi uji melalui `POST /api/sessions/{sessionId}/webhooks`. Ambil ID sesi aktual dari OpenWA. Simpan URL penerima dan webhook secret di konfigurasi lingkungan masing-masing.
2. `POST /api/webhook/whatsapp` memverifikasi `X-OpenWA-Signature` dalam format `sha256=<hex>` dengan HMAC-SHA256 atas byte body mentah dan perbandingan waktu konstan. Kembalikan 401 jika verifikasi gagal. Setelah valid, rute berdasarkan `event` dan deduplikasi berdasarkan `idempotencyKey` dari JSON terverifikasi serta identitas pesan sumber.
3. Adaptor menerjemahkan payload menjadi ID sesi, ID pesan, ID chat, identitas pengirim, teks dan referensi lampiran. Abaikan event yang tidak relevan dan pesan milik gateway. ID chat asli dipertahankan untuk balasan. Jika pengirim memakai `@lid`, resolusi melalui OpenWA diperlukan sebelum pencocokan nomor. ID `@lid` yang tidak terpetakan tidak diperlakukan sebagai nomor telepon.
4. Validasi nomor pegawai aktif, template, NIP, lalu lampiran opsional sesuai [PRD](PRD.md). Jika media tidak disertakan dalam payload tetapi tersedia pada OpenWA, ambil lewat `GET /api/sessions/{sessionId}/messages/{chatId}/{messageId}/media`. Uji kedua jalur memakai PDF uji karena batas inline webhook dan batas file kelayakan tiket berbeda. Validasi ukuran dan tipe aktual, simpan privat dengan nama acak, dan bersihkan file staging bila transaksi gagal.
5. Catat hasil dan simpan tiket, metadata lampiran, riwayat pertama dan baris notifikasi `pending` secara atomik. Jawab 2xx sesudah penyimpanan berhasil atau pesan selesai diproses tanpa perlu tiket. Kegagalan sementara sebelum commit memakai respons 5xx agar OpenWA bisa mengulang. Riwayat permintaan yang gagal tidak mengunci ID pesan untuk percobaan yang sah.

## Dashboard dan notifikasi

- Rute dashboard `/dashboard`, `/tickets`, dan `/tickets/{id}` memakai login. Terapkan kebijakan Laravel untuk `POST /tickets/{id}/assign` (Admin) dan `PATCH /tickets/{id}/status` (Admin atau petugas pemilik tugas). Validasi akses lampiran di server dan lindungi rute web yang mengubah data dengan CSRF. Pengelolaan akun, pegawai, dan laporan khusus Admin.
- Tiap perubahan sah menulis riwayat dan notifikasi `pending` dalam transaksi. Jadwalkan job setelah commit. Worker menerima ID notifikasi, menghindari pengiriman ulang untuk catatan `sent`, dan menggunakan kunci idempoten pengiriman yang stabil jika didukung oleh API. Sediakan pemulihan untuk notifikasi pending yang belum masuk antrean sewaktu proses terhenti.
- Adaptor outbound memanggil `POST /api/sessions/{sessionId}/messages/send-text` dengan `chatId` dan `text` memakai `X-API-Key`. Catat jumlah percobaan, lakukan retry dengan jeda meningkat, dan catat `failed` setelah batas percobaan. `sent` berarti gateway menerima pengiriman sesuai respons sukses. Bukti pesan sampai ke ponsel dicatat terpisah saat pengujian. Endpoint ACK ditunda sampai ada kebutuhan dan kontrak yang terverifikasi.
- Adaptor menangani detail OpenWA agar logika tiket dapat dipakai ulang dengan gateway lain. Simpan kunci API dan webhook secret di env lokal. Jangan simpan kredensial atau payload sensitif dalam log aplikasi. Batasi akses lampiran serta log audit.

Kontrak acuan: Swagger lokal OpenWA v0.32.1 (`/api/docs`) dan [panduan tanda tangan webhook](https://github.com/rmyndharis/OpenWA/blob/main/docs/examples/webhook-signature-verification.md). Lihat [PRD](PRD.md), [Database](DATABASE.md), dan [Progres](PROGRESS.md).
