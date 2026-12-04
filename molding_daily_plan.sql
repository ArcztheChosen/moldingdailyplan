-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 23, 2026 at 07:19 AM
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
-- Database: `molding_daily_plan`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_settings`
--

CREATE TABLE `app_settings` (
  `name` varchar(50) NOT NULL,
  `value` varchar(255) NOT NULL,
  `updated_by` int(10) UNSIGNED NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_settings`
--

INSERT INTO `app_settings` (`name`, `value`, `updated_by`, `updated_at`) VALUES
('alert_sound', 'horn', 5, '2026-11-23 06:00:12'),
('board_card_view', '1', 5, '2026-11-18 09:07:11'),
('board_hover_zoom', '0', 5, '2026-11-17 07:17:07'),
('scan_without_plan', '1', 5, '2026-11-19 10:04:21'),
('sub_admins', '2', 5, '2026-11-19 07:22:42');

-- --------------------------------------------------------

--
-- Table structure for table `machines`
--

CREATE TABLE `machines` (
  `id` int(10) UNSIGNED NOT NULL,
  `line_id` tinyint(3) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `machines`
--

INSERT INTO `machines` (`id`, `line_id`, `code`, `sort_order`, `is_active`) VALUES
(1, 1, '1S3B', 1, 1),
(2, 1, '2S3B', 2, 1),
(3, 1, '3S3B', 3, 1),
(4, 1, '4S3B', 4, 1),
(5, 1, '5S3B', 5, 1),
(6, 1, '6S3B', 6, 1),
(7, 1, '7S3B', 7, 1),
(8, 1, '1S3S', 8, 1),
(9, 1, '6AS5iB', 9, 1),
(10, 1, '1NEX5', 10, 1),
(11, 1, '2NEX5', 11, 1),
(12, 1, '1S5A', 12, 1),
(13, 1, '2S5A', 13, 1),
(14, 1, '1S5B', 14, 1),
(15, 1, '2S5B', 15, 1),
(16, 1, '3A5A', 16, 1),
(17, 1, '4A5A', 17, 1),
(18, 1, '4S10B', 18, 1),
(19, 1, '2S10B', 19, 1),
(20, 2, '1S75D', 1, 1),
(21, 2, '1SE5EV', 2, 1),
(22, 2, '1SE5DU', 3, 1),
(23, 2, '10AS5iA', 4, 1),
(24, 2, '2AS5iA', 5, 1),
(25, 2, '3AS5iA', 6, 1),
(26, 2, '4AS5iA', 7, 1),
(27, 2, '9AS5iA', 8, 1),
(28, 2, '5AS5iA', 9, 1),
(29, 2, '6AS5iA', 10, 1),
(30, 2, '7AS5iA', 11, 1),
(31, 2, '8AS5iA', 12, 1),
(32, 2, '11AS5iA', 13, 1),
(33, 2, '3S5B', 14, 1),
(34, 2, '3AS10iA', 15, 1),
(35, 2, '5S10B', 16, 1),
(36, 2, '4S5B', 17, 1),
(37, 3, '9AS18iA', 1, 1),
(38, 3, '10AS18iA', 2, 1),
(39, 3, '11AS18iA', 3, 1),
(40, 3, '12AS18iA', 4, 1),
(41, 3, '4AS15iA', 5, 1),
(42, 3, '13AS18iA', 6, 1),
(43, 3, '14AS18iA', 7, 1),
(44, 3, '15AS18iA', 8, 1),
(45, 3, '16AS18iA', 9, 1),
(46, 3, '17AS18iA', 10, 1),
(47, 3, '18AS18iA', 11, 1),
(48, 3, '19AS18iA', 12, 1),
(49, 4, '1T18S', 1, 1),
(50, 4, '1SE18EV', 2, 1),
(51, 4, '2AS18iA', 3, 1),
(52, 4, '1AS18iA', 4, 1),
(53, 4, '3AS18iA', 5, 1),
(54, 4, '4AS18iA', 6, 1),
(55, 4, '5AS18iA', 7, 1),
(56, 4, '6AS18iA', 8, 1),
(57, 4, '7AS18iA', 9, 1),
(58, 4, '1AS15iA', 10, 1),
(59, 4, '2AS15iA', 11, 1),
(60, 4, '3AS15iA', 12, 1),
(61, 4, '8AS18iA', 13, 1),
(62, 4, '2AS10iB', 14, 1),
(63, 4, '7AS5iB', 15, 1),
(64, 5, '1A15A', 1, 1),
(65, 5, '3A15A', 2, 1),
(66, 5, '1A15C', 3, 1),
(67, 5, '2S10A', 4, 1),
(68, 5, '1S10A', 5, 1),
(69, 5, '1S10B', 6, 1),
(70, 5, '3S10B', 7, 1),
(71, 5, '2S10D', 8, 1),
(72, 5, '1S10D', 9, 1),
(73, 5, '1S13D', 10, 1),
(74, 5, '2S13D', 11, 1),
(75, 5, '3AS10iB', 12, 1),
(76, 5, '2AS10iA', 13, 1),
(77, 6, '24AS18iA', 1, 1),
(78, 6, '23AS18iA', 2, 1),
(79, 6, '2AS18iB', 3, 1),
(80, 6, '1AS18iB', 4, 1),
(81, 6, '1AS10iA', 5, 1),
(82, 6, '4AS10iA', 6, 1),
(83, 6, '3AS18iB', 7, 1),
(84, 6, '5AS10iA', 8, 1),
(85, 6, '22AS18iA', 9, 1),
(86, 6, '20AS18iA', 10, 1),
(87, 6, '21AS18iA', 11, 1),
(88, 7, '7AS10iA', 1, 1),
(89, 7, '8AS10iA', 2, 1),
(90, 7, '1AS10iB', 3, 1),
(91, 7, '6AS10iA', 4, 1),
(92, 7, '3AS5iB', 5, 1),
(93, 7, '2AS5iB', 6, 1),
(94, 7, '1AS5iB', 7, 1),
(95, 7, '1AS5iA', 8, 1),
(96, 7, '12AS5iA', 9, 1),
(97, 7, '13AS5iA', 10, 1),
(98, 7, '4AS5iB', 11, 1),
(99, 7, '5AS5iB', 12, 1);

-- --------------------------------------------------------

--
-- Table structure for table `material_resin_map`
--

CREATE TABLE `material_resin_map` (
  `material_text` varchar(150) NOT NULL,
  `resin_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `part_approvals`
--

CREATE TABLE `part_approvals` (
  `id` int(10) UNSIGNED NOT NULL,
  `machine_id` int(10) UNSIGNED NOT NULL,
  `machine_code` varchar(30) NOT NULL,
  `part_key` varchar(60) NOT NULL,
  `part_code` varchar(60) NOT NULL,
  `part_name` varchar(150) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `scans` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `requested_by` int(10) UNSIGNED NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_scan_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `decided_by` int(10) UNSIGNED DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `part_approvals`
--

INSERT INTO `part_approvals` (`id`, `machine_id`, `machine_code`, `part_key`, `part_code`, `part_name`, `status`, `scans`, `requested_by`, `requested_at`, `last_scan_at`, `decided_by`, `decided_at`) VALUES
(1, 1, '1S3B', '127272901', '1272729-01', 'VALVE CAP', 'pending', 1, 5, '2026-11-19 04:03:15', '2026-11-19 04:03:15', NULL, NULL),
(2, 2, '2S3B', 'A543329503', 'A5433-295-03', 'BOOT RUBBER (SHAFT)', 'approved', 1, 5, '2026-11-19 10:44:37', '2026-11-19 10:44:37', 5, '2026-11-19 10:46:22');

-- --------------------------------------------------------

--
-- Table structure for table `planner_presence`
--

CREATE TABLE `planner_presence` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `plan_date` date NOT NULL,
  `shift` enum('day','night') NOT NULL,
  `line_id` int(10) UNSIGNED NOT NULL,
  `machine_code` varchar(30) DEFAULT NULL COMMENT 'the machine page that is open, NULL = the Plan page',
  `seen_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `planner_presence`
--

INSERT INTO `planner_presence` (`user_id`, `plan_date`, `shift`, `line_id`, `machine_code`, `seen_at`) VALUES
(5, '2026-11-23', 'day', 1, NULL, '2026-11-23 06:18:04');

-- --------------------------------------------------------

--
-- Table structure for table `plan_items`
--

CREATE TABLE `plan_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `plan_date` date NOT NULL,
  `shift` enum('day','night') NOT NULL DEFAULT 'day',
  `machine_id` int(10) UNSIGNED NOT NULL,
  `machine_code` varchar(30) DEFAULT NULL,
  `material_id` int(11) DEFAULT NULL,
  `part_id` int(11) DEFAULT NULL,
  `part_code` varchar(50) DEFAULT NULL,
  `set_no` varchar(10) DEFAULT NULL,
  `part_name` varchar(150) DEFAULT NULL,
  `material` varchar(150) DEFAULT NULL,
  `target` varchar(100) DEFAULT NULL,
  `kls` varchar(50) DEFAULT NULL,
  `status` varchar(40) DEFAULT NULL,
  `status_name` varchar(60) DEFAULT NULL,
  `priority` tinyint(3) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_items`
--

INSERT INTO `plan_items` (`id`, `plan_date`, `shift`, `machine_id`, `machine_code`, `material_id`, `part_id`, `part_code`, `set_no`, `part_name`, `material`, `target`, `kls`, `status`, `status_name`, `priority`) VALUES
(6, '2026-11-17', 'day', 1, '1S3B', NULL, 12, '158090600', '3', 'CLUMPTUBE SUPPLY INK 1ST C', 'POM IUPITAL F20-03 NATURAL', '25000/CONT', '15', 'critical', 'CRITICAL', NULL),
(7, '2026-11-17', 'day', 2, '2S3B', NULL, 2419, '158357300', '7', 'ROLLER PGU S15', 'POM  F20-03 NATURAL', '45000/CONT', '40', 'critical', 'CRITICAL', NULL),
(8, '2026-11-17', 'day', 3, '3S3B', NULL, 19, '156826000', '1', 'RAIL STACKER LEFT', 'PS STYRON 438 4K-X0227 BLACK', '12000', '48', 'ds_conversion', 'D.S. CONVERSION', NULL),
(9, '2026-11-17', 'day', 4, '4S3B', NULL, 2389, '192461900', '2', 'STOPPER LEVER CAP', 'PS STYRON 4K-XO227 EB', '19000/53000', '50/230', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(11, '2026-11-17', 'day', 5, '5S3B', NULL, 2383, '156122001', '1', 'LEVER HOPPER DRIVE', 'POM NW-02 BLACK', '4500', '17', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(12, '2026-11-17', 'day', 6, '6S3B', NULL, 12, '158090600', '2', 'CLUMPTUBE SUPPLY INK 1ST C', 'POM IUPITAL F20-03 NATURAL', '23000/CONT', '15', 'critical', 'CRITICAL', NULL),
(13, '2026-11-17', 'day', 7, '7S3B', NULL, 2117, '152538100', '1', 'SLIDER,CIS', 'POM NW-02 BLACK', '15000 / CONT', '30', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(14, '2026-11-17', 'day', 8, '1S3S', NULL, 2419, '158357300', '5', 'ROLLER PGU S15', 'POM  F20-03 NATURAL', '50 000', '45', 'critical', 'CRITICAL', NULL),
(15, '2026-11-17', 'day', 9, '6AS5iB', NULL, 2249, '186923400', '1', 'SPUR GEAR 22.8', 'POM DURACON NW-02 CF2001 NATURAL', '18 000 / 52 000', '62/175', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(16, '2026-11-17', 'day', 10, '1NEX5', NULL, 490, '188139400', '2', 'SPUR GEAR 16 PICK UP KP', 'KEP NX-20 NATURAL', '16 000', '45', 'ds_conversion', 'D.S. CONVERSION', NULL),
(21, '2026-11-17', 'day', 11, '2NEX5', NULL, 103, '174174500', '5', 'HOLDER ROLLER RETARD S15', 'POM M90-44 NATURAL', '12 000 / CONT', '55', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(22, '2026-11-17', 'day', 12, '1S5A', NULL, 1755, 'KD02165-Y172', NULL, 'GEAR', 'POM AW-01 BLACK', '500', '10', 'ok_after_conversion_wait', 'OK AFTER CONVERSION, WAITING FOR MP', NULL),
(23, '2026-11-17', 'day', 12, '1S5A', NULL, 9, '154852303', '2', 'HOLDER PULLEY PF', 'POM DURACON TR-20 CF2001 NAT.', '15 000', '70/125', 'ds_conversion', 'D.S. CONVERSION', NULL),
(24, '2026-11-17', 'day', 13, '2S5A', NULL, 2419, '158357300', '6', 'ROLLER PGU S15', 'POM  F20-03 NATURAL', '45 000 / CONT', '40', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(25, '2026-11-17', 'day', 14, '1S5B', NULL, 2033, '194770600', '3', 'ROLLER EJ ELASTOMER (LOUVRE 3)', 'TPE ELASTOMER BLACK', '9 000 / CONT', '20', 'ds_conversion', 'D.S. CONVERSION', NULL),
(26, '2026-11-17', 'day', 15, '2S5B', NULL, 658, '173489001', '5', 'ROLLER DRIVEN PF B', 'POM SX-35 NAT + POM M90-07 BLACK (3%)', '45 000 / CONT', '55', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(27, '2026-11-17', 'day', 16, '3A5A', NULL, 608, '171790101', '6', 'ROLLER EJ ELASTOMER', 'TPE ELASTOMER AR750BT BLACK', '9 600', '20', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(28, '2026-11-17', 'day', 17, '4A5A', NULL, 137, '163235801', '1', 'SHAFT ROLLER EJECT ELASTOMER', 'TPE ELASTOMER AR750BT BLACK', '4 000 / Cont', '20', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(29, '2026-11-17', 'day', 18, '4S10B', NULL, 2033, '194770600', '2', 'ROLLER EJ ELASTOMER (LOUVRE 3)', 'TPE ELASTOMER BLACK', '9 600 / CONT', '20', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(30, '2026-11-17', 'day', 19, '2S10B', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'no_production', 'NO PRODUCTION', NULL),
(31, '2026-11-17', 'day', 20, '1S75D', NULL, 815, '180238502', '1', 'COMBINATION GEAR 14.4,7.2 B', 'POM NW-02 NATURAL', '9 000 / 17 000', '40 / 75', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(32, '2026-11-17', 'day', 21, '1SE5EV', NULL, 493, '188139300', '1', 'SPUR GEAR 16 PICK UP KL', 'POM KEP NX-20 NATURAL', '16 800 / CONT', '40', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(33, '2026-11-17', 'day', 22, '1SE5DU', NULL, 1158, '175546900', '1', 'SHAFT LD ASSY CG27', 'ABS TAIRILAC NATURAL', '4 000 / 11 000', '55/150', 'ds_conversion', 'D.S. CONVERSION', NULL),
(34, '2026-11-17', 'day', 23, '10AS5iA', NULL, 344, '191754000', '1', 'PGU LEFT B LIONEL MAY', 'PPE + PS NORYL N1050 BLACK', '5 000 / 14000', '83/230', 'ds_conversion', 'D.S. CONVERSION', NULL),
(35, '2026-11-17', 'day', 24, '2AS5iA', NULL, 755, '188807800', '1', 'PAPER GUIDE UPPER RIGHT OUTER C', 'ABS TAIRILAC AG15A1-H2E BLK-T', '5 000 / 10 000', '75 / 190', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(36, '2026-11-17', 'day', 24, '2AS5iA', NULL, 1473, 'PH188211-0800', '2', 'COVER 0800', 'DURANEX 3100H BLACK', '30000', '49', 'ns_conversion', 'N.S. CONVERSION', NULL),
(37, '2026-11-17', 'day', 25, '3AS5iA', NULL, 666, '176129800', '4', 'ROLLER DRIVEN PF B', 'POTICON AT342 NATURAL', '50 000', '101', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(38, '2026-11-17', 'day', 26, '4AS5iA', NULL, 666, '176129800', '2', 'ROLLER DRIVEN PF B', 'POTICON AT342 NATURAL', '50 000', '101', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(39, '2026-11-17', 'day', 27, '9AS5iA', NULL, 666, '176129800', '1', 'ROLLER DRIVEN PF B', 'POTICON AT342 NATURAL', '50 000', '101', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(40, '2026-11-17', 'day', 28, '5AS5iA', NULL, 502, '174174400', '1', 'HOLDER ROLLER LD', 'ABS TLAC 500 322 NATURAL', '20 000 / CONT', '45', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(41, '2026-11-17', 'day', 29, '6AS5iA', NULL, 729, '190553500', '1', 'COVER FFC PANEL', 'PS 495F SK-P0434 BK', '5 000 / 17800', '64', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(42, '2026-11-17', 'day', 30, '7AS5iA', NULL, 461, '171785000', '1', 'SLIDER RELEASE PICK UP', 'ABS TLAC 500 322 NATURAL', '6 000 / 21 000', '24 / 84', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(43, '2026-11-17', 'day', 31, '8AS5iA', NULL, 1249, '169147600', '1', 'LID LV', 'PPE+PS XYRON 540Z BLACK', '1 350', '5', 'ds_conversion', 'D.S. CONVERSION', NULL),
(44, '2026-11-17', 'day', 31, '8AS5iA', NULL, 1232, '169147400', '1', 'DUCT LV,A;PH', 'PPE XYRON', '810', '8', 'ns_conversion', 'N.S. CONVERSION', NULL),
(45, '2026-11-17', 'day', 32, '11AS5iA', NULL, 627, '169387700', '3', 'HOLDER CONNECTOR CSIC IS SEED', 'POM DURACON NW-02 NATURAL', '12 500 / CONT', '75', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(46, '2026-11-17', 'day', 33, '3S5B', NULL, 2243, '148711202', '2', 'HOLDER ROLLER LD ADF', 'PBT TORAYCON 1101G-30 NC NATURAL', '10 000 / 26 000', '45 / 115', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(47, '2026-11-17', 'day', 34, '3AS10iA', NULL, 518, '171970701', '1', 'CAM SLIDER ASF', 'ABS TLAC 500 322 NATURAL', '30 000', '99', 'ds_conversion', 'D.S. CONVERSION', NULL),
(48, '2026-11-17', 'day', 35, '5S10B', NULL, 2033, '194770600', '1', 'ROLLER EJ ELASTOMER (LOUVRE 3)', 'TPE ELASTOMER BLACK', '9 600 / CONT', '20', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(49, '2026-11-17', 'day', 36, '4S5B', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'no_production', 'NO PRODUCTION', NULL),
(50, '2026-11-17', 'day', 37, '9AS18iA', NULL, 509, '183685601', '3', 'PG LOWER FRAME 1.5 ASF  LIONEL 3 MAL', 'PS HI STYRON 438 NATURAL', '5 500 / CONT', '158', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(51, '2026-11-17', 'day', 38, '10AS18iA', NULL, 566, '191753500', '2', 'PGU LEFT B LOUVRE', 'PPE + PS NORYL BLACK', '12 000 / 22 000', '190 / 345', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(52, '2026-11-17', 'day', 39, '11AS18iA', NULL, 561, '188408200', '2', 'PGU LEFT B S15', 'PC+ABS NOVALLOY S76 K1 950 33 BLACK', '5 000 / 13 000', '100 / 255', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(53, '2026-11-17', 'day', 39, '11AS18iA', NULL, 441, '175037200', '1', 'HOLDER EDGE GUIDE MSF', 'PS STYRON 438 4K-X0227 BLACK', '7000', '256', 'ns_conversion', 'N.S. CONVERSION', NULL),
(54, '2026-11-17', 'day', 40, '12AS18iA', NULL, 505, '183685700', '2', 'PG UPPER FRAME 1.5 ASF  WHITE', 'PS HI STYRON 438 NATURAL', '5 000', '265', 'ds_conversion', 'D.S. CONVERSION', NULL),
(55, '2026-11-17', 'day', 41, '4AS15iA', NULL, 509, '183685601', '1', 'PG LOWER FRAME 1.5 ASF  LIONEL 3 MAL', 'PS HI STYRON 438 NATURAL', '5 000 / CONT', '145', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(56, '2026-11-17', 'day', 42, '13AS18iA', NULL, 2187, '194769401', '1', 'PGU CENTER LEFT LOUVER 3', 'ABS TLAC 500- 322 BK-P0474 STD BLK', '12 690', '18', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(57, '2026-11-17', 'day', 43, '14AS18iA', NULL, 670, '191753800', '3', 'PGU CENTER D', 'ABS TAIRILAC AG15A BLACK', '10 000', '220', 'ds_conversion', 'D.S. CONVERSION', NULL),
(58, '2026-11-17', 'day', 44, '15AS18iA', NULL, 2178, '194778301', '5', 'FRAME IS LOUVRE 3', 'ABS TAIRILAC BLACK', '5500 / CONT', '270', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(59, '2026-11-17', 'day', 45, '16AS18iA', NULL, 2178, '194778301', '2', 'FRAME IS LOUVRE 3', 'ABS TAIRILAC BLACK', '5500 / CONT', '270', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(60, '2026-11-17', 'day', 46, '17AS18iA', NULL, 2178, '194778301', '3', 'FRAME IS LOUVRE 3', 'ABS TAIRILAC BLACK', '4 500 / CONT', '270', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(61, '2026-11-17', 'day', 47, '18AS18iA', NULL, 2091, '195540402', '3', 'SHAFT LD ASSY CL59', 'POM KOCETAL K300 NATURAL', '8 200 / CONT', '250', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(62, '2026-11-17', 'day', 48, '19AS18iA', NULL, 2091, '195540402', '4', 'SHAFT LD ASSY CL59', 'POM KOCETAL K300 NATURAL', '8 200 / CONT', '250', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(63, '2026-11-17', 'day', 49, '1T18S', NULL, 557, '186965500', '4', 'FRAME PUMP B RN10', 'ABS TAIRILAC AG15A1-H NATURAL', '8000 / 18000', '190/425', 'ds_conversion', 'D.S. CONVERSION', NULL),
(64, '2026-11-17', 'day', 50, '1SE18EV', NULL, 496, '188138700', '2', 'SHAFT PUMP KP', 'POM KEPITAL NX-20 NATURAL', '18 000 / CONT', '78', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(65, '2026-11-17', 'day', 51, '2AS18iA', NULL, 1506, 'PH152333-1650', NULL, 'CASE 1W 1650', 'PP SUPOL NATURAL', '4 400 / CONT', '165', 'critical', 'CRITICAL', NULL),
(66, '2026-11-17', 'day', 52, '1AS18iA', NULL, 413, '189112700', '1', 'COVER FB 2; PH', 'PC + ABS BAYBLEND FR3010 1F BLACK', '2 000', '70', 'ds_conversion', 'D.S. CONVERSION', NULL),
(67, '2026-11-17', 'day', 52, '1AS18iA', NULL, 152, '163238905', '1', 'FRAME ASF STRATOS', 'PC + ABS BAYBLEND FR3010 1F BLACK', '1 700 / CONT', '210', 'ds_conversion', 'D.S. CONVERSION', NULL),
(68, '2026-11-17', 'day', 53, '3AS18iA', NULL, 2184, '172092801', '4', 'ADAPTOR LOWER A, 238 C', 'PS STYRON 438 4H-X3916 EDG', '7 680', '197', 'critical', 'CRITICAL', NULL),
(69, '2026-11-17', 'day', 54, '4AS18iA', NULL, 1295, '172182900', '4', 'ADAPTOR UPPER A,G,238C', 'PS STYRON 438 4H-X3916 EDG', '2 400', '45', 'ds_conversion', 'D.S. CONVERSION', NULL),
(70, '2026-11-17', 'day', 54, '4AS18iA', NULL, 1335, '172183400', '4', 'ADAPTOR UPPER A,M,238C', 'PS STYRON 438 4H-X3916 EDG', '1 440', '28', 'ds_conversion', 'D.S. CONVERSION', NULL),
(71, '2026-11-17', 'day', 54, '4AS18iA', NULL, 1360, '177527900', '4', 'ADAPTOR UPPER A,T,238C', 'PS STYRON 438 4H-X3916 EDG', '2 880', '48', 'ns_conversion', 'N.S. CONVERSION', NULL),
(72, '2026-11-17', 'day', 54, '4AS18iA', NULL, 1371, '177528200', '4', 'ADAPTOR UPPER A,X,238C', 'PS STYRON 438 4H-X3916 EDG', '2 400', '45', 'ns_conversion', 'N.S. CONVERSION', NULL),
(73, '2026-11-17', 'day', 55, '5AS18iA', NULL, 2198, '193050301', '1', 'PAPER GUIDE UPPER MIDDLE', 'ABS TOYOLAC 500 322 U BK-P0474 BLACK', '5 000 / 33 000', '109', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(74, '2026-11-17', 'day', 56, '6AS18iA', NULL, 542, '173301400', '1', 'HOLDER CABLE CSIC INK EJECT', 'ABS TLAC 500 322 NATURAL', '8 000 / 18 000', '65 KGS / 135 KGS', 'ds_conversion', 'D.S. CONVERSION', NULL),
(75, '2026-11-17', 'day', 57, '7AS18iA', NULL, 2417, '194770600', '1', 'ROLLER EJ SHAFT (LOUVRE 3)', 'PPE XYRON Z552H A1A330X BLK', '5 000 / CONT', '120 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(76, '2026-11-17', 'day', 58, '1AS15iA', NULL, 2417, '194770600', '2', 'ROLLER EJ SHAFT (LOUVRE 3)', 'PPE XYRON Z552H A1A330X BLK', '5 000 / CONT', '120 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(77, '2026-11-17', 'day', 59, '2AS15iA', NULL, 526, '171970501', '1', 'FRAME PICK UP RIGHT', 'ABS TLAC 500 322 NATURAL', '8 000 / CONT', '100 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(78, '2026-11-17', 'day', 60, '3AS15iA', NULL, 1159, '195045300', '1', 'SHAFT ROLLER ASF B LIONEL 3', 'ABS TLAC 500 322 NATURAL', '3 500 / CONT', '175 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(79, '2026-11-17', 'day', 61, '8AS18iA', NULL, 2417, '194770600', '3', 'ROLLER EJ SHAFT (LOUVRE 3)', 'PPE XYRON Z552H A1A330X BLK', '10 000 / CONT', '120 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(80, '2026-11-17', 'day', 62, '2AS10iB', NULL, 2181, '195357301', '1', 'FRAME PUMP', 'ABS TAIRILAC BLACK', '12 000 / CONT', '136 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(81, '2026-11-17', 'day', 63, '7AS5iB', NULL, 2435, '193203201', '1', 'COVER HARNESS SUB, ADF', 'PS STYROLUTION 495F FSP OCA827EBCK-T', '12 000', '38 KGS', 'four_m', '4M', NULL),
(82, '2026-11-17', 'day', 64, '1A15A', NULL, 1161, '194658300', '2', 'SHAFT ROLLER ASF (LIONEL 3)', 'ABS TLAC 500 322 NATURAL', '12 100 PCS', '598 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(83, '2026-11-17', 'day', 65, '3A15A', NULL, 2170, '184229000', '1', 'SHAFT LD ASSY CH96', 'POM F20-03 E9000 BLACK', '3 000 / 5 000', '150 KGS / 250 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(84, '2026-11-17', 'day', 65, '3A15A', NULL, 2246, '192454800', '2', 'Hingecover ASF', 'POM DURACON', '12 000 / 20 000', '75 KGS / 185 KGS', 'ns_conversion', 'N.S. CONVERSION', NULL),
(85, '2026-11-17', 'day', 66, '1A15C', NULL, 1497, 'PH152333-1482', NULL, 'CASE 1W 1482', 'PP SUPOL NATURAL', '4 000 / CONT', '150 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(86, '2026-11-17', 'day', 67, '2S10A', NULL, 1395, '173900101', '3', 'HANDLE BC,M,238C', 'PS STYRON + TSM 4SF256(4%) RED', '360 PCS', '10 KGS', 'ds_conversion', 'D.S. CONVERSION', NULL),
(87, '2026-11-17', 'day', 67, '2S10A', NULL, 1405, '172093601', '3', 'HANDLE BC,BK,238C', 'PS STYRON + TSM OSD 402(4%) BLACK', '4 200 / 7 080', '75 KGS / 120 KGS', 'ds_conversion', 'D.S. CONVERSION', NULL),
(88, '2026-11-17', 'day', 67, '2S10A', NULL, 2425, '1A6522800', NULL, 'DUCT PL A; HC03;PH', '64MNC40', NULL, NULL, 'ns_conversion', 'N.S. CONVERSION', NULL),
(89, '2026-11-17', 'day', 68, '1S10A', NULL, 1592, 'PH188316-5852', NULL, 'BEZEL 5852', 'PBT DURANEX 3102M BLACK', '8 000 / CONT', '80 KGS', 'critical', 'CRITICAL', NULL),
(90, '2026-11-17', 'day', 69, '1S10B', NULL, 1581, 'PH188316-4591', '1', 'BEZEL 4591', 'PBT DURANEX 3102M RED', '7 000 / CONT', '55 KGS', 'critical', 'CRITICAL', NULL),
(91, '2026-11-17', 'day', 70, '3S10B', NULL, 1450, '177528600', '3', 'ADAPTOR UPPER BC,X,238C', 'PS STYRON 438 4H-X3916 EDG', '4 032 / 6 912', '95 KGS / 160 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(92, '2026-11-17', 'day', 70, '3S10B', NULL, 2215, '193482000', '1', 'HOLDER PLANET LD, ADF', 'ABS TOYOLAC', '6 500 PCS', '22 KGS', 'ns_conversion', 'N.S. CONVERSION', NULL),
(93, '2026-11-17', 'day', 71, '2S10D', NULL, 876, '179751800', '1', 'SPUR GEAR 13.6', 'POM IUPITAL F20-03 NATURAL', '4 000 / 7 000', '45 KGS / 75 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(94, '2026-11-17', 'day', 72, '1S10D', NULL, 496, '188138700', '4', 'SHAFT PUMP KP', 'POM KEPITAL NX-20 NATURAL', '18 000 / CONT', '78 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(95, '2026-11-17', 'day', 73, '1S13D', NULL, 26, '154850000', '3', 'ROLLER EJECT SHAFT RN10', 'PPE XYRON Z552H A1A3301 BLK', '9 000 / CONT', '120 KGS', 'ds_conversion', 'D.S. CONVERSION', NULL),
(96, '2026-11-17', 'day', 74, '2S13D', NULL, 133, '163235800', '1', 'SHAFT ROLLER EJECT SHAFT', 'PPE XYRON Z552H A1A330X BLK', '4 000 / CONT', '120 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(97, '2026-11-17', 'day', 75, '3AS10iB', NULL, 2165, '194772100', '2', 'LEVER CHANGE', 'POM KOCETAL K300 NATURAL', '10 000 PCS', '75 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(98, '2026-11-17', 'day', 76, '2AS10iA', NULL, 499, '173335200', '1', 'SHAFT DRIVE PICK UP', 'POM F20-03 NATURAL', '9 000 / CONT', '105 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(99, '2026-11-17', 'day', 77, '24AS18iA', NULL, 542, '173301400', '1', 'HOLDER CABLE CSIC INK EJECT', 'ABS TLAC 500 322 NATURAL', '8 000 / 16 000', '65 KGS / 130 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(100, '2026-11-17', 'day', 78, '23AS18iA', NULL, 2142, '194769500', '4', 'PGU OUTER LOUVRE3', 'ABS TOYOLAC 500-322 U  BK-P0474 BLACK', '13 000 / CONT', '142 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(101, '2026-11-17', 'day', 79, '2AS18iB', NULL, 343, '175063500', '1', 'SHAFT ROLLER ASF LIONEL MAY', 'ABS TLAC 500 322 U NATURAL', '2 500 / CONT', '166 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(102, '2026-11-17', 'day', 80, '1AS18iB', NULL, 1381, '173464601', '4', 'HANDLE A,C,238C', 'PS STYRON + TSM 7SF412(4%) BLUE', '4 800 PCS', '66 KGS', 'ds_conversion', 'D.S. CONVERSION', NULL),
(103, '2026-11-17', 'day', 80, '1AS18iB', NULL, 1375, '172093501', '4', 'HANDLE A,BK,238C', 'PS STYRON + TSM OSD 402(4%) BLACK', '4 800 PCS', '66 KGS', 'ds_conversion', 'D.S. CONVERSION', NULL),
(104, '2026-11-17', 'day', 81, '1AS10iA', NULL, 2414, 'A5433-295-03-000', '1', 'BOOT RUBBER (ELASTOMER)', 'PBT NOVADURAN 5010G30 BK888 E', '4 900 PCS', '65 KGS', 'critical', 'CRITICAL', NULL),
(105, '2026-11-17', 'day', 82, '4AS10iA', NULL, 2414, 'A5433-295-03-000', '1', 'BOOT RUBBER (ELASTOMER)', 'PBT NOVADURAN 5010G30 BK888 E', '12 000 / 32 000', '40 KGS / 100 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(106, '2026-11-17', 'day', 83, '3AS18iB', NULL, 2183, '194774001', '1', 'CR CIS', 'PPE IUPIACE TH620 9001B', '12 000 / CONT', '390 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(107, '2026-11-17', 'day', 84, '5AS10iA', NULL, 2414, 'A5433-295-03-000', '2', 'BOOT RUBBER (ELASTOMER)', 'PBT NOVADURAN 5010G30 BK888 E', '4 900 / CONT', '65 KGS', 'critical', 'CRITICAL', NULL),
(108, '2026-11-17', 'day', 85, '22AS18iA', NULL, 2182, '194769301', '1', 'PGU CENTER RIGHT', 'ABS TOYOLAC 500-322 U BK', '13 000 / CONT', '142 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(109, '2026-11-17', 'day', 86, '20AS18iA', NULL, 2142, '194769500', '1', 'PGU OUTER LOUVRE3', 'ABS TOYOLAC 500-322 U  BK-P0474 BLACK', '13 000 / CONT', '142 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(110, '2026-11-17', 'day', 87, '21AS18iA', NULL, 2187, '194769401', '2', 'PGU CENTER LEFT LOUVER 3', 'ABS TLAC 500- 322 BK-P0474 STD BLK', '12 690 PCS', '115 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(111, '2026-11-17', 'day', 88, '7AS10iA', NULL, 1593, 'PH188316-5531', '2', 'BEZEL 5531', 'PBT DURANEX 3102M BLACK', '7 600 PCS', '55 KGS', 'critical', 'CRITICAL', NULL),
(112, '2026-11-17', 'day', 89, '8AS10iA', NULL, 1578, 'PH188316-7040', '3', 'BEZEL 7040', 'PBT DURANEX 3102M BLACK', '6 000 / CONT', '67 KGS', 'ns_conversion', 'N.S. CONVERSION', NULL),
(113, '2026-11-17', 'day', 90, '1AS10iB', NULL, 1594, 'PH188316-7080', '1', 'BEZEL 7080', 'PBT DURANEX 3102M BLACK', '7 000 / CONT', '35 KGS', 'critical', 'CRITICAL', NULL),
(114, '2026-11-17', 'day', 91, '6AS10iA', NULL, 2444, '190016700', '1', 'HOLDER LD,B', 'ABS TOYOLAC 500-322 U NATURAL', '3 000 / CONT', '95 KGS', 'critical', 'CRITICAL', NULL),
(115, '2026-11-17', 'day', 92, '3AS5iB', NULL, 1605, 'PH188297-1500', '2', 'RETAINER 1500', 'PBT NOVADURAN 5510R-1 GREEN', '7 000 / 17 600', '35 KGS / 85 KGS', 'critical', 'CRITICAL', NULL),
(116, '2026-11-17', 'day', 93, '2AS5iB', NULL, 1728, 'PH188297-2070', '1', 'RETAINER 2070', 'PBT NOVADURAN 5510R-1 WHITE', '6 000 / CONT', '30 KGS', 'critical', 'CRITICAL', NULL),
(117, '2026-11-17', 'day', 94, '1AS5iB', NULL, 2168, 'PH188297-1691', NULL, 'RETAINER', 'PBT NOVADURAN 5510R-1 GREEN', '5 000 PCS', '25 KGS', 'critical', 'CRITICAL', NULL),
(118, '2026-11-17', 'day', 94, '1AS5iB', NULL, 1620, 'PH188297-1930', NULL, 'RETAINER 1930', 'PBT NOVADURAN 5510R WHITE', '19 000 PCS', '89 KGS', 'ns_conversion', 'N.S. CONVERSION', NULL),
(119, '2026-11-17', 'day', 95, '1AS5iA', NULL, 1576, 'PH188297-2240', '2', 'RETAINER 2240', 'PBT NOVADURAN GREEN', '12 000 / 22 000', '70 KGS / 120 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(120, '2026-11-17', 'day', 96, '12AS5iA', NULL, 1527, 'PH188316-0520', '3', 'BEZEL 0520', 'DURANEX 3120M BLACK', '8 000 / 15 000', '45 KGS / 80 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(121, '2026-11-17', 'day', 97, '13AS5iA', NULL, 2212, 'PH188297-4310', NULL, 'RETAINER', 'TPC-ET NOVADURAN 5510R-1 GREEN', '26 000 PCS', '117 KGS', 'four_m', '4M', NULL),
(122, '2026-11-17', 'day', 98, '4AS5iB', NULL, 1517, 'PH188297-0750', '2', 'RETAINER 0750', 'PBT NOVADURAN 5510R-1 WHITE', '6 000 / 8 600', '40 KGS / 50 KGS', 'critical', 'CRITICAL', NULL),
(123, '2026-11-17', 'day', 98, '4AS5iB', NULL, 2169, 'PH188297-2210', '3', 'RETAINER', 'PBT NOVADURAN 5510R-1 WHITE', '6 000 / CONT', '66 KGS', 'ns_conversion', 'N.S. CONVERSION', NULL),
(124, '2026-11-17', 'day', 99, '5AS5iB', NULL, 2203, 'PH188297-2080', '1', 'RETAINER', 'PBT NOVADURAN 5510R-1 WHITE', '6 000 / 16 000', '40 KGS / 70 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(127, '2026-11-19', 'day', 1, '1S3B', NULL, 208, '126957700', '2', 'IDLE ROLLER 10', 'POM F20-03 NATURAL', '23 000 / CONT', NULL, 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(128, '2026-11-19', 'day', 4, '4S3B', NULL, 230, '147358700', '2', 'PAPER GUIDE UPPER', 'POM F20-03 NATURAL', '4 000 PCS', '10 KGS', 'continuous_running', 'CONTINUOUS RUNNING', NULL),
(132, '2026-11-19', 'day', 2, '2S3B', NULL, 2281, 'A5433-295-03', '1', 'BOOT RUBBER (SHAFT)', 'PBT NOVADURAN 5010K30 BK888 BLACK', '23 PCS', '54 KGS', 'four_m', '4M', NULL),
(133, '2026-11-20', 'day', 1, '1S3B', NULL, 183, '146797400', '21', 'CAM PG LEFT', 'POM IUPITALF 20-03 BLACK', '2 100 PCS', '100 KGS', 'critical', 'CRITICAL', 2);

-- --------------------------------------------------------

--
-- Table structure for table `plan_line_edits`
--

CREATE TABLE `plan_line_edits` (
  `plan_date` date NOT NULL,
  `shift` enum('day','night') NOT NULL,
  `line_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `machine_code` varchar(30) NOT NULL,
  `action` enum('add','edit','remove') NOT NULL,
  `edited_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_line_edits`
--

INSERT INTO `plan_line_edits` (`plan_date`, `shift`, `line_id`, `user_id`, `machine_code`, `action`, `edited_at`) VALUES
('2026-11-23', 'day', 1, 5, '7S3B', 'remove', '2026-11-23 04:24:31');

-- --------------------------------------------------------

--
-- Table structure for table `plan_notes`
--

CREATE TABLE `plan_notes` (
  `id` int(10) UNSIGNED NOT NULL,
  `plan_date` date NOT NULL,
  `shift` enum('day','night') NOT NULL,
  `line` tinyint(3) UNSIGNED DEFAULT NULL,
  `text` varchar(200) NOT NULL,
  `updated_by` int(10) UNSIGNED NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_notes`
--

INSERT INTO `plan_notes` (`id`, `plan_date`, `shift`, `line`, `text`, `updated_by`, `updated_at`) VALUES
(1, '2026-11-17', 'day', 3, 'FOR PACKING EDBM COVER FFC PANEL - 11,300 PCS', 4, '2026-11-17 01:09:33'),
(2, '2026-11-17', 'day', 3, 'FOR PACKING EDBM SHAFT LD CL59 #3', 4, '2026-11-17 01:10:00'),
(3, '2026-11-17', 'day', 5, 'ROLLER EJ LOUVRE3 - FOR PACKING EDBM', 4, '2026-11-17 01:10:31');

-- --------------------------------------------------------

--
-- Table structure for table `production_lines`
--

CREATE TABLE `production_lines` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `name` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `production_lines`
--

INSERT INTO `production_lines` (`id`, `name`) VALUES
(1, 'Line 1'),
(2, 'Line 2'),
(3, 'Line 3'),
(4, 'Line 4'),
(5, 'Line 5'),
(6, 'Line 6'),
(7, 'Line 7');

-- --------------------------------------------------------

--
-- Table structure for table `scan_logs`
--

CREATE TABLE `scan_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `machine_id` int(10) UNSIGNED NOT NULL,
  `plan_item_id` int(10) UNSIGNED DEFAULT NULL,
  `material_id` int(11) DEFAULT NULL,
  `result` varchar(20) NOT NULL,
  `qr_code` varchar(100) NOT NULL,
  `date_scanned` date NOT NULL,
  `shift` enum('day','night') NOT NULL DEFAULT 'day',
  `planned_ids` varchar(100) DEFAULT NULL,
  `part_code` varchar(60) DEFAULT NULL,
  `part_result` enum('ok','wrong') DEFAULT NULL,
  `part_registered` tinyint(1) DEFAULT NULL,
  `scanned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `scan_logs`
--

INSERT INTO `scan_logs` (`id`, `user_id`, `machine_id`, `plan_item_id`, `material_id`, `result`, `qr_code`, `date_scanned`, `shift`, `planned_ids`, `part_code`, `part_result`, `part_registered`, `scanned_at`) VALUES
(8, 5, 1, 125, 112, 'wrong', '112|25.00|V|3394', '2026-11-19', 'day', NULL, '1272729-01', 'ok', NULL, '2026-11-19 04:03:15'),
(9, 5, 4, NULL, 163, 'no_plan', '163|25.00|V|0016', '2026-11-19', 'day', NULL, '1473587-00', NULL, 1, '2026-11-19 10:05:51'),
(10, 5, 1, NULL, 112, 'no_plan', '112|25.00|V|3394', '2026-11-20', 'day', NULL, '1481233-00', NULL, 1, '2026-11-19 23:58:19'),
(11, 5, 1, NULL, 112, 'no_plan', '112|25.00|V|3394', '2026-11-20', 'day', NULL, '1481233-00', NULL, 1, '2026-11-20 00:00:39'),
(12, 5, 1, NULL, 112, 'no_plan', '112|25.00|V|3394', '2026-11-20', 'day', NULL, '1481233-00', NULL, 1, '2026-11-20 00:00:53'),
(160, 5, 1, NULL, 164, 'no_plan', '164|25.00|V|0017', '2026-11-23', 'day', NULL, '1481233-00', NULL, 1, '2026-11-23 06:11:55');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `employee_id` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `role` enum('admin','planner','scanner') NOT NULL DEFAULT 'scanner',
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `employee_id`, `full_name`, `role`, `is_active`) VALUES
(1, 'A10101010A', 'Admin Staff', 'admin', 1),
(2, 'A04260206A', 'Irelle Kervin Fabregas', 'admin', 1),
(3, 'A20202020A', 'Scanner Staff', 'scanner', 1),
(4, 'A30303030A', 'Planner Staff', 'planner', 1),
(5, 'A04260918A', 'Jhon Mark Malupa', 'admin', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_settings`
--
ALTER TABLE `app_settings`
  ADD PRIMARY KEY (`name`),
  ADD KEY `fk_app_settings_user` (`updated_by`);

--
-- Indexes for table `machines`
--
ALTER TABLE `machines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_machines_code` (`code`),
  ADD KEY `fk_machines_line` (`line_id`);

--
-- Indexes for table `material_resin_map`
--
ALTER TABLE `material_resin_map`
  ADD PRIMARY KEY (`material_text`);

--
-- Indexes for table `part_approvals`
--
ALTER TABLE `part_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_part_approval` (`machine_id`,`part_key`),
  ADD KEY `idx_part_approval_status` (`status`),
  ADD KEY `fk_part_approval_requested` (`requested_by`),
  ADD KEY `fk_part_approval_decided` (`decided_by`);

--
-- Indexes for table `planner_presence`
--
ALTER TABLE `planner_presence`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `ix_planner_presence_shift` (`plan_date`,`shift`,`seen_at`);

--
-- Indexes for table `plan_items`
--
ALTER TABLE `plan_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_plan_items` (`plan_date`,`shift`,`machine_id`,`material_id`),
  ADD KEY `fk_plan_items_machine` (`machine_id`);

--
-- Indexes for table `plan_line_edits`
--
ALTER TABLE `plan_line_edits`
  ADD PRIMARY KEY (`plan_date`,`shift`,`line_id`),
  ADD KEY `fk_plan_line_edits_user` (`user_id`);

--
-- Indexes for table `plan_notes`
--
ALTER TABLE `plan_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_plan_notes_shift` (`plan_date`,`shift`),
  ADD KEY `fk_plan_notes_user` (`updated_by`);

--
-- Indexes for table `production_lines`
--
ALTER TABLE `production_lines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_production_lines_name` (`name`);

--
-- Indexes for table `scan_logs`
--
ALTER TABLE `scan_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_scan_logs_machine_time` (`machine_id`,`scanned_at`),
  ADD KEY `fk_scan_logs_user` (`user_id`),
  ADD KEY `idx_scan_logs_machine_date` (`machine_id`,`date_scanned`),
  ADD KEY `idx_scan_logs_machine_shift` (`machine_id`,`date_scanned`,`shift`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_employee_id` (`employee_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `machines`
--
ALTER TABLE `machines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=100;

--
-- AUTO_INCREMENT for table `part_approvals`
--
ALTER TABLE `part_approvals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `plan_items`
--
ALTER TABLE `plan_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=375;

--
-- AUTO_INCREMENT for table `plan_notes`
--
ALTER TABLE `plan_notes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `production_lines`
--
ALTER TABLE `production_lines`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `scan_logs`
--
ALTER TABLE `scan_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=161;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `app_settings`
--
ALTER TABLE `app_settings`
  ADD CONSTRAINT `fk_app_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `machines`
--
ALTER TABLE `machines`
  ADD CONSTRAINT `fk_machines_line` FOREIGN KEY (`line_id`) REFERENCES `production_lines` (`id`);

--
-- Constraints for table `part_approvals`
--
ALTER TABLE `part_approvals`
  ADD CONSTRAINT `fk_part_approval_decided` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_part_approval_machine` FOREIGN KEY (`machine_id`) REFERENCES `machines` (`id`),
  ADD CONSTRAINT `fk_part_approval_requested` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `planner_presence`
--
ALTER TABLE `planner_presence`
  ADD CONSTRAINT `fk_planner_presence_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `plan_items`
--
ALTER TABLE `plan_items`
  ADD CONSTRAINT `fk_plan_items_machine` FOREIGN KEY (`machine_id`) REFERENCES `machines` (`id`);

--
-- Constraints for table `plan_line_edits`
--
ALTER TABLE `plan_line_edits`
  ADD CONSTRAINT `fk_plan_line_edits_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `plan_notes`
--
ALTER TABLE `plan_notes`
  ADD CONSTRAINT `fk_plan_notes_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `scan_logs`
--
ALTER TABLE `scan_logs`
  ADD CONSTRAINT `fk_scan_logs_machine` FOREIGN KEY (`machine_id`) REFERENCES `machines` (`id`),
  ADD CONSTRAINT `fk_scan_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
