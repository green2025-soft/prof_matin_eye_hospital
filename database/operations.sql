-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 15, 2026 at 08:11 PM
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
-- Table structure for table `operations`
--

CREATE TABLE `operations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `single_rate` decimal(20,2) NOT NULL DEFAULT 0.00,
  `both_rate` decimal(20,2) NOT NULL DEFAULT 0.00,
  `commission_type` varchar(10) DEFAULT NULL,
  `commission_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `commission_amount` decimal(20,2) NOT NULL DEFAULT 0.00,
  `ordering` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `operations`
--

INSERT INTO `operations` (`id`, `name`, `category_id`, `single_rate`, `both_rate`, `commission_type`, `commission_percent`, `commission_amount`, `ordering`, `created_at`, `updated_at`) VALUES
(1, 'COMPLICATED OPERATION', 1, 30000.00, 30000.00, 'minor', 0.00, 0.00, 0, '2026-11-14 12:31:10', '2026-11-14 12:32:11'),
(2, 'EXCISION', 1, 13000.00, 13000.00, 'minor', 0.00, 0.00, 0, '2026-11-14 12:31:52', '2026-11-14 12:32:20'),
(3, 'SICS with PCIOL(Catra Cure- PMMA)- INDIA', 1, 5000.00, 5000.00, 'iol', 0.00, 0.00, 0, '2026-11-14 12:32:47', '2026-11-14 12:32:47'),
(4, 'SICS with PCIOL (US Vision – PMMA) – USA', 1, 12000.00, 12000.00, 'iol', 0.00, 0.00, 0, '2026-11-14 12:33:17', '2026-11-14 12:33:17'),
(5, 'Terizium', 1, 15000.00, 15000.00, 'iol', 0.00, 0.00, 0, '2026-11-23 05:24:28', '2026-11-23 05:24:28'),
(6, 'Phaco Cataract Packages (1)', 1, 80000.00, 0.00, 'iol', 0.00, 0.00, 0, '2026-11-23 05:28:22', '2026-11-23 05:34:33'),
(7, 'Phaco Cataract Packages (2)', 1, 60000.00, 0.00, 'iol', 0.00, 0.00, 0, '2026-11-23 05:36:10', '2026-11-23 05:36:10'),
(8, 'Phaco Cataract Packages (3)', 1, 50000.00, 0.00, 'iol', 0.00, 0.00, 0, '2026-11-23 05:36:58', '2026-11-23 05:36:58'),
(9, 'Phaco Cataract Packages (4)', 1, 40000.00, 0.00, 'iol', 0.00, 0.00, 0, '2026-11-23 05:37:29', '2026-11-23 05:37:29'),
(10, 'Phaco Cataract Packages (5)', 1, 30000.00, 0.00, 'iol', 0.00, 0.00, 0, '2026-11-23 05:38:07', '2026-11-23 05:38:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `operations`
--
ALTER TABLE `operations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `operations_name_unique` (`name`),
  ADD KEY `operations_category_id_foreign` (`category_id`),
  ADD KEY `operations_ordering_id_index` (`ordering`,`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `operations`
--
ALTER TABLE `operations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `operations`
--
ALTER TABLE `operations`
  ADD CONSTRAINT `operations_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `operation_categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
