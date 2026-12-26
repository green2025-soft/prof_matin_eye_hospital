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
-- Table structure for table `investigation_categories`
--

CREATE TABLE `investigation_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `ordering` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `investigation_categories`
--

INSERT INTO `investigation_categories` (`id`, `name`, `ordering`, `created_at`, `updated_at`) VALUES
(1, 'BScan', 0, '2026-11-14 12:01:59', '2026-11-14 12:01:59'),
(2, 'EYE', 0, '2026-11-14 12:02:08', '2026-11-14 12:02:08'),
(3, 'General', 0, '2026-11-14 12:02:15', '2026-11-14 12:02:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `investigation_categories`
--
ALTER TABLE `investigation_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `investigation_categories_name_unique` (`name`),
  ADD KEY `investigation_categories_ordering_id_index` (`ordering`,`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `investigation_categories`
--
ALTER TABLE `investigation_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
