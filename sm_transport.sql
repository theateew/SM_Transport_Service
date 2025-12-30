-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 29, 2025 at 03:36 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sm_transport`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int NOT NULL,
  `booking_code` varchar(20) NOT NULL,
  `user_id` int NOT NULL,
  `schedule_id` int NOT NULL,
  `seat_id` int NOT NULL,
  `passenger_name` varchar(100) NOT NULL,
  `passenger_phone` varchar(20) NOT NULL,
  `passenger_email` varchar(100) DEFAULT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `booking_type` enum('online','offline') DEFAULT 'online',
  `booking_status` enum('pending','confirmed','cancelled') DEFAULT 'pending',
  `booked_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `booking_code`, `user_id`, `schedule_id`, `seat_id`, `passenger_name`, `passenger_phone`, `passenger_email`, `total_price`, `booking_type`, `booking_status`, `booked_by`, `created_at`, `updated_at`) VALUES
(1, 'BK20251229D940C4', 2, 2, 32, 'Rosyid Hanafitri Utomo', '089519694775', 'rosyidha41@gmail.com', 380000.00, 'online', 'confirmed', NULL, '2025-12-29 08:21:33', '2025-12-29 08:21:52');

-- --------------------------------------------------------

--
-- Table structure for table `buses`
--

CREATE TABLE `buses` (
  `id` int NOT NULL,
  `bus_number` varchar(20) NOT NULL,
  `license_plate` varchar(20) NOT NULL,
  `bus_type` varchar(50) NOT NULL,
  `total_seats` int NOT NULL,
  `status` enum('active','maintenance','inactive') DEFAULT 'active',
  `facilities` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `buses`
--

INSERT INTO `buses` (`id`, `bus_number`, `license_plate`, `bus_type`, `total_seats`, `status`, `facilities`, `created_at`, `updated_at`) VALUES
(1, 'R001', 'AD 1934 FF', 'Executive', 28, 'active', 'AC & Kebersihan lebih baik, TV, Sistem audio, Wi-Fi, USB Toilet, Snack Makan', '2025-12-29 04:59:35', '2025-12-29 04:59:35'),
(2, 'R002', 'AD 1835 FF', 'VIP', 34, 'active', 'AC, TV, Sistem audio, Wi-Fi, USB, Tolilet Makan', '2025-12-29 05:01:33', '2025-12-29 05:01:33'),
(3, 'R-003', 'B 1234 ABC', 'Executive', 38, 'active', 'AC, WiFi, TV, Snack, Toilet', '2025-12-29 08:12:05', '2025-12-29 08:12:05'),
(4, 'R-004', 'B 5678 DEF', 'VIP', 28, 'active', 'AC, WiFi, TV, Reclining Seat, Toilet, Snack Premium', '2025-12-29 08:12:05', '2025-12-29 08:12:05'),
(5, 'R-005', 'B 9012 GHI', 'Ekonomi', 48, 'active', 'AC, TV', '2025-12-29 08:12:05', '2025-12-29 08:12:05'),
(6, 'R-006', 'AD 3456 LF', 'Executive', 38, 'inactive', 'AC, WiFi, TV, Snack, Toilet', '2025-12-29 08:12:05', '2025-12-29 08:12:32'),
(7, 'R-007', 'AD 7890 OF', 'SLEEPER', 22, 'active', 'AC, WiFi, TV, Sleeper Seat, Toilet, Snack Premium', '2025-12-29 08:12:05', '2025-12-29 08:12:05');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','warning','success','danger') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int NOT NULL,
  `booking_id` int NOT NULL,
  `payment_method` enum('cash','transfer','ewallet') NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `payment_status` enum('pending','success','failed') DEFAULT 'pending',
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `payment_method`, `payment_amount`, `payment_status`, `payment_proof`, `payment_date`, `verified_by`, `verified_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'cash', 380000.00, 'success', '', '2025-12-29 15:21:52', NULL, NULL, '2025-12-29 08:21:52', '2025-12-29 08:21:52');

-- --------------------------------------------------------

--
-- Table structure for table `routes`
--

CREATE TABLE `routes` (
  `id` int NOT NULL,
  `origin_city` varchar(100) NOT NULL,
  `destination_city` varchar(100) NOT NULL,
  `distance_km` decimal(10,2) DEFAULT NULL,
  `estimated_duration` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `routes`
--

INSERT INTO `routes` (`id`, `origin_city`, `destination_city`, `distance_km`, `estimated_duration`, `status`, `created_at`, `updated_at`) VALUES
(1, 'solo', 'Jakarta(PG)', 650.00, '10', 'active', '2025-12-29 08:01:35', '2025-12-29 08:01:35'),
(2, 'Jakarta', 'Solo', 650.00, '10', 'active', '2025-12-29 08:13:57', '2025-12-29 08:13:57'),
(3, 'Jakarta', 'Malang', 720.00, '12', 'active', '2025-12-29 08:17:17', '2025-12-29 08:17:17');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int NOT NULL,
  `bus_id` int NOT NULL,
  `route_id` int NOT NULL,
  `departure_date` date NOT NULL,
  `departure_time` time NOT NULL,
  `arrival_time` time DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `available_seats` int NOT NULL,
  `status` enum('available','full','cancelled','completed') DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `bus_id`, `route_id`, `departure_date`, `departure_time`, `arrival_time`, `price`, `available_seats`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2025-12-29', '19:00:00', '05:00:00', 380000.00, 28, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(2, 3, 2, '2025-12-30', '19:00:00', '05:00:00', 380000.00, 37, 'available', '2025-12-29 08:14:56', '2025-12-29 08:21:33'),
(3, 5, 2, '2025-12-29', '07:00:00', '18:00:00', 320000.00, 48, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(4, 7, 3, '2026-12-29', '20:00:00', '08:00:00', 450000.00, 22, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(5, 7, 1, '2025-12-30', '17:00:00', '05:00:00', 380000.00, 22, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12');

-- --------------------------------------------------------

--
-- Table structure for table `seats`
--

CREATE TABLE `seats` (
  `id` int NOT NULL,
  `schedule_id` int NOT NULL,
  `seat_number` int NOT NULL,
  `status` enum('available','booked','sold') DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `seats`
--

INSERT INTO `seats` (`id`, `schedule_id`, `seat_number`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(2, 1, 2, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(3, 1, 3, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(4, 1, 4, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(5, 1, 5, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(6, 1, 6, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(7, 1, 7, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(8, 1, 8, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(9, 1, 9, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(10, 1, 10, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(11, 1, 11, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(12, 1, 12, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(13, 1, 13, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(14, 1, 14, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(15, 1, 15, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(16, 1, 16, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(17, 1, 17, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(18, 1, 18, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(19, 1, 19, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(20, 1, 20, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(21, 1, 21, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(22, 1, 22, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(23, 1, 23, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(24, 1, 24, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(25, 1, 25, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(26, 1, 26, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(27, 1, 27, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(28, 1, 28, 'available', '2025-12-29 08:03:32', '2025-12-29 08:03:32'),
(29, 2, 1, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(30, 2, 2, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(31, 2, 3, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(32, 2, 4, 'sold', '2025-12-29 08:14:56', '2025-12-29 08:21:52'),
(33, 2, 5, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(34, 2, 6, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(35, 2, 7, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(36, 2, 8, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(37, 2, 9, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(38, 2, 10, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(39, 2, 11, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(40, 2, 12, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(41, 2, 13, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(42, 2, 14, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(43, 2, 15, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(44, 2, 16, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(45, 2, 17, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(46, 2, 18, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(47, 2, 19, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(48, 2, 20, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(49, 2, 21, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(50, 2, 22, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(51, 2, 23, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(52, 2, 24, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(53, 2, 25, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(54, 2, 26, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(55, 2, 27, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(56, 2, 28, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(57, 2, 29, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(58, 2, 30, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(59, 2, 31, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(60, 2, 32, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(61, 2, 33, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(62, 2, 34, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(63, 2, 35, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(64, 2, 36, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(65, 2, 37, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(66, 2, 38, 'available', '2025-12-29 08:14:56', '2025-12-29 08:14:56'),
(67, 3, 1, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(68, 3, 2, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(69, 3, 3, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(70, 3, 4, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(71, 3, 5, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(72, 3, 6, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(73, 3, 7, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(74, 3, 8, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(75, 3, 9, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(76, 3, 10, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(77, 3, 11, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(78, 3, 12, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(79, 3, 13, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(80, 3, 14, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(81, 3, 15, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(82, 3, 16, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(83, 3, 17, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(84, 3, 18, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(85, 3, 19, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(86, 3, 20, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(87, 3, 21, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(88, 3, 22, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(89, 3, 23, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(90, 3, 24, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(91, 3, 25, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(92, 3, 26, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(93, 3, 27, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(94, 3, 28, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(95, 3, 29, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(96, 3, 30, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(97, 3, 31, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(98, 3, 32, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(99, 3, 33, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(100, 3, 34, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(101, 3, 35, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(102, 3, 36, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(103, 3, 37, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(104, 3, 38, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(105, 3, 39, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(106, 3, 40, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(107, 3, 41, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(108, 3, 42, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(109, 3, 43, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(110, 3, 44, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(111, 3, 45, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(112, 3, 46, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(113, 3, 47, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(114, 3, 48, 'available', '2025-12-29 08:16:47', '2025-12-29 08:16:47'),
(115, 4, 1, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(116, 4, 2, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(117, 4, 3, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(118, 4, 4, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(119, 4, 5, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(120, 4, 6, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(121, 4, 7, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(122, 4, 8, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(123, 4, 9, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(124, 4, 10, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(125, 4, 11, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(126, 4, 12, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(127, 4, 13, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(128, 4, 14, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(129, 4, 15, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(130, 4, 16, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(131, 4, 17, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(132, 4, 18, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(133, 4, 19, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(134, 4, 20, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(135, 4, 21, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(136, 4, 22, 'available', '2025-12-29 08:18:47', '2025-12-29 08:18:47'),
(137, 5, 1, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(138, 5, 2, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(139, 5, 3, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(140, 5, 4, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(141, 5, 5, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(142, 5, 6, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(143, 5, 7, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(144, 5, 8, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(145, 5, 9, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(146, 5, 10, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(147, 5, 11, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(148, 5, 12, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(149, 5, 13, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(150, 5, 14, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(151, 5, 15, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(152, 5, 16, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(153, 5, 17, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(154, 5, 18, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(155, 5, 19, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(156, 5, 20, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(157, 5, 21, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12'),
(158, 5, 22, 'available', '2025-12-29 08:20:12', '2025-12-29 08:20:12');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'company_name', 'Bus Transport Inc.', 'Nama Perusahaan', '2025-12-29 04:19:23'),
(2, 'operating_hours', '05:00-22:00', 'Jam Operasional', '2025-12-29 04:19:23'),
(3, 'cancellation_fee', '10', 'Biaya Pembatalan (%)', '2025-12-29 04:19:23'),
(4, 'booking_expired', '24', 'Waktu Kadaluarsa Booking (jam)', '2025-12-29 04:19:23');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` int NOT NULL,
  `booking_id` int NOT NULL,
  `ticket_code` varchar(50) NOT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `is_used` tinyint(1) DEFAULT '0',
  `used_at` datetime DEFAULT NULL,
  `validated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `booking_id`, `ticket_code`, `qr_code`, `is_used`, `used_at`, `validated_by`, `created_at`) VALUES
(1, 1, 'TK20251229A2013835', 'TK20251229A2013835', 1, '2025-12-29 15:24:44', 3, '2025-12-29 08:21:52');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','operator','passenger') NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@busticket.com', '0192023a7bbd73250516f069df18b500', 'Administrator', NULL, 'admin', 'active', '2025-12-29 04:19:23', '2025-12-29 04:19:23'),
(2, 'Rosyid', 'rosyidha41@gmail.com', '584647541326f419c20a34da1d86c8a8', 'Rosyid Hanafitri Utomo', '089519694775', 'passenger', 'active', '2025-12-29 05:05:20', '2025-12-29 05:05:20'),
(3, 'operator', 'operator@busticket.com', '2407bd807d6ca01d1bcd766c730cec9a', 'Petugas Loket 1', '081234567891', 'operator', 'active', '2025-12-29 08:06:43', '2025-12-29 08:06:43'),
(4, 'passenger1', 'passenger1@gmail.com', '32250170a0dca92d53ec9624f336ca24', 'Budi Santoso', '081234567892', 'passenger', 'active', '2025-12-29 08:06:43', '2025-12-29 08:06:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_code` (`booking_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `schedule_id` (`schedule_id`),
  ADD KEY `seat_id` (`seat_id`),
  ADD KEY `booked_by` (`booked_by`);

--
-- Indexes for table `buses`
--
ALTER TABLE `buses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bus_number` (`bus_number`),
  ADD UNIQUE KEY `license_plate` (`license_plate`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `routes`
--
ALTER TABLE `routes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bus_id` (`bus_id`),
  ADD KEY `route_id` (`route_id`);

--
-- Indexes for table `seats`
--
ALTER TABLE `seats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_seat` (`schedule_id`,`seat_number`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_code` (`ticket_code`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `validated_by` (`validated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `buses`
--
ALTER TABLE `buses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `routes`
--
ALTER TABLE `routes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `seats`
--
ALTER TABLE `seats`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=159;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`seat_id`) REFERENCES `seats` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_4` FOREIGN KEY (`booked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`route_id`) REFERENCES `routes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `seats`
--
ALTER TABLE `seats`
  ADD CONSTRAINT `seats_ibfk_1` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`validated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
