-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 10, 2026 at 04:26 AM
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
-- Database: `inventrack`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int NOT NULL,
  `category_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`, `description`, `created_at`) VALUES
(1, 'barang', 'terserah', '2026-11-25 12:34:39'),
(2, 'Furniture', 'Perabot dan perlengkapan furnitur sekolah.', '2026-11-25 12:44:03'),
(4, 'Peralatan Kantor', 'Perlengkapan administrasi dan kebutuhan operasional sekolah.', '2026-11-25 12:47:24'),
(5, 'Peralatan Olahraga', 'Peralatan yang digunakan untuk kegiatan olahraga dan kebugaran di sekolah.', '2026-11-26 09:56:42');

-- --------------------------------------------------------

--
-- Table structure for table `condition_histories`
--

CREATE TABLE `condition_histories` (
  `id` int NOT NULL,
  `item_id` int NOT NULL,
  `user_id` int NOT NULL,
  `old_condition` enum('baik','rusak ringan','rusak berat') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `new_condition` enum('baik','rusak ringan','rusak berat') COLLATE utf8mb4_general_ci NOT NULL,
  `change_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `notes` text COLLATE utf8mb4_general_ci
) ;

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int NOT NULL,
  `category_id` int NOT NULL,
  `room_id` int NOT NULL,
  `inventory_code` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `item_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `condition_status` enum('baik','rusak ringan','rusak berat') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'baik',
  `acquisition_date` date DEFAULT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `asset_status` enum('aktif','keluar') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `category_id`, `room_id`, `inventory_code`, `item_name`, `condition_status`, `acquisition_date`, `description`, `created_at`, `updated_at`, `asset_status`) VALUES
(3, 2, 1, 'INV-001', 'Meja Komputer', 'baik', '2026-01-10', 'Meja untuk fasilitas laboratorium komputer.', '2026-12-10 03:03:27', '2026-12-10 03:03:27', 'aktif'),
(4, 2, 1, 'INV-002', 'Kursi Laboratorium', 'baik', '2026-01-12', 'Kursi untuk kebutuhan siswa di laboratorium.', '2026-12-10 03:03:27', '2026-12-10 03:03:27', 'aktif'),
(5, 4, 2, 'INV-003', 'Printer Epson', 'baik', '2026-02-05', 'Printer untuk kebutuhan administrasi sekolah.', '2026-12-10 03:03:27', '2026-12-10 03:03:27', 'aktif'),
(6, 5, 1, 'INV-004', 'Bola Basket', 'baik', '2026-02-10', 'Bola untuk kegiatan olahraga sekolah.', '2026-12-10 03:03:27', '2026-12-10 03:03:27', 'aktif'),
(7, 4, 2, 'INV-005', 'Komputer Administrasi', 'baik', '2026-03-01', 'Komputer untuk keperluan administrasi.', '2026-12-10 03:03:27', '2026-12-10 03:03:27', 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `item_movements`
--

CREATE TABLE `item_movements` (
  `id` int NOT NULL,
  `item_id` int NOT NULL,
  `user_id` int NOT NULL,
  `from_room_id` int NOT NULL,
  `to_room_id` int NOT NULL,
  `movement_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `notes` text
) ;

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int NOT NULL,
  `room_code` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `room_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `room_code`, `room_name`, `description`, `created_at`) VALUES
(1, 'LAB-01', 'Laboratorium Komputer', 'Ruangan untuk kegiatan praktik komputer dan pembelajaran teknologi.', '2026-11-25 12:50:53'),
(2, 'ADM-01', 'Ruang Administrasi', 'Ruangan untuk kegiatan administrasi dan pengelolaan sekolah.', '2026-11-25 12:56:44'),
(3, 'GUD-01', 'Gudang', 'Ruangan penyimpanan barang inventaris dan perlengkapan cadangan sekolah.', '2026-11-25 13:05:48');

-- --------------------------------------------------------

--
-- Table structure for table `stock_transactions`
--

CREATE TABLE `stock_transactions` (
  `id` int NOT NULL,
  `item_id` int NOT NULL,
  `user_id` int NOT NULL,
  `transaction_type` enum('masuk','keluar') NOT NULL,
  `quantity` int NOT NULL,
  `transaction_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text
) ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('admin','user') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `name`, `password`, `role`, `created_at`) VALUES
(1, 'admin', 'slytherin', '$2y$10$Pt/jUAsICO8TXpZDgyC0ROUt68PZH1G6Ly8z1GetDNoYl8DeHnSYe', 'admin', '2026-11-24 12:35:53'),
(3, 'user', 'Pengguna Inventaris', '$2y$10$L0m6vh1iUiSZ2x1AIps.Z.UJLW/ZJxjHZzCzJvzzbII7KCMEH0nM.', 'user', '2026-11-30 03:00:34'),
(4, 'Keai', 'Keai', '$2y$10$rtO8ie1QqLn4NrxnSg8/huIFML/qsJuBzw6diRuqVPUMcyEpMtUvu', 'user', '2026-12-06 06:52:02'),
(5, 'Gemini', 'Gemini', '$2y$10$LXAotgdLDniqlCV8I.oejOcRo/R/1dFkXwMDhjkZcx8yECiA/gBjO', 'user', '2026-12-06 07:02:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `condition_histories`
--
ALTER TABLE `condition_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_code` (`inventory_code`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `item_movements`
--
ALTER TABLE `item_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `from_room_id` (`from_room_id`),
  ADD KEY `to_room_id` (`to_room_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `room_code` (`room_code`);

--
-- Indexes for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `condition_histories`
--
ALTER TABLE `condition_histories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `item_movements`
--
ALTER TABLE `item_movements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `condition_histories`
--
ALTER TABLE `condition_histories`
  ADD CONSTRAINT `condition_histories_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `condition_histories_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `items_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `item_movements`
--
ALTER TABLE `item_movements`
  ADD CONSTRAINT `item_movements_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `item_movements_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `item_movements_ibfk_3` FOREIGN KEY (`from_room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `item_movements_ibfk_4` FOREIGN KEY (`to_room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD CONSTRAINT `stock_transactions_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `stock_transactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
