-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 07:34 PM
-- Server version: 8.0.27
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `parcel_tracking_sys`
--

-- --------------------------------------------------------

--
-- Table structure for table `delivery_agencies`
--

CREATE TABLE `delivery_agencies` (
  `id` int NOT NULL,
  `agency_name` varchar(100) NOT NULL,
  `contact_phone` varchar(20) NOT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `vehicle_type` varchar(50) DEFAULT NULL,
  `vehicle_count` int DEFAULT '0',
  `address` text,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `temp_password` tinyint DEFAULT '1',
  `login_access` tinyint DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `delivery_agencies`
--

INSERT INTO `delivery_agencies` (`id`, `agency_name`, `contact_phone`, `contact_email`, `vehicle_type`, `vehicle_count`, `address`, `status`, `created_at`, `username`, `password`, `temp_password`, `login_access`) VALUES
(1, 'Delivery express', '675322734', 'express@gmail.com', 'car', 4, 'Ancienne route opposite UBA', 'active', '2026-07-05 19:53:51', 'Prisma', '$2y$10$2wzPwkv6RgvTvacuZwlPSuuzRnYLTIdfQrV.jsrx9EBwRoFH8ARs2', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `parcels`
--

CREATE TABLE `parcels` (
  `id` int NOT NULL,
  `tracking_number` varchar(50) NOT NULL,
  `sender_name` varchar(100) NOT NULL,
  `sender_phone` varchar(20) NOT NULL,
  `receiver_name` varchar(100) NOT NULL,
  `receiver_phone` varchar(20) NOT NULL,
  `origin_station` varchar(100) NOT NULL,
  `destination_station` varchar(100) NOT NULL,
  `parcel_worth` decimal(10,0) DEFAULT '0',
  `assigned_trip_id` int DEFAULT NULL,
  `station_id` int DEFAULT NULL,
  `delivery_agency_id` int DEFAULT NULL,
  `pickup_time` timestamp NULL DEFAULT NULL,
  `dropoff_time` timestamp NULL DEFAULT NULL,
  `dropoff_address` text,
  `dropoff_proof` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT '0.00',
  `status` enum('booked','in_transit','arrived','picked_up','dropped_off','delivered') DEFAULT 'booked',
  `collected_by` varchar(255) DEFAULT NULL,
  `verified_by` varchar(100) DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `parcels`
--

INSERT INTO `parcels` (`id`, `tracking_number`, `sender_name`, `sender_phone`, `receiver_name`, `receiver_phone`, `origin_station`, `destination_station`, `parcel_worth`, `assigned_trip_id`, `station_id`, `delivery_agency_id`, `pickup_time`, `dropoff_time`, `dropoff_address`, `dropoff_proof`, `price`, `status`, `collected_by`, `verified_by`, `delivered_at`, `created_at`, `updated_at`) VALUES
(1, 'FT202607057760', 'Joelle ', '674040593', 'Verone', '694314338', 'General Voyage - Douala Bonaberi', 'General Voyage - Douala Bonaberi', 5000, 2, 1, NULL, NULL, NULL, NULL, NULL, 1000.00, 'arrived', NULL, NULL, NULL, '2026-07-05 19:35:08', '2026-07-08 12:45:08'),
(2, 'FT202607074889', 'Nike', '673942720', 'James', '672556434', 'General Voyage - Douala Bonaberi', 'General Voyage - Bamenda city chemist', 10000, 2, 1, NULL, NULL, NULL, NULL, NULL, 2000.00, 'in_transit', NULL, NULL, NULL, '2026-07-07 17:47:57', '2026-07-07 17:53:30'),
(3, 'FT202607079479', 'John', '672389280', 'Gills', '672349820', 'General Voyage - Douala Bonaberi', 'General Voyage - Yaounde Mvan', 10000, 1, 1, 1, NULL, NULL, NULL, NULL, 2000.00, 'picked_up', NULL, NULL, NULL, '2026-07-07 18:05:56', '2026-07-07 19:03:21'),
(4, 'FT202607073969', 'victor', '672532571', 'Sarah', '685316313', 'General Voyage - Douala Bonaberi', 'General Voyage - Bamenda city chemist', 15000, 3, 1, NULL, NULL, NULL, NULL, NULL, 2500.00, 'in_transit', NULL, NULL, NULL, '2026-07-07 18:34:29', '2026-07-07 18:38:14'),
(5, 'FT202607084190', 'James', '672536480', 'Verone', '622378345', 'General Voyage - Yaounde Mvan', 'General Voyage - Douala Bonaberi', 5000, 4, 2, NULL, NULL, NULL, NULL, NULL, 1000.00, 'arrived', NULL, NULL, NULL, '2026-07-08 12:39:58', '2026-07-08 12:45:08'),
(6, 'FT202607108963', 'Joelle Tchoffo', '674047890', 'Tchoffo Sarah', '674957530', 'General Voyage - Douala Bonaberi', 'General Voyage - Yaounde Mvan', 5000, NULL, 1, NULL, NULL, NULL, NULL, NULL, 1000.00, 'booked', NULL, NULL, NULL, '2026-07-10 10:53:31', '2026-07-10 10:53:31');

-- --------------------------------------------------------

--
-- Table structure for table `stations`
--

CREATE TABLE `stations` (
  `id` int NOT NULL,
  `station_name` varchar(100) NOT NULL,
  `branch_name` varchar(100) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `stations`
--

INSERT INTO `stations` (`id`, `station_name`, `branch_name`, `city`, `phone`, `email`, `address`, `status`, `created_at`) VALUES
(1, 'General Voyage - Douala Bonaberi', 'Bonaberi', 'Douala', '674040593', 'general@gmail.com', 'Garre routiere Bonaberi', 'active', '2026-07-05 18:17:30'),
(2, 'General Voyage - Yaounde Mvan', 'Mvan', 'Yaounde', '622053570', 'general2@gmail.com', 'opposite finex', 'active', '2026-07-07 18:54:30');

-- --------------------------------------------------------

--
-- Table structure for table `trips`
--

CREATE TABLE `trips` (
  `id` int NOT NULL,
  `bus_number` varchar(50) NOT NULL,
  `driver_name` varchar(100) NOT NULL,
  `origin` varchar(100) NOT NULL,
  `destination` varchar(100) NOT NULL,
  `departure_time` datetime NOT NULL,
  `arrival_time` datetime DEFAULT NULL,
  `status` enum('scheduled','departed','arrived','cancelled') DEFAULT 'scheduled',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `trips`
--

INSERT INTO `trips` (`id`, `bus_number`, `driver_name`, `origin`, `destination`, `departure_time`, `arrival_time`, `status`, `created_at`) VALUES
(1, 'LT 123 NB', 'James Cliffort', 'General Voyage - Douala Bonaberi', 'General voyage Yaounde Mvan', '2026-07-05 22:00:00', '2026-07-05 02:00:00', 'arrived', '2026-07-05 19:38:08'),
(2, 'LT 243 NB', 'Tchoffo Ruan', 'General Voyage - Douala Bonaberi', 'General voyage Bamenda city chemist', '2026-07-07 23:00:00', '2026-07-08 07:00:00', 'scheduled', '2026-07-07 17:52:44'),
(3, 'LT 124 NB', 'Tchoffo Joelle', 'General Voyage - Douala Bonaberi', 'General Voyage-Bamenda city chemist', '2026-07-07 00:30:00', '2026-07-08 08:20:00', 'scheduled', '2026-07-07 18:37:41'),
(4, 'LT 203 NB', 'James Charles', 'General Voyage - Yaounde Mvan', 'General voyage Douala Bonaberi', '2026-07-08 20:00:00', '2026-07-09 02:00:00', 'scheduled', '2026-07-08 12:41:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `staff_name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `role` enum('admin','station_staff','agent') DEFAULT 'admin',
  `temp_password` tinyint DEFAULT '1',
  `station_id` int DEFAULT NULL,
  `agency_id` int DEFAULT NULL,
  `agent_phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `staff_name`, `created_at`, `role`, `temp_password`, `station_id`, `agency_id`, `agent_phone`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', '2026-05-29 16:29:21', 'admin', 0, NULL, NULL, NULL),
(2, 'Sarah', '$2y$10$ZT/jOEE/4HI3.CCQyNeiMOKt07GV2sboe/7zS26I/coE1YTLokugG', 'Sarah T', '2026-07-02 17:30:59', 'station_staff', 0, 9, NULL, NULL),
(3, 'Joelle', '$2y$10$sGpgQLb8XkxcOdAHEwipdOJYZwVq9EM43mD072kW4W29ql4FfgW9a', 'Joelle Tchoffo', '2026-07-05 18:17:31', 'station_staff', 0, 1, NULL, NULL),
(4, 'verone', '$2y$10$cNuHOrhU/BPj3Wh3E9VQyOhlkwHBCkSqJf5HXoDdi/ru1T0i0.uj2', 'verone Tchoffo', '2026-07-07 18:54:30', 'station_staff', 0, 2, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `delivery_agencies`
--
ALTER TABLE `delivery_agencies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `parcels`
--
ALTER TABLE `parcels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tracking_number` (`tracking_number`),
  ADD KEY `idx_assigned_trip` (`assigned_trip_id`);

--
-- Indexes for table `stations`
--
ALTER TABLE `stations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `station_name` (`station_name`);

--
-- Indexes for table `trips`
--
ALTER TABLE `trips`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `delivery_agencies`
--
ALTER TABLE `delivery_agencies`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `parcels`
--
ALTER TABLE `parcels`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `stations`
--
ALTER TABLE `stations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `trips`
--
ALTER TABLE `trips`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
