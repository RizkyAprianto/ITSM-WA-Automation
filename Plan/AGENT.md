# Panduan Agen Pengembang

## Mulai dari dokumen proyek

1. Baca [PRD](PRD.md) untuk cakupan, template dan kriteria penerimaan.
2. Cocokkan rancangan dengan [Arsitektur](ARCHITECTURE.md) dan [Database](DATABASE.md).
3. Untuk pekerjaan antarmuka, baca [Desain](DESIGN.md) dan cocokkan layar dengan prototipe FigCraft.
4. Baca [Progres](PROGRESS.md), cek kondisi aktual, lalu kerjakan tahap yang sedang dibuka pengguna.

## Aturan kerja

- Implementasikan Laravel di direktori sendiri. Anggap `OpenWA-main` sebagai gateway vendor. Lakukan perubahan di sana hanya jika pengguna secara khusus meminta dan perubahan tersebut relevan. Pertahankan perubahan lokal yang sudah ada.
- Gunakan konfigurasi OpenWA v0.32.1 dan perilaku aktual instance saat membangun adaptor. Periksa format payload yang sudah disamarkan, respons API dan contoh pada Swagger sebelum menetapkan kontrak kode.
- Ikuti hak akses di PRD pada backend dan UI. Gunakan Laravel Policy untuk otorisasi dan satu aturan transisi untuk dashboard maupun aksi server. Jaga penulisan riwayat, deduplikasi dan antrean konsisten dengan dokumen basis data.
- Gunakan data fiktif dan nomor uji. Simpan API key, kredensial DB, dan webhook secret di konfigurasi lokal. Versikan hanya contoh variabel dengan placeholder. Redaksi rahasia, identitas dan lampiran dari log yang dibagikan.
- Minta arahan sebelum download atau ekstrak repo baru di laptop. Pastikan perintah pemeriksaan bisa dijalankan tanpa mencetak kredensial.
- Setelah perubahan, jalankan pemeriksaan yang relevan untuk perubahan tersebut. Catat perintah, hasil, batasan, dan status aktual di [Progres](PROGRESS.md). Tandai pengujian WhatsApp, UAT, latensi dan hasil lain selesai hanya setelah ada bukti yang sesuai.
