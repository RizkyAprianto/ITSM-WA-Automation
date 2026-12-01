# 03 — Dashboard dan hak akses

**Prasyarat:** tersedia akun Admin, dua Petugas, tiket tanpa tugas dan tiket yang ditugaskan kepada salah satu Petugas. Status awal **Belum diuji**.

| ID | Langkah | Lulus jika | Cek jika gagal |
| --- | --- | --- | --- |
| UI-01 | Buka dashboard tanpa login, uji password salah dan login sah | Pengunjung diarahkan ke login. Password salah ditolak. Login sah membuka dashboard | Cek guard, middleware dan sesi |
| UI-02 | Cari nomor tiket, filter status dan petugas, buka detail lalu kembali. Coba filter tanpa hasil | Hasil cocok dengan filter, konteks tetap saat kembali, dan keadaan kosong terbaca | Cek query string, paginasi dan filter server |
| UI-03 | Login sebagai Petugas dan akses URL khusus Admin. Coba aksi disposisi dan perubahan tiket petugas lain melalui request dari sesi uji | Server menolak. Tiket dan riwayat tetap | Cek Laravel Policy pada route/controller dan otorisasi terhadap assignee |
| UI-04 | Buka tautan lampiran dari akun berwenang lalu dari sesi anonim | Konten dapat dibuka oleh akun berwenang. Sesi anonim tidak dapat membaca file | Cek penyimpanan privat dan middleware download |
| UI-05 | Navigasikan dengan Tab, buka dialog konfirmasi dan tutup dengan Escape, uji layar sempit | Fokus terlihat, label terbaca dan tindakan inti tetap bisa diakses | Cek fokus dialog, overflow tabel dan label kontrol |

Acuan [DESIGN.md](../Plan/DESIGN.md) dan [PRD.md](../Plan/PRD.md).
