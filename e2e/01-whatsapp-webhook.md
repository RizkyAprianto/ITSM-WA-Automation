# 01 — WhatsApp dan webhook

**Prasyarat:** ENV-01 dan ENV-03 lulus, sesi WhatsApp uji serta penerima Laravel tersedia. Gunakan `POST /api/webhook/whatsapp`, event `message.received` dan secret uji. Hasil awal **Belum diuji**.

| ID | Langkah | Lulus jika | Cek jika gagal |
| --- | --- | --- | --- |
| WA-01 | Cek sesi di dashboard OpenWA, kirim pesan dari nomor uji lain | Sesi READY dan pesan masuk terlihat di Obrolan | Cek QR, status sesi, log OpenWA dan nomor tujuan |
| WA-02 | Kirim template yang sah dari nomor uji. Cari delivery dan catatan penerimaan Laravel | OpenWA mengirim event, Laravel mencatat verifikasi berhasil, delivery mendapat 2xx | Tidak ada delivery: cek subscription. Tidak sampai Laravel: cek URL, port, `host.docker.internal`, dan host allowlist. Sampai tetapi 401: cek secret dan byte body mentah |
| WA-03 | Kirim ulang contoh request ke receiver uji dengan signature hilang, lalu signature salah | Kedua request mendapat 401 dan tidak membuat tiket atau mengantrekan balasan | Cek verifikasi raw body sebelum parsing dan perbandingan signature |
| WA-04 | Kirim percakapan biasa tanpa template. Gunakan fixture event lain yang valid pada lingkungan uji | Tidak terbentuk tiket atau balasan pengajuan | Cek pemilihan event dan deteksi calon template |

Redaksi signature, payload, dan identitas sebelum membagikan bukti. Rujuk [ARCHITECTURE.md](../Plan/ARCHITECTURE.md).
