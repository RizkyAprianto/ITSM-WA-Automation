# Database — Helpdesk CISO

PostgreSQL menyimpan data Laravel. SQLite OpenWA dikelola oleh gateway. Gunakan migrasi Laravel untuk ketujuh tabel domain berikut dan tabel bawaan seperti `migrations`, `sessions`, `jobs` serta `failed_jobs`. Gunakan PK bigint, FK sejenis, dan timestamp UTC. Gunakan zona Asia/Jakarta untuk tampilan dan penomoran harian.

| Tabel | Kolom domain utama | Relasi dan constraint |
| --- | --- | --- |
| `employees` | `nip`, `nama`, `no_wa`, `unit_kerja`, `is_active` | NIP dan nomor WA unik. Nomor disimpan dengan kode negara tanpa tanda plus. NIP berupa teks |
| `users` | `name`, `email`, `password`, `role`, `is_active` | Email unik, password ter-hash, role `admin` atau `petugas` |
| `tickets` | `ticket_number`, `employee_id`, `assigned_to`, `category`, `reported_name`, `reported_unit`, `ip_address`, `hostname`, `keperluan`, `status`, `source_session_id`, `source_message_id`, `source_chat_id`, `assigned_at`, `first_response_at`, `resolved_at`, `closed_at` | Nomor tiket unik. Pasangan sesi dan ID pesan unik. Pelapor wajib, petugas boleh kosong sebelum ditugaskan. Simpan nama dan unit yang dikirim sebagai snapshot terpisah dari data pegawai |
| `ticket_attachments` | `ticket_id`, `file_name`, `file_path`, `mime_type`, `file_size` | FK ke tiket, path privat, ukuran byte. Batas 5 MB = 5.000.000 byte |
| `ticket_histories` | `ticket_id`, `changed_by`, `old_status`, `new_status`, `note` | FK ke tiket dan pengguna. Aktor kosong bila sistem dan status lama kosong pada pencatatan pertama. Catatan ditambah saja |
| `notification_logs` | `ticket_id`, `employee_id`, `ticket_history_id`, `destination_chat_id`, `type`, `message`, `status`, `attempts`, `queued_at`, `sent_at`, `latency_ms`, `last_error` | FK jika tersedia. Tiket, riwayat, dan pegawai bisa kosong untuk penolakan. Status `pending`, `sent`, atau `failed`. Satu notifikasi per riwayat tiket |
| `webhook_logs` | `source_session_id`, `message_id`, `delivery_key`, `sender_number`, `payload` (JSONB tersaring), `signature_valid`, `result`, `ticket_id`, `received_at` | Tambah catatan tiap percobaan. FK ke tiket opsional. Identitas pesan dan payload dapat kosong bila HMAC gagal. Indeks untuk sesi/pesan dan waktu |

Semua tabel memakai `id`, `created_at`, dan `updated_at`. Batasi penghapusan relasi agar audit tetap utuh. Untuk akun dan pegawai gunakan penonaktifan. Indeks utama daftar tiket mengikuti status, petugas dan waktu pembuatan. Tambahkan indeks FK untuk detail tiket, riwayat dan lampiran.

## Aturan konsistensi

- Status internal `baru`, `ditugaskan`, `diproses`, `selesai`, `ditutup`. Gunakan tujuh kategori dari [PRD](PRD.md) dengan nilai stabil `reset_ad`, `unlock_ad`, `akses_usb`, `akses_wifi`, `akses_usb_wifi`, `hardening_laptop`, `hardening_komputer`. Kategori boleh kosong selama Baru dan wajib saat disposisi.
- Buat nomor `CISO-YYYYMMDD-NNNN` dengan kunci transaksi PostgreSQL per tanggal bisnis ketika membaca dan menerbitkan nomor harian berikutnya. Simpan constraint unik pada nomor tiket sebagai penjaga akhir.
- Untuk webhook terverifikasi, pakai indeks unik parsial atas `delivery_key` untuk hasil terminal selain `duplikat`. Percobaan ulang boleh punya catatan baru berstatus `duplikat`. Hanya transaksi yang memenangkan klaim delivery boleh mengantrekan balasan. Constraint unik pada tiket mencegah dua delivery berbeda atas pesan sumber yang sama menghasilkan dua tiket. Percobaan ulang atau konflik hanya menambah catatan dan tidak menimpa log terminal.
- Nama dan unit pelapor pada tiket adalah detail kiriman. Nomor WhatsApp ternormalisasi dan NIP pegawai menjadi dasar verifikasi. Simpan ID chat sumber apa adanya untuk tujuan notifikasi.
- Kunci baris tiket selama transisi. Simpan perubahan, riwayat dan notifikasi dalam transaksi yang sama. Riwayat dan log webhook tidak bisa diedit atau dihapus lewat aplikasi.

## Pengukuran

| Titik | Sumber |
| --- | --- |
| T0 | `webhook_logs.received_at` untuk pesan yang menghasilkan tiket |
| T1 | `tickets.created_at` |
| T2 | `tickets.first_response_at` saat status pertama kali Diproses |
| T3 | `tickets.resolved_at` saat menjadi Selesai. Setelah dibuka kembali, nilai diisi kembali saat selesai berikutnya dan rekam sebelumnya dipertahankan di riwayat |
| N0 | `notification_logs.queued_at` |
| N1 | `notification_logs.sent_at` saat gateway mengonfirmasi sukses |

Hitung waktu respons `T2 − T0`, waktu penyelesaian `T3 − T0`, dan latensi notifikasi `N1 − N0` dalam milidetik. Abaikan nilai yang belum tersedia saat menghitung rata-rata, tetapi tampilkan cakupan jumlah sampelnya. Lihat [Arsitektur](ARCHITECTURE.md), [PRD](PRD.md), dan [Progres](PROGRESS.md).
