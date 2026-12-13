-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 13, 2026 at 04:05 PM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_bpbd_karawang`
--

-- --------------------------------------------------------

--
-- Table structure for table `desa`
--

CREATE TABLE `desa` (
  `id_desa` int NOT NULL,
  `id_kecamatan` int NOT NULL,
  `nama_desa` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `desa`
--

INSERT INTO `desa` (`id_desa`, `id_kecamatan`, `nama_desa`) VALUES
(1, 1, 'Karangligar'),
(2, 1, 'Mekarmulya'),
(3, 2, 'Tanjungpura'),
(4, 2, 'Karawang Kulon'),
(5, 3, 'Rengasdengklok Selatan'),
(6, 4, 'Ciparagejaya'),
(7, 5, 'Mulyasejati');

-- --------------------------------------------------------

--
-- Table structure for table `jenis_bencana`
--

CREATE TABLE `jenis_bencana` (
  `id_bencana` int NOT NULL,
  `nama_bencana` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `warna_marker` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#DC2626',
  `ikon_marker` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fa-triangle-exclamation'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jenis_bencana`
--

INSERT INTO `jenis_bencana` (`id_bencana`, `nama_bencana`, `warna_marker`, `ikon_marker`) VALUES
(1, 'Banjir Luapan Sungai', '#2563EB', 'fa-water'),
(2, 'Banjir Rob Pesisir', '#0891B2', 'fa-house-flood-water'),
(3, 'Angin Puting Beliung', '#DC2626', 'fa-wind'),
(4, 'Kekeringan', '#D97706', 'fa-sun'),
(5, 'Tanah Longsor', '#7C2D12', 'fa-hill-rockslide');

-- --------------------------------------------------------

--
-- Table structure for table `kecamatan`
--

CREATE TABLE `kecamatan` (
  `id_kecamatan` int NOT NULL,
  `kode_wilayah` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_kecamatan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kecamatan`
--

INSERT INTO `kecamatan` (`id_kecamatan`, `kode_wilayah`, `nama_kecamatan`) VALUES
(1, '32.15.03', 'Telukjambe Barat'),
(2, '32.15.01', 'Karawang Barat'),
(3, '32.15.13', 'Rengasdengklok'),
(4, '32.15.17', 'Cilamaya Wetan'),
(5, '32.15.05', 'Ciampel');

-- --------------------------------------------------------

--
-- Table structure for table `posko_evakuasi`
--

CREATE TABLE `posko_evakuasi` (
  `id_posko` int NOT NULL,
  `id_desa` int NOT NULL,
  `id_petugas` int NOT NULL,
  `nama_posko` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat_lengkap` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `kapasitas_jiwa` int NOT NULL DEFAULT '0',
  `fasilitas` text COLLATE utf8mb4_unicode_ci,
  `status_posko` enum('Siaga','Aktif','Penuh') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Siaga'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `posko_evakuasi`
--

INSERT INTO `posko_evakuasi` (`id_posko`, `id_desa`, `id_petugas`, `nama_posko`, `alamat_lengkap`, `latitude`, `longitude`, `kapasitas_jiwa`, `fasilitas`, `status_posko`) VALUES
(1, 1, 2, 'Posko Utama Kantor Desa Karangligar', 'Jl. Raya Karangligar No. 12, Kec. Telukjambe Barat', '-6.32890000', '107.26980000', 500, 'Tenda Peleton, Dapur Umum, MCK Portable, Pos Kesehatan', 'Siaga'),
(2, 3, 2, 'Posko GOR Panatayudha Karawang', 'Jl. Ahmad Yani, Karawang Barat', '-6.30450000', '107.29820000', 1200, 'Aula Tertutup, Logistik Pangan, Ambulans Siaga', 'Siaga');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nip_nrp` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','trc') COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `nip_nrp`, `username`, `password`, `role`, `no_hp`, `created_at`) VALUES
(1, 'Hendra Wijaya, S.Sos (Pusdalops)', '198504122010011004', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '081290001111', '2026-12-08 03:44:41'),
(2, 'Budi Santoso (TRC Wilayah I)', 'TRC-KRW-014', 'trc_budi', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'trc', '081380002222', '2026-12-08 03:44:41'),
(3, 'Nama Admin Baru', '199001012020011001', 'rafi', '3ce08942774183962076567a0d8cb9aee2c86ad3291bfaf326895e1df7066dd0', 'admin', '081234567890', '2026-12-08 04:18:22'),
(4, 'Petugas TRC Baru', 'TRC-2026-002', 'trc_baru', '$2y$10$3miLINlIAKaqXlV9v7Ko5.iww.0KNuLBCqddCzmxpA.bjBYQw1hZe', 'trc', '081298765432', '2026-12-08 13:49:50'),
(5, 'Admin Pusdalops Baru', '199501012026011001', 'admin_baru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '081234567899', '2026-12-10 06:21:08');

-- --------------------------------------------------------

--
-- Table structure for table `wilayah_rawan`
--

CREATE TABLE `wilayah_rawan` (
  `id_rawan` int NOT NULL,
  `id_desa` int NOT NULL,
  `id_bencana` int NOT NULL,
  `id_petugas` int NOT NULL,
  `id_verifikator` int DEFAULT NULL,
  `nama_lokasi` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `tingkat_kerawanan` enum('Rendah','Sedang','Tinggi') COLLATE utf8mb4_unicode_ci NOT NULL,
  `estimasi_kk_terdampak` int NOT NULL DEFAULT '0',
  `keterangan_kondisi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_lokasi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_verifikasi` enum('Pending','Disetujui','Revisi') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `catatan_revisi` text COLLATE utf8mb4_unicode_ci,
  `tgl_survei` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wilayah_rawan`
--

INSERT INTO `wilayah_rawan` (`id_rawan`, `id_desa`, `id_bencana`, `id_petugas`, `id_verifikator`, `nama_lokasi`, `latitude`, `longitude`, `tingkat_kerawanan`, `estimasi_kk_terdampak`, `keterangan_kondisi`, `foto_lokasi`, `status_verifikasi`, `catatan_revisi`, `tgl_survei`) VALUES
(1, 1, 1, 2, 1, 'Dusun Pangasinan RT 02/01', '-6.32450000', '107.26620000', 'Tinggi', 340, 'Pertemuan arus Sungai Citarum dan Cibeet sering meluap saat curah hujan tinggi di hulu.', 'sample_banjir.jpg', 'Disetujui', NULL, '2026-12-08 10:44:41'),
(2, 3, 1, 2, 1, 'Kelurahan Tanjungpura (Bantaran Citarum)', '-6.29810000', '107.28450000', 'Sedang', 145, 'Genangan air setinggi 40-70 cm merendam akses jalan lingkungan saat debit air meningkat.', 'sample_tanjungpura.jpg', 'Disetujui', NULL, '2026-12-08 10:44:41'),
(3, 6, 2, 2, 5, 'Dusun Tanjung Pesisir Utara', '-6.22410000', '107.56820000', 'Tinggi', 210, 'Pasang air laut merendam pemukiman nelayan dan tambak warga.', 'sample_rob.jpg', 'Disetujui', NULL, '2026-12-08 10:44:41'),
(5, 4, 4, 4, 5, '-', '-6.32270000', '107.33760000', 'Rendah', 12, 'Akibat kemarau panjang', 'survei_1796738461_367.jpg', 'Disetujui', NULL, '2026-12-08 21:01:01'),
(6, 6, 4, 4, 5, 'gang bojong', '-6.32270000', '107.33760000', 'Rendah', 7, 'Akibat kemarau panjang', 'survei_1796738525_487.jpg', 'Disetujui', NULL, '2026-12-08 21:02:05');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `desa`
--
ALTER TABLE `desa`
  ADD PRIMARY KEY (`id_desa`),
  ADD KEY `id_kecamatan` (`id_kecamatan`);

--
-- Indexes for table `jenis_bencana`
--
ALTER TABLE `jenis_bencana`
  ADD PRIMARY KEY (`id_bencana`);

--
-- Indexes for table `kecamatan`
--
ALTER TABLE `kecamatan`
  ADD PRIMARY KEY (`id_kecamatan`);

--
-- Indexes for table `posko_evakuasi`
--
ALTER TABLE `posko_evakuasi`
  ADD PRIMARY KEY (`id_posko`),
  ADD KEY `id_desa` (`id_desa`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `wilayah_rawan`
--
ALTER TABLE `wilayah_rawan`
  ADD PRIMARY KEY (`id_rawan`),
  ADD KEY `id_desa` (`id_desa`),
  ADD KEY `id_bencana` (`id_bencana`),
  ADD KEY `id_petugas` (`id_petugas`),
  ADD KEY `id_verifikator` (`id_verifikator`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `desa`
--
ALTER TABLE `desa`
  MODIFY `id_desa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `jenis_bencana`
--
ALTER TABLE `jenis_bencana`
  MODIFY `id_bencana` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kecamatan`
--
ALTER TABLE `kecamatan`
  MODIFY `id_kecamatan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `posko_evakuasi`
--
ALTER TABLE `posko_evakuasi`
  MODIFY `id_posko` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `wilayah_rawan`
--
ALTER TABLE `wilayah_rawan`
  MODIFY `id_rawan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `desa`
--
ALTER TABLE `desa`
  ADD CONSTRAINT `desa_ibfk_1` FOREIGN KEY (`id_kecamatan`) REFERENCES `kecamatan` (`id_kecamatan`) ON DELETE CASCADE;

--
-- Constraints for table `posko_evakuasi`
--
ALTER TABLE `posko_evakuasi`
  ADD CONSTRAINT `posko_evakuasi_ibfk_1` FOREIGN KEY (`id_desa`) REFERENCES `desa` (`id_desa`) ON DELETE RESTRICT,
  ADD CONSTRAINT `posko_evakuasi_ibfk_2` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE RESTRICT;

--
-- Constraints for table `wilayah_rawan`
--
ALTER TABLE `wilayah_rawan`
  ADD CONSTRAINT `wilayah_rawan_ibfk_1` FOREIGN KEY (`id_desa`) REFERENCES `desa` (`id_desa`) ON DELETE RESTRICT,
  ADD CONSTRAINT `wilayah_rawan_ibfk_2` FOREIGN KEY (`id_bencana`) REFERENCES `jenis_bencana` (`id_bencana`) ON DELETE RESTRICT,
  ADD CONSTRAINT `wilayah_rawan_ibfk_3` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE RESTRICT,
  ADD CONSTRAINT `wilayah_rawan_ibfk_4` FOREIGN KEY (`id_verifikator`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
