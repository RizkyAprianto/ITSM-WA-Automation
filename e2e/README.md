# Uji end-to-end Helpdesk CISO

Skenario manual untuk development lokal. Jalankan pemeriksaan dasar, file fitur yang berubah, lalu smoke test alur lengkap bila perubahan menyentuh lintas komponen. Gunakan nomor WhatsApp, akun, database, dan lampiran khusus uji. Tes yang membuat tiket atau mengirim pesan dijalankan di lingkungan uji.

| File | Kapan dijalankan |
| --- | --- |
| [00 — Kesiapan lokal](00-kesiapan-lokal.md) | Mulai dari sini. Bagian OpenWA, PostgreSQL dan FigCraft bisa dicek sesuai komponen yang tersedia |
| [01 — WhatsApp dan webhook](01-whatsapp-webhook.md) | Sesi, jaringan, HMAC atau pemrosesan event berubah |
| [02 — Tiket dan lampiran](02-tiket-lampiran.md) | Parser, validasi, penomoran, deduplikasi atau penyimpanan berubah |
| [03 — Dashboard dan hak akses](03-dashboard-hak-akses.md) | Login, layar, filter, peran atau akses berkas berubah |
| [04 — Siklus tiket](04-siklus-tiket.md) | Disposisi, status, solusi, riwayat atau waktu penanganan berubah |
| [05 — Notifikasi dan retry](05-notifikasi-retry.md) | Worker, adaptor kirim, retry, atau log berubah |
| [06 — Laporan dan regresi](06-laporan-regresi.md) | Rekap/ekspor berubah atau sebelum demo dan rilis uji |

## Cara mencatat hasil

1. Mulai dengan **Belum diuji**. Jika dependensi belum siap, tandai **Terblokir** beserta penyebab. Gunakan **Lulus** jika semua hasil pada kasus cocok. Gunakan **Gagal** bila ada selisih.
2. Catat kasus pertama yang gagal berikut langkah dan hasil aktual. Lanjutkan kasus independen, lalu ulangi kasus gagal dan smoke test terkait setelah perbaikan.
3. Pakai format `Waktu WIB | versi | ID kasus | status | hasil aktual | bukti | dugaan komponen`. Bukti bisa berupa kode HTTP, ID tiket uji, status worker, atau cuplikan log yang sudah disamarkan.
4. Saat menambah fitur, buat satu file Markdown baru atau tambah kasus pada file fitur terkait. Daftarkan di indeks, sertakan jalur normal, satu kegagalan, pemeriksaan dampak pada data, dan titik diagnosis. Pindahkan ringkasan hasil ke [PROGRESS.md](../Plan/PROGRESS.md).

Markdown ini menjadi runbook uji manual. Hasil muncul saat skenario dijalankan. Lihat [PLAN.md](../Plan/PLAN.md) untuk urutan sprint dan [PRD.md](../Plan/PRD.md) untuk aturan bisnis.
