# 04 — Disposisi dan siklus tiket

**Prasyarat:** UI-01 dan UI-03 lulus. Gunakan tiket Baru dari nomor uji. Status awal **Belum diuji**.

| ID | Langkah | Lulus jika | Cek jika gagal |
| --- | --- | --- | --- |
| FLOW-01 | Admin pilih Pembukaan akses WiFi, pilih Petugas aktif, lalu tugaskan | Status Ditugaskan, kategori/petugas tersimpan dan riwayat tercatat | Cek validasi kategori, peran Admin dan transaksi |
| FLOW-02 | Petugas yang ditugaskan mulai proses, coba selesai tanpa solusi, lalu simpan solusi | Diproses mencatat waktu respons pertama. Solusi kosong ditolak. Solusi sah mengubah status menjadi Selesai | Cek assignee, guard transisi, waktu dan validasi solusi |
| FLOW-03 | Buka kembali tiket Selesai dengan alasan. Selesaikan ulang dan konfirmasi penutupan | Alasan tercatat, waktu respons pertama tetap, lalu tiket Ditutup | Cek riwayat dan aturan timestamp |
| FLOW-04 | Coba tutup tiket Baru dan ubah tiket yang sudah Ditutup | Server menolak, tanpa tambahan riwayat dan notifikasi | Cek aturan transisi server, state terakhir dan integritas transaksi |
