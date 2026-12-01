# DESIGN — Helpdesk CISO Bank Jatim

Acuan implementasi UI Laravel Blade. Gunakan halaman **FINAL · WhatsApp → CISO → Ditutup** dalam [prototipe FigCraft](<../../Project Figcraft/Bank-Jatim-Helpdesk-WhatsApp-CISO.figcraft>) sebagai referensi visual. [PRD](PRD.md) menetapkan perilaku dan kewenangan; [Arsitektur](ARCHITECTURE.md) menetapkan integrasi.

## Arah visual

Pakai gaya **Formal Banking Console**. Tampilkan informasi kerja dengan hierarki jelas, permukaan terang, garis pemisah tipis, dan ruang yang konsisten. Gunakan aset logo Bank Jatim yang sudah disediakan pada login dan sidebar. Pertahankan rasio dan warna aslinya serta gunakan latar putih. Angka ringkasan cukup dalam satu deret kompak. Gunakan radius 8 px dan bayangan halus untuk dialog. Hindari gradien, glow, dan ikon emoji.

| Token CSS | Nilai | Penggunaan |
| --- | --- | --- |
| `--color-primary` | `#B4232A` | Aksi utama dengan teks putih |
| `--color-primary-hover` | `#7A2029` | Hover aksi utama dan aksen marun |
| `--color-text` | `#25282D` | Teks utama |
| `--color-muted` | `#575F6A` | Metadata dan bantuan |
| `--color-surface` | `#FFFFFF` | Panel, tabel, dan dialog |
| `--color-canvas` | `#F5F6F8` | Latar area kerja |
| `--color-divider` | `#DDE1E7` | Pemisah visual |
| `--color-control-border` | `#727B88` | Batas input pada permukaan putih |
| `--color-focus` | `#214D87` | Ring fokus 2 px, offset 2 px |

Gunakan Lato dari prototipe dengan fallback system-ui. Ukuran dasar 16 px, tabel 14 px, label sekunder minimal 13 px, judul halaman 28 px, dan tinggi baris teks 1,5. Gunakan skala jarak 4, 8, 12, 16, 24, dan 32 px. Ikon garis 18–20 px dengan label teks untuk aksi utama. Nomor tiket, angka rekap, dan waktu memakai angka tabular.

## Layout dan layar

Pada desktop mulai 1.024 px, gunakan sidebar sekitar 232 px, gutter area kerja 24 px, dan header berisi judul halaman serta identitas/peran pengguna. Sidebar core berisi **Dashboard** dan **Daftar Tiket**. Tampilkan **Pegawai**, **Pengguna**, **Laporan**, dan **Log Integrasi** untuk Admin. Di bawah 1.024 px, jadikan sidebar menu lipat dan susun detail tiket satu kolom. Pada layar sempit, pertahankan tautan nomor tiket dan status, dengan scroll horizontal terbatas pada tabel bila dibutuhkan.

| Layar | Isi utama dan interaksi |
| --- | --- |
| Login | Logo, judul Helpdesk CISO, label Email dan Kata sandi, tombol Masuk, dan pesan validasi. Izinkan paste dan password manager |
| Dashboard | Ringkasan lima status dan daftar tiket terbaru, dengan tautan ke daftar yang sudah terfilter |
| Daftar tiket | Cari nomor tiket atau nama pelapor. Filter status, kategori, dan petugas. Kolom utama nomor tiket, pelapor, cabang, kategori, status, petugas, dan waktu masuk. Default terbaru dulu, paginasi server, simpan filter di query string |
| Detail tiket | Header nomor dan status, informasi pelapor/perangkat, keperluan, lampiran, solusi, dan riwayat. Tampilkan panel tindakan di kanan pada layar lebar. Tautan kembali mempertahankan pencarian, filter, dan halaman daftar |
| Lampiran | Nama asli, jenis, ukuran, dan aksi Lihat atau Unduh setelah pemeriksaan akses. Sediakan pratinjau gambar/PDF yang didukung dan unduh untuk format lain. Pesan kosong dibedakan dari file yang gagal dibuka |
| Pengelolaan Admin | Pegawai dan Pengguna memakai tabel serta formulir. Laporan memuat rentang waktu, ringkasan dan ekspor. Log Integrasi menampilkan hasil webhook dan pengiriman dengan data sensitif disamarkan |

Pegawai berinteraksi melalui WhatsApp. Layar WhatsApp di FigCraft menggambarkan format permintaan, konfirmasi tiket masuk, dan notifikasi. Implementasinya berupa pesan yang ditangani OpenWA melalui Laravel.

## Status dan tindakan tiket

| Status | Teks / latar | Tindakan yang tersedia |
| --- | --- | --- |
| Baru | `#334155` / `#E8EDF3` | Admin memilih kategori dan petugas aktif, lalu **Tugaskan tiket** |
| Ditugaskan | `#234D78` / `#E7EFFA` | **Mulai proses** |
| Diproses | `#6B4300` / `#FFF0CF` | Isi solusi lalu **Tandai selesai** |
| Selesai | `#20513B` / `#E2F2E8` | **Tutup tiket** setelah konfirmasi, atau **Buka kembali** dengan alasan |
| Ditutup | `#4D3940` / `#F1E8EB` | Tampilkan detail dan riwayat |

Aksi status tersedia untuk Admin dan petugas yang ditugaskan. Jika pengguna tidak berwenang, tampilkan detail sesuai kebijakan PRD dan hilangkan kontrol mutasi. Terapkan Laravel Policy di server. Untuk solusi gunakan textarea berlabel dan pertahankan input saat validasi gagal. Dialog penutupan menampilkan nomor tiket, ringkasan, **Batal**, dan tombol konfirmasi. Jika halaman memuat status lama, jelaskan bahwa tiket telah berubah dan sediakan aksi muat ulang. Tampilkan perubahan tiket dan hasil notifikasi sebagai informasi terpisah. Indikator notifikasi membedakan antre, diterima gateway, dan gagal.

## Komponen Blade dan verifikasi

- Gunakan layout bersama, komponen Blade untuk badge, alert, tombol, input, dialog dan paginasi, serta token dalam satu stylesheet. Pertahankan HTML semantik dan gunakan JavaScript ringan untuk dialog atau toggle menu. Simpan logika transisi dan kewenangan di backend.
- Sediakan state kosong awal, hasil filter kosong dengan tombol **Hapus filter**, kegagalan muat dengan aksi coba lagi, serta umpan balik proses simpan. Kaitkan pesan error dengan field. Tampilkan ringkasan tertaut jika beberapa field gagal dan pindahkan fokus ke ringkasan itu.
- Targetkan kontras teks biasa minimal 4,5:1 dan komponen bermakna 3:1. Setiap status punya label terbaca. Pastikan urutan Tab logis, fokus terlihat, dialog bisa ditutup dengan Escape, fokus kembali ke pemicunya, dan pembaruan status diumumkan tanpa memindahkan fokus. Hormati preferensi pengurangan gerak.
- Sebelum UI dinyatakan siap, uji pada lebar 1.440, 1.024, 768, dan 375 px, zoom 200%, serta hanya dengan keyboard. Jalankan alur Admin dan Petugas dengan data fiktif. Cek pencarian, lampiran, penolakan aksi tanpa izin, keadaan kosong, kegagalan simpan, dan penutupan tiket. Catat hasil aktual pada [PROGRESS.md](PROGRESS.md).
