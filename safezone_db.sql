-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2026 at 03:23 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `safezone_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `is_active`, `created_at`) VALUES
(1, 'Jalan rusak', 'jalan-rusak', 1, '2026-11-24 08:03:39'),
(2, 'Banjir', 'banjir', 1, '2026-11-24 08:03:39'),
(3, 'Sampah', 'sampah', 1, '2026-11-24 08:03:39'),
(4, 'Drainase', 'drainase', 1, '2026-11-24 08:03:39'),
(5, 'Lampu jalan', 'lampu-jalan', 1, '2026-11-24 08:03:39'),
(6, 'Pohon tumbang', 'pohon-tumbang', 1, '2026-11-24 08:03:39'),
(7, 'Fasilitas umum lainnya', 'fasilitas-umum-lainnya', 1, '2026-11-24 08:03:39');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `location_label` varchar(255) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `regency` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `village` varchar(100) DEFAULT NULL,
  `administrative_label` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending_verification',
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `user_id`, `category_id`, `title`, `description`, `photo_path`, `latitude`, `longitude`, `location_label`, `province`, `regency`, `district`, `village`, `administrative_label`, `status`, `rejection_reason`, `created_at`, `updated_at`) VALUES
(2, 2, 1, 'jalan berlubang', 'jalan berlubang parah rawan terjadinya kecelakaan', 'uploads/reports/e9b6f9d4036b3318214e033a565ad96b.png', -1.3688006, 121.9627608, 'di jakarta', NULL, NULL, NULL, NULL, NULL, 'pending_verification', NULL, '2026-11-24 09:26:55', '2026-11-24 09:26:55'),
(4, 7, 2, 'banjir', 'banjir bandang di gorontalo', 'uploads/reports/9bd0e929f4df667003c9e8fea370d6d2.png', 0.6295040, 123.0506636, 'hhhh', 'Gorontalo', 'Gorontalo', 'Telaga', 'Luhu', 'Telaga, Luhu, Gorontalo', 'rejected', 'fotonya tidak benar', '2026-11-24 10:21:57', '2026-12-03 07:46:31'),
(5, 8, 2, 'Banjir Muara Angke', 'Air pasanag surut meredam kawasan pemukiman dan pelabuhan perikanan dengan ketinggian hingga 50 cm.', 'uploads/reports/3807aa6179078d6e6c588db9f43c3b1e.jpg', -6.1095260, 106.7740050, 'Pluit, penjaringan, Jakarta Utara', 'Jakarta Utara', 'Jakarta Utara', NULL, 'Pluit', 'Pluit, Jakarta Utara', 'completed', NULL, '2026-11-26 13:44:09', '2026-12-03 07:56:36'),
(7, 9, 2, 'Banjir di Jalan TB Simatupang dan Jagakarsa (Jakarta Selatan)', 'Hujan deras memicu genangan setinggi lutut orang dewasa di ruas Jalan TB Simatupang arah Pasar Minggu serta kawasan Jagakarsa (Jalan Moh. Kahfi I). Banyak sepeda motor mogok dan arus lalu lintas lumpuh selama beberapa jam, sementara 1 KK (5 jiwa) di Kelurahan Jagakarsa sempat mengungsi.', 'uploads/reports/e9229117c76ae28fe88f3b78193c621c.png', -6.2995000, 106.8214000, 'Koridor Jl. TB Simatupang – Pasar Minggu', 'Daerah Khusus Ibukota Jakarta', 'Daerah Khusus Ibukota Jakarta', 'Jakarta Selatan', 'Ragunan', 'Jakarta Selatan, Ragunan, Daerah Khusus Ibukota Jakarta', 'verified', NULL, '2026-12-03 07:41:36', '2026-12-03 07:45:47');

-- --------------------------------------------------------

--
-- Table structure for table `report_comments`
--

CREATE TABLE `report_comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `report_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `moderated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `moderated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `report_status_history`
--

CREATE TABLE `report_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `report_id` bigint(20) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `report_status_history`
--

INSERT INTO `report_status_history` (`id`, `report_id`, `changed_by`, `old_status`, `new_status`, `note`, `created_at`) VALUES
(2, 2, 2, NULL, 'pending_verification', 'Laporan dibuat dan menunggu verifikasi SAFEZONE.', '2026-11-24 09:26:55'),
(8, 4, 7, NULL, 'pending_verification', 'Laporan dibuat dan menunggu verifikasi SAFEZONE.', '2026-11-24 10:21:57'),
(9, 5, 8, NULL, 'pending_verification', 'Laporan dibuat dan menunggu verifikasi SAFEZONE.', '2026-11-26 13:44:09'),
(10, 5, 2, 'pending_verification', 'verified', 'Laporan Valid', '2026-11-26 13:46:20'),
(11, 7, 9, NULL, 'pending_verification', 'Laporan dibuat dan menunggu verifikasi SAFEZONE.', '2026-12-03 07:41:36'),
(12, 7, 2, 'pending_verification', 'verified', 'sudah terverifikasi', '2026-12-03 07:45:47'),
(13, 4, 2, 'pending_verification', 'rejected', 'fotonya tidak benar', '2026-12-03 07:46:31'),
(14, 5, 2, 'verified', 'forwarded', 'lanjuttttttt', '2026-12-03 07:54:58'),
(15, 5, 2, 'forwarded', 'in_progress', 'updateeeee', '2026-12-03 07:55:36'),
(16, 5, 2, 'in_progress', 'completed', 'sudah selesai, sikon sudah kembali normal seperti biasanya', '2026-12-03 07:56:36');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `province_id` varchar(10) DEFAULT NULL,
  `province_name` varchar(100) DEFAULT NULL,
  `regency_id` varchar(10) DEFAULT NULL,
  `regency_name` varchar(100) DEFAULT NULL,
  `district_id` varchar(10) DEFAULT NULL,
  `district_name` varchar(100) DEFAULT NULL,
  `village_id` varchar(20) DEFAULT NULL,
  `village_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `province_id`, `province_name`, `regency_id`, `regency_name`, `district_id`, `district_name`, `village_id`, `village_name`, `created_at`) VALUES
(2, 'Tes Safezone', 'tessafezone@gmail.com', '$2y$10$NSLkYw..ezKnQCAU4IvqjuXNIfLs8tVac2w.W6LywAmD5/stsvYX6', 'admin', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-24 08:55:04'),
(7, 'pelapor1', 'tespelapor1@gmail.com', '$2y$10$Rze4miPljiqUx3QSgJ1cieKjG98DNeIXw935NzlI2rpwL/TLAe2Be', 'user', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-24 10:19:25'),
(8, 'bani', 'banialbani@gmail.com', '$2y$10$HA9q6HyXzU0rr69xipbkGOVV21cPbFbP5XONYzU0qNbaP9BR.gbvG', 'user', '31', 'DKI JAKARTA', '3173', 'KOTA JAKARTA PUSAT', '3173060', 'KEMAYORAN', '3173060007', 'KEMAYORAN', '2026-11-26 13:19:37'),
(9, 'melisa', 'meli22@gmail.com', '$2y$10$sQbh5JSnxTtbwZeNTA5hcOZkyBMtZlojqqt0FBCo9U/pmSiRMVeHe', 'user', '34', 'DI YOGYAKARTA', '3402', 'KABUPATEN BANTUL', '3402090', 'IMOGIRI', '3402090007', 'IMOGIRI', '2026-12-03 07:28:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reports_user` (`user_id`),
  ADD KEY `fk_reports_category` (`category_id`),
  ADD KEY `idx_reports_status_created` (`status`,`created_at`),
  ADD KEY `idx_reports_location` (`latitude`,`longitude`);

--
-- Indexes for table `report_comments`
--
ALTER TABLE `report_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_report_comments_user` (`user_id`),
  ADD KEY `fk_report_comments_moderator` (`moderated_by`),
  ADD KEY `idx_report_comments_report_status_created` (`report_id`,`status`,`created_at`),
  ADD KEY `idx_report_comments_status_created` (`status`,`created_at`);

--
-- Indexes for table `report_status_history`
--
ALTER TABLE `report_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_status_history_user` (`changed_by`),
  ADD KEY `idx_status_history_report_created` (`report_id`,`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `report_comments`
--
ALTER TABLE `report_comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `report_status_history`
--
ALTER TABLE `report_status_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `fk_reports_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `report_comments`
--
ALTER TABLE `report_comments`
  ADD CONSTRAINT `fk_report_comments_moderator` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_report_comments_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_report_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `report_status_history`
--
ALTER TABLE `report_status_history`
  ADD CONSTRAINT `fk_status_history_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_status_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
