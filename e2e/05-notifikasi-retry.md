# 05 — Notifikasi dan retry

**Prasyarat:** worker Laravel berjalan, OpenWA READY, API key uji valid, target adalah nomor uji. Status awal **Belum diuji**.

| ID | Langkah | Lulus jika | Cek jika gagal |
| --- | --- | --- | --- |
| NOT-01 | Jalankan pembuatan tiket, disposisi, proses, selesai, buka kembali, selesai ulang dan tutup | Tiap peristiwa sah menghasilkan satu notifikasi. ID tiket dan status di pesan sesuai | Jika pending terus, cek worker dan queue. Jika gagal, cek respons OpenWA, sesi, key dan chatId |
| NOT-02 | Pada lingkungan uji, buat kegagalan sementara adaptor dengan konfigurasi tujuan uji yang tak dapat dijangkau. Ubah status, amati retry, pulihkan tujuan | Tiket dan riwayat tersimpan. Percobaan tercatat dan notifikasi berhasil setelah tujuan pulih dalam jendela retry | Cek klasifikasi error, backoff, konfigurasi worker dan waktu restart |
| NOT-03 | Pertahankan kegagalan pada tujuan uji sampai batas percobaan | Log berakhir failed, attempts sesuai konfigurasi, dan worker tidak terus mencoba | Cek batas retry, failed jobs dan penanganan timeout |
| NOT-04 | Bandingkan sent_at dengan waktu pesan terlihat di ponsel uji | Catatan membedakan respons sukses gateway dari penerimaan di ponsel | Cek status API, obrolan tujuan dan nomor uji |

## Pengujian Sprint 1.5

Jalankan dari direktori Laravel. Atur `OPENWA_API_KEY` untuk proses uji dan pilih tiket dari nomor pengujian yang sudah diverifikasi.

```powershell
php artisan itsm:whatsapp-worker --once --ticket=CISO-20261201-0001 --ticket=CISO-20261201-0002
```

- Jalankan dua worker bersamaan ketika konfirmasi masih pending. PostgreSQL harus mencatat satu row `sent` untuk setiap tiket. Cocokkan `gateway_message_id` dengan ID di OpenWA dan verifikasi nomor tiket, status Baru, dan penerima pada riwayat pesan.
- Jalankan kembali perintah yang sama. Worker harus melaporkan nol notifikasi. Hitung pesan keluar untuk setiap nomor tiket. Masing-masing harus tetap satu.
- Dalam skema uji, simulasikan HTTP 503 lalu HTTP 201. Percobaan kedua harus memakai kunci yang sama. Setelah empat percobaan, worker harus berhenti mencoba dan menandai notifikasi `failed`. Jika OpenWA melaporkan hasil tidak pasti, periksa obrolan sebelum tindakan manual.
- Kirim dua formulir tidak valid dari nomor uji tak terdaftar dalam 10 menit. Hasil yang diharapkan adalah nol tiket dan satu balasan umum.

Pada 1 Desember 2026, kedua konfirmasi asli berstatus `read` di OpenWA dan tetap satu pesan per tiket setelah worker dijalankan ulang. Retry dan pembatasan balasan diverifikasi pada skema PostgreSQL terisolasi. Skenario notifikasi siklus tiket penuh pada tabel di atas mengikuti sprint terkait.
