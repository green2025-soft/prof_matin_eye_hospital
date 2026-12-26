-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 15, 2026 at 08:07 PM
-- Server version: 11.4.14-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `eyecloudportal_alams_eye_hospital`
--

-- --------------------------------------------------------

--
-- Table structure for table `investigations`
--

CREATE TABLE `investigations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `single_rate` decimal(20,2) NOT NULL DEFAULT 0.00,
  `both_rate` decimal(20,2) NOT NULL DEFAULT 0.00,
  `room_no` varchar(50) DEFAULT NULL,
  `ordering` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `investigations`
--

INSERT INTO `investigations` (`id`, `name`, `category_id`, `single_rate`, `both_rate`, `room_no`, `ordering`, `created_at`, `updated_at`) VALUES
(1, 'AUTO REFRACTION', 1, 100.00, 200.00, '205', 7, '2026-11-14 12:02:52', '2026-11-25 05:03:51'),
(2, 'BP-Single', 1, 0.00, 0.00, NULL, 2, '2026-11-14 12:03:13', '2026-11-23 04:41:54'),
(3, 'COLOUR VISION TEST', 1, 1000.00, 1000.00, NULL, 3, '2026-11-14 12:03:39', '2026-11-23 04:42:48'),
(4, 'DRESSING (MINOR)', 3, 500.00, 500.00, '206', 4, '2026-11-14 12:04:04', '2026-11-25 05:05:02'),
(5, 'EPILATION REMOVE', 1, 100.00, 200.00, NULL, 5, '2026-11-14 12:04:24', '2026-11-14 12:04:24'),
(6, 'EPILATION REMOVE-Both', 1, 100.00, 200.00, NULL, 6, '2026-11-14 12:04:47', '2026-11-14 12:04:47'),
(7, 'Intra Ocular Pressure (IOP)', 1, 500.00, 1000.00, '205', 1, '2026-11-14 12:05:13', '2026-11-25 05:03:39'),
(8, 'N/S WASH (MINOR)', 1, 100.00, 200.00, NULL, 8, '2026-11-14 12:05:40', '2026-11-14 12:05:40'),
(9, 'PAD BANDAGE', 1, 100.00, 200.00, NULL, 9, '2026-11-14 12:06:03', '2026-11-14 12:06:03'),
(10, 'RBS by Glucometer', 1, 50.00, 50.00, NULL, 10, '2026-11-14 12:06:25', '2026-11-14 12:06:25'),
(11, 'STITCH REMOVE[', 3, 100.00, 200.00, NULL, 11, '2026-11-14 12:06:50', '2026-11-25 05:04:42'),
(12, 'BIOMETRY', 2, 600.00, 1200.00, NULL, 12, '2026-11-14 12:07:15', '2026-11-23 04:46:15'),
(13, 'B-Scan (Ultrasound)', 2, 1000.00, 2000.00, '205', 13, '2026-11-14 12:07:47', '2026-11-25 05:07:38'),
(14, 'Computerised Visual Field Analysis', 2, 1500.00, 3000.00, NULL, 14, '2026-11-14 12:08:10', '2026-11-23 04:49:35'),
(15, 'Color Fundus Photograph (CFP)', 2, 500.00, 1000.00, '205', 15, '2026-11-14 12:08:35', '2026-11-25 05:06:30'),
(16, 'Fundus Fluorescein Angiogram (FFA)', 2, 2000.00, 4000.00, NULL, 16, '2026-11-14 12:09:10', '2026-11-23 04:53:53'),
(17, 'OCT Optic Disc + RNFL Analysis', 2, 2500.00, 5000.00, NULL, 17, '2026-11-14 12:09:36', '2026-11-23 04:55:43'),
(18, 'OCT Macula', 2, 2500.00, 5000.00, NULL, 18, '2026-11-14 12:10:03', '2026-11-23 04:56:45'),
(19, 'OCT Optic Disc+ RNFL+ Nacula', 2, 4000.00, 7000.00, NULL, 18, '2026-11-14 12:10:31', '2026-11-23 04:58:15'),
(20, 'OCT Anterior Chamber : Angle & Cornea', 2, 1500.00, 3000.00, NULL, 19, '2026-11-14 12:10:51', '2026-11-23 05:00:41'),
(21, 'NCT & Pachymetry', 2, 1000.00, 1000.00, NULL, 20, '2026-11-14 12:11:16', '2026-11-23 05:05:52'),
(22, 'Sac Patency Test (SPT)', 2, 500.00, 1000.00, NULL, 0, '2026-11-14 12:11:41', '2026-11-29 07:57:10'),
(23, 'SCHIRMER\'S TEST', 2, 100.00, 200.00, NULL, 22, '2026-11-14 12:12:09', '2026-11-14 12:12:09'),
(24, 'F/STAIN', 3, 100.00, 200.00, NULL, 23, '2026-11-14 12:12:44', '2026-11-14 12:12:44'),
(25, 'FUNDOSCOPY', 3, 100.00, 100.00, NULL, 24, '2026-11-14 12:13:08', '2026-11-14 12:13:08'),
(26, 'RBS', 3, 100.00, 100.00, NULL, 25, '2026-11-14 12:13:46', '2026-11-14 12:13:46'),
(27, 'Wash', 3, 200.00, 200.00, NULL, 26, '2026-11-14 12:14:07', '2026-11-14 12:14:07'),
(28, 'F.B.S/R.B.S/A.B.F', 3, 60.00, 60.00, NULL, 27, '2026-11-14 12:14:37', '2026-11-14 12:14:37'),
(29, 'CRP', 3, 200.00, 200.00, NULL, 28, '2026-11-14 12:14:59', '2026-11-14 12:14:59'),
(30, 'Blood Urea', 3, 200.00, 200.00, NULL, 29, '2026-11-14 12:15:20', '2026-11-14 12:15:20'),
(31, 'SGPT', 3, 200.00, 200.00, NULL, 30, '2026-11-14 12:15:50', '2026-11-14 12:15:50'),
(32, 'SGOT', 3, 200.00, 200.00, NULL, 31, '2026-11-14 12:16:13', '2026-11-14 12:16:13'),
(33, 'S. Bilirubin', 3, 150.00, 150.00, NULL, 32, '2026-11-14 12:16:37', '2026-11-14 12:16:37'),
(34, 'Febrile Antigen', 3, 800.00, 800.00, NULL, 33, '2026-11-14 12:17:16', '2026-11-14 12:17:16'),
(35, 'OPTICAL BIOMETRY', 2, 1100.00, 2200.00, '205', 10, '2026-11-25 04:58:23', '2026-11-25 05:04:06'),
(36, 'YAG Laser', 2, 7000.00, 0.00, NULL, 0, '2026-11-29 07:54:50', '2026-11-29 07:54:50'),
(37, 'Laser PI', 2, 7000.00, 0.00, NULL, 0, '2026-11-29 09:39:02', '2026-11-29 09:39:02'),
(38, 'Dry Eye Analysis', 2, 1000.00, 2000.00, '205', 0, '2026-12-13 08:41:17', '2026-12-13 08:41:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `investigations`
--
ALTER TABLE `investigations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `investigations_name_unique` (`name`),
  ADD KEY `investigations_category_id_foreign` (`category_id`),
  ADD KEY `investigations_ordering_id_index` (`ordering`,`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `investigations`
--
ALTER TABLE `investigations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `investigations`
--
ALTER TABLE `investigations`
  ADD CONSTRAINT `investigations_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `investigation_categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
