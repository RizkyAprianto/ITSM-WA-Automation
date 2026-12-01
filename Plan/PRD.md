# PRD — Helpdesk Ticketing Divisi CISO Bank Jatim

## Tujuan dan cakupan

Pegawai mengajukan permintaan lewat WhatsApp. Admin dan Petugas CISO memakai dashboard web untuk menelusuri dan menangani tiket. Pegawai menerima nomor tiket dan notifikasi perubahan status melalui WhatsApp. Lingkungan uji memakai nomor khusus dan data fiktif. Tindakan teknis seperti reset akun dan hardening dilakukan petugas secara manual di luar aplikasi.

## Pengguna dan kewenangan

| Kemampuan | Pegawai | Petugas CISO | Admin CISO |
| --- | --- | --- | --- |
| Ajukan permintaan dan terima notifikasi | WhatsApp | — | — |
| Buka dashboard, cari, filter dan lihat detail tiket | — | Ya | Ya |
| Klasifikasi dan disposisi | — | — | Ya |
| Ubah status dan tambah catatan | — | Tiket yang ditugaskan kepadanya | Semua tiket, mengikuti aturan transisi |
| Kelola pegawai dan akun internal, lihat log dan rekap, ekspor laporan | — | — | Ya |

Dashboard memakai logo Bank Jatim yang sudah disediakan untuk prototipe. Halaman utama menampilkan ringkasan per status, daftar tiket dengan pencarian dan filter, serta detail berisi data pelapor, lampiran, petugas, solusi, dan riwayat.

## Pengajuan lewat WhatsApp

Contoh data fiktif:

```text
Nama: Budi Santoso
NIP: 20121040
Divisi / Cabang: Cabang Surabaya
IP Address: 192.168.10.23
Hostname: BJ-SBY-023
Keperluan: Komputer tidak dapat mengakses jaringan kantor.
```

- Enam kolom teks wajib. Baris awal `REQUEST` boleh ada. Parser abaikan spasi di sekitar label dan titik dua, serta menerima isi Keperluan beberapa baris.
- Nama 3–100 karakter. NIP hanya angka, disimpan sebagai teks agar nol di depan tetap ada, dan harus cocok dengan NIP pegawai aktif pada nomor pengirim. Divisi/Cabang harus terisi. IP Address harus IPv4. Hostname hanya huruf, angka, dan tanda hubung, maksimal 63 karakter. Keperluan 10–1.000 karakter.
- File opsional, dikirim bersama pesan berisi template. Terima PDF, JPG/JPEG, PNG, DOCX, dan XLSX hingga 5 MB (5.000.000 byte, inklusif). Tolak pengajuan jika lampiran yang disertakan gagal validasi.
- Abaikan obrolan biasa. Perlakukan pesan dengan penanda `REQUEST` atau label template yang dikenali sebagai calon pengajuan. Tolak pengajuan yang tidak lengkap dan beri panduan format. Untuk nomor tak terdaftar, nonaktif atau NIP tidak cocok, gunakan pesan penolakan umum dengan pembatasan frekuensi dan catat sebab internal.
- Satu pesan valid menghasilkan satu tiket `Baru` dan satu konfirmasi berisi nomor tiket. Kiriman webhook ulang untuk pesan yang sama tidak membuat tiket atau konfirmasi kedua.

## Kategori dan siklus tiket

Kategori dipilih Admin setelah meninjau keluhan. Contoh di atas dapat dipilih sebagai pembukaan akses WiFi setelah pemeriksaan.

1. Reset login Active Directory.
2. Unlock login Active Directory.
3. Pembukaan akses USB.
4. Pembukaan akses WiFi.
5. Pembukaan akses USB dan WiFi.
6. Hardening laptop.
7. Hardening komputer.

| Dari | Ke | Syarat |
| --- | --- | --- |
| Baru | Ditugaskan | Admin memilih kategori dan petugas aktif |
| Ditugaskan | Diproses | Admin atau petugas yang ditugaskan mulai menangani tiket |
| Diproses | Selesai | Solusi wajib dicatat |
| Selesai | Diproses | Alasan pembukaan kembali wajib dicatat |
| Selesai | Ditutup | Penyelesaian dikonfirmasi. Ditutup adalah status akhir |

Setiap perubahan yang sah menambah riwayat dan mengantrekan satu notifikasi. Transisi di luar tabel ditolak. Rekap Admin menampilkan volume dan status tiket, waktu respons dan penyelesaian, serta status dan latensi notifikasi.

## Kriteria penerimaan

| Skenario | Hasil yang harus terlihat |
| --- | --- |
| Template sah dengan nomor aktif dan NIP cocok | Tiket Baru dan konfirmasi bernomor. Lampiran sah tampil di detail |
| Template salah, lampiran melebihi 5 MB atau jenis tidak didukung | Tiket tidak dibuat. Alasan tercatat dan pengirim mendapat panduan sesuai kebijakan |
| Nomor tidak sah, pegawai nonaktif atau NIP tidak cocok | Tiket tidak dibuat. Penolakan tercatat |
| HMAC hilang atau salah | HTTP 401 dan tidak ada tiket |
| Webhook yang sama diterima ulang atau bersamaan | Satu tiket dan satu konfirmasi |
| Petugas melakukan disposisi, mengubah tiket petugas lain atau membuka log Admin | Akses ditolak dan data tetap |
| Langsung menutup tiket Baru atau menyelesaikan tanpa solusi | Perubahan ditolak |
| Selesai dibuka kembali | Status Diproses, alasan masuk riwayat, waktu respons pertama tetap |
| Gateway terputus | Tiket tersimpan, notifikasi dicoba ulang dan tercatat |
| Jalur lengkap memakai nomor uji | Dari WhatsApp masuk ke dashboard, melewati status yang sah, lalu notifikasi Ditutup diterima |

Target awal proposal adalah latensi notifikasi maksimal lima detik pada kondisi jaringan normal. Laporkan hasil pengukuran aktual sesuai [Database](DATABASE.md). Uji prototipe, black-box, ketahanan gateway, dan UAT dicatat berdasarkan pelaksanaan masing-masing.

Lihat [Arsitektur](ARCHITECTURE.md), [Database](DATABASE.md), dan [Progres](PROGRESS.md).
