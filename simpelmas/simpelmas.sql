-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 15 Jun 2026 pada 15.38
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `simpelmas`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `aktivitas`
--

CREATE TABLE `aktivitas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `aksi` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `aktivitas`
--

INSERT INTO `aktivitas` (`id`, `user_id`, `aksi`, `created_at`) VALUES
(2, 1, 'Menyelesaikan laporan \"Jalan Berlubang di Depan Pasar Sukamaju\"', '2025-05-15 16:30:00'),
(5, 5, 'Mendaftar sebagai pengguna baru', '2026-06-15 01:06:20'),
(6, 1, 'Menghapus user #2', '2026-06-15 01:06:50'),
(7, 1, 'Menghapus user #3', '2026-06-15 01:06:54'),
(8, 1, 'Menghapus user #4', '2026-06-15 01:06:57'),
(9, 5, 'Membuat laporan \"Jalanan Rusak\"', '2026-06-15 01:10:27'),
(10, 1, 'Memverifikasi laporan #7', '2026-06-15 01:12:13'),
(11, 1, 'Mengubah laporan #7', '2026-06-15 01:12:26'),
(12, 5, 'Menambah komentar pada laporan #7', '2026-06-15 01:13:50'),
(13, 1, 'Membalas diskusi laporan #7', '2026-06-15 01:14:48'),
(14, 1, 'Memberi tanggapan pada laporan #7 (status: Ditindaklanjuti)', '2026-06-15 01:15:35'),
(15, 5, 'Menambah komentar pada laporan #7', '2026-06-15 01:16:04'),
(16, 1, 'Memberi tanggapan pada laporan #7 (status: Selesai)', '2026-06-15 01:16:41'),
(17, 5, 'Memberi penilaian 5 bintang pada laporan #7', '2026-06-15 01:17:01'),
(18, 5, 'Membuat topik forum: Bapak Lurah periode ini keren banget', '2026-06-15 01:20:07');

-- --------------------------------------------------------

--
-- Struktur dari tabel `forum_komentar`
--

CREATE TABLE `forum_komentar` (
  `id` int(11) NOT NULL,
  `topik_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `isi` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `is_hidden` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `forum_komentar`
--

INSERT INTO `forum_komentar` (`id`, `topik_id`, `user_id`, `isi`, `foto`, `is_hidden`, `created_at`) VALUES
(5, 4, 1, 'haha bisa aja mas', NULL, 0, '2026-06-15 01:20:29');

-- --------------------------------------------------------

--
-- Struktur dari tabel `forum_topik`
--

CREATE TABLE `forum_topik` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `isi` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `is_hidden` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `forum_topik`
--

INSERT INTO `forum_topik` (`id`, `user_id`, `judul`, `isi`, `foto`, `is_hidden`, `created_at`) VALUES
(4, 5, 'Bapak Lurah periode ini keren banget', 'Halo warga, nerasa engga kalo lurah tahun ini keren banget', 'foto_20260614202007_a9e4b408.jpg', 0, '2026-06-15 01:20:07');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `icon` varchar(60) DEFAULT 'bi-folder',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`, `icon`, `created_at`) VALUES
(1, 'Infrastruktur Jalan', 'bi-cone-striped', '2026-06-15 01:05:24'),
(2, 'Penerangan Jalan', 'bi-lightbulb', '2026-06-15 01:05:24'),
(3, 'Kebersihan & Sampah', 'bi-trash3', '2026-06-15 01:05:24'),
(4, 'Saluran Air & Drainase', 'bi-droplet', '2026-06-15 01:05:24'),
(5, 'Fasilitas Umum', 'bi-building', '2026-06-15 01:05:24'),
(6, 'Keamanan & Ketertiban', 'bi-shield-check', '2026-06-15 01:05:24'),
(7, 'Lainnya', 'bi-three-dots', '2026-06-15 01:05:24');

-- --------------------------------------------------------

--
-- Struktur dari tabel `lampiran`
--

CREATE TABLE `lampiran` (
  `id` int(11) NOT NULL,
  `laporan_id` int(11) NOT NULL,
  `tipe` enum('foto','video') NOT NULL DEFAULT 'foto',
  `file` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `lampiran`
--

INSERT INTO `lampiran` (`id`, `laporan_id`, `tipe`, `file`, `created_at`) VALUES
(8, 7, 'foto', 'foto_20260614201027_acf6030a.jpg', '2026-06-15 01:10:27'),
(9, 7, 'foto', 'foto_20260614201027_e3ecbec0.jpg', '2026-06-15 01:10:27'),
(10, 7, 'video', 'video_20260614201027_e8227e57.mp4', '2026-06-15 01:10:27');

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan`
--

CREATE TABLE `laporan` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `judul` varchar(180) NOT NULL,
  `lokasi` varchar(255) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `foto_laporan` varchar(255) NOT NULL,
  `status` enum('Menunggu Verifikasi','Diproses','Ditindaklanjuti','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
  `tanggal_kejadian` date DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `laporan`
--

INSERT INTO `laporan` (`id`, `user_id`, `kategori_id`, `judul`, `lokasi`, `latitude`, `longitude`, `deskripsi`, `foto_laporan`, `status`, `tanggal_kejadian`, `created_at`, `updated_at`) VALUES
(7, 5, 1, 'Jalanan Rusak', 'jl. Kupang Gunung Jaya', -7.2820134, 112.7229730, 'Mohon dilakukan perbaikan jalan rusak di Jl. Raya (nama jalan), tepatnya sekitar 50 meter setelah pertigaan (patokan). Terdapat beberapa lubang dan permukaan aspal yang mengelupas pada jalur kiri dengan ukuran terbesar sekitar 80 × 60 cm dan kedalaman ±10 cm. Kondisi ini membahayakan pengendara sepeda motor dan menyebabkan kendaraan harus menghindar secara mendadak, terutama saat hujan dan malam hari. Mohon pengecekan lapangan serta pemasangan rambu peringatan sementara sebelum perbaikan permanen dilakukan.', 'foto_20260614201027_acf6030a.jpg', 'Selesai', '2026-06-14', '2026-06-15 01:10:27', '2026-06-15 01:16:41');

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan_komentar`
--

CREATE TABLE `laporan_komentar` (
  `id` int(11) NOT NULL,
  `laporan_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `isi` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `laporan_komentar`
--

INSERT INTO `laporan_komentar` (`id`, `laporan_id`, `user_id`, `isi`, `created_at`) VALUES
(1, 7, 5, 'Kira kira pengerjaan dimulai kapan ya pak?', '2026-06-15 01:13:50'),
(2, 7, 1, '1 sampai 2 hari mungkin mas', '2026-06-15 01:14:48'),
(3, 7, 5, 'Semangat ya pak', '2026-06-15 01:16:04');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `pesan` varchar(255) NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `judul`, `pesan`, `url`, `is_read`, `created_at`) VALUES
(1, 1, 'Laporan baru menunggu verifikasi', 'LAP-2026-0007 — \"Jalanan Rusak\" dari Ilham Ardiansah', 'admin/verifikasi.php', 1, '2026-06-15 01:10:27'),
(2, 5, 'Laporan diverifikasi', 'LAP-2026-0007 — \"Jalanan Rusak\" telah diverifikasi dan sedang diproses.', 'user/detail.php?id=7', 1, '2026-06-15 01:12:13'),
(3, 1, 'Balasan warga pada laporan', 'LAP-2026-0007 — Ilham Ardiansah menulis komentar.', 'admin/detail.php?id=7', 0, '2026-06-15 01:13:50'),
(4, 5, 'Balasan petugas pada laporan', 'LAP-2026-0007 — petugas membalas diskusi laporan Anda.', 'user/detail.php?id=7', 0, '2026-06-15 01:14:48'),
(5, 5, 'Tanggapan baru pada laporan Anda', 'LAP-2026-0007 — \"Jalanan Rusak\" kini berstatus Ditindaklanjuti.', 'user/detail.php?id=7', 0, '2026-06-15 01:15:35'),
(6, 1, 'Balasan warga pada laporan', 'LAP-2026-0007 — Ilham Ardiansah menulis komentar.', 'admin/detail.php?id=7', 0, '2026-06-15 01:16:04'),
(7, 5, 'Laporan selesai ditangani', 'LAP-2026-0007 — \"Jalanan Rusak\" kini berstatus Selesai.', 'user/detail.php?id=7', 0, '2026-06-15 01:16:41');

-- --------------------------------------------------------

--
-- Struktur dari tabel `penilaian`
--

CREATE TABLE `penilaian` (
  `id` int(11) NOT NULL,
  `laporan_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `komentar` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `penilaian`
--

INSERT INTO `penilaian` (`id`, `laporan_id`, `user_id`, `rating`, `komentar`, `created_at`) VALUES
(2, 7, 5, 5, 'Pengerjaan sangat cepat', '2026-06-15 01:17:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tanggapan`
--

CREATE TABLE `tanggapan` (
  `id` int(11) NOT NULL,
  `laporan_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `isi_tanggapan` text NOT NULL,
  `foto_penyelesaian` varchar(255) DEFAULT NULL,
  `status_set` varchar(40) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tanggapan`
--

INSERT INTO `tanggapan` (`id`, `laporan_id`, `admin_id`, `isi_tanggapan`, `foto_penyelesaian`, `status_set`, `created_at`) VALUES
(6, 7, 1, 'Jalanan Segera di perbaiki, terima kasih atas laporannya', NULL, 'Diproses', '2026-06-15 01:12:13'),
(7, 7, 1, 'Jalan sedang di perbaiki', 'penyelesaian_6a2eefc7c25e5_1781460935.jpg', 'Ditindaklanjuti', '2026-06-15 01:15:35'),
(8, 7, 1, 'Jalan telah selesai dan dapat dinikmati warga', 'penyelesaian_6a2ef00974071_1781461001.jpg', 'Selesai', '2026-06-15 01:16:41');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `foto_profil` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `no_hp`, `tanggal_lahir`, `jenis_kelamin`, `alamat`, `role`, `foto_profil`, `created_at`) VALUES
(1, 'Admin Kelurahan', 'admin@simpelmas.id', '$2y$10$uaOVF2D226ulmktFiUaf8OZ9NHjfJfHMgh0AsW8EyM.9ETgU7C9Zq', '081200001111', NULL, NULL, 'Kantor Kelurahan UNUSA', 'admin', NULL, '2026-06-15 01:05:24'),
(5, 'Ilham Ardiansah', 'ilham.ardiansah30@gmail.com', '$2y$10$taXnX8c7fQYIQSclSJ3V/eaZp3HzcQmhHoqLlRD62s3KlBA7tLoTq', '081357018437', '2004-04-30', 'Laki-laki', 'Jl. Kupang Gunung Jaya', 'user', NULL, '2026-06-15 01:06:20');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `aktivitas`
--
ALTER TABLE `aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `forum_komentar`
--
ALTER TABLE `forum_komentar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `topik_id` (`topik_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `forum_topik`
--
ALTER TABLE `forum_topik`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `lampiran`
--
ALTER TABLE `lampiran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`);

--
-- Indeks untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `kategori_id` (`kategori_id`);

--
-- Indeks untuk tabel `laporan_komentar`
--
ALTER TABLE `laporan_komentar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `penilaian`
--
ALTER TABLE `penilaian`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_laporan` (`laporan_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `tanggapan`
--
ALTER TABLE `tanggapan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `aktivitas`
--
ALTER TABLE `aktivitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `forum_komentar`
--
ALTER TABLE `forum_komentar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `forum_topik`
--
ALTER TABLE `forum_topik`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `lampiran`
--
ALTER TABLE `lampiran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `laporan`
--
ALTER TABLE `laporan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `laporan_komentar`
--
ALTER TABLE `laporan_komentar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `penilaian`
--
ALTER TABLE `penilaian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `tanggapan`
--
ALTER TABLE `tanggapan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `aktivitas`
--
ALTER TABLE `aktivitas`
  ADD CONSTRAINT `aktivitas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `forum_komentar`
--
ALTER TABLE `forum_komentar`
  ADD CONSTRAINT `forum_komentar_ibfk_1` FOREIGN KEY (`topik_id`) REFERENCES `forum_topik` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `forum_komentar_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `forum_topik`
--
ALTER TABLE `forum_topik`
  ADD CONSTRAINT `forum_topik_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `lampiran`
--
ALTER TABLE `lampiran`
  ADD CONSTRAINT `lampiran_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD CONSTRAINT `laporan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `laporan_ibfk_2` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`);

--
-- Ketidakleluasaan untuk tabel `laporan_komentar`
--
ALTER TABLE `laporan_komentar`
  ADD CONSTRAINT `laporan_komentar_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `laporan_komentar_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `penilaian`
--
ALTER TABLE `penilaian`
  ADD CONSTRAINT `penilaian_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `penilaian_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tanggapan`
--
ALTER TABLE `tanggapan`
  ADD CONSTRAINT `tanggapan_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tanggapan_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
