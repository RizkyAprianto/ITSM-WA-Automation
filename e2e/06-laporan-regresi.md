# 06 — Laporan dan smoke test regresi

**Prasyarat:** jalur dan fitur yang diuji sudah tersedia. Buat data uji yang jumlah dan waktunya diketahui. Status awal **Belum diuji**.

| ID | Langkah | Lulus jika | Cek jika gagal |
| --- | --- | --- | --- |
| REP-01 | Buka laporan sebagai Admin. Bandingkan jumlah per status dan rentang tanggal dengan data uji | Hitungan, filter dan waktu WIB konsisten. Data waktu yang kosong tidak dihitung sebagai nol | Cek query agregasi, zona waktu dan filter tanggal |
| REP-02 | Jika fitur ekspor sudah tersedia, ekspor laporan dengan filter aktif | Data ekspor sama dengan cakupan rekap dan hanya bisa diakses Admin | Cek filter ekspor dan Policy |
| SMOKE-01 | Jalankan ENV-01 sampai ENV-03, WA-02, IN-01 dan IN-06, FLOW-01 sampai FLOW-03 serta NOT-01 | Satu pesan sumber menjadi satu tiket, riwayat utuh, dan pelapor menerima notifikasi Ditutup | Ambil kasus pertama yang gagal pada urutan ini. Cek jaringan, validasi, DB, aksi dashboard atau worker sesuai kasus |
| SMOKE-02 | Jalankan WA-03, IN-02, UI-03, FLOW-04 dan NOT-02 setelah perubahan integrasi atau kontrol akses | Penolakan bekerja, data konsisten, dan retry sebagaimana dirancang | Perbaiki kasus pertama yang gagal, ulangi rangkaian terkait |

Catat versi, waktu uji, hasil aktual, dan bukti yang disamarkan di [PROGRESS.md](../Plan/PROGRESS.md).
