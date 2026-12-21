-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 21, 2026 at 05:46 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fjb_itenas`
--

-- --------------------------------------------------------

--
-- Table structure for table `campus_locations`
--

CREATE TABLE `campus_locations` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `campus_locations`
--

INSERT INTO `campus_locations` (`id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Selasar Gedung A (Rektorat)', 'Area terang dan ramai dekat pos satpam utama.', 1, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(2, 'Lobby Perpustakaan Itenas', 'Area duduk depan pintu masuk perpustakaan.', 1, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(3, 'Area Kantin Utama Itenas', 'Meja area tengah kantin kampus.', 1, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(4, 'Gazebo Taman Tengah Kampus', 'Area terbuka di sekitar taman utama.', 1, '2026-12-21 05:44:21', '2026-12-21 05:44:21');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Elektronik & Aksesoris', 'elektronik-aksesoris', 'Laptop, mouse, charger, kalkulator teknik, dll.', 1, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(2, 'Buku & Alat Kuliah', 'buku-alat-kuliah', 'Buku diktat, modul kuliah, alat gambar teknik, dll.', 1, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(3, 'Fashion & Perlengkapan', 'fashion-perlengkapan', 'Jaket himpunan, tas, sepatu, dll.', 1, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(4, 'Lainnya', 'lainnya', 'Barang keperluan kampus lainnya.', 1, '2026-12-21 05:44:21', '2026-12-21 05:44:21');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL COMMENT 'Penjual / pemilik produk',
  `category_id` bigint UNSIGNED NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `condition` enum('baru','bekas_seperti_baru','bekas_baik','bekas_cukup') COLLATE utf8mb4_unicode_ci NOT NULL,
  `moderation_status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `availability_status` enum('available','reserved','sold_out','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `moderated_by` bigint UNSIGNED DEFAULT NULL COMMENT 'Admin yang memoderasi',
  `moderated_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `user_id`, `category_id`, `name`, `slug`, `description`, `price`, `condition`, `moderation_status`, `availability_status`, `moderated_by`, `moderated_at`, `rejection_reason`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 2, 1, 'Produk Dummy 1 - Kalkulator Casio', 'produk-dummy-1-kalkulator-casio', 'Ini adalah data dummy 1 untuk pengujian katalog (status Approved).', 225000.00, 'bekas_seperti_baru', 'approved', 'available', 1, '2026-12-21 05:44:21', NULL, '2026-12-21 05:44:21', '2026-12-21 05:44:21', NULL),
(2, 2, 2, 'Produk Dummy 2 - Tabung Gambar', 'produk-dummy-2-tabung-gambar', 'Ini adalah data dummy 2 untuk pengujian moderasi (status Pending).', 75000.00, 'bekas_baik', 'pending', 'available', NULL, NULL, NULL, '2026-12-21 05:44:21', '2026-12-21 05:44:21', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_path`, `is_primary`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'products/dummy-1-foto-1.jpg', 1, 1, '2026-12-21 05:44:22', '2026-12-21 05:44:22'),
(2, 1, 'products/dummy-1-foto-2.jpg', 0, 2, '2026-12-21 05:44:22', '2026-12-21 05:44:22'),
(3, 2, 'products/dummy-2-foto-1.jpg', 1, 1, '2026-12-21 05:44:22', '2026-12-21 05:44:22');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` bigint UNSIGNED NOT NULL,
  `transaction_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `buyer_id` bigint UNSIGNED NOT NULL,
  `seller_id` bigint UNSIGNED NOT NULL,
  `campus_location_id` bigint UNSIGNED NOT NULL,
  `agreed_price` decimal(12,2) NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `status` enum('pending','accepted','rejected','check_in','completed','cancelled','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `buyer_checked_in_at` timestamp NULL DEFAULT NULL,
  `seller_checked_in_at` timestamp NULL DEFAULT NULL,
  `buyer_checked_out_at` timestamp NULL DEFAULT NULL,
  `seller_checked_out_at` timestamp NULL DEFAULT NULL,
  `cancelled_by` bigint UNSIGNED DEFAULT NULL,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin','developer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `user_type` enum('mahasiswa','dosen','staf_akademik','staf_non_akademik','lainnya') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `user_type`, `phone`, `avatar`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Dummy 1 (Admin)', 'dummy1@itenas.ac.id', '2026-12-21 05:44:21', 'REPLACE_WITH_BCRYPT_HASH', 'admin', 'staf_akademik', '081200000001', NULL, 1, NULL, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(2, 'Dummy 2 (User)', 'dummy2@mhs.itenas.ac.id', '2026-12-21 05:44:21', 'REPLACE_WITH_BCRYPT_HASH', 'user', 'mahasiswa', '081200000002', NULL, 1, NULL, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(3, 'Dummy 3 (User)', 'dummy3@mhs.itenas.ac.id', '2026-12-21 05:44:21', 'REPLACE_WITH_BCRYPT_HASH', 'user', 'mahasiswa', '081200000003', NULL, 1, NULL, '2026-12-21 05:44:21', '2026-12-21 05:44:21'),
(4, 'Dummy 4 (Developer)', 'dummy4@itenas.ac.id', '2026-12-21 05:44:21', 'REPLACE_WITH_BCRYPT_HASH', 'developer', 'mahasiswa', '081200000004', NULL, 1, NULL, '2026-12-21 05:44:21', '2026-12-21 05:44:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `campus_locations`
--
ALTER TABLE `campus_locations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campus_locations_is_active_index` (`is_active`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `categories_slug_unique` (`slug`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_slug_unique` (`slug`),
  ADD KEY `products_catalog_filter_index` (`moderation_status`,`availability_status`,`category_id`,`price`),
  ADD KEY `products_name_index` (`name`),
  ADD KEY `products_user_id_foreign` (`user_id`),
  ADD KEY `products_moderated_by_foreign` (`moderated_by`),
  ADD KEY `products_category_id_foreign` (`category_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_images_product_id_index` (`product_id`,`is_primary`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transactions_code_unique` (`transaction_code`),
  ADD KEY `transactions_product_status_index` (`product_id`,`status`),
  ADD KEY `transactions_buyer_status_index` (`buyer_id`,`status`),
  ADD KEY `transactions_seller_status_index` (`seller_id`,`status`),
  ADD KEY `transactions_location_foreign` (`campus_location_id`),
  ADD KEY `transactions_cancelled_by_foreign` (`cancelled_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_role_index` (`role`),
  ADD KEY `users_is_active_index` (`is_active`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `campus_locations`
--
ALTER TABLE `campus_locations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `products_moderated_by_foreign` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `products_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_buyer_id_foreign` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `transactions_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `transactions_location_id_foreign` FOREIGN KEY (`campus_location_id`) REFERENCES `campus_locations` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `transactions_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `transactions_seller_id_foreign` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
