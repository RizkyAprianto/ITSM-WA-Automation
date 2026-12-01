# 02 — Tiket dan lampiran

**Prasyarat:** WA-02 lulus dan pegawai uji aktif tersedia. Pakai contoh template dari [PRD.md](../Plan/PRD.md), dengan NIP dan nomor yang cocok dengan seed lokal. Semua kasus **Belum diuji**.

| ID | Langkah | Lulus jika | Cek jika gagal |
| --- | --- | --- | --- |
| IN-01 | Kirim template valid tanpa file. Ulangi dengan pesan baru yang diawali REQUEST | Setiap pesan membuat tepat satu tiket Baru bernomor unik dan riwayat awal | Cek parser label, pencocokan pegawai, transaksi dan penomoran |
| IN-02 | Kirim dari nomor tak terdaftar, pegawai nonaktif, lalu nomor terdaftar dengan NIP keliru | Tidak ada tiket. Alasan dicatat dan balasan dibatasi | Cek normalisasi nomor, pemetaan @lid dan validasi pegawai aktif |
| IN-03 | Kosongkan Divisi/Cabang, uji IPv4 salah, lalu uji Keperluan 9, 10, 1.000 dan 1.001 karakter | Field wajib dan IP salah ditolak, hanya panjang 10 dan 1.000 diterima | Cek parser dan aturan validasi di backend |
| IN-04 | Kirim file sah dengan caption template. Uji contoh media inline dan contoh yang perlu diambil lewat API | Metadata dan file privat tersimpan serta unduhan pengguna berwenang berhasil | Cek batas payload, ID media, penyimpanan OpenWA dan hak akses Laravel |
| IN-05 | Siapkan fixture PDF valid tepat 5.000.000 byte, lalu 5.000.001 byte dan tipe yang tidak didukung | Ukuran tepat batas diterima. Dua lainnya tidak membuat tiket atau meninggalkan file | Cek ukuran aktual, deteksi MIME dan pembersihan staging |
| IN-06 | Replay event sah yang sama secara berurutan dan bersamaan dengan ID asli | Satu tiket, satu konfirmasi dan satu riwayat awal. Percobaan ulang terlihat sebagai duplikat | Cek unique constraint, klaim delivery, transaksi dan antrean |
