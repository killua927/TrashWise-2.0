-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 15, 2026 at 05:29 AM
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
-- Database: `trashwise`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(160) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `author_id` int(10) UNSIGNED NOT NULL,
  `publish_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`announcement_id`, `title`, `content`, `image_path`, `author_id`, `publish_at`, `expires_at`, `is_published`, `created_at`, `updated_at`) VALUES
(1, 'Welcome to TrashWise', 'TrashWise is now live for Barangay Cadulawan. Please report waste concerns responsibly.', NULL, 1, '2026-12-12 20:31:28', NULL, 1, '2026-12-12 20:31:28', '2026-12-13 10:25:53'),
(2, 'test', 'test', NULL, 1, '2026-12-13 10:56:00', '2026-12-14 10:57:00', 1, '2026-12-13 10:57:47', '2026-12-13 10:57:47'),
(3, 'General Cleaning', 'manglimpyo karon umabot na sunday. limpyohan kay may survey ang mga offical sa inyong lugar', NULL, 3, '2026-12-13 15:28:00', '2026-12-15 19:26:00', 1, '2026-12-13 19:27:04', '2026-12-13 19:27:04');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(32) NOT NULL,
  `entity_type` varchar(32) DEFAULT NULL,
  `entity_id` int(10) UNSIGNED DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 20:33:03'),
(2, 6, 'REGISTER', 'user', 6, 'Resident registered', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 22:04:06'),
(3, 6, 'LOGIN_FAILED', 'user', 6, 'Failed login attempt', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 22:04:25'),
(4, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 22:04:29'),
(5, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 22:06:10'),
(6, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 22:22:55'),
(7, 1, 'UPDATE_SETTINGS', 'system', NULL, 'Updated system settings', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 22:39:49'),
(8, 1, 'LOGOUT', 'user', 1, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 23:07:18'),
(9, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-12 23:07:23'),
(10, 1, 'UPDATE_USER', 'user', 6, 'Toggled active status', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 00:03:25'),
(11, 1, 'UPDATE_USER', 'user', 6, 'Toggled active status', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 00:03:31'),
(12, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 10:21:59'),
(13, 1, 'UPDATE_PUROK', 'purok', 1, 'Toggled purok status', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 10:40:46'),
(14, 1, 'UPDATE_PUROK', 'purok', 1, 'Toggled purok status', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 10:40:47'),
(15, 1, 'UPDATE_PUROK', 'purok', 1, 'Toggled purok status', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 10:41:16'),
(16, 1, 'UPDATE_PUROK', 'purok', 1, 'Toggled purok status', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 10:41:18'),
(17, 1, 'UPDATE_PUROK', 'purok', 1, 'Updated map link', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 10:47:57'),
(18, 1, 'UPDATE_PUROK', 'purok', 1, 'Updated map link', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 10:48:31'),
(19, 1, 'CREATE_SCHEDULE', 'schedule', 1, 'Created schedule for Purok 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:07:26'),
(20, 1, 'CREATE_SCHEDULE', 'schedule', 2, 'Created schedule for Purok 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:08:02'),
(21, 1, 'DELETE_SCHEDULE', 'schedule', 2, 'Deleted schedule', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:08:07'),
(22, 1, 'UPDATE_SCHEDULE', 'schedule', 1, 'Updated schedule', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:08:21'),
(23, 1, 'CREATE_SCHEDULE', 'schedule', 3, 'Created schedule for Purok 3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:09:09'),
(24, 1, 'CREATE_SCHEDULE', 'schedule', 4, 'Created schedule for Purok 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:09:45'),
(25, 1, 'DELETE_SCHEDULE', 'schedule', 1, 'Deleted schedule', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:10:15'),
(26, 1, 'CREATE_LOCATION', 'location', 1, 'Added location: purok 1 skina', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:15:13'),
(27, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:24:18'),
(28, 1, 'UPDATE_LOCATION', 'location', 1, 'Updated location: purok 1 skina', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 11:24:57'),
(29, 1, 'LOGOUT', 'user', 1, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 12:13:54'),
(30, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 12:18:21'),
(31, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 12:20:19'),
(32, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 12:20:28'),
(33, 1, 'LOGOUT', 'user', 1, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 12:20:42'),
(34, 6, 'LOGIN_FAILED', 'user', 6, 'Failed login attempt', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 12:20:47'),
(35, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 12:20:51'),
(36, 6, 'CREATE_REPORT', 'report', 1, 'Created report WR-20261213-F091D4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 12:35:53'),
(37, 6, 'UPDATE_REPORT', 'report', 1, 'Resident edited report', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 13:12:49'),
(38, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 13:21:18'),
(39, 6, 'CREATE_REQUEST', 'request', 1, 'Created request CR-20261213-AF41A3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:13:20'),
(40, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:15:15'),
(41, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:15:23'),
(42, 1, 'LOGOUT', 'user', 1, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:15:54'),
(43, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:16:00'),
(44, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:21:31'),
(45, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:22:10'),
(46, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:56:47'),
(47, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:56:52'),
(48, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:57:01'),
(49, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 14:57:07'),
(50, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:25:25'),
(51, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:25:30'),
(52, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:26:49'),
(53, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:26:55'),
(54, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:33:13'),
(55, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:33:17'),
(56, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:33:41'),
(57, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:48:12'),
(58, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:49:36'),
(59, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:49:40'),
(60, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:50:08'),
(61, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:50:15'),
(62, 1, 'LOGOUT', 'user', 1, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:50:26'),
(63, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 15:50:33'),
(64, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:10:06'),
(65, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:10:14'),
(66, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:12:27'),
(67, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:12:33'),
(68, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:19:17'),
(69, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:19:25'),
(70, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:19:34'),
(71, 7, 'REGISTER', 'user', 7, 'Resident registered', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:20:31'),
(72, 7, 'LOGIN', 'user', 7, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:20:39'),
(73, 7, 'LOGOUT', 'user', 7, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:21:49'),
(74, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 16:22:03'),
(75, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:18:35'),
(76, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:18:41'),
(77, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:18:44'),
(78, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:18:50'),
(79, 1, 'LOGOUT', 'user', 1, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:18:55'),
(80, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:19:10'),
(81, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:20:37'),
(82, 2, 'LOGIN', 'user', 2, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:21:14'),
(83, 2, 'UPDATE_REPORT', 'report', 2, 'Status → in_progress', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:32:33'),
(84, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:34:30'),
(85, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:34:53'),
(86, 7, 'LOGIN', 'user', 7, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:35:05'),
(87, 7, 'LOGOUT', 'user', 7, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:35:23'),
(88, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 17:35:41'),
(89, 2, 'CREATE_SCHEDULE', 'schedule', 5, 'Created schedule for Purok 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 18:01:07'),
(90, 3, 'LOGIN', 'user', 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 18:31:09'),
(91, 3, 'LOGIN', 'user', 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 19:36:03'),
(92, 3, 'LOGOUT', 'user', 3, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:10:24'),
(93, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:11:10'),
(94, 1, 'LOGOUT', 'user', 1, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:12:26'),
(95, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:12:34'),
(96, 6, 'LOGOUT', 'user', 6, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:13:12'),
(97, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:13:19'),
(98, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:13:55'),
(99, 3, 'LOGIN', 'user', 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:14:09'),
(100, 3, 'LOGOUT', 'user', 3, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:14:32'),
(101, 2, 'LOGIN', 'user', 2, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:14:43'),
(102, 2, 'LOGOUT', 'user', 2, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-13 20:15:01'),
(103, 7, 'LOGIN', 'user', 7, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 11:49:45'),
(104, 7, 'LOGOUT', 'user', 7, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 11:50:14'),
(105, 1, 'LOGIN', 'user', 1, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 11:50:23'),
(106, 1, 'LOGOUT', 'user', 1, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 12:15:50'),
(107, 7, 'LOGIN', 'user', 7, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 12:16:19'),
(108, 7, 'LOGOUT', 'user', 7, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-14 12:23:59'),
(109, NULL, 'REGISTER', 'user', 8, 'Resident registered', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 10:16:40'),
(110, NULL, 'LOGIN', 'user', 8, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 10:16:49'),
(111, NULL, 'LOGOUT', 'user', 8, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 10:16:56'),
(112, 7, 'LOGIN', 'user', 7, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 10:28:48'),
(113, 7, 'LOGOUT', 'user', 7, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 10:35:15'),
(114, 2, 'LOGIN', 'user', 2, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 10:35:23'),
(115, 7, 'LOGIN', 'user', 7, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 10:52:55'),
(116, 7, 'CREATE_REQUEST', 'request', 2, 'Created request CR-20261215-69501A', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 10:53:34'),
(117, 7, 'LOGOUT', 'user', 7, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 11:22:15'),
(118, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 11:22:23'),
(119, 2, 'LOGIN', 'user', 2, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 11:35:43'),
(120, 6, 'LOGIN', 'user', 6, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 11:40:43'),
(121, 6, 'CREATE_REQUEST', 'request', 3, 'Created request CR-20261215-ADBBB4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 11:41:15'),
(122, 6, 'CREATE_REQUEST', 'request', 4, 'Created request CR-20261215-D66C9C', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 12:05:00'),
(123, 6, 'CREATE_REQUEST', 'request', 5, 'Created request CR-20261215-EED4D6', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 12:13:32'),
(124, 6, 'CREATE_REQUEST', 'request', 6, 'Created request CR-20261215-8FF23E', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 12:15:56'),
(125, 6, 'CREATE_REQUEST', 'request', 7, 'Created request CR-20261215-F24E35', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 12:22:26'),
(126, 2, 'LOGOUT', 'user', 2, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 12:27:19'),
(127, 4, 'LOGIN', 'user', 4, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 12:27:25'),
(128, 4, 'LOGOUT', 'user', 4, 'Logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 12:27:55'),
(129, 3, 'LOGIN', 'user', 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-15 12:28:01');

-- --------------------------------------------------------

--
-- Table structure for table `collection_logs`
--

CREATE TABLE `collection_logs` (
  `log_id` int(10) UNSIGNED NOT NULL,
  `schedule_id` int(10) UNSIGNED NOT NULL,
  `purok_id` tinyint(3) UNSIGNED NOT NULL,
  `collection_date` date NOT NULL,
  `status` enum('completed','missed') NOT NULL DEFAULT 'completed',
  `notes` varchar(255) DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `collection_logs`
--

INSERT INTO `collection_logs` (`log_id`, `schedule_id`, `purok_id`, `collection_date`, `status`, `notes`, `recorded_by`, `created_at`) VALUES
(1, 5, 1, '2026-12-13', 'completed', NULL, 4, '2026-12-13 18:12:35');

-- --------------------------------------------------------

--
-- Table structure for table `collection_requests`
--

CREATE TABLE `collection_requests` (
  `request_id` int(10) UNSIGNED NOT NULL,
  `reference_no` varchar(24) NOT NULL,
  `requester_id` int(10) UNSIGNED NOT NULL,
  `category_id` smallint(5) UNSIGNED NOT NULL,
  `purok_id` tinyint(3) UNSIGNED NOT NULL,
  `street` varchar(128) DEFAULT NULL,
  `landmark` varchar(128) DEFAULT NULL,
  `map_link` varchar(500) DEFAULT NULL,
  `description` text NOT NULL,
  `quantity` varchar(64) DEFAULT NULL,
  `access_notes` varchar(255) DEFAULT NULL,
  `preferred_date` date DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'submitted',
  `assigned_to` int(10) UNSIGNED DEFAULT NULL,
  `confirmed_by` int(10) UNSIGNED DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `payment_amount` decimal(10,2) DEFAULT NULL,
  `payment_status` enum('not_available','unpaid','paid') NOT NULL DEFAULT 'not_available',
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_ref` varchar(64) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `scheduled_date` date DEFAULT NULL,
  `scheduled_time` varchar(50) DEFAULT NULL,
  `staff_remarks` text DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `resident_completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `collection_requests`
--

INSERT INTO `collection_requests` (`request_id`, `reference_no`, `requester_id`, `category_id`, `purok_id`, `street`, `landmark`, `map_link`, `description`, `quantity`, `access_notes`, `preferred_date`, `status`, `assigned_to`, `confirmed_by`, `confirmed_at`, `payment_amount`, `payment_status`, `payment_method`, `transaction_ref`, `paid_at`, `scheduled_date`, `scheduled_time`, `staff_remarks`, `assigned_at`, `rejection_reason`, `completed_at`, `resident_completed_at`, `created_at`, `updated_at`) VALUES
(1, 'CR-20261213-AF41A3', 6, 7, 3, 'cadulawan Centro', 'basketabll court', 'https://www.google.com/maps/@10.2512619,123.7905593,64a,75y,3.19h,85.13t/data=!3m7!1e1!3m5!1sBmeNONvokM0AMc98QkfKxw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D4.8668846415367%26panoid%3DBmeNONvokM0AMc98QkfKxw%26yaw%3D3.1932344689435013!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D', 'Collection', '3 bag', 's', '2026-12-13', 'completed', NULL, 2, '2026-12-15 11:22:04', 500.00, 'paid', NULL, NULL, NULL, '2026-12-15', '12:00 am', 'comin soon', NULL, NULL, NULL, '2026-12-15 11:31:31', '2026-12-13 14:13:20', '2026-12-15 11:31:31'),
(2, 'CR-20261215-69501A', 7, 7, 1, 's', 's', 'https://www.google.com/maps/@10.2512619,123.7905593,64a,75y,3.19h,85.13t/data=!3m7!1e1!3m5!1sBmeNONvokM0AMc98QkfKxw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D4.8668846415367%26panoid%3DBmeNONvokM0AMc98QkfKxw%26yaw%3D3.1932344689435013!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D', 'pakuha ani basura salamat', '3 bag', 'cs', '2026-12-15', 'completed', NULL, 2, '2026-12-15 10:57:20', 150.00, 'paid', NULL, NULL, NULL, '2026-12-15', '12:00 am', 'Please check and monitor your trash', NULL, NULL, NULL, '2026-12-15 11:21:11', '2026-12-15 10:53:34', '2026-12-15 11:21:11'),
(3, 'CR-20261215-ADBBB4', 6, 7, 1, 'cadulawan Centro', 'basketabll court', 'https://www.google.com/maps/@10.2512619,123.7905593,64a,75y,3.19h,85.13t/data=!3m7!1e1!3m5!1sBmeNONvokM0AMc98QkfKxw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D4.8668846415367%26panoid%3DBmeNONvokM0AMc98QkfKxw%26yaw%3D3.1932344689435013!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D', 'pa collect daghan basura salamat', '3 bag', 'cs', '2026-12-15', 'completed', NULL, 2, '2026-12-15 11:50:30', 1000.00, 'paid', NULL, NULL, NULL, '2026-12-15', '12\"00', '', NULL, NULL, NULL, '2026-12-15 12:03:54', '2026-12-15 11:41:15', '2026-12-15 12:03:54'),
(4, 'CR-20261215-D66C9C', 6, 7, 1, 'cadulawan Centrod', 'basketabll court', 'https://www.google.com/maps/@10.2700543,123.7749481,298a,75y,101.71h,66.76t/data=!3m7!1e1!3m5!1sDTKXtmjRRFHtcePbaZVFgA!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D23.237223191603036%26panoid%3DDTKXtmjRRFHtcePbaZVFgA%26yaw%3D101.70635285835755!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D', 'ayay', '1', 'ds', '2026-12-15', 'completed', NULL, 2, '2026-12-15 12:09:14', 300.00, 'paid', NULL, NULL, NULL, '2026-12-15', '12:00 am', '', NULL, NULL, NULL, '2026-12-15 12:09:44', '2026-12-15 12:05:00', '2026-12-15 12:09:44'),
(6, 'CR-20261215-8FF23E', 6, 7, 14, 'cadulawan Centro', 'basketabll court', 'https://www.google.com/maps/@10.2512619,123.7905593,64a,75y,3.19h,85.13t/data=!3m7!1e1!3m5!1sBmeNONvokM0AMc98QkfKxw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D4.8668846415367%26panoid%3DBmeNONvokM0AMc98QkfKxw%26yaw%3D3.1932344689435013!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D', 'testing', '3 bags', 'cs', '2026-12-15', 'submitted', NULL, NULL, NULL, NULL, 'not_available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-15 12:15:56', '2026-12-15 12:21:00'),
(7, 'CR-20261215-F24E35', 6, 8, 1, 'cadulawan Centro', 'basketabll court', 'https://www.google.com/maps/@10.2512619,123.7905593,64a,75y,3.19h,85.13t/data=!3m7!1e1!3m5!1sBmeNONvokM0AMc98QkfKxw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D4.8668846415367%26panoid%3DBmeNONvokM0AMc98QkfKxw%26yaw%3D3.1932344689435013!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D', 'asdsadsadsadadsadsadasdasdas', 'sa', 'assa', '2026-12-16', 'completed', NULL, 2, '2026-12-15 12:22:57', 300.00, 'paid', NULL, NULL, NULL, '2026-12-15', '12:00 am', '', NULL, NULL, NULL, '2026-12-15 12:27:05', '2026-12-15 12:22:26', '2026-12-15 12:27:05');

-- --------------------------------------------------------

--
-- Table structure for table `disposal_locations`
--

CREATE TABLE `disposal_locations` (
  `location_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(128) NOT NULL,
  `purok_id` tinyint(3) UNSIGNED NOT NULL,
  `address_details` varchar(255) DEFAULT NULL,
  `location_type` enum('Collection Point','Material Recovery Facility','Transfer Station','Other') NOT NULL DEFAULT 'Collection Point',
  `operating_hours` varchar(128) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `map_link` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `disposal_locations`
--

INSERT INTO `disposal_locations` (`location_id`, `name`, `purok_id`, `address_details`, `location_type`, `operating_hours`, `is_active`, `created_at`, `map_link`) VALUES
(1, 'purok 1 skina', 1, '', 'Other', '', 1, '2026-12-13 11:15:13', 'https://www.google.com/maps/@10.2512619,123.7905593,64a,75y,3.19h,85.13t/data=!3m7!1e1!3m5!1sBmeNONvokM0AMc98QkfKxw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D4.8668846415367%26panoid%3DBmeNONvokM0AMc98QkfKxw%26yaw%3D3.1932344689435013!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(160) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(32) NOT NULL DEFAULT 'system',
  `link_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `type`, `link_url`, `is_read`, `created_at`) VALUES
(1, 6, 'Welcome to TrashWise', 'Your account has been created. You can now report waste concerns and request collection.', 'system', '/pages/resident/dashboard.php', 1, '2026-12-12 22:04:06'),
(2, 6, 'Report Received', 'Your report WR-20261213-F091D4 has been received and will be reviewed by barangay staff.', 'submission', '/pages/resident/report-details.php?id=1', 1, '2026-12-13 12:35:53'),
(3, 6, 'Request Received', 'Your collection request CR-20261213-AF41A3 has been received.', 'submission', '/pages/resident/my-requests.php', 1, '2026-12-13 14:13:20'),
(4, 2, 'New Collection Request', 'New collection request CR-20261213-AF41A3 awaiting review.', 'submission', '/pages/staff/manage-requests.php', 1, '2026-12-13 14:13:21'),
(5, 7, 'Welcome to TrashWise', 'Your account has been created. You can now report waste concerns and request collection.', 'system', '/pages/resident/dashboard.php', 0, '2026-12-13 16:20:31'),
(6, 7, 'Report Received', 'Your report WR-20261213-B88575 has been received.', 'submission', '/pages/resident/my-reports.php', 0, '2026-12-13 16:21:27'),
(7, 4, 'New Report in Your Purok', 'Report WR-20261213-B88575 was submitted in your purok.', 'submission', '/pages/purok-officer/report-details.php?id=2', 1, '2026-12-13 16:21:27'),
(8, 7, 'Report Status Update', 'Your report WR-20261213-B88575 has been verified by your Purok Officer and forwarded to the waste management staff for further processing.', 'status_change', '/pages/resident/report-details.php?id=2', 0, '2026-12-13 16:47:20'),
(9, 2, 'Verified Report Ready', 'Report WR-20261213-B88575 has been verified by the Purok Officer and is ready for assignment.', 'verification', '/pages/staff/manage-reports.php', 1, '2026-12-13 16:47:20'),
(10, 7, 'Report Update', 'Your report WR-20261213-B88575 has been reviewed by staff. New status: In Progress | Note: on going jiust wait. thank you', 'status_change', '/pages/resident/report-details.php?id=2', 0, '2026-12-13 17:32:33'),
(11, 4, 'Verified Report Update', 'The report you verified (WR-20261213-B88575) has been updated by staff. New status: In Progress', 'status_change', '/pages/purok-officer/report-details.php?id=2', 1, '2026-12-13 17:32:33'),
(12, 2, 'Collection Completed', 'Collection completed successfully for Purok 1. The assigned Purok Officer has confirmed that today\'s scheduled collection has been completed.', 'system', '/pages/staff/collection-monitor.php', 1, '2026-12-13 18:12:35'),
(14, 7, 'Request Received', 'Your collection request CR-20261215-69501A has been received.', 'submission', '/pages/resident/my-requests.php', 0, '2026-12-15 10:53:34'),
(15, 2, 'New Collection Request', 'New collection request CR-20261215-69501A awaiting review.', 'submission', '/pages/staff/manage-requests.php', 1, '2026-12-15 10:53:34'),
(16, 2, 'Payment Received (GCash Simulation)', 'Resident  paid ₱150.00 for CR-20261215-69501A. Ref: GCASH-SIM-A9A61D9D', 'status_change', '/pages/staff/manage-requests.php', 1, '2026-12-15 11:19:41'),
(17, 2, 'Payment Received (GCash Simulation)', 'Resident  paid ₱500.00 for CR-20261213-AF41A3. Ref: GCASH-SIM-991BBFBB', 'status_change', '/pages/staff/manage-requests.php', 1, '2026-12-15 11:22:34'),
(18, 6, 'Request Received', 'Your collection request CR-20261215-ADBBB4 has been received.', 'submission', '/pages/resident/my-requests.php', 0, '2026-12-15 11:41:15'),
(19, 2, 'New Collection Request', 'New collection request CR-20261215-ADBBB4 awaiting review.', 'submission', '/pages/staff/manage-requests.php', 0, '2026-12-15 11:41:15'),
(20, 2, 'Payment Received (GCash Simulation)', 'Resident  paid ₱1,000.00 for CR-20261215-ADBBB4. Ref: GCASH-SIM-D2DDCBF4', 'status_change', '/pages/staff/manage-requests.php', 0, '2026-12-15 11:52:34'),
(21, 6, 'Request Received', 'Your collection request CR-20261215-D66C9C has been received.', 'submission', '/pages/resident/my-requests.php', 0, '2026-12-15 12:05:00'),
(22, 2, 'New Collection Request', 'New collection request CR-20261215-D66C9C awaiting review.', 'submission', '/pages/staff/manage-requests.php', 0, '2026-12-15 12:05:00'),
(23, 2, 'Payment Received (GCash Simulation)', 'Resident denise cana paid ₱300.00 for CR-20261215-D66C9C. Ref: GCASH-SIM-271817A2', 'status_change', '/pages/staff/manage-requests.php', 0, '2026-12-15 12:09:23'),
(24, 6, 'Request Received', 'Your collection request CR-20261215-EED4D6 has been received.', 'submission', '/pages/resident/my-requests.php', 0, '2026-12-15 12:13:32'),
(25, 2, 'New Collection Request', 'New collection request CR-20261215-EED4D6 awaiting review.', 'submission', '/pages/staff/manage-requests.php', 0, '2026-12-15 12:13:32'),
(26, 6, 'Request Received', 'Your collection request CR-20261215-8FF23E has been received.', 'submission', '/pages/resident/my-requests.php', 0, '2026-12-15 12:15:56'),
(27, 2, 'New Collection Request', 'New collection request CR-20261215-8FF23E awaiting review.', 'submission', '/pages/staff/manage-requests.php', 0, '2026-12-15 12:15:56'),
(28, 6, 'Request Received', 'Your collection request CR-20261215-F24E35 has been received.', 'submission', '/pages/resident/my-requests.php', 0, '2026-12-15 12:22:26'),
(29, 2, 'New Collection Request', 'New collection request CR-20261215-F24E35 awaiting review.', 'submission', '/pages/staff/manage-requests.php', 0, '2026-12-15 12:22:26'),
(30, 2, 'Payment Received (GCash Simulation)', 'Resident denise cana paid ₱300.00 for CR-20261215-F24E35. Ref: GCASH-SIM-A7CEACA1', 'status_change', '/pages/staff/manage-requests.php', 0, '2026-12-15 12:26:36');

-- --------------------------------------------------------

--
-- Table structure for table `payment_transactions`
--

CREATE TABLE `payment_transactions` (
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `transaction_ref` varchar(64) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'GCash (Simulation)',
  `status` enum('pending','paid','failed') NOT NULL DEFAULT 'paid',
  `is_simulated` tinyint(1) NOT NULL DEFAULT 1,
  `paid_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_transactions`
--

INSERT INTO `payment_transactions` (`transaction_id`, `request_id`, `user_id`, `transaction_ref`, `amount`, `payment_method`, `status`, `is_simulated`, `paid_at`) VALUES
(1, 2, 7, 'GCASH-SIM-A9A61D9D', 150.00, 'GCash (Simulation)', 'paid', 1, '2026-12-15 11:19:41'),
(2, 1, 6, 'GCASH-SIM-991BBFBB', 500.00, 'GCash (Simulation)', 'paid', 1, '2026-12-15 11:22:34'),
(3, 3, 6, 'GCASH-SIM-D2DDCBF4', 1000.00, 'GCash (Simulation)', 'paid', 1, '2026-12-15 11:52:34'),
(4, 4, 6, 'GCASH-SIM-271817A2', 300.00, 'GCash (Simulation)', 'paid', 1, '2026-12-15 12:09:23'),
(5, 7, 6, 'GCASH-SIM-A7CEACA1', 300.00, 'GCash (Simulation)', 'paid', 1, '2026-12-15 12:26:36');

-- --------------------------------------------------------

--
-- Table structure for table `puroks`
--

CREATE TABLE `puroks` (
  `purok_id` tinyint(3) UNSIGNED NOT NULL,
  `name` varchar(64) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `map_link` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `puroks`
--

INSERT INTO `puroks` (`purok_id`, `name`, `is_active`, `map_link`) VALUES
(1, 'Purok 1', 1, 'https://www.google.com/maps/@10.2512619,123.7905593,64a,75y,3.19h,85.13t/data=!3m7!1e1!3m5!1sBmeNONvokM0AMc98QkfKxw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D4.8668846415367%26panoid%3DBmeNONvokM0AMc98QkfKxw%26yaw%3D3.1932344689435013!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D'),
(2, 'Purok 2', 1, NULL),
(3, 'Purok 3', 1, NULL),
(4, 'Purok 4', 1, NULL),
(5, 'Purok 5', 1, NULL),
(6, 'Purok 6', 1, NULL),
(7, 'Purok 7', 1, NULL),
(8, 'Purok 8', 1, NULL),
(9, 'Purok 9', 1, NULL),
(10, 'Purok 10', 1, NULL),
(11, 'Purok 11', 1, NULL),
(12, 'Purok 12', 1, NULL),
(13, 'Purok 13', 1, NULL),
(14, 'Purok 14', 1, NULL),
(15, 'Purok 15', 1, NULL),
(16, 'Purok 16', 1, NULL),
(17, 'Purok 17', 1, NULL),
(18, 'Purok 18', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `report_attachments`
--

CREATE TABLE `report_attachments` (
  `attachment_id` int(10) UNSIGNED NOT NULL,
  `report_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(64) NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `report_attachments`
--

INSERT INTO `report_attachments` (`attachment_id`, `report_id`, `file_path`, `file_type`, `file_size`, `uploaded_at`) VALUES
(1, 1, 'report-evidence/47c2168ae71a83db5bd3253c.png', 'image/png', 63171, '2026-12-13 13:12:49');

-- --------------------------------------------------------

--
-- Table structure for table `request_attachments`
--

CREATE TABLE `request_attachments` (
  `attachment_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(64) NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `request_attachments`
--

INSERT INTO `request_attachments` (`attachment_id`, `request_id`, `file_path`, `file_type`, `file_size`, `uploaded_at`) VALUES
(1, 7, 'report-evidence/309355fd82325e85318eb0e5.png', 'image/png', 42260, '2026-12-15 12:22:26');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` tinyint(3) UNSIGNED NOT NULL,
  `role_key` varchar(32) NOT NULL,
  `role_name` varchar(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_key`, `role_name`) VALUES
(1, 'resident', 'Resident'),
(2, 'purok_officer', 'Purok Officer'),
(3, 'barangay_secretary', 'Barangay Secretary'),
(4, 'staff', 'Staff'),
(5, 'admin', 'Administrator');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `schedule_id` int(10) UNSIGNED NOT NULL,
  `purok_id` tinyint(3) UNSIGNED NOT NULL,
  `day_of_week` tinyint(3) UNSIGNED NOT NULL COMMENT '0=Sun..6=Sat',
  `time_slot` varchar(32) NOT NULL,
  `waste_type` varchar(64) NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`schedule_id`, `purok_id`, `day_of_week`, `time_slot`, `waste_type`, `notes`, `is_active`, `created_by`, `created_at`) VALUES
(3, 3, 1, '8:00 am', 'Mixed', '', 1, 1, '2026-12-13 11:09:09'),
(4, 4, 2, '6:00am', 'Mixed', '', 1, 1, '2026-12-13 11:09:45'),
(5, 1, 0, '8:00p,', 'Mixed', 'coming soon', 1, 2, '2026-12-13 18:01:07');

-- --------------------------------------------------------

--
-- Table structure for table `status_history`
--

CREATE TABLE `status_history` (
  `history_id` int(10) UNSIGNED NOT NULL,
  `entity_type` enum('report','request') NOT NULL,
  `entity_id` int(10) UNSIGNED NOT NULL,
  `old_status` varchar(32) DEFAULT NULL,
  `new_status` varchar(32) NOT NULL,
  `changed_by` int(10) UNSIGNED NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status_history`
--

INSERT INTO `status_history` (`history_id`, `entity_type`, `entity_id`, `old_status`, `new_status`, `changed_by`, `reason`, `created_at`) VALUES
(1, 'report', 1, NULL, 'submitted', 6, 'Report submitted', '2026-12-13 12:35:53'),
(2, 'request', 1, NULL, 'submitted', 6, 'Request submitted', '2026-12-13 14:13:20'),
(3, 'report', 2, NULL, 'submitted', 7, 'Report submitted', '2026-12-13 16:21:27'),
(4, 'report', 2, 'submitted', 'verified', 4, NULL, '2026-12-13 16:47:20'),
(5, 'report', 2, 'verified', 'in_progress', 2, 'on going jiust wait. thank you', '2026-12-13 17:32:33'),
(6, 'request', 2, NULL, 'submitted', 7, 'Request submitted', '2026-12-15 10:53:34'),
(7, 'request', 2, 'confirmed', 'ready_for_collection', 7, 'Paid via GCash Simulation (Ref: GCASH-SIM-A9A61D9D)', '2026-12-15 11:19:41'),
(8, 'request', 2, 'collected', 'completed', 7, 'Resident confirmed collection completion.', '2026-12-15 11:21:11'),
(9, 'request', 1, 'confirmed', 'ready_for_collection', 6, 'Paid via GCash Simulation (Ref: GCASH-SIM-991BBFBB)', '2026-12-15 11:22:34'),
(10, 'request', 1, 'collected', 'completed', 6, 'Resident confirmed collection completion.', '2026-12-15 11:31:31'),
(11, 'request', 3, NULL, 'submitted', 6, 'Request submitted', '2026-12-15 11:41:15'),
(12, 'request', 3, 'confirmed', 'ready_for_collection', 6, 'Paid via GCash Simulation (Ref: GCASH-SIM-D2DDCBF4)', '2026-12-15 11:52:34'),
(13, 'request', 3, 'collected', 'completed', 6, 'Resident confirmed collection completion.', '2026-12-15 12:03:54'),
(14, 'request', 4, NULL, 'submitted', 6, 'Request submitted', '2026-12-15 12:05:00'),
(15, 'request', 4, 'confirmed', 'ready_for_collection', 6, 'Paid via GCash Simulation (Ref: GCASH-SIM-271817A2)', '2026-12-15 12:09:23'),
(16, 'request', 4, 'collected', 'completed', 6, 'Resident confirmed collection completion.', '2026-12-15 12:09:44'),
(17, 'request', 5, NULL, 'submitted', 6, 'Request submitted', '2026-12-15 12:13:32'),
(18, 'request', 6, NULL, 'submitted', 6, 'Request submitted', '2026-12-15 12:15:56'),
(19, 'request', 7, NULL, 'submitted', 6, 'Request submitted', '2026-12-15 12:22:26'),
(20, 'request', 7, 'confirmed', 'ready_for_collection', 6, 'Paid via GCash Simulation (Ref: GCASH-SIM-A7CEACA1)', '2026-12-15 12:26:36'),
(21, 'request', 7, 'collected', 'completed', 6, 'Resident confirmed collection completion.', '2026-12-15 12:27:05');

-- --------------------------------------------------------

--
-- Table structure for table `suggestions`
--

CREATE TABLE `suggestions` (
  `suggestion_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `email` varchar(128) NOT NULL,
  `message` text NOT NULL,
  `status` enum('pending','reviewed','archived') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suggestions`
--

INSERT INTO `suggestions` (`suggestion_id`, `user_id`, `email`, `message`, `status`, `created_at`) VALUES
(1, 7, 'jaylordd@gmail.com', 'improve and provide gps mapping', 'archived', '2026-12-14 11:50:11');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`, `updated_by`, `updated_at`) VALUES
('allow_resident_registration', '1', 'Allow public registration', 1, '2026-12-12 22:39:49'),
('maintenance_mode', '0', 'Enable maintenance mode', 1, '2026-12-12 22:39:49'),
('max_open_reports_per_resident', '5', 'Maximum active reports per resident', 1, '2026-12-12 22:39:49');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `role_id` tinyint(3) UNSIGNED NOT NULL,
  `purok_id` tinyint(3) UNSIGNED DEFAULT NULL,
  `first_name` varchar(64) NOT NULL,
  `middle_name` varchar(64) DEFAULT NULL,
  `last_name` varchar(64) NOT NULL,
  `username` varchar(64) NOT NULL,
  `email` varchar(128) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `is_self_registered` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `role_id`, `purok_id`, `first_name`, `middle_name`, `last_name`, `username`, `email`, `phone`, `address`, `password_hash`, `profile_photo`, `is_active`, `email_verified`, `is_self_registered`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 5, NULL, 'Jaylord', NULL, 'Laslas', 'jaylord', 'jaylord@gmail.com', NULL, 'Cadulawan', '$2y$10$gLJJikP7rJRdZcjs35o9dO.AXNnxCoh2k.X524wlyHgXLaqMrN7wi', NULL, 1, 1, 0, '2026-12-14 11:50:23', '2026-12-12 20:31:27', '2026-12-14 11:50:23'),
(2, 4, NULL, 'David', NULL, 'Unabia', 'unabia', 'unabia@gmail.com', NULL, 'Cadulawan', '$2y$10$jQlfBWWnxOzLZGO7l6G/z.6opuwjz09mfPZ549YitmNT/eNIElexu', NULL, 1, 1, 0, '2026-12-15 11:35:43', '2026-12-12 20:31:28', '2026-12-15 11:35:43'),
(3, 3, NULL, 'Algaba', NULL, 'Algabas', 'algaba', 'algaba@gmail.com', NULL, 'Cadulawan', '$2y$10$rE8Dt.LDp0SL8aaeCb/KjeYuDtLVSvYygyH9HSe/MfhgCNcIKYuxu', NULL, 1, 1, 0, '2026-12-15 12:28:01', '2026-12-12 20:31:28', '2026-12-15 12:28:01'),
(4, 2, 1, 'Jelian', NULL, 'Jelians', 'jelian', 'jelian@gmail.com', NULL, 'cadulawan purok 1 aning', '$2y$10$X3hY2ngmsz7a6kdHhwhY0.7sJhLmPNJiANl4OkCFLhvIsTOUNQa42', NULL, 1, 1, 0, '2026-12-15 12:27:25', '2026-12-12 20:31:28', '2026-12-15 12:27:25'),
(5, 1, 1, 'Cabillo', NULL, 'Cabillos', 'cabillo', 'cabillo@gmail.com', NULL, 'cadulawan purok 1 aning', '$2y$10$YZpxgyeVecqh8WnDC8MNFuN2B/1LR.h/tY4qosV4BXjzuV1mApQRi', NULL, 1, 1, 0, NULL, '2026-12-12 20:31:28', '2026-12-12 20:32:11'),
(6, 1, 13, 'denise', NULL, 'cana', 'denise', 'denise@gmail.com', '09267630945', 'Purok 13, 068', '$2y$10$5aQOcD5ZRbtoXtPX8wXR2uhWbGlM.u6avutBH1ts4yZNDEI17UYCG', NULL, 1, 0, 0, '2026-12-15 11:40:43', '2026-12-12 22:04:06', '2026-12-15 11:40:43'),
(7, 1, 1, 'jaylordd', NULL, 'jaylords', 'jaylordd', 'jaylordd@gmail.com', '09999999999', 'aning', '$2y$10$NChFiQznilQeHqaJaqp32uOIh5sehGmn5Jgba0B1yhf7pI5EGI1Ga', NULL, 1, 0, 1, '2026-12-15 10:52:55', '2026-12-13 16:20:30', '2026-12-15 10:52:55');

-- --------------------------------------------------------

--
-- Table structure for table `waste_categories`
--

CREATE TABLE `waste_categories` (
  `category_id` smallint(5) UNSIGNED NOT NULL,
  `name` varchar(96) NOT NULL,
  `description` text DEFAULT NULL,
  `applies_to` enum('report','request','both') NOT NULL DEFAULT 'report',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_categories`
--

INSERT INTO `waste_categories` (`category_id`, `name`, `description`, `applies_to`, `is_active`, `sort_order`) VALUES
(1, 'Illegal Dumping', 'Garbage dumped in prohibited', 'report', 1, 1),
(2, 'Overflowing Bin', 'Public bin is overflowing.', 'report', 1, 2),
(3, 'Scattered Litter', 'Loose litter in public areas.', 'report', 1, 3),
(4, 'Missed Collection', 'Scheduled collection was missed.', 'report', 1, 4),
(5, 'Bulky Waste', 'Large items (furniture, appliances).', 'both', 1, 5),
(6, 'Other Concern', 'Any other waste concern.', 'report', 1, 99),
(7, 'Special Pickup', 'Request for special pickup.', 'request', 1, 1),
(8, 'Dead Animal', 'Removal of dead animals.', 'request', 1, 2),
(9, 'Hazardous Waste', 'Requires special handling.', 'request', 1, 3);

-- --------------------------------------------------------

--
-- Table structure for table `waste_reports`
--

CREATE TABLE `waste_reports` (
  `report_id` int(10) UNSIGNED NOT NULL,
  `reference_no` varchar(24) NOT NULL,
  `reporter_id` int(10) UNSIGNED NOT NULL,
  `category_id` smallint(5) UNSIGNED NOT NULL,
  `purok_id` tinyint(3) UNSIGNED NOT NULL,
  `street` varchar(128) DEFAULT NULL,
  `landmark` varchar(128) DEFAULT NULL,
  `map_link` varchar(500) DEFAULT NULL,
  `description` text NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'submitted',
  `priority` enum('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  `assigned_to` int(10) UNSIGNED DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `po_verified_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_reports`
--

INSERT INTO `waste_reports` (`report_id`, `reference_no`, `reporter_id`, `category_id`, `purok_id`, `street`, `landmark`, `map_link`, `description`, `status`, `priority`, `assigned_to`, `assigned_at`, `verified_by`, `verified_at`, `po_verified_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 'WR-20261213-F091D4', 6, 1, 13, 'cadulawan Centro', 'basketabll court', 'https://www.google.com/maps/@10.2700543,123.7749481,298a,75y,101.71h,66.76t/data=!3m7!1e1!3m5!1sDTKXtmjRRFHtcePbaZVFgA!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D23.237223191603036%26panoid%3DDTKXtmjRRFHtcePbaZVFgA%26yaw%3D101.70635285835755!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D', 'patakag labay', 'submitted', 'high', NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-13 12:35:53', '2026-12-13 12:35:53'),
(2, 'WR-20261213-B88575', 7, 2, 1, 'cadulawan Centro', 'basketabll court', 'https://www.google.com/maps/@10.2700543,123.7749481,298a,75y,101.71h,66.76t/data=!3m7!1e1!3m5!1sDTKXtmjRRFHtcePbaZVFgA!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D23.237223191603036%26panoid%3DDTKXtmjRRFHtcePbaZVFgA%26yaw%3D101.70635285835755!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D', 'hugaw kaau', 'in_progress', 'normal', NULL, NULL, 4, '2026-12-13 16:47:20', '2026-12-13 16:47:20', NULL, '2026-12-13 16:21:27', '2026-12-13 17:32:33');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`),
  ADD KEY `idx_ann_author` (`author_id`),
  ADD KEY `idx_ann_publish` (`is_published`,`publish_at`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_audit_user` (`user_id`),
  ADD KEY `idx_audit_action` (`action`),
  ADD KEY `idx_audit_time` (`created_at`);

--
-- Indexes for table `collection_logs`
--
ALTER TABLE `collection_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD UNIQUE KEY `uq_collection_log` (`schedule_id`,`collection_date`),
  ADD KEY `idx_cl_purok` (`purok_id`),
  ADD KEY `idx_cl_recorded_by` (`recorded_by`);

--
-- Indexes for table `collection_requests`
--
ALTER TABLE `collection_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD UNIQUE KEY `uq_request_ref` (`reference_no`),
  ADD KEY `idx_request_requester` (`requester_id`),
  ADD KEY `idx_request_status` (`status`),
  ADD KEY `idx_request_purok` (`purok_id`),
  ADD KEY `idx_request_assigned` (`assigned_to`),
  ADD KEY `fk_request_category` (`category_id`);

--
-- Indexes for table `disposal_locations`
--
ALTER TABLE `disposal_locations`
  ADD PRIMARY KEY (`location_id`),
  ADD KEY `idx_loc_purok` (`purok_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_notif_user` (`user_id`,`is_read`);

--
-- Indexes for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD UNIQUE KEY `uq_txn_ref` (`transaction_ref`),
  ADD UNIQUE KEY `uq_request_paid` (`request_id`),
  ADD KEY `idx_pay_user` (`user_id`);

--
-- Indexes for table `puroks`
--
ALTER TABLE `puroks`
  ADD PRIMARY KEY (`purok_id`),
  ADD UNIQUE KEY `uq_puroks_name` (`name`);

--
-- Indexes for table `report_attachments`
--
ALTER TABLE `report_attachments`
  ADD PRIMARY KEY (`attachment_id`),
  ADD KEY `idx_attach_report` (`report_id`);

--
-- Indexes for table `request_attachments`
--
ALTER TABLE `request_attachments`
  ADD PRIMARY KEY (`attachment_id`),
  ADD KEY `idx_rattach_request` (`request_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `uq_roles_key` (`role_key`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`schedule_id`),
  ADD KEY `idx_sched_purok` (`purok_id`),
  ADD KEY `idx_sched_created_by` (`created_by`);

--
-- Indexes for table `status_history`
--
ALTER TABLE `status_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `idx_sh_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_sh_actor` (`changed_by`);

--
-- Indexes for table `suggestions`
--
ALTER TABLE `suggestions`
  ADD PRIMARY KEY (`suggestion_id`),
  ADD KEY `idx_sug_user` (`user_id`),
  ADD KEY `idx_sug_status` (`status`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`),
  ADD KEY `fk_settings_updater` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `idx_users_role` (`role_id`),
  ADD KEY `idx_users_purok` (`purok_id`);

--
-- Indexes for table `waste_categories`
--
ALTER TABLE `waste_categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `uq_categories_name` (`name`);

--
-- Indexes for table `waste_reports`
--
ALTER TABLE `waste_reports`
  ADD PRIMARY KEY (`report_id`),
  ADD UNIQUE KEY `uq_report_ref` (`reference_no`),
  ADD KEY `idx_report_reporter` (`reporter_id`),
  ADD KEY `idx_report_status` (`status`),
  ADD KEY `idx_report_purok` (`purok_id`),
  ADD KEY `idx_report_assigned` (`assigned_to`),
  ADD KEY `fk_report_category` (`category_id`),
  ADD KEY `fk_report_verified` (`verified_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130;

--
-- AUTO_INCREMENT for table `collection_logs`
--
ALTER TABLE `collection_logs`
  MODIFY `log_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `collection_requests`
--
ALTER TABLE `collection_requests`
  MODIFY `request_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `disposal_locations`
--
ALTER TABLE `disposal_locations`
  MODIFY `location_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  MODIFY `transaction_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `report_attachments`
--
ALTER TABLE `report_attachments`
  MODIFY `attachment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `request_attachments`
--
ALTER TABLE `request_attachments`
  MODIFY `attachment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `schedule_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `status_history`
--
ALTER TABLE `status_history`
  MODIFY `history_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `suggestions`
--
ALTER TABLE `suggestions`
  MODIFY `suggestion_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `waste_categories`
--
ALTER TABLE `waste_categories`
  MODIFY `category_id` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `waste_reports`
--
ALTER TABLE `waste_reports`
  MODIFY `report_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `fk_ann_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `collection_logs`
--
ALTER TABLE `collection_logs`
  ADD CONSTRAINT `fk_cl_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`purok_id`),
  ADD CONSTRAINT `fk_cl_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_cl_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`schedule_id`) ON DELETE CASCADE;

--
-- Constraints for table `collection_requests`
--
ALTER TABLE `collection_requests`
  ADD CONSTRAINT `fk_request_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_request_category` FOREIGN KEY (`category_id`) REFERENCES `waste_categories` (`category_id`),
  ADD CONSTRAINT `fk_request_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`purok_id`),
  ADD CONSTRAINT `fk_request_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `disposal_locations`
--
ALTER TABLE `disposal_locations`
  ADD CONSTRAINT `fk_loc_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`purok_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD CONSTRAINT `fk_pay_request` FOREIGN KEY (`request_id`) REFERENCES `collection_requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pay_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `report_attachments`
--
ALTER TABLE `report_attachments`
  ADD CONSTRAINT `fk_attach_report` FOREIGN KEY (`report_id`) REFERENCES `waste_reports` (`report_id`) ON DELETE CASCADE;

--
-- Constraints for table `request_attachments`
--
ALTER TABLE `request_attachments`
  ADD CONSTRAINT `fk_rattach_request` FOREIGN KEY (`request_id`) REFERENCES `collection_requests` (`request_id`) ON DELETE CASCADE;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `fk_sched_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_sched_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`purok_id`);

--
-- Constraints for table `status_history`
--
ALTER TABLE `status_history`
  ADD CONSTRAINT `fk_sh_actor` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `suggestions`
--
ALTER TABLE `suggestions`
  ADD CONSTRAINT `fk_sug_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD CONSTRAINT `fk_settings_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`purok_id`),
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`);

--
-- Constraints for table `waste_reports`
--
ALTER TABLE `waste_reports`
  ADD CONSTRAINT `fk_report_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_report_category` FOREIGN KEY (`category_id`) REFERENCES `waste_categories` (`category_id`),
  ADD CONSTRAINT `fk_report_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`purok_id`),
  ADD CONSTRAINT `fk_report_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_report_verified` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
