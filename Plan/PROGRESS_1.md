# Progres Sprint 1 — WhatsApp menjadi tiket

## 1.1 — PostgreSQL lokal

**Status: Selesai.** ENV-02 lulus. PostgreSQL Laragon 18.2 menerima koneksi TCP, dan akun khusus aplikasi berhasil mengakses database ITSM.

| Waktu (WIB) | Kasus | Pemeriksaan | Hasil aktual |
| --- | --- | --- | --- |
| 29 November 2026, 12.13 | ENV-02 | Proses PostgreSQL di Laragon | Proses `postgres.exe` berjalan dari direktori Laragon |
| 29 November 2026, 12.13 | ENV-02 | `Test-NetConnection 127.0.0.1 -Port 5432 -InformationLevel Quiet` | `True` |
| 29 November 2026, 12.13 | ENV-02 | `pg_isready -h 127.0.0.1 -p 5432 -t 4` | `accepting connections` |
| 29 November 2026, 12.13 | ENV-02 | Login TCP dan SELECT melalui `psql` | PostgreSQL 18.2, database `postgres`, role `postgres`, port 5432 |
| 29 November 2026, 12.17 | ENV-02 | Login TCP ke `itsm_helpdesk` dengan `itsm_app` | Query mengembalikan database `itsm_helpdesk`, akun `itsm_app`, dan port 5432 |
| 29 November 2026, 12.17 | ENV-02 | Hak migrasi | Akun pemilik database berhasil membuat tabel uji di skema `public`. Transaksi di-rollback |
| 29 November 2026, 12.17 | ENV-02 | Hak akun dan autentikasi | Akun memiliki verifier password SCRAM dan tidak memiliki hak superuser, CREATEDB, atau CREATEROLE. Konfigurasi loopback Laragon memakai `trust`, sehingga server tidak memeriksa password pada uji lokal ini |

`psql` dipakai untuk uji koneksi, query dan hak migrasi. Untuk tugas 1.2, gunakan `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=itsm_helpdesk`, dan `DB_USERNAME=itsm_app`. Password disimpan terenkripsi untuk akun Windows yang membuatnya pada file lokal `.itsm-db-credential.xml` di root proyek melalui PowerShell `Export-Clixml`. Jangan commit file kredensial itu.

## 1.2 — Fondasi Laravel

**Status: Selesai.** ENV-03 lulus pada 29 November 2026 pukul 12.23 WIB. Aplikasi berada di [Laravel-ITSM](../Laravel-ITSM), sejajar dengan `OpenWA-main`. Laravel Framework 13.44.1 memakai PHP Laragon 8.3.30.

| Pemeriksaan | Hasil aktual |
| --- | --- |
| Koneksi PostgreSQL | `pgsql` di `127.0.0.1:5432`, database `itsm_helpdesk`, role `itsm_app` |
| `php artisan migrate --seed --no-interaction` | Empat migrasi berhasil, termasuk ketujuh tabel domain dan tabel pendukung sesi, cache dan antrean |
| ENV-03, `php artisan migrate:status --no-interaction` | Empat migrasi berstatus `Ran`, tanpa migrasi pending |
| Pemeriksaan seed | Satu pegawai fiktif aktif (Budi Santoso, NIP `20121040`), satu Admin CISO dan satu Petugas CISO. Belum ada tiket |
| `php artisan db:seed --no-interaction` diulang | Seeder berhasil tanpa menggandakan akun atau mengubah hash akun yang sudah ada |

Nomor pegawai seed adalah placeholder fiktif. Ganti dengan nomor pelapor khusus pengujian saat menyiapkan skenario WhatsApp. Akun internal seed memakai password acak. Penyiapan kredensial demo dan layar login masuk Sprint 2. `DB_PASSWORD` lokal kosong karena PostgreSQL Laragon memakai autentikasi loopback `trust`. Kredensial terenkripsi dari tugas 1.1 tetap tersedia jika konfigurasi autentikasi diubah.

## 1.3 — Sesi WhatsApp dan konektivitas webhook

**Status: Selesai.** Koneksi dua arah, probe OpenWA, dan simulasi lulus pada 29 November 2026. Uji end-to-end `message.received` untuk teks dan lampiran WhatsApp asli lulus pada 1 Desember 2026.

| Kasus | Hasil aktual |
| --- | --- |
| WA-01 — Sesi OpenWA | `admin-helpdesk` berstatus `ready` dan `engineLoaded=true` setelah penerapan konfigurasi Docker dan start sesi |
| Laravel → OpenWA | Laravel HTTP client memanggil `GET /api/sessions` di `127.0.0.1:2785` dengan API key, mendapat HTTP 200 |
| OpenWA → Laravel | Dari dalam container `openwa-api`, `GET http://host.docker.internal:8785/up` mendapat HTTP 200 |
| Probe webhook OpenWA | Webhook `message.received` terdaftar untuk `admin-helpdesk`. Probe bawaan menghasilkan event `test` yang diterima Laravel dengan HMAC valid |
| WA-03 — HMAC negatif | Request tanpa signature dan request dengan signature salah masing-masing mendapat HTTP 401 |
| Simulasi teks | POST bertanda tangan dari container ke Laravel mendapat HTTP 200. ID pesan, ID chat dan kunci delivery terdeteksi, media kosong |
| Simulasi lampiran | POST bertanda tangan dari container ke Laravel mendapat HTTP 200. Metadata media dan data inline PNG terdeteksi |
| WA-02 — Teks asli | Lulus pada 1 Desember 2026 pukul 11.39.26 WIB. `ITSM-ENV13-TEXT` diterima sebagai `message.received`, `simulated=false`, HMAC valid, dan tanpa media |
| WA-02 — Lampiran asli | Lulus pada 1 Desember 2026 pukul 11.43.33 WIB. Pesan dengan caption `ITSM-ENV13-FILE` diterima sebagai `message.received`, `simulated=false`, HMAC valid, `media_present=true`, `media_inline=true` dan `media_omitted=false` |

Receiver lokal berjalan di port `8785` pada `POST /api/webhook/whatsapp`. Filter webhook membatasi event ke pesan dengan penanda `itsm-env13`. Allowlist SSRF OpenWA memuat `host.docker.internal`. Probe mencatat ringkasan tipe dan keberadaan field tanpa menyimpan isi pesan, nomor pengirim, atau berkas lampiran. Validasi bisnis dan pembuatan tiket dikerjakan pada tugas 1.4.

Bukti kedua kiriman ada di `Laravel-ITSM/storage/logs/laravel.log` pada catatan `openwa_probe`. ID pesan, ID chat, dan kunci delivery terdeteksi pada keduanya. Waktu di log adalah UTC dan waktu pada tabel dikonversi ke WIB. Tugas 1.4 memakai hasil ini sebagai dasar untuk validasi pengirim, parsing template, penyimpanan lampiran privat, dan pembuatan tiket.

## 1.4 — Validasi pengajuan dan pembuatan tiket

**Status: Lulus pada 1 Desember 2026.** Suite Laravel lulus dengan **5 tes dan 79 assertions**. Tiga tes webhook menjalankan request bertanda tangan melalui routing Laravel, memakai PostgreSQL Laragon dengan transaksi yang di-rollback, file fixture pada disk khusus tes, dan respons OpenWA tiruan untuk lookup nomor dan pengambilan media. Pengujian lanjutan mencakup teks dan PDF asli serta replay paralel.

| Kasus | Hasil aktual |
| --- | --- |
| WA-03 / WA-04 | Signature kosong/salah menghasilkan HTTP 401. Obrolan biasa dan event lain diabaikan |
| IN-01–IN-03 | Template dengan/tanpa REQUEST membuat tiket Baru. Nomor asing/nonaktif, @lid tanpa pemetaan, NIP keliru, label ganda, unit kosong, IPv4 tidak valid dan panjang keperluan di luar batas ditangani sesuai aturan |
| IN-04–IN-05 | Media inline dan media omitted yang diambil melalui respons OpenWA tiruan tersimpan di disk privat. URL publik ditolak. Batas tepat 5.000.000 byte diterima, berkas lebih besar dan MIME palsu ditolak |
| IN-06 | Replay berurutan lulus. Pada replay paralel, dua request identik menunggu lock yang sama di PostgreSQL. Hasilnya satu `diterima` dan satu `duplikat`, satu tiket Baru, satu riwayat awal, serta satu konfirmasi pending. Kedua audit merujuk ke tiket yang sama |
| WhatsApp asli, teks | Template dari nomor uji berakhiran `9491` membuat `CISO-20261201-0001` berstatus Baru dengan satu riwayat awal dan satu konfirmasi pending |
| WhatsApp asli, PDF | Caption berisi template lengkap. Setelah pemulihan delivery, `CISO-20261201-0002` terbentuk dengan status Baru, satu riwayat awal dan satu konfirmasi pending. PDF 13.108 byte bersifat privat. SHA-256 file identik dengan salinan OpenWA dan akses lewat URL publik mengembalikan HTTP 403. Replay delivery yang sama menghasilkan `duplikat` |

Route `POST /api/webhook/whatsapp` sekarang memverifikasi HMAC dari body mentah, membaca template dan data pegawai, serta menyimpan tiket, riwayat dan konfirmasi pending secara transaksional. Deduplikasi memakai advisory lock PostgreSQL dan constraint unik. File valid disimpan di `storage/app/ticket-attachments` melalui disk privat yang tidak dilayani sebagai URL; nama fisiknya acak. Worker pengiriman konfirmasi termasuk tugas 1.5.

Cara mengulang suite dari folder Laravel lewat PowerShell dengan PHP Laragon pada PATH:

```powershell
$env:ITSM_PG_E2E = '1'
php vendor/bin/phpunit
Remove-Item Env:ITSM_PG_E2E
```

Webhook `admin-helpdesk` memfilter pengirim uji berakhiran `9491`, yang terdaftar untuk NIP `20121040`. Receiver uji berjalan pada port `8790` dengan `OPENWA_API_KEY` di lingkungan proses PHP untuk resolusi @lid. PHP menggunakan direktori sementara yang dapat ditulis untuk buffering body request. Probe OpenWA ke receiver tersebut menghasilkan HTTP 200.

Pengiriman awal PDF asli menghasilkan HTTP 500 saat receiver belum memiliki akses tulis ke disk privat. Setelah receiver dijalankan dengan izin tulis, pengujian memproses ulang pesan asli dari riwayat OpenWA memakai ID pesan dan kunci delivery semula melalui endpoint Laravel bertanda tangan.

Acuan: [PLAN.md](PLAN.md), [PROGRESS.md](PROGRESS.md), [kesiapan lokal](../e2e/00-kesiapan-lokal.md), dan [skenario tiket/lampiran](../e2e/02-tiket-lampiran.md).

## 1.5 — Konfirmasi tiket Baru melalui WhatsApp

**Status: Lulus uji pada 1 Desember 2026.** Worker `itsm:whatsapp-worker` membaca antrean di PostgreSQL dan mengirim menggunakan sesi OpenWA sumber tiket. Mode `--once` menyelesaikan antrean yang siap lalu berhenti. Mode tanpa `--once` menunggu antrean baru. Atur `OPENWA_API_KEY` di lingkungan proses worker.

| Kasus | Hasil aktual |
| --- | --- |
| Teks asli | `CISO-20261201-0001` memiliki satu konfirmasi ke nomor uji berakhiran `9491`. OpenWA melaporkan status `read` |
| PDF asli | `CISO-20261201-0002` memiliki satu konfirmasi ke nomor uji yang sama. OpenWA melaporkan status `read` |
| Worker paralel dan dijalankan ulang | Dua worker masing-masing memproses satu notifikasi. Kedua log memiliki status `sent` dengan satu percobaan dan ID pesan OpenWA. Worker yang dijalankan ulang memproses nol notifikasi. Riwayat OpenWA berisi tepat satu pesan per tiket |
| Retry dan balasan validasi | Pada skema PostgreSQL terisolasi, HTTP 503 diikuti HTTP 201 memakai kunci idempotensi yang sama. Notifikasi yang kehabisan percobaan berakhir `failed` tanpa pengiriman tambahan. Dua pengajuan dari pengirim tak terdaftar dalam jendela 10 menit menghasilkan satu balasan umum dan nol tiket |

Migrasi kolom delivery diterapkan ke `itsm_helpdesk`. Pengujian live menjalankan worker dari workspace persiapan melalui kernel Laravel proyek. ID pesan pada kedua respons OpenWA cocok dengan ID yang tercatat di PostgreSQL.

Verifikasi dari folder Laravel aktif pada 1 Desember 2026 memakai perintah `php artisan itsm:whatsapp-worker --once` yang dibatasi ke dua tiket uji. Worker memproses nol notifikasi. Dua ID pesan OpenWA, status pengiriman, dan jumlah percobaan tetap sama setelah worker dijalankan.
Suite Laravel dari proyek aktif lulus dengan **5 tes dan 79 assertions** menggunakan penyimpanan tes terisolasi.


## 1.6 — Uji end-to-end Sprint 1

**Status: Lulus pada 1 Desember 2026.** Uji versi Laravel aktif mencakup dua request WhatsApp asli dari nomor uji berakhiran `9491`, sesi `admin-helpdesk`, receiver OpenWA pada port `8790`, PostgreSQL Laragon, dan worker `itsm:whatsapp-worker`.

| Skenario | Hasil aktual |
| --- | --- |
| Template teks asli | Tiket `CISO-20261201-0004` berstatus Baru dengan satu riwayat awal dan tanpa lampiran. OpenWA mencatat satu konfirmasi berisi nomor tiket dengan status `delivered` saat diperiksa |
| Template dengan PDF asli | Tiket `CISO-20261201-0003` berstatus Baru dengan satu riwayat awal dan satu konfirmasi berstatus `read`. PDF 13.108 byte tersimpan privat. SHA-256 cocok dengan file sumber dan URL publik mengembalikan HTTP 403 |
| Replay PDF asli dan worker ulang | Pengajuan dengan ID pesan dan kunci delivery yang sama mendapat HTTP 200 dengan hasil `duplikat`. Worker yang dijalankan ulang memproses nol notifikasi. PostgreSQL mencatat satu pengiriman per tiket dan kedua ID pesan cocok dengan riwayat OpenWA |
| Replay paralel | Dua request identik menunggu lock yang sama dalam PostgreSQL terisolasi. Satu diterima dan satu dideduplikasi. Tersimpan satu tiket, satu riwayat awal, dan satu konfirmasi pending |
| Kasus negatif | Signature kosong dan salah ditolak dengan HTTP 401. Obrolan biasa diabaikan. Template tidak lengkap, NIP keliru, nomor asing, pegawai nonaktif, PDF 5.000.001 byte, dan MIME palsu tidak menghasilkan tiket atau lampiran |
| Gangguan OpenWA | Dengan respons gateway simulasi di skema PostgreSQL terisolasi, HTTP 503 diikuti HTTP 201 memakai kunci idempotensi yang sama. Kedua konfirmasi akhirnya berstatus `sent` dan worker ulang memproses nol notifikasi |

Pengujian negatif dan gangguan gateway dijalankan tanpa mengirim pesan uji ke WhatsApp. Simulasi paralel menggunakan dua koneksi PostgreSQL yang terpisah.
