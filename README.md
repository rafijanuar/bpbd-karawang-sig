# Sistem Informasi Pendataan Wilayah Rawan Bencana Berbasis Web
**Studi Kasus: BPBD Kabupaten Karawang**

## Struktur Folder
- `database.sql` : Skrip pembuatan database MySQL (`db_bpbd_karawang`), relasi tabel sesuai ERD, serta data awal Kecamatan/Desa di Kabupaten Karawang.
- `config/database.php` : Koneksi PDO MySQL yang aman dari SQL Injection.
- `config/auth.php` : Manajemen sesi login dan pembatasan hak akses (`admin` vs `trc`).
- `api/get_peta_data.php` : Endpoint JSON untuk menyajikan titik wilayah rawan (status `Disetujui`) dan titik posko evakuasi ke peta Leaflet.js.
- `api/get_desa.php` : Endpoint JSON untuk dropdown berjenjang Kecamatan -> Desa.
- `index.php` : Portal Publik untuk masyarakat (Peta GIS, Filter Wilayah, Pencarian Posko Evakuasi Terdekat).
- `login.php` & `logout.php` : Autentikasi petugas internal BPBD.
- `trc/dashboard.php` : Halaman Petugas Lapangan (TRC) untuk survei GPS otomatis, unggah foto lapangan, dan pantau status verifikasi.
- `admin/dashboard.php` : Halaman Admin Pusdalops untuk validasi data survei, pengiriman catatan revisi, dan cetak laporan.

## Cara Menjalankan di Localhost (XAMPP / Laragon)
1. Salin folder `bpbd-karawang-sig` ke direktori `htdocs` (XAMPP) atau `www` (Laragon).
2. Buka **phpMyAdmin**, buat database baru atau langsung impor file `database.sql`.
3. Sesuaikan konfigurasi user/password database di `config/database.php` jika diperlukan.
4. Akses aplikasi melalui browser di `http://localhost/bpbd-karawang-sig/`.

## Akun Uji Coba Default
- **Admin Pusdalops:** Username `admin` | Password `password123`
- **Petugas Lapangan (TRC):** Username `trc_budi` | Password `password123`
