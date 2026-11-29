# Project: Sistem Presensi Mahasiswa Berbasis Dynamic QR Code & Geofencing

Project Sistem Informasi Mahasiswa Informatika. Dokumen acuan: #file:docs/SRS.md dan #file:docs/erd.md

## Stack (tetap, jangan diganti)
- PHP 8.4, Laravel 13
- Database: MySQL (MariaDB juga boleh), bukan SQLite
- Frontend: Blade + Livewire, Tailwind CSS
- Test: Pest
- Excel/CSV: maatwebsite/excel
- QR generate: simplesoftwareio/simple-qrcode (output SVG)
- Scan QR di browser: html5-qrcode
- Notifikasi Telegram: Laravel notification lewat queue, Telegram Bot API via HTTP

## Aturan wajib
1. Semua halaman produksi wajib HTTPS. Kamera dan GPS hanya jalan di HTTPS.
2. Jarak GPS dihitung di server dengan Haversine, bukan di client. Radius default 25 m.
3. Token QR acak dan berbasis waktu, rotasi 15–30 detik. Simpan hash-nya saja di `qr_tokens.token_hash`. Token kedaluwarsa ditolak dengan pesan "Token QR telah kedaluwarsa".
4. Penyimpanan presensi wajib di `DB::transaction()`. Jika validasi koordinat, token, atau sesi gagal, rollback dan jangan simpan apa pun.
5. Notifikasi Telegram wajib lewat queue. Kegagalan hanya dicatat di `notification_logs`, tidak boleh membatalkan presensi.
6. Setiap transaksi presensi dan exception yang tidak tertangani masuk ke `audit_logs`.
7. Role hanya tiga: `administrator`, `dosen`, `mahasiswa` (kolom `users.role`). Akses ke route terlarang menampilkan "Akses ditolak". Dosen hanya boleh membuka sesi untuk jadwal yang ia ampu.
8. Parameter seperti radius dan interval QR diambil dari `config/presensi.php`, jangan di-hard-code.
9. Password di-hash. Query hanya lewat Eloquent atau query builder dengan binding. Jangan pakai raw SQL dengan string concatenation.
10. Komentar kode dan nama variabel dalam bahasa Inggris. Teks UI dan pesan error dalam Bahasa Indonesia.
11. Kode yang mengimplementasikan kebutuhan SRS diberi komentar ID-nya, misalnya `// FR-PR-03`.

## Cara kerja
- Kerjakan satu fase per task. Sebelum menulis kode, jelaskan rencana file yang akan dibuat atau diubah, lalu tunggu konfirmasi.
- Setelah setiap fase, tulis test (Pest) dan jalankan. Laporkan hasilnya.
- Jika SRS tidak jelas atau belum final (misalnya mode Daring/Asinkron, aturan izin setelah Alpha), jangan menebak. Tanyakan.
- Jangan mengubah file di luar fase yang sedang dikerjakan.