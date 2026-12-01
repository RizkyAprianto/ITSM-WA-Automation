# PROGRESS_2 — Sprint 2 Helpdesk CISO

## 2.1 — Login, dashboard dan daftar tiket

**Status: Lulus pada 1 Desember 2026.** Perubahan dipasang dan diuji dari folder Laravel aktif. Sprint ini memanfaatkan tabel pengguna dan tiket dari Sprint 1.

| Skenario | Hasil aktual |
| --- | --- |
| UI-01 — Autentikasi | Pengunjung anonim diarahkan ke login. Kata sandi keliru dan akun nonaktif ditolak. Kedua role aktif berhasil masuk dan keluar. Setelah logout, daftar kembali meminta login. POST login tanpa token CSRF menghasilkan HTTP 419, dan percobaan login berulang dibatasi |
| UI-02 — Dashboard | Admin dan Petugas dapat melihat lima status, lima tiket terbaru, serta tautan ringkasan ke daftar yang sudah terfilter. Ringkasan menunjukkan nol pada status yang kosong |
| UI-02 — Daftar tiket | Pencarian nomor dan nama pelapor tidak peka huruf besar atau kecil. Filter status, kategori, dan petugas bisa digabung. Uji 17 hasil menghasilkan dua halaman dan query string tetap terbawa. Hasil kosong menampilkan opsi hapus filter |
| Hak akses tahap 2.1 | Sesi akun yang dinonaktifkan tidak bisa membuka daftar. Admin dan Petugas mempunyai akses baca sesuai PRD |
| Bagian UI-05 yang tersedia | Login, dashboard, dan daftar diperiksa pada lebar 1.440, 1.024, 768, dan 375 px. Fokus keyboard terlihat. Pada layar sempit, scroll horizontal terbatas pada tabel |
| Waktu masuk | Stamp tiket lama disesuaikan dari waktu aplikasi ke WIB. Tes regresi memverifikasi bahwa 12.34 UTC tampil sebagai 19.34 WIB |

Suite Laravel dengan PostgreSQL Laragon lulus **8 tes dan 150 assertions**. Uji HTTP memakai skema PostgreSQL terisolasi dengan sesi cookie dan data fiktif. Pemeriksaan layout dilakukan di browser. Pengujian detail dan akses lampiran mengikuti tugas 2.2. Pengujian disposisi dan siklus status mengikuti tugas 2.3–2.4.

### Masuk ke dashboard lokal

Buka `http://localhost:8790/login` ketika receiver Laravel lokal berjalan. Akun seed lokal tersedia untuk Admin dan Petugas. Atur kata sandi masing-masing secara interaktif dari direktori Laravel, memakai PHP Laragon yang memuat `pdo_pgsql`:

```text
php artisan itsm:password admin-ciso@example.test
php artisan itsm:password petugas-ciso@example.test
```

Kata sandi akun seed tetap sampai diatur melalui perintah tersebut. Aset logo berasal dari gambar Bank Jatim yang disediakan untuk proyek.

Acuan [DESIGN.md](DESIGN.md), [PLAN.md](PLAN.md), dan [uji dashboard dan hak akses](../e2e/03-dashboard-hak-akses.md).


## 2.2 — Detail tiket dan lampiran privat

**Status: Lulus pada 1 Desember 2026.** Migrasi menambahkan kolom `tickets.solusi` yang menerima nilai kosong untuk tiket lama. Detail menampilkan data pengajuan, status, kategori, petugas, solusi, lampiran, serta riwayat terbaru dengan aktor dan waktu WIB.

| Skenario | Hasil aktual |
| --- | --- |
| UI-02 — Detail dan navigasi kembali | Klik nomor tiket dari dashboard atau daftar membuka detail. Tautan kembali dari daftar mempertahankan pencarian, status, kategori, petugas, dan nomor halaman. Hint tampil saat solusi, lampiran, atau riwayat kosong |
| UI-04 — Akses sah | Admin dan Petugas aktif dapat melihat PDF atau gambar yang didukung serta mengunduh lampiran. Dokumen yang tidak mendukung pratinjau tetap bisa diunduh |
| UI-04 — Akses ditolak | Sesi anonim dialihkan ke login. Akun nonaktif memperoleh HTTP 403. ID lampiran dari tiket lain, file yang hilang, dan pratinjau jenis yang tidak didukung memperoleh HTTP 404. Rute penyimpanan publik menolak akses |
| HTTP dari proyek aktif | PDF pada `CISO-20261201-0003` bisa dipratinjau dan diunduh dengan HTTP 200. Kedua respons memuat PDF identik berukuran 13.108 byte. Request rentang untuk pratinjau memperoleh HTTP 206. Tautan PDF yang sama dari sesi anonim mengarah ke login |

Suite Laravel dengan PostgreSQL Laragon lulus **10 tes dan 221 assertions**. Pengisian atau perubahan solusi mengikuti tugas transisi status.

## 2.3 — Klasifikasi dan disposisi tiket

**Status: Lulus pada 1 Desember 2026.** Admin memilih kategori layanan dan Petugas CISO aktif dari panel Penanganan pada detail tiket Baru. Setelah disimpan, status berubah menjadi Ditugaskan. Tautan kembali mempertahankan filter daftar.

| Skenario | Hasil aktual |
| --- | --- |
| FLOW-01 — Admin menugaskan | Admin memilih Akses WiFi dan Petugas aktif. Kategori, petugas, waktu penugasan, dan status Ditugaskan tersimpan. Waktu respons pertama dicatat pada tahap penanganan berikutnya |
| UI-03 — Hak akses Petugas | Form disposisi tidak tersedia bagi Petugas. POST langsung dari sesi Petugas menerima HTTP 403 dan tidak mengubah tiket, riwayat, atau antrean |
| Validasi dan CSRF | Kategori kosong atau tidak terdaftar serta ID akun nonaktif, Admin, atau tidak ditemukan ditolak dengan HTTP 422 dalam uji JSON. POST tanpa token CSRF menerima HTTP 419 |
| Pengulangan disposisi | POST ulang menerima HTTP 409. Kategori dan petugas tetap, dengan satu riwayat Baru → Ditugaskan atas nama Admin dan satu notifikasi status pending |

Uji HTTP memakai dua sesi autentikasi dan skema PostgreSQL terisolasi. Suite Laravel aktif lulus **12 tes dan 267 assertions**. Pengujian memastikan notifikasi masuk antrean. Pengiriman notifikasi status melalui OpenWA mengikuti Sprint 3.1.

## 2.4 — Siklus status, solusi, dan penutupan tiket

**Status: Lulus pada 1 Desember 2026.** Admin dan Petugas CISO aktif yang ditugaskan dapat menjalankan transisi Ditugaskan → Diproses → Selesai → Ditutup. Tiket Selesai dapat dibuka kembali ke Diproses dengan alasan. Solusi sebelumnya tetap tercatat di riwayat. Status Ditutup bersifat final.

| Skenario | Hasil aktual |
| --- | --- |
| FLOW-02 — Mulai dan selesaikan | Petugas yang ditugaskan memulai proses dan waktu respons pertama terisi. Solusi kosong ditolak dengan HTTP 422. Solusi yang sah mengubah status ke Selesai serta mencatat waktu penyelesaian |
| FLOW-03 — Buka kembali dan tutup | Alasan kosong ditolak dengan HTTP 422. Admin membuka kembali tiket dengan alasan yang tercatat. Waktu respons pertama tetap, dan waktu penyelesaian terisi lagi setelah solusi baru disimpan. Penutupan tanpa konfirmasi ditolak dengan HTTP 422. Setelah konfirmasi, tiket berstatus Ditutup dan waktu penutupan terisi |
| UI-03 dan FLOW-04 — Akses dan transisi tidak sah | Petugas lain ditolak dengan HTTP 403, dan kontrol status tidak tampil untuk akun tersebut. Penutupan dari Baru, lompatan dari Ditugaskan ke Selesai, dan pembukaan kembali dari Ditutup ditolak dengan HTTP 409 |
| UI-05 — Dialog penutupan | Dialog dapat dibuka dengan Enter. Fokus masuk ke Batal. Escape atau Batal menutup dialog dan mengembalikan fokus ke tombol Tutup tiket |
| Data dan antrean | Uji HTTP terisolasi menghasilkan enam riwayat dan enam notifikasi status pending untuk enam perubahan sah termasuk disposisi. Percobaan yang ditolak tidak menambah riwayat atau notifikasi |

Suite Laravel aktif lulus **14 tes dan 335 assertions**. Uji HTTP memakai skema PostgreSQL terisolasi dan akun fiktif. Pengiriman notifikasi status melalui OpenWA mengikuti Sprint 3.1.
