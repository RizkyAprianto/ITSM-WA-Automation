# PLAN — Implementasi Helpdesk CISO Bank Jatim

**Mulai dari Sprint 1, tugas 1.1: pastikan PostgreSQL lokal bisa menerima koneksi.** Setelah itu, hubungkan Laravel ke database dan cek sesi OpenWA. Target pertama adalah satu pesan WhatsApp uji menghasilkan satu tiket **Baru** dan pengirim menerima nomor tiket.

Pembagian empat sprint mengikuti Product Backlog proposal §3.6, Tabel 3.9–3.10. Nama tugas di bawah dipakai untuk mencatat progres. Gunakan [PROGRESS.md](PROGRESS.md) untuk memperbarui status, kendala, dan bukti pekerjaan. Semua checklist di dokumen ini adalah rencana kerja.

## Sprint 1 (P3) — WhatsApp menjadi tiket

**Backlog:** PB-01–PB-05 (Must). **Hasil:** pengajuan yang sah membuat satu tiket Baru dan mengirim konfirmasi bernomor.

- [ ] **1.1 — PostgreSQL lokal.** Cek ulang port 5432. Pada pengecekan terakhir HeidiSQL mendapat `Connection refused`. Jika masih terjadi, siapkan dan jalankan PostgreSQL di Laragon, lalu uji login dengan akun khusus ke database ITSM.
- [ ] **1.2 — Fondasi Laravel.** Inisialisasi aplikasi di direktori sejajar dengan `OpenWA-main`. Siapkan konfigurasi lokal, migrasi tabel yang dipakai alur masuk, dan seed pegawai aktif dengan nomor uji. Pastikan migrasi berhasil di PostgreSQL. OpenWA tetap di Docker dengan SQLite.
- [ ] **1.3 — Sesi dan konektivitas.** Bisa dikerjakan paralel dengan 1.1–1.2. Pastikan sesi WhatsApp uji `READY`, cek koneksi Laravel → OpenWA, dan uji OpenWA → receiver Laravel. Daftarkan webhook `message.received` saat endpoint siap, lalu ambil contoh payload teks dan lampiran yang sudah disamarkan.
- [ ] **1.4 — Validasi dan pembuatan tiket.** Implementasikan adaptor OpenWA, verifikasi HMAC dari body mentah, pencocokan nomor pengirim dan NIP pegawai aktif, validasi template, serta penyimpanan lampiran privat sesuai PRD. Simpan tiket, riwayat dan notifikasi pending dalam transaksi. Gunakan constraint untuk mencegah tiket ganda, termasuk saat dua delivery masuk bersamaan.
- [ ] **1.5 — Konfirmasi melalui WhatsApp.** Jalankan worker Laravel dengan PostgreSQL untuk mengirim konfirmasi berisi nomor tiket melalui adaptor. Cakupan pengiriman pada sprint ini adalah konfirmasi dan balasan validasi sesuai PRD.

**Selesai kalau:** pesan sah dengan atau tanpa lampiran menghasilkan satu tiket dan satu konfirmasi. Pengiriman ulang tidak menggandakan keduanya. HMAC tidak valid, template salah, NIP tidak cocok, dan lampiran di luar aturan tidak menghasilkan tiket. Bukti minimum berupa hasil black-box, nomor tiket uji dan konfirmasi yang diterima.

## Sprint 2 (P4) — Dashboard dan penanganan tiket

**Backlog:** PB-06–PB-09 (Must), PB-10 (Should). **Hasil:** Admin dan Petugas menangani tiket sesuai kewenangan.

- [ ] **2.1 — Login dan daftar.** Tambahkan autentikasi akun internal, ringkasan status, pencarian dan filter tiket dengan Laravel Blade.
- [ ] **2.2 — Detail dan lampiran.** Tampilkan data permintaan, lampiran privat, solusi dan urutan riwayat. Terapkan pemeriksaan akses di server.
- [ ] **2.3 — Klasifikasi dan disposisi.** Admin memilih kategori layanan dan petugas aktif melalui detail tiket.
- [ ] **2.4 — Siklus status.** Terapkan Baru → Ditugaskan → Diproses → Selesai → Ditutup dan jalur Selesai → Diproses. Wajibkan solusi saat penyelesaian dan alasan saat dibuka kembali. Catat aktor dan waktu setiap perubahan.
- [ ] **2.5 — Pengelolaan data master (Should).** Tambahkan halaman Admin untuk pegawai dan akun internal. Gunakan seed fiktif untuk pengujian sampai halaman ini selesai.

**Selesai kalau:** Admin bisa mendisposisikan tiket, petugas yang ditugaskan bisa memproses hingga ditutup, dan percobaan petugas lain atau transisi yang keliru ditolak server. Catat hasil black-box dan review layar berdasarkan [DESIGN.md](DESIGN.md).

## Sprint 3 (P5) — Notifikasi status dan ketahanan antrean

**Backlog:** PB-11–PB-13 (Must). **Hasil:** perubahan status punya notifikasi yang dapat ditelusuri dan diukur.

- [ ] **3.1 — Notifikasi perubahan status.** Perluas worker Sprint 1 untuk setiap perubahan status yang sah, termasuk pembukaan kembali dan penutupan. Antrekan satu notifikasi per riwayat setelah transaksi commit.
- [ ] **3.2 — Retry dan pemulihan.** Catat status pending, sent atau failed dan jumlah percobaan. Ulangi kegagalan sementara dengan jeda, hentikan saat batas tercapai, dan pulihkan catatan pending yang belum masuk antrean.
- [ ] **3.3 — Pencatatan waktu.** Rekam T0–T3 dan N0–N1 sesuai [DATABASE.md](DATABASE.md). Pisahkan keberhasilan yang dilaporkan gateway dari bukti pesan diterima di ponsel.

**Selesai kalau:** setiap perubahan sah membuat satu catatan notifikasi. Skenario gateway terputus menunjukkan retry tercatat dan pengiriman kembali berjalan setelah koneksi pulih. Kegagalan permanen berakhir di `failed`. Data waktu siap diukur pada uji coba.

## Sprint 4 (P6) — Pelaporan dan uji menyeluruh

**Backlog:** PB-16 (Must), PB-14 (Should), PB-15 (Could). **Hasil:** versi uji terverifikasi dan temuan terdokumentasi.

- [ ] **4.1 — Black-box dan ketahanan gateway (Must).** Uji alur nyata dari WhatsApp sampai Ditutup, replay webhook, restart Laravel/OpenWA, lonjakan pesan, lampiran, dan kontrol akses. Perbaiki temuan yang menghalangi alur utama, lalu uji ulang.
- [ ] **4.2 — Rekap Admin (Should).** Tampilkan jumlah tiket per status, waktu respons dan penyelesaian, serta cakupan sampel pengukuran.
- [ ] **4.3 — Ekspor laporan (Could).** Kerjakan jika target Must tercapai dan waktu tersedia. Verifikasi isi ekspor terhadap filter rekap.

**Selesai kalau:** skenario Must lulus atau hambatan yang tersisa dicatat sebelum uji coba. Sertakan bukti versi yang diuji, hasil aktual, temuan, dan hasil uji ulang pada [PROGRESS.md](PROGRESS.md).

## Setelah Sprint 4 — Uji coba

Jalankan UAT dan pengukuran sesuai proposal. Rekam waktu respons, waktu penyelesaian, dan latensi notifikasi dari data uji aktual. Catat uji kegunaan prototipe dan hasil implementasi masing-masing berdasarkan bukti yang tersedia.

Rujukan kerja: [PRD](PRD.md), [Arsitektur](ARCHITECTURE.md), [Database](DATABASE.md), [Desain](DESIGN.md), dan [Panduan agen](AGENT.md).
