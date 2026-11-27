-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 09, 2026 at 10:23 PM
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
-- Database: `portal_database`
--

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `category` enum('Sports','Academic','Cultural','Clubs & Societies','Seminars & Workshops','Other') NOT NULL DEFAULT 'Sports',
  `description` text DEFAULT NULL,
  `activity_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `venue` varchar(100) NOT NULL,
  `organizer` varchar(100) DEFAULT NULL,
  `faculty_supervisor_id` int(10) UNSIGNED DEFAULT NULL,
  `target_section_id` int(10) UNSIGNED DEFAULT NULL,
  `target_group_id` int(10) UNSIGNED DEFAULT NULL,
  `participant_req` varchar(255) DEFAULT NULL,
  `status` enum('Scheduled','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Scheduled',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admission_applications`
--

CREATE TABLE `admission_applications` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `date_of_birth` date NOT NULL,
  `guardian_contact` varchar(20) NOT NULL,
  `matric_marks` decimal(5,2) NOT NULL,
  `group_id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `status` enum('Submitted','Test Scheduled','Merit List','Admitted','Rejected') NOT NULL DEFAULT 'Submitted',
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admission_deadlines`
--

CREATE TABLE `admission_deadlines` (
  `id` int(10) UNSIGNED NOT NULL,
  `label` varchar(100) NOT NULL,
  `deadline_date` date NOT NULL,
  `session_label` varchar(20) NOT NULL DEFAULT '2026-27'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admission_deadlines`
--

INSERT INTO `admission_deadlines` (`id`, `label`, `deadline_date`, `session_label`) VALUES
(1, 'Applications close', '2026-09-15', '2026-27'),
(2, 'Entry test', '2026-09-22', '2026-27'),
(3, 'Merit list', '2026-09-29', '2026-27'),
(4, 'Classes begin', '2026-10-05', '2026-27');

-- --------------------------------------------------------

--
-- Table structure for table `admission_seats`
--

CREATE TABLE `admission_seats` (
  `id` int(10) UNSIGNED NOT NULL,
  `group_id` int(10) UNSIGNED NOT NULL,
  `total_seats` int(10) UNSIGNED NOT NULL,
  `session_label` varchar(20) NOT NULL DEFAULT '2026-27'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admission_seats`
--

INSERT INTO `admission_seats` (`id`, `group_id`, `total_seats`, `session_label`) VALUES
(1, 1, 40, '2026-27'),
(2, 2, 40, '2026-27'),
(3, 3, 35, '2026-27'),
(4, 4, 30, '2026-27');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `faculty_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `total_marks` int(10) UNSIGNED NOT NULL DEFAULT 100,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignment_submissions`
--

CREATE TABLE `assignment_submissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `assignment_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `submission_text` text DEFAULT NULL,
  `file_url` varchar(500) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `marks_obtained` decimal(5,2) DEFAULT NULL,
  `grade` varchar(5) DEFAULT NULL,
  `feedback` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Leave','Late','Excused') NOT NULL,
  `marked_at` time DEFAULT NULL,
  `marked_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `section_id`, `attendance_date`, `status`, `marked_at`, `marked_by`, `created_at`) VALUES
(80, 1, 1, '2026-07-01', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(81, 1, 1, '2026-07-02', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(82, 1, 1, '2026-07-03', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(83, 1, 1, '2026-07-04', 'Late', '08:30:00', 1, '2026-08-10 00:34:16'),
(84, 1, 1, '2026-07-06', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(85, 1, 1, '2026-07-07', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(86, 1, 1, '2026-07-08', 'Late', '08:30:00', 1, '2026-08-10 00:34:16'),
(87, 1, 1, '2026-07-09', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(88, 1, 1, '2026-07-10', 'Late', '08:30:00', 1, '2026-08-10 00:34:16'),
(89, 1, 1, '2026-07-11', 'Leave', '08:30:00', 1, '2026-08-10 00:34:16'),
(90, 1, 1, '2026-07-13', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(91, 1, 1, '2026-07-14', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(92, 1, 1, '2026-07-15', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(93, 1, 1, '2026-07-16', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(94, 1, 1, '2026-07-17', 'Leave', '08:30:00', 1, '2026-08-10 00:34:16'),
(95, 1, 1, '2026-07-18', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(96, 1, 1, '2026-07-20', 'Leave', '08:30:00', 1, '2026-08-10 00:34:16'),
(97, 1, 1, '2026-07-21', 'Present', '08:30:00', 1, '2026-08-10 00:34:16'),
(98, 1, 1, '2026-07-22', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(99, 1, 1, '2026-07-23', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(100, 1, 1, '2026-07-24', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(101, 1, 1, '2026-07-25', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(102, 1, 1, '2026-07-27', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(103, 1, 1, '2026-07-28', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(104, 1, 1, '2026-07-29', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(105, 1, 1, '2026-07-30', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(106, 1, 1, '2026-07-31', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(107, 1, 1, '2026-08-01', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(108, 1, 1, '2026-08-03', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(109, 1, 1, '2026-08-04', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(110, 1, 1, '2026-08-05', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(111, 1, 1, '2026-08-06', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(112, 1, 1, '2026-08-07', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(113, 1, 1, '2026-08-08', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(114, 1, 1, '2026-08-10', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(115, 1, 1, '2026-08-11', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(116, 1, 1, '2026-08-12', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(117, 1, 1, '2026-08-13', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(118, 1, 1, '2026-08-14', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(119, 1, 1, '2026-08-15', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(120, 1, 1, '2026-08-17', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(121, 1, 1, '2026-08-18', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(122, 1, 1, '2026-08-19', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(123, 1, 1, '2026-08-20', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(124, 1, 1, '2026-08-21', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(125, 1, 1, '2026-08-22', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(126, 1, 1, '2026-08-24', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(127, 1, 1, '2026-08-25', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(128, 1, 1, '2026-08-26', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(129, 1, 1, '2026-08-27', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(130, 1, 1, '2026-08-28', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(131, 1, 1, '2026-08-29', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(132, 1, 1, '2026-08-31', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(133, 2, 1, '2026-07-01', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(134, 2, 1, '2026-07-02', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(135, 2, 1, '2026-07-03', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(136, 2, 1, '2026-07-04', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(137, 2, 1, '2026-07-06', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(138, 2, 1, '2026-07-07', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(139, 2, 1, '2026-07-08', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(140, 2, 1, '2026-07-09', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(141, 2, 1, '2026-07-10', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(142, 2, 1, '2026-07-11', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(143, 2, 1, '2026-07-13', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(144, 2, 1, '2026-07-14', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(145, 2, 1, '2026-07-15', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(146, 2, 1, '2026-07-16', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(147, 2, 1, '2026-07-17', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(148, 2, 1, '2026-07-18', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(149, 2, 1, '2026-07-20', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(150, 2, 1, '2026-07-21', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(151, 2, 1, '2026-07-22', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(152, 2, 1, '2026-07-23', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(153, 2, 1, '2026-07-24', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(154, 2, 1, '2026-07-25', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(155, 2, 1, '2026-07-27', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(156, 2, 1, '2026-07-28', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(157, 2, 1, '2026-07-29', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(158, 2, 1, '2026-07-30', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(159, 2, 1, '2026-07-31', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(160, 2, 1, '2026-08-01', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(161, 2, 1, '2026-08-03', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(162, 2, 1, '2026-08-04', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(163, 2, 1, '2026-08-05', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(164, 2, 1, '2026-08-06', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(165, 2, 1, '2026-08-07', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(166, 2, 1, '2026-08-08', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(167, 2, 1, '2026-08-10', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(168, 2, 1, '2026-08-11', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(169, 2, 1, '2026-08-12', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(170, 2, 1, '2026-08-13', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(171, 2, 1, '2026-08-14', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(172, 2, 1, '2026-08-15', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(173, 2, 1, '2026-08-17', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(174, 2, 1, '2026-08-18', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(175, 2, 1, '2026-08-19', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(176, 2, 1, '2026-08-20', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(177, 2, 1, '2026-08-21', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(178, 2, 1, '2026-08-22', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(179, 2, 1, '2026-08-24', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(180, 2, 1, '2026-08-25', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(181, 2, 1, '2026-08-26', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(182, 2, 1, '2026-08-27', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(183, 2, 1, '2026-08-28', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(184, 2, 1, '2026-08-29', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(185, 2, 1, '2026-08-31', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(186, 3, 4, '2026-07-01', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(187, 3, 4, '2026-07-02', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(188, 3, 4, '2026-07-03', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(189, 3, 4, '2026-07-04', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(190, 3, 4, '2026-07-06', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(191, 3, 4, '2026-07-07', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(192, 3, 4, '2026-07-08', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(193, 3, 4, '2026-07-09', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(194, 3, 4, '2026-07-10', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(195, 3, 4, '2026-07-11', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(196, 3, 4, '2026-07-13', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(197, 3, 4, '2026-07-14', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(198, 3, 4, '2026-07-15', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(199, 3, 4, '2026-07-16', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(200, 3, 4, '2026-07-17', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(201, 3, 4, '2026-07-18', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(202, 3, 4, '2026-07-20', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(203, 3, 4, '2026-07-21', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(204, 3, 4, '2026-07-22', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(205, 3, 4, '2026-07-23', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(206, 3, 4, '2026-07-24', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(207, 3, 4, '2026-07-25', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(208, 3, 4, '2026-07-27', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(209, 3, 4, '2026-07-28', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(210, 3, 4, '2026-07-29', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(211, 3, 4, '2026-07-30', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(212, 3, 4, '2026-07-31', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(213, 3, 4, '2026-08-01', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(214, 3, 4, '2026-08-03', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(215, 3, 4, '2026-08-04', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(216, 3, 4, '2026-08-05', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(217, 3, 4, '2026-08-06', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(218, 3, 4, '2026-08-07', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(219, 3, 4, '2026-08-08', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(220, 3, 4, '2026-08-10', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(221, 3, 4, '2026-08-11', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(222, 3, 4, '2026-08-12', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(223, 3, 4, '2026-08-13', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(224, 3, 4, '2026-08-14', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(225, 3, 4, '2026-08-15', 'Leave', '08:30:00', 1, '2026-08-10 00:34:17'),
(226, 3, 4, '2026-08-17', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(227, 3, 4, '2026-08-18', 'Absent', '08:30:00', 1, '2026-08-10 00:34:17'),
(228, 3, 4, '2026-08-19', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(229, 3, 4, '2026-08-20', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(230, 3, 4, '2026-08-21', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(231, 3, 4, '2026-08-22', 'Late', '08:30:00', 1, '2026-08-10 00:34:17'),
(232, 3, 4, '2026-08-24', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(233, 3, 4, '2026-08-25', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(234, 3, 4, '2026-08-26', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(235, 3, 4, '2026-08-27', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(236, 3, 4, '2026-08-28', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(237, 3, 4, '2026-08-29', 'Present', '08:30:00', 1, '2026-08-10 00:34:17'),
(238, 3, 4, '2026-08-31', 'Present', '08:30:00', 1, '2026-08-10 00:34:17');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `event_date` date NOT NULL,
  `category` enum('Academic','Sports','Cultural','Notice') NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `event_date`, `category`, `description`, `created_by`, `created_at`) VALUES
(1, 'Merit List Announcement', '2026-09-29', 'Notice', 'Part I merit list published on the notice board and by SMS.', NULL, '2026-08-09 15:41:01'),
(2, 'Annual Sports Gala', '2026-10-18', 'Sports', 'Inter-section athletics and games day at the main ground.', NULL, '2026-08-09 15:41:01'),
(3, 'First Monthly Test — Part I & II', '2026-10-25', 'Academic', 'Monthly test for all groups, syllabus notice on class boards.', NULL, '2026-08-09 15:41:01'),
(4, 'Annual Sports Day', '2026-10-18', 'Sports', 'Inter-section athletics and games day at the main ground.', NULL, '2026-08-09 15:41:01'),
(5, 'Science Exhibition', '2026-11-10', 'Academic', 'Student science projects on display for all classes.', NULL, '2026-08-09 15:41:01'),
(6, 'Inter-Class Debate Competition', '2026-11-20', 'Cultural', 'Debate competition among all sections.', NULL, '2026-08-09 15:41:01'),
(7, 'Farewell for Class XII', '2026-12-15', 'Cultural', 'Farewell event for outgoing Class XII students.', NULL, '2026-08-09 15:41:01');

-- --------------------------------------------------------

--
-- Table structure for table `exam_datesheet`
--

CREATE TABLE `exam_datesheet` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `exam_title` varchar(100) NOT NULL DEFAULT 'Midterm Examination 2026',
  `subject_id` int(10) UNSIGNED DEFAULT NULL,
  `subject_name` varchar(100) NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time NOT NULL DEFAULT '09:00:00',
  `end_time` time NOT NULL DEFAULT '12:00:00',
  `room` varchar(50) NOT NULL DEFAULT 'Main Examination Hall',
  `total_marks` int(10) UNSIGNED NOT NULL DEFAULT 100,
  `syllabus_coverage` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_datesheet`
--

INSERT INTO `exam_datesheet` (`id`, `section_id`, `exam_title`, `subject_id`, `subject_name`, `exam_date`, `start_time`, `end_time`, `room`, `total_marks`, `syllabus_coverage`, `created_at`) VALUES
(1, 1, 'First Term Midterm Exams 2026', NULL, 'Physics (Theory)', '2026-09-01', '09:00:00', '12:00:00', 'Exam Hall A', 85, 'Chapters 1, 2, 3 & 4', '2026-08-10 00:14:51'),
(2, 1, 'First Term Midterm Exams 2026', NULL, 'Chemistry (Theory)', '2026-09-03', '09:00:00', '12:00:00', 'Exam Hall A', 85, 'Organic & Inorganic Chemistry - Ch 1-5', '2026-08-10 00:14:51'),
(3, 1, 'First Term Midterm Exams 2026', NULL, 'Mathematics', '2026-09-05', '09:00:00', '12:00:00', 'Exam Hall B', 100, 'Calculus & Analytic Geometry', '2026-08-10 00:14:51'),
(4, 1, 'First Term Midterm Exams 2026', NULL, 'English Compulsory', '2026-09-08', '09:00:00', '12:00:00', 'Exam Hall A', 100, 'Prose, Poetry & Essay Writing', '2026-08-10 00:14:51'),
(5, 1, 'First Term Midterm Exams 2026', NULL, 'Urdu Compulsory', '2026-09-10', '09:00:00', '12:00:00', 'Exam Hall A', 100, 'Nazam, Ghazal & Grammar', '2026-08-10 00:14:51');

-- --------------------------------------------------------

--
-- Table structure for table `faculty`
--

CREATE TABLE `faculty` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `qualification` varchar(150) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faculty`
--

INSERT INTO `faculty` (`id`, `user_id`, `name`, `email`, `phone`, `qualification`, `created_at`, `updated_at`) VALUES
(1, 16, 'Dr. Test Professor', 'test.prof@faculty.horizon.edu.pk', '0300-1234567', 'Ph.D. Mathematics', '2026-08-09 15:56:32', '2026-08-09 15:56:32');

-- --------------------------------------------------------

--
-- Table structure for table `faculty_notices`
--

CREATE TABLE `faculty_notices` (
  `id` int(10) UNSIGNED NOT NULL,
  `faculty_id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `faculty_sections`
--

CREATE TABLE `faculty_sections` (
  `faculty_id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faculty_sections`
--

INSERT INTO `faculty_sections` (`faculty_id`, `section_id`, `subject_id`) VALUES
(1, 1, 1),
(1, 1, 2),
(1, 1, 3),
(1, 1, 6),
(1, 1, 7),
(1, 1, 9),
(1, 1, 13),
(1, 1, 14),
(1, 1, 15);

-- --------------------------------------------------------

--
-- Table structure for table `faculty_subjects`
--

CREATE TABLE `faculty_subjects` (
  `faculty_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `groups_lookup`
--

CREATE TABLE `groups_lookup` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `groups_lookup`
--

INSERT INTO `groups_lookup` (`id`, `name`) VALUES
(3, 'Computer Science'),
(4, 'Humanities'),
(2, 'Pre-Engineering'),
(1, 'Pre-Medical');

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `faculty_id` int(10) UNSIGNED NOT NULL,
  `leave_type` enum('Sick','Casual','Emergency','Other') NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `applied_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` int(10) UNSIGNED NOT NULL,
  `faculty_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `sender` enum('parent','faculty') NOT NULL,
  `body` text NOT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `parents`
--

CREATE TABLE `parents` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `cnic` varchar(30) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parents`
--

INSERT INTO `parents` (`id`, `user_id`, `cnic`, `name`, `phone`, `email`, `address`, `occupation`, `created_at`, `updated_at`) VALUES
(1, 20, NULL, 'Mr. Tariq Student', '0300-9876543', 'tariq.parent@horizon.edu.pk', 'Gulberg 3, Lahore', 'Senior Consultant', '2026-08-10 00:59:20', '2026-08-10 00:59:20');

-- --------------------------------------------------------

--
-- Table structure for table `parent_student`
--

CREATE TABLE `parent_student` (
  `parent_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `relationship` varchar(30) DEFAULT 'Guardian'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parent_student`
--

INSERT INTO `parent_student` (`parent_id`, `student_id`, `relationship`) VALUES
(1, 1, 'Father');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `otp` varchar(10) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `scheme_of_studies`
--

CREATE TABLE `scheme_of_studies` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `study_date` date NOT NULL,
  `day_name` varchar(20) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `topic_title` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `scheme_of_studies`
--

INSERT INTO `scheme_of_studies` (`id`, `section_id`, `study_date`, `day_name`, `subject_name`, `topic_title`, `created_at`) VALUES
(1, 3, '2026-09-01', 'Tuesday', 'Physics', 'Coulomb\'s Law & Electric Field', '2026-08-09 16:26:11'),
(2, 3, '2026-09-01', 'Tuesday', 'Chemistry', 'Organic Nomenclature & Functional Groups', '2026-08-09 16:26:11'),
(3, 3, '2026-09-01', 'Tuesday', 'Maths', 'Functions & Types of Mapping', '2026-08-09 16:26:11'),
(4, 3, '2026-09-01', 'Tuesday', 'Urdu', 'Munaqib-e-Umar bin Abdul Aziz', '2026-08-09 16:26:11'),
(5, 3, '2026-09-01', 'Tuesday', 'English', 'The Dying Sun (Reading & Vocab)', '2026-08-09 16:26:11'),
(6, 3, '2026-09-01', 'Tuesday', 'Pst/Isl', 'Ideology of Pakistan', '2026-08-09 16:26:11'),
(7, 3, '2026-09-02', 'Wednesday', 'Physics', 'Gauss\'s Law & Applications', '2026-08-09 16:26:11'),
(8, 3, '2026-09-02', 'Wednesday', 'Chemistry', 'Alkanes & Free Radical Substitution', '2026-08-09 16:26:11'),
(9, 3, '2026-09-02', 'Wednesday', 'Maths', 'Limits & Continuity Theorems', '2026-08-09 16:26:11'),
(10, 3, '2026-09-02', 'Wednesday', 'Urdu', 'Tashkeel-e-Pakistan', '2026-08-09 16:26:11'),
(11, 3, '2026-09-02', 'Wednesday', 'English', 'Using the Scientific Method', '2026-08-09 16:26:11'),
(12, 3, '2026-09-02', 'Wednesday', 'Pst/Isl', 'Foreign Policy of Pakistan', '2026-08-09 16:26:11'),
(13, 3, '2026-09-03', 'Thursday', 'Physics', 'Electric Potential & Capacitors', '2026-08-09 16:26:11'),
(14, 3, '2026-09-03', 'Thursday', 'Chemistry', 'Alkenes & Electrophilic Addition', '2026-08-09 16:26:11'),
(15, 3, '2026-09-03', 'Thursday', 'Maths', 'Derivatives using First Principle', '2026-08-09 16:26:11'),
(16, 3, '2026-09-03', 'Thursday', 'Urdu', 'Nawab Mohsin-ul-Mulk', '2026-08-09 16:26:11'),
(17, 3, '2026-09-03', 'Thursday', 'English', 'Boys Who Fail in College', '2026-08-09 16:26:11'),
(18, 3, '2026-09-03', 'Thursday', 'Pst/Isl', 'Initial Problems of 1947', '2026-08-09 16:26:11'),
(19, 3, '2026-09-04', 'Friday', 'Physics', 'Resistors in Series & Parallel', '2026-08-09 16:26:11'),
(20, 3, '2026-09-04', 'Friday', 'Chemistry', 'Aromaticity & Benzene Reactions', '2026-08-09 16:26:11'),
(21, 3, '2026-09-04', 'Friday', 'Maths', 'Power Rule & Product Rule', '2026-08-09 16:26:11'),
(22, 3, '2026-09-04', 'Friday', 'Urdu', 'Ghazal 1: Mir Taqi Mir', '2026-08-09 16:26:11'),
(23, 3, '2026-09-04', 'Friday', 'English', 'End of Term', '2026-08-09 16:26:11'),
(24, 3, '2026-09-04', 'Friday', 'Pst/Isl', 'Economic Resources of Pakistan', '2026-08-09 16:26:11'),
(25, 3, '2026-09-05', 'Saturday', 'Physics', 'Kirchhoff\'s Laws & Wheatstone Bridge', '2026-08-09 16:26:11'),
(26, 3, '2026-09-05', 'Saturday', 'Chemistry', 'Alkyl Halides & Nucleophilic Substitution', '2026-08-09 16:26:11'),
(27, 3, '2026-09-05', 'Saturday', 'Maths', 'Chain Rule & Implicit Differentiation', '2026-08-09 16:26:11'),
(28, 3, '2026-09-05', 'Saturday', 'Urdu', 'Ghazal 2: Mirza Ghalib', '2026-08-09 16:26:11'),
(29, 3, '2026-09-05', 'Saturday', 'English', 'On Destroying Books', '2026-08-09 16:26:11'),
(30, 3, '2026-09-05', 'Saturday', 'Pst/Isl', 'Constitution of 1956 & 1962', '2026-08-09 16:26:11'),
(31, 1, '2026-09-01', 'Tuesday', 'Physics', 'Coulomb\'s Law & Electric Field Intensity', '2026-08-09 16:32:59'),
(32, 1, '2026-09-01', 'Tuesday', 'Chemistry', 'Organic Nomenclature & Functional Groups', '2026-08-09 16:32:59'),
(33, 1, '2026-09-01', 'Tuesday', 'Maths', 'Functions, Domain & Range', '2026-08-09 16:32:59'),
(34, 1, '2026-09-01', 'Tuesday', 'Urdu', 'Munaqib-e-Umar bin Abdul Aziz', '2026-08-09 16:32:59'),
(35, 1, '2026-09-01', 'Tuesday', 'English', 'The Dying Sun (Reading & Vocab)', '2026-08-09 16:32:59'),
(36, 1, '2026-09-01', 'Tuesday', 'Pst/Isl', 'Ideology of Pakistan', '2026-08-09 16:32:59'),
(37, 1, '2026-09-02', 'Wednesday', 'Physics', 'Electric Flux & Gauss\'s Law', '2026-08-09 16:32:59'),
(38, 1, '2026-09-02', 'Wednesday', 'Chemistry', 'Alkanes & Free Radical Substitution', '2026-08-09 16:32:59'),
(39, 1, '2026-09-02', 'Wednesday', 'Maths', 'Types of Functions & Composition', '2026-08-09 16:32:59'),
(40, 1, '2026-09-02', 'Wednesday', 'Urdu', 'Tashkeel-e-Pakistan', '2026-08-09 16:32:59'),
(41, 1, '2026-09-02', 'Wednesday', 'English', 'Using the Scientific Method', '2026-08-09 16:32:59'),
(42, 1, '2026-09-02', 'Wednesday', 'Pst/Isl', 'Foreign Policy of Pakistan', '2026-08-09 16:32:59'),
(43, 1, '2026-09-03', 'Thursday', 'Physics', 'Electric Potential & Equipotential Surfaces', '2026-08-09 16:32:59'),
(44, 1, '2026-09-03', 'Thursday', 'Chemistry', 'Alkenes & Electrophilic Addition', '2026-08-09 16:32:59'),
(45, 1, '2026-09-03', 'Thursday', 'Maths', 'Limits of Algebraic Functions', '2026-08-09 16:32:59'),
(46, 1, '2026-09-03', 'Thursday', 'Urdu', 'Nawab Mohsin-ul-Mulk', '2026-08-09 16:32:59'),
(47, 1, '2026-09-03', 'Thursday', 'English', 'Boys Who Fail in College', '2026-08-09 16:32:59'),
(48, 1, '2026-09-03', 'Thursday', 'Pst/Isl', 'Initial Problems of 1947', '2026-08-09 16:32:59'),
(49, 1, '2026-09-04', 'Friday', 'Physics', 'Capacitors & Dielectric Polarization', '2026-08-09 16:32:59'),
(50, 1, '2026-09-04', 'Friday', 'Chemistry', 'Alkynes & Acidity of Terminal Alkynes', '2026-08-09 16:32:59'),
(51, 1, '2026-09-04', 'Friday', 'Maths', 'Limits Involving Exponential & Trig', '2026-08-09 16:32:59'),
(52, 1, '2026-09-04', 'Friday', 'Urdu', 'Ghazal 1: Mir Taqi Mir', '2026-08-09 16:32:59'),
(53, 1, '2026-09-04', 'Friday', 'English', 'End of Term', '2026-08-09 16:32:59'),
(54, 1, '2026-09-04', 'Friday', 'Pst/Isl', 'Economic Resources of Pakistan', '2026-08-09 16:32:59'),
(55, 1, '2026-09-05', 'Saturday', 'Physics', 'Energy Stored in Capacitor & Combinations', '2026-08-09 16:32:59'),
(56, 1, '2026-09-05', 'Saturday', 'Chemistry', 'Aromatic Hydrocarbons & Benzene Structure', '2026-08-09 16:32:59'),
(57, 1, '2026-09-05', 'Saturday', 'Maths', 'Continuity of a Function at a Point', '2026-08-09 16:32:59'),
(58, 1, '2026-09-05', 'Saturday', 'Urdu', 'Ghazal 2: Mirza Ghalib', '2026-08-09 16:33:00'),
(59, 1, '2026-09-05', 'Saturday', 'English', 'On Destroying Books', '2026-08-09 16:33:00'),
(60, 1, '2026-09-05', 'Saturday', 'Pst/Isl', 'Constitution of 1956 & 1962', '2026-08-09 16:33:00'),
(61, 1, '2026-09-06', 'Sunday', 'Physics', 'Ohm\'s Law & Temperature Dependence', '2026-08-09 16:33:00'),
(62, 1, '2026-09-06', 'Sunday', 'Chemistry', 'Electrophilic Aromatic Substitution', '2026-08-09 16:33:00'),
(63, 1, '2026-09-06', 'Sunday', 'Maths', 'Derivatives from First Principles', '2026-08-09 16:33:00'),
(64, 1, '2026-09-06', 'Sunday', 'Urdu', 'Nazm: Hamd & Naat', '2026-08-09 16:33:00'),
(65, 1, '2026-09-06', 'Sunday', 'English', 'The Man Who Was a Hospital', '2026-08-09 16:33:00'),
(66, 1, '2026-09-06', 'Sunday', 'Pst/Isl', 'Constitution of 1973', '2026-08-09 16:33:00'),
(67, 1, '2026-09-07', 'Monday', 'Physics', 'Resistors in Series/Parallel & EMF', '2026-08-09 16:33:00'),
(68, 1, '2026-09-07', 'Monday', 'Chemistry', 'Alkyl Halides (SN1 vs SN2)', '2026-08-09 16:33:00'),
(69, 1, '2026-09-07', 'Monday', 'Maths', 'Power Rule, Product & Quotient Rules', '2026-08-09 16:33:00'),
(70, 1, '2026-09-07', 'Monday', 'Urdu', 'Khutba-e-Allahabad', '2026-08-09 16:33:00'),
(71, 1, '2026-09-07', 'Monday', 'English', 'My Financial Career', '2026-08-09 16:33:00'),
(72, 1, '2026-09-07', 'Monday', 'Pst/Isl', 'Islamic Provisions in Constitution', '2026-08-09 16:33:00'),
(73, 1, '2026-09-08', 'Tuesday', 'Physics', 'Kirchhoff\'s First & Second Laws', '2026-08-09 16:33:00'),
(74, 1, '2026-09-08', 'Tuesday', 'Chemistry', 'Organometallic Compounds (Grignard)', '2026-08-09 16:33:00'),
(75, 1, '2026-09-08', 'Tuesday', 'Maths', 'Chain Rule & Implicit Differentiation', '2026-08-09 16:33:00'),
(76, 1, '2026-09-08', 'Tuesday', 'Urdu', 'Sabaq: Ai Khuda Ke Bando', '2026-08-09 16:33:00'),
(77, 1, '2026-09-08', 'Tuesday', 'English', 'Liberty & Discipline', '2026-08-09 16:33:00'),
(78, 1, '2026-09-08', 'Tuesday', 'Pst/Isl', 'Nuclear Program of Pakistan', '2026-08-09 16:33:00'),
(79, 1, '2026-09-09', 'Wednesday', 'Physics', 'Wheatstone Bridge & Potentiometer', '2026-08-09 16:33:00'),
(80, 1, '2026-09-09', 'Wednesday', 'Chemistry', 'Alcohols: Classification & Preparation', '2026-08-09 16:33:00'),
(81, 1, '2026-09-09', 'Wednesday', 'Maths', 'Derivatives of Trigonometric Functions', '2026-08-09 16:33:00'),
(82, 1, '2026-09-09', 'Wednesday', 'Urdu', 'Khatoot-e-Ghalib', '2026-08-09 16:33:00'),
(83, 1, '2026-09-09', 'Wednesday', 'English', 'Hero 1: First Year at Harrow', '2026-08-09 16:33:00'),
(84, 1, '2026-09-09', 'Wednesday', 'Pst/Isl', 'Geography & Climate of Pakistan', '2026-08-09 16:33:00'),
(85, 1, '2026-09-10', 'Thursday', 'Physics', 'Magnetic Field & Magnetic Force', '2026-08-09 16:33:00'),
(86, 1, '2026-09-10', 'Thursday', 'Chemistry', 'Phenols: Acidity & Electrophilic Reactions', '2026-08-09 16:33:00'),
(87, 1, '2026-09-10', 'Thursday', 'Maths', 'Derivatives of Inverse Trig Functions', '2026-08-09 16:33:00'),
(88, 1, '2026-09-10', 'Thursday', 'Urdu', 'Musaddas-e-Hali', '2026-08-09 16:33:00'),
(89, 1, '2026-09-10', 'Thursday', 'English', 'Hero 2: Hitch-Hiking Across Sahara', '2026-08-09 16:33:00'),
(90, 1, '2026-09-10', 'Thursday', 'Pst/Isl', 'Administrative Structure of Pakistan', '2026-08-09 16:33:00'),
(91, 1, '2026-09-11', 'Friday', 'Physics', 'Ampere\'s Law & Magnetic Flux', '2026-08-09 16:33:00'),
(92, 1, '2026-09-11', 'Friday', 'Chemistry', 'Ethers: Structure & Cleavage Reactions', '2026-08-09 16:33:00'),
(93, 1, '2026-09-11', 'Friday', 'Maths', 'Derivatives of Exponential & Log', '2026-08-09 16:33:00'),
(94, 1, '2026-09-11', 'Friday', 'Urdu', 'Drama: Anarkali Excerpts', '2026-08-09 16:33:00'),
(95, 1, '2026-09-11', 'Friday', 'English', 'Hero 3: Sir Alexander Fleming', '2026-08-09 16:33:00'),
(96, 1, '2026-09-11', 'Friday', 'Pst/Isl', 'Agriculture & Water Resources', '2026-08-09 16:33:00'),
(97, 1, '2026-09-12', 'Saturday', 'Physics', 'Force on Moving Charge & Lorentz Force', '2026-08-09 16:33:00'),
(98, 1, '2026-09-12', 'Saturday', 'Chemistry', 'Aldehydes: Preparation & Oxidation', '2026-08-09 16:33:00'),
(99, 1, '2026-09-12', 'Saturday', 'Maths', 'Tangents & Normals to Curves', '2026-08-09 16:33:00'),
(100, 1, '2026-09-12', 'Saturday', 'Urdu', 'Afsana: Naya Qanoon', '2026-08-09 16:33:00'),
(101, 1, '2026-09-12', 'Saturday', 'English', 'Hero 4: Louis Pasteur', '2026-08-09 16:33:00'),
(102, 1, '2026-09-12', 'Saturday', 'Pst/Isl', 'Industries & Trade of Pakistan', '2026-08-09 16:33:00'),
(103, 1, '2026-09-13', 'Sunday', 'Physics', 'Torque on Current Loop & Galvanometer', '2026-08-09 16:33:00'),
(104, 1, '2026-09-13', 'Sunday', 'Chemistry', 'Ketones: Addition Reactions & Tests', '2026-08-09 16:33:00'),
(105, 1, '2026-09-13', 'Sunday', 'Maths', 'Increasing/Decreasing Functions', '2026-08-09 16:33:00'),
(106, 1, '2026-09-13', 'Sunday', 'Urdu', 'Inshaiya: Parthan', '2026-08-09 16:33:00'),
(107, 1, '2026-09-13', 'Sunday', 'English', 'Hero 5: Mustafa Kemal', '2026-08-09 16:33:00'),
(108, 1, '2026-09-13', 'Sunday', 'Pst/Isl', 'Role of Youth in National Progress', '2026-08-09 16:33:00'),
(109, 1, '2026-09-14', 'Monday', 'Physics', 'Conversion of Galvanometer to Ammeter/Voltmeter', '2026-08-09 16:33:00'),
(110, 1, '2026-09-14', 'Monday', 'Chemistry', 'Carboxylic Acids: Synthesis & Derivatives', '2026-08-09 16:33:00'),
(111, 1, '2026-09-14', 'Monday', 'Maths', 'Maxima & Minima / Extreme Values', '2026-08-09 16:33:00'),
(112, 1, '2026-09-14', 'Monday', 'Urdu', 'Ghazal: Nasir Kazmi', '2026-08-09 16:33:00'),
(113, 1, '2026-09-14', 'Monday', 'English', 'Essay: My Favorite Personality', '2026-08-09 16:33:00'),
(114, 1, '2026-09-14', 'Monday', 'Pst/Isl', 'Human Rights in Islam', '2026-08-09 16:33:00'),
(115, 1, '2026-09-15', 'Tuesday', 'Physics', 'Faraday\'s Law of Induction & Lenz\'s Law', '2026-08-09 16:33:00'),
(116, 1, '2026-09-15', 'Tuesday', 'Chemistry', 'Amines: Basicity & Preparation', '2026-08-09 16:33:00'),
(117, 1, '2026-09-15', 'Tuesday', 'Maths', 'Indefinite Integration Concept & Rules', '2026-08-09 16:33:00'),
(118, 1, '2026-09-15', 'Tuesday', 'Urdu', 'Ghazal: Faiz Ahmad Faiz', '2026-08-09 16:33:00'),
(119, 1, '2026-09-15', 'Tuesday', 'English', 'Essay: Technical Education', '2026-08-09 16:33:00'),
(120, 1, '2026-09-15', 'Tuesday', 'Pst/Isl', 'Services of Sir Syed Ahmad Khan', '2026-08-09 16:33:00'),
(121, 1, '2026-09-16', 'Wednesday', 'Physics', 'Self-Induction & Mutual Induction', '2026-08-09 16:33:00'),
(122, 1, '2026-09-16', 'Wednesday', 'Chemistry', 'Amino Acids & Peptide Bonds', '2026-08-09 16:33:00'),
(123, 1, '2026-09-16', 'Wednesday', 'Maths', 'Integration by Substitution Method', '2026-08-09 16:33:00'),
(124, 1, '2026-09-16', 'Wednesday', 'Urdu', 'Sabaq: Ai Khuda Ke Bando (Part 2)', '2026-08-09 16:33:00'),
(125, 1, '2026-09-16', 'Wednesday', 'English', 'Essay: Science in Service of Man', '2026-08-09 16:33:00'),
(126, 1, '2026-09-16', 'Wednesday', 'Pst/Isl', 'Objectives Resolution 1949', '2026-08-09 16:33:00'),
(127, 1, '2026-09-17', 'Thursday', 'Physics', 'Energy Stored in Inductor & Generators', '2026-08-09 16:33:00'),
(128, 1, '2026-09-17', 'Thursday', 'Chemistry', 'Proteins & Enzymes Classification', '2026-08-09 16:33:00'),
(129, 1, '2026-09-17', 'Thursday', 'Maths', 'Integration using Trig Identities', '2026-08-09 16:33:00'),
(130, 1, '2026-09-17', 'Thursday', 'Urdu', 'Khutbat-e-Iqbal Overview', '2026-08-09 16:33:00'),
(131, 1, '2026-09-17', 'Thursday', 'English', 'Essay: Sports and Games', '2026-08-09 16:33:00'),
(132, 1, '2026-09-17', 'Thursday', 'Pst/Isl', 'Kashmir Issue & Regional Peace', '2026-08-09 16:33:00'),
(133, 1, '2026-09-18', 'Friday', 'Physics', 'Transformers & Energy Losses', '2026-08-09 16:33:00'),
(134, 1, '2026-09-18', 'Friday', 'Chemistry', 'Lipids, Fatty Acids & Waxes', '2026-08-09 16:33:00'),
(135, 1, '2026-09-18', 'Friday', 'Maths', 'Integration by Parts Formula', '2026-08-09 16:33:00'),
(136, 1, '2026-09-18', 'Friday', 'Urdu', 'Nazm: Khitab Ba Jawanan-e-Islam', '2026-08-09 16:33:00'),
(137, 1, '2026-09-18', 'Friday', 'English', 'Letter Writing: Principal & Editor', '2026-08-09 16:33:00'),
(138, 1, '2026-09-18', 'Friday', 'Pst/Isl', 'CPEC & Economic Growth', '2026-08-09 16:33:00'),
(139, 1, '2026-09-19', 'Saturday', 'Physics', 'AC Fundamentals & RMS Values', '2026-08-09 16:33:00'),
(140, 1, '2026-09-19', 'Saturday', 'Chemistry', 'Nucleic Acids: DNA and RNA', '2026-08-09 16:33:00'),
(141, 1, '2026-09-19', 'Saturday', 'Maths', 'Partial Fractions in Integration', '2026-08-09 16:33:00'),
(142, 1, '2026-09-19', 'Saturday', 'Urdu', 'Afsana: Overcoat', '2026-08-09 16:33:00'),
(143, 1, '2026-09-19', 'Saturday', 'English', 'Idioms & Phrasal Verbs (1-25)', '2026-08-09 16:33:00'),
(144, 1, '2026-09-19', 'Saturday', 'Pst/Isl', 'Education System in Pakistan', '2026-08-09 16:33:00'),
(145, 1, '2026-09-20', 'Sunday', 'Physics', 'AC through Resistor, Capacitor & Inductor', '2026-08-09 16:33:00'),
(146, 1, '2026-09-20', 'Sunday', 'Chemistry', 'Synthetic Polymers & Plastics', '2026-08-09 16:33:00'),
(147, 1, '2026-09-20', 'Sunday', 'Maths', 'Definite Integrals & Fundamental Theorem', '2026-08-09 16:33:00'),
(148, 1, '2026-09-20', 'Sunday', 'Urdu', 'Ghazal: Allama Iqbal', '2026-08-09 16:33:00'),
(149, 1, '2026-09-20', 'Sunday', 'English', 'Idioms & Phrasal Verbs (26-50)', '2026-08-09 16:33:00'),
(150, 1, '2026-09-20', 'Sunday', 'Pst/Isl', 'Local Self-Government', '2026-08-09 16:33:00'),
(151, 1, '2026-09-21', 'Monday', 'Physics', 'RC & RL Series Circuits', '2026-08-09 16:33:00'),
(152, 1, '2026-09-21', 'Monday', 'Chemistry', 'Dyes & Pesticides Chemistry', '2026-08-09 16:33:00'),
(153, 1, '2026-09-21', 'Monday', 'Maths', 'Area Under Curve Calculations', '2026-08-09 16:33:00'),
(154, 1, '2026-09-21', 'Monday', 'Urdu', 'Sabaq: Qahat-e-Rijal', '2026-08-09 16:33:00'),
(155, 1, '2026-09-21', 'Monday', 'English', 'Pair of Words (1-30)', '2026-08-09 16:33:00'),
(156, 1, '2026-09-21', 'Monday', 'Pst/Isl', 'Pakistan\'s Role in UN', '2026-08-09 16:33:00'),
(157, 1, '2026-09-22', 'Tuesday', 'Physics', 'RLC Series & Parallel Resonance', '2026-08-09 16:33:00'),
(158, 1, '2026-09-22', 'Tuesday', 'Chemistry', 'Air Pollution & Greenhouse Effect', '2026-08-09 16:33:00'),
(159, 1, '2026-09-22', 'Tuesday', 'Maths', 'Differential Equations (Separable Variable)', '2026-08-09 16:33:00'),
(160, 1, '2026-09-22', 'Tuesday', 'Urdu', 'Nazm: Insaan Aur Bazm-e-Qudrat', '2026-08-09 16:33:00'),
(161, 1, '2026-09-22', 'Tuesday', 'English', 'Correction of Sentences', '2026-08-09 16:33:00'),
(162, 1, '2026-09-22', 'Tuesday', 'Pst/Isl', 'Defense Policy of Pakistan', '2026-08-09 16:33:00'),
(163, 1, '2026-09-23', 'Wednesday', 'Physics', 'Electromagnetic Waves & Power in AC', '2026-08-09 16:33:00'),
(164, 1, '2026-09-23', 'Wednesday', 'Chemistry', 'Water Pollution & Heavy Metals', '2026-08-09 16:33:00'),
(165, 1, '2026-09-23', 'Wednesday', 'Maths', 'Distance Formula & Midpoint Formula', '2026-08-09 16:33:00'),
(166, 1, '2026-09-23', 'Wednesday', 'Urdu', 'Afsana: Aarni', '2026-08-09 16:33:00'),
(167, 1, '2026-09-23', 'Wednesday', 'English', 'Novel: Goodbye Mr. Chips (Ch 1-3)', '2026-08-09 16:33:00'),
(168, 1, '2026-09-23', 'Wednesday', 'Pst/Isl', 'Culture & Heritage of Pakistan', '2026-08-09 16:33:00'),
(169, 1, '2026-09-24', 'Thursday', 'Physics', 'Strain & Stress / Elastic Moduli', '2026-08-09 16:33:00'),
(170, 1, '2026-09-24', 'Thursday', 'Chemistry', 'Industrial Waste & Recycling', '2026-08-09 16:33:00'),
(171, 1, '2026-09-24', 'Thursday', 'Maths', 'Slope & Angle Between Two Lines', '2026-08-09 16:33:00'),
(172, 1, '2026-09-24', 'Thursday', 'Urdu', 'Ghazal: Ahmad Faraz', '2026-08-09 16:33:00'),
(173, 1, '2026-09-24', 'Thursday', 'English', 'Novel: Goodbye Mr. Chips (Ch 4-6)', '2026-08-09 16:33:00'),
(174, 1, '2026-09-24', 'Thursday', 'Pst/Isl', 'Tourism Potential in Pakistan', '2026-08-09 16:33:00'),
(175, 1, '2026-09-25', 'Friday', 'Physics', 'Energy Band Theory & Semiconductors', '2026-08-09 16:33:00'),
(176, 1, '2026-09-25', 'Friday', 'Chemistry', 'Chromatography Principles & Types', '2026-08-09 16:33:00'),
(177, 1, '2026-09-25', 'Friday', 'Maths', 'Equations of Straight Lines (Forms)', '2026-08-09 16:33:00'),
(178, 1, '2026-09-25', 'Friday', 'Urdu', 'Sabaq: Mirat-ul-Uroos Excerpt', '2026-08-09 16:33:00'),
(179, 1, '2026-09-25', 'Friday', 'English', 'Novel: Goodbye Mr. Chips (Ch 7-9)', '2026-08-09 16:33:00'),
(180, 1, '2026-09-25', 'Friday', 'Pst/Isl', 'Energy Crisis and Solutions', '2026-08-09 16:33:00'),
(181, 1, '2026-09-26', 'Saturday', 'Physics', 'P-N Junction & Diodes / Rectification', '2026-08-09 16:33:00'),
(182, 1, '2026-09-26', 'Saturday', 'Chemistry', 'Spectroscopy Intro (UV-Vis, IR)', '2026-08-09 16:33:00'),
(183, 1, '2026-09-26', 'Saturday', 'Maths', 'Parallel & Perpendicular Lines', '2026-08-09 16:33:00'),
(184, 1, '2026-09-26', 'Saturday', 'Urdu', 'Ghazal: Parveen Shakir', '2026-08-09 16:33:00'),
(185, 1, '2026-09-26', 'Saturday', 'English', 'Novel: Goodbye Mr. Chips (Ch 10-12)', '2026-08-09 16:33:00'),
(186, 1, '2026-09-26', 'Saturday', 'Pst/Isl', 'National Integration', '2026-08-09 16:33:00'),
(187, 1, '2026-09-27', 'Sunday', 'Physics', 'Transistors & Operational Amplifiers', '2026-08-09 16:33:00'),
(188, 1, '2026-09-27', 'Sunday', 'Chemistry', 'Mass Spectrometry Basics', '2026-08-09 16:33:00'),
(189, 1, '2026-09-27', 'Sunday', 'Maths', 'Position of Point Relative to Line', '2026-08-09 16:33:00'),
(190, 1, '2026-09-27', 'Sunday', 'Urdu', 'Nazm: Hikmat-e-Iqbal', '2026-08-09 16:33:00'),
(191, 1, '2026-09-27', 'Sunday', 'English', 'Novel: Goodbye Mr. Chips (Ch 13-15)', '2026-08-09 16:33:00'),
(192, 1, '2026-09-27', 'Sunday', 'Pst/Isl', 'Environmental Challenges', '2026-08-09 16:33:00'),
(193, 1, '2026-09-28', 'Monday', 'Physics', 'Black Body Radiation & Photoelectric Effect', '2026-08-09 16:33:00'),
(194, 1, '2026-09-28', 'Monday', 'Chemistry', 'Transition Elements & Coordination Complexes', '2026-08-09 16:33:00'),
(195, 1, '2026-09-28', 'Monday', 'Maths', 'Linear Inequalities in Two Variables', '2026-08-09 16:33:00'),
(196, 1, '2026-09-28', 'Monday', 'Urdu', 'Drama Review & Grammar', '2026-08-09 16:33:00'),
(197, 1, '2026-09-28', 'Monday', 'English', 'Novel: Goodbye Mr. Chips (Ch 16-18)', '2026-08-09 16:33:00'),
(198, 1, '2026-09-28', 'Monday', 'Pst/Isl', 'Democracy in Pakistan', '2026-08-09 16:33:00'),
(199, 1, '2026-09-29', 'Tuesday', 'Physics', 'Compton Effect & Pair Production', '2026-08-09 16:33:00'),
(200, 1, '2026-09-29', 'Tuesday', 'Chemistry', 'Crystal Field Theory Intro', '2026-08-09 16:33:00'),
(201, 1, '2026-09-29', 'Tuesday', 'Maths', 'Linear Programming Problem Solving', '2026-08-09 16:33:00'),
(202, 1, '2026-09-29', 'Tuesday', 'Urdu', 'Grammar: Tarkeeb-e-Nahvi', '2026-08-09 16:33:00'),
(203, 1, '2026-09-29', 'Tuesday', 'English', 'Unseen Passage & Comprehension', '2026-08-09 16:33:00'),
(204, 1, '2026-09-29', 'Tuesday', 'Pst/Isl', 'Human Resource Development', '2026-08-09 16:33:00'),
(205, 1, '2026-09-30', 'Wednesday', 'Physics', 'De Broglie Wavelength & Atomic Spectra', '2026-08-09 16:33:00'),
(206, 1, '2026-09-30', 'Wednesday', 'Chemistry', 'Metallurgy of Copper & Iron', '2026-08-09 16:33:00'),
(207, 1, '2026-09-30', 'Wednesday', 'Maths', 'Circle Equations & Tangents/Normals', '2026-08-09 16:33:00'),
(208, 1, '2026-09-30', 'Wednesday', 'Urdu', 'Comprehensive Revision Test', '2026-08-09 16:33:00'),
(209, 1, '2026-09-30', 'Wednesday', 'English', 'Full Mock Practice Paper', '2026-08-09 16:33:00'),
(210, 1, '2026-09-30', 'Wednesday', 'Pst/Isl', 'Full Syllabus Comprehensive Quiz', '2026-08-09 16:33:00'),
(211, 1, '2026-09-01', 'Tuesday', 'Physics', 'Coulomb\'s Law & Electric Field Intensity', '2026-08-09 16:38:00'),
(212, 1, '2026-09-01', 'Tuesday', 'Chemistry', 'Organic Nomenclature & Functional Groups', '2026-08-09 16:38:00'),
(213, 1, '2026-09-01', 'Tuesday', 'Maths', 'Functions, Domain & Range', '2026-08-09 16:38:00'),
(214, 1, '2026-09-01', 'Tuesday', 'Urdu', 'Munaqib-e-Umar bin Abdul Aziz', '2026-08-09 16:38:00'),
(215, 1, '2026-09-01', 'Tuesday', 'English', 'The Dying Sun (Reading & Vocab)', '2026-08-09 16:38:00'),
(216, 1, '2026-09-01', 'Tuesday', 'Pst/Isl', 'Ideology of Pakistan', '2026-08-09 16:38:00'),
(217, 1, '2026-09-02', 'Wednesday', 'Physics', 'Electric Flux & Gauss\'s Law', '2026-08-09 16:38:00'),
(218, 1, '2026-09-02', 'Wednesday', 'Chemistry', 'Alkanes & Free Radical Substitution', '2026-08-09 16:38:00'),
(219, 1, '2026-09-02', 'Wednesday', 'Maths', 'Types of Functions & Composition', '2026-08-09 16:38:00'),
(220, 1, '2026-09-02', 'Wednesday', 'Urdu', 'Tashkeel-e-Pakistan', '2026-08-09 16:38:00'),
(221, 1, '2026-09-02', 'Wednesday', 'English', 'Using the Scientific Method', '2026-08-09 16:38:00'),
(222, 1, '2026-09-02', 'Wednesday', 'Pst/Isl', 'Foreign Policy of Pakistan', '2026-08-09 16:38:00'),
(223, 1, '2026-09-03', 'Thursday', 'Physics', 'Electric Potential & Equipotential Surfaces', '2026-08-09 16:38:00'),
(224, 1, '2026-09-03', 'Thursday', 'Chemistry', 'Alkenes & Electrophilic Addition', '2026-08-09 16:38:00'),
(225, 1, '2026-09-03', 'Thursday', 'Maths', 'Limits of Algebraic Functions', '2026-08-09 16:38:00'),
(226, 1, '2026-09-03', 'Thursday', 'Urdu', 'Nawab Mohsin-ul-Mulk', '2026-08-09 16:38:00'),
(227, 1, '2026-09-03', 'Thursday', 'English', 'Boys Who Fail in College', '2026-08-09 16:38:00'),
(228, 1, '2026-09-03', 'Thursday', 'Pst/Isl', 'Initial Problems of 1947', '2026-08-09 16:38:00'),
(229, 1, '2026-09-04', 'Friday', 'Physics', 'Capacitors & Dielectric Polarization', '2026-08-09 16:38:00'),
(230, 1, '2026-09-04', 'Friday', 'Chemistry', 'Alkynes & Acidity of Terminal Alkynes', '2026-08-09 16:38:00'),
(231, 1, '2026-09-04', 'Friday', 'Maths', 'Limits Involving Exponential & Trig', '2026-08-09 16:38:00'),
(232, 1, '2026-09-04', 'Friday', 'Urdu', 'Ghazal 1: Mir Taqi Mir', '2026-08-09 16:38:00'),
(233, 1, '2026-09-04', 'Friday', 'English', 'End of Term', '2026-08-09 16:38:00'),
(234, 1, '2026-09-04', 'Friday', 'Pst/Isl', 'Economic Resources of Pakistan', '2026-08-09 16:38:00'),
(235, 1, '2026-09-05', 'Saturday', 'Physics', 'Energy Stored in Capacitor & Combinations', '2026-08-09 16:38:00'),
(236, 1, '2026-09-05', 'Saturday', 'Chemistry', 'Aromatic Hydrocarbons & Benzene Structure', '2026-08-09 16:38:00'),
(237, 1, '2026-09-05', 'Saturday', 'Maths', 'Continuity of a Function at a Point', '2026-08-09 16:38:00'),
(238, 1, '2026-09-05', 'Saturday', 'Urdu', 'Ghazal 2: Mirza Ghalib', '2026-08-09 16:38:01'),
(239, 1, '2026-09-05', 'Saturday', 'English', 'On Destroying Books', '2026-08-09 16:38:01'),
(240, 1, '2026-09-05', 'Saturday', 'Pst/Isl', 'Constitution of 1956 & 1962', '2026-08-09 16:38:01'),
(241, 1, '2026-09-06', 'Sunday', 'Physics', 'Ohm\'s Law & Temperature Dependence', '2026-08-09 16:38:01'),
(242, 1, '2026-09-06', 'Sunday', 'Chemistry', 'Electrophilic Aromatic Substitution', '2026-08-09 16:38:01'),
(243, 1, '2026-09-06', 'Sunday', 'Maths', 'Derivatives from First Principles', '2026-08-09 16:38:01'),
(244, 1, '2026-09-06', 'Sunday', 'Urdu', 'Nazm: Hamd & Naat', '2026-08-09 16:38:01'),
(245, 1, '2026-09-06', 'Sunday', 'English', 'The Man Who Was a Hospital', '2026-08-09 16:38:01'),
(246, 1, '2026-09-06', 'Sunday', 'Pst/Isl', 'Constitution of 1973', '2026-08-09 16:38:01'),
(247, 1, '2026-09-07', 'Monday', 'Physics', 'Resistors in Series/Parallel & EMF', '2026-08-09 16:38:01'),
(248, 1, '2026-09-07', 'Monday', 'Chemistry', 'Alkyl Halides (SN1 vs SN2)', '2026-08-09 16:38:01'),
(249, 1, '2026-09-07', 'Monday', 'Maths', 'Power Rule, Product & Quotient Rules', '2026-08-09 16:38:01'),
(250, 1, '2026-09-07', 'Monday', 'Urdu', 'Khutba-e-Allahabad', '2026-08-09 16:38:01'),
(251, 1, '2026-09-07', 'Monday', 'English', 'My Financial Career', '2026-08-09 16:38:01'),
(252, 1, '2026-09-07', 'Monday', 'Pst/Isl', 'Islamic Provisions in Constitution', '2026-08-09 16:38:01'),
(253, 1, '2026-09-08', 'Tuesday', 'Physics', 'Kirchhoff\'s First & Second Laws', '2026-08-09 16:38:01'),
(254, 1, '2026-09-08', 'Tuesday', 'Chemistry', 'Organometallic Compounds (Grignard)', '2026-08-09 16:38:01'),
(255, 1, '2026-09-08', 'Tuesday', 'Maths', 'Chain Rule & Implicit Differentiation', '2026-08-09 16:38:01'),
(256, 1, '2026-09-08', 'Tuesday', 'Urdu', 'Sabaq: Ai Khuda Ke Bando', '2026-08-09 16:38:01'),
(257, 1, '2026-09-08', 'Tuesday', 'English', 'Liberty & Discipline', '2026-08-09 16:38:01'),
(258, 1, '2026-09-08', 'Tuesday', 'Pst/Isl', 'Nuclear Program of Pakistan', '2026-08-09 16:38:01'),
(259, 1, '2026-09-09', 'Wednesday', 'Physics', 'Wheatstone Bridge & Potentiometer', '2026-08-09 16:38:01'),
(260, 1, '2026-09-09', 'Wednesday', 'Chemistry', 'Alcohols: Classification & Preparation', '2026-08-09 16:38:01'),
(261, 1, '2026-09-09', 'Wednesday', 'Maths', 'Derivatives of Trigonometric Functions', '2026-08-09 16:38:01'),
(262, 1, '2026-09-09', 'Wednesday', 'Urdu', 'Khatoot-e-Ghalib', '2026-08-09 16:38:01'),
(263, 1, '2026-09-09', 'Wednesday', 'English', 'Hero 1: First Year at Harrow', '2026-08-09 16:38:01'),
(264, 1, '2026-09-09', 'Wednesday', 'Pst/Isl', 'Geography & Climate of Pakistan', '2026-08-09 16:38:01'),
(265, 1, '2026-09-10', 'Thursday', 'Physics', 'Magnetic Field & Magnetic Force', '2026-08-09 16:38:01'),
(266, 1, '2026-09-10', 'Thursday', 'Chemistry', 'Phenols: Acidity & Electrophilic Reactions', '2026-08-09 16:38:01'),
(267, 1, '2026-09-10', 'Thursday', 'Maths', 'Derivatives of Inverse Trig Functions', '2026-08-09 16:38:01'),
(268, 1, '2026-09-10', 'Thursday', 'Urdu', 'Musaddas-e-Hali', '2026-08-09 16:38:01'),
(269, 1, '2026-09-10', 'Thursday', 'English', 'Hero 2: Hitch-Hiking Across Sahara', '2026-08-09 16:38:01'),
(270, 1, '2026-09-10', 'Thursday', 'Pst/Isl', 'Administrative Structure of Pakistan', '2026-08-09 16:38:01'),
(271, 1, '2026-09-11', 'Friday', 'Physics', 'Ampere\'s Law & Magnetic Flux', '2026-08-09 16:38:01'),
(272, 1, '2026-09-11', 'Friday', 'Chemistry', 'Ethers: Structure & Cleavage Reactions', '2026-08-09 16:38:01'),
(273, 1, '2026-09-11', 'Friday', 'Maths', 'Derivatives of Exponential & Log', '2026-08-09 16:38:01'),
(274, 1, '2026-09-11', 'Friday', 'Urdu', 'Drama: Anarkali Excerpts', '2026-08-09 16:38:01'),
(275, 1, '2026-09-11', 'Friday', 'English', 'Hero 3: Sir Alexander Fleming', '2026-08-09 16:38:01'),
(276, 1, '2026-09-11', 'Friday', 'Pst/Isl', 'Agriculture & Water Resources', '2026-08-09 16:38:01'),
(277, 1, '2026-09-12', 'Saturday', 'Physics', 'Force on Moving Charge & Lorentz Force', '2026-08-09 16:38:01'),
(278, 1, '2026-09-12', 'Saturday', 'Chemistry', 'Aldehydes: Preparation & Oxidation', '2026-08-09 16:38:01'),
(279, 1, '2026-09-12', 'Saturday', 'Maths', 'Tangents & Normals to Curves', '2026-08-09 16:38:01'),
(280, 1, '2026-09-12', 'Saturday', 'Urdu', 'Afsana: Naya Qanoon', '2026-08-09 16:38:01'),
(281, 1, '2026-09-12', 'Saturday', 'English', 'Hero 4: Louis Pasteur', '2026-08-09 16:38:01'),
(282, 1, '2026-09-12', 'Saturday', 'Pst/Isl', 'Industries & Trade of Pakistan', '2026-08-09 16:38:01'),
(283, 1, '2026-09-13', 'Sunday', 'Physics', 'Torque on Current Loop & Galvanometer', '2026-08-09 16:38:01'),
(284, 1, '2026-09-13', 'Sunday', 'Chemistry', 'Ketones: Addition Reactions & Tests', '2026-08-09 16:38:01'),
(285, 1, '2026-09-13', 'Sunday', 'Maths', 'Increasing/Decreasing Functions', '2026-08-09 16:38:01'),
(286, 1, '2026-09-13', 'Sunday', 'Urdu', 'Inshaiya: Parthan', '2026-08-09 16:38:01'),
(287, 1, '2026-09-13', 'Sunday', 'English', 'Hero 5: Mustafa Kemal', '2026-08-09 16:38:01'),
(288, 1, '2026-09-13', 'Sunday', 'Pst/Isl', 'Role of Youth in National Progress', '2026-08-09 16:38:01'),
(289, 1, '2026-09-14', 'Monday', 'Physics', 'Conversion of Galvanometer to Ammeter/Voltmeter', '2026-08-09 16:38:01'),
(290, 1, '2026-09-14', 'Monday', 'Chemistry', 'Carboxylic Acids: Synthesis & Derivatives', '2026-08-09 16:38:01'),
(291, 1, '2026-09-14', 'Monday', 'Maths', 'Maxima & Minima / Extreme Values', '2026-08-09 16:38:01'),
(292, 1, '2026-09-14', 'Monday', 'Urdu', 'Ghazal: Nasir Kazmi', '2026-08-09 16:38:01'),
(293, 1, '2026-09-14', 'Monday', 'English', 'Essay: My Favorite Personality', '2026-08-09 16:38:01'),
(294, 1, '2026-09-14', 'Monday', 'Pst/Isl', 'Human Rights in Islam', '2026-08-09 16:38:01'),
(295, 1, '2026-09-15', 'Tuesday', 'Physics', 'Faraday\'s Law of Induction & Lenz\'s Law', '2026-08-09 16:38:01'),
(296, 1, '2026-09-15', 'Tuesday', 'Chemistry', 'Amines: Basicity & Preparation', '2026-08-09 16:38:01'),
(297, 1, '2026-09-15', 'Tuesday', 'Maths', 'Indefinite Integration Concept & Rules', '2026-08-09 16:38:01'),
(298, 1, '2026-09-15', 'Tuesday', 'Urdu', 'Ghazal: Faiz Ahmad Faiz', '2026-08-09 16:38:01'),
(299, 1, '2026-09-15', 'Tuesday', 'English', 'Essay: Technical Education', '2026-08-09 16:38:01'),
(300, 1, '2026-09-15', 'Tuesday', 'Pst/Isl', 'Services of Sir Syed Ahmad Khan', '2026-08-09 16:38:01'),
(301, 1, '2026-09-16', 'Wednesday', 'Physics', 'Self-Induction & Mutual Induction', '2026-08-09 16:38:01'),
(302, 1, '2026-09-16', 'Wednesday', 'Chemistry', 'Amino Acids & Peptide Bonds', '2026-08-09 16:38:01'),
(303, 1, '2026-09-16', 'Wednesday', 'Maths', 'Integration by Substitution Method', '2026-08-09 16:38:01'),
(304, 1, '2026-09-16', 'Wednesday', 'Urdu', 'Sabaq: Ai Khuda Ke Bando (Part 2)', '2026-08-09 16:38:01'),
(305, 1, '2026-09-16', 'Wednesday', 'English', 'Essay: Science in Service of Man', '2026-08-09 16:38:01'),
(306, 1, '2026-09-16', 'Wednesday', 'Pst/Isl', 'Objectives Resolution 1949', '2026-08-09 16:38:01'),
(307, 1, '2026-09-17', 'Thursday', 'Physics', 'Energy Stored in Inductor & Generators', '2026-08-09 16:38:01'),
(308, 1, '2026-09-17', 'Thursday', 'Chemistry', 'Proteins & Enzymes Classification', '2026-08-09 16:38:01'),
(309, 1, '2026-09-17', 'Thursday', 'Maths', 'Integration using Trig Identities', '2026-08-09 16:38:01'),
(310, 1, '2026-09-17', 'Thursday', 'Urdu', 'Khutbat-e-Iqbal Overview', '2026-08-09 16:38:01'),
(311, 1, '2026-09-17', 'Thursday', 'English', 'Essay: Sports and Games', '2026-08-09 16:38:01'),
(312, 1, '2026-09-17', 'Thursday', 'Pst/Isl', 'Kashmir Issue & Regional Peace', '2026-08-09 16:38:01'),
(313, 1, '2026-09-18', 'Friday', 'Physics', 'Transformers & Energy Losses', '2026-08-09 16:38:01'),
(314, 1, '2026-09-18', 'Friday', 'Chemistry', 'Lipids, Fatty Acids & Waxes', '2026-08-09 16:38:01'),
(315, 1, '2026-09-18', 'Friday', 'Maths', 'Integration by Parts Formula', '2026-08-09 16:38:01'),
(316, 1, '2026-09-18', 'Friday', 'Urdu', 'Nazm: Khitab Ba Jawanan-e-Islam', '2026-08-09 16:38:01'),
(317, 1, '2026-09-18', 'Friday', 'English', 'Letter Writing: Principal & Editor', '2026-08-09 16:38:01'),
(318, 1, '2026-09-18', 'Friday', 'Pst/Isl', 'CPEC & Economic Growth', '2026-08-09 16:38:01'),
(319, 1, '2026-09-19', 'Saturday', 'Physics', 'AC Fundamentals & RMS Values', '2026-08-09 16:38:01'),
(320, 1, '2026-09-19', 'Saturday', 'Chemistry', 'Nucleic Acids: DNA and RNA', '2026-08-09 16:38:01'),
(321, 1, '2026-09-19', 'Saturday', 'Maths', 'Partial Fractions in Integration', '2026-08-09 16:38:01'),
(322, 1, '2026-09-19', 'Saturday', 'Urdu', 'Afsana: Overcoat', '2026-08-09 16:38:01'),
(323, 1, '2026-09-19', 'Saturday', 'English', 'Idioms & Phrasal Verbs (1-25)', '2026-08-09 16:38:01'),
(324, 1, '2026-09-19', 'Saturday', 'Pst/Isl', 'Education System in Pakistan', '2026-08-09 16:38:01'),
(325, 1, '2026-09-20', 'Sunday', 'Physics', 'AC through Resistor, Capacitor & Inductor', '2026-08-09 16:38:01'),
(326, 1, '2026-09-20', 'Sunday', 'Chemistry', 'Synthetic Polymers & Plastics', '2026-08-09 16:38:01'),
(327, 1, '2026-09-20', 'Sunday', 'Maths', 'Definite Integrals & Fundamental Theorem', '2026-08-09 16:38:01'),
(328, 1, '2026-09-20', 'Sunday', 'Urdu', 'Ghazal: Allama Iqbal', '2026-08-09 16:38:01'),
(329, 1, '2026-09-20', 'Sunday', 'English', 'Idioms & Phrasal Verbs (26-50)', '2026-08-09 16:38:01'),
(330, 1, '2026-09-20', 'Sunday', 'Pst/Isl', 'Local Self-Government', '2026-08-09 16:38:01'),
(331, 1, '2026-09-21', 'Monday', 'Physics', 'RC & RL Series Circuits', '2026-08-09 16:38:01'),
(332, 1, '2026-09-21', 'Monday', 'Chemistry', 'Dyes & Pesticides Chemistry', '2026-08-09 16:38:01'),
(333, 1, '2026-09-21', 'Monday', 'Maths', 'Area Under Curve Calculations', '2026-08-09 16:38:01'),
(334, 1, '2026-09-21', 'Monday', 'Urdu', 'Sabaq: Qahat-e-Rijal', '2026-08-09 16:38:01'),
(335, 1, '2026-09-21', 'Monday', 'English', 'Pair of Words (1-30)', '2026-08-09 16:38:01'),
(336, 1, '2026-09-21', 'Monday', 'Pst/Isl', 'Pakistan\'s Role in UN', '2026-08-09 16:38:01'),
(337, 1, '2026-09-22', 'Tuesday', 'Physics', 'RLC Series & Parallel Resonance', '2026-08-09 16:38:01'),
(338, 1, '2026-09-22', 'Tuesday', 'Chemistry', 'Air Pollution & Greenhouse Effect', '2026-08-09 16:38:01'),
(339, 1, '2026-09-22', 'Tuesday', 'Maths', 'Differential Equations (Separable Variable)', '2026-08-09 16:38:01'),
(340, 1, '2026-09-22', 'Tuesday', 'Urdu', 'Nazm: Insaan Aur Bazm-e-Qudrat', '2026-08-09 16:38:01'),
(341, 1, '2026-09-22', 'Tuesday', 'English', 'Correction of Sentences', '2026-08-09 16:38:01'),
(342, 1, '2026-09-22', 'Tuesday', 'Pst/Isl', 'Defense Policy of Pakistan', '2026-08-09 16:38:01'),
(343, 1, '2026-09-23', 'Wednesday', 'Physics', 'Electromagnetic Waves & Power in AC', '2026-08-09 16:38:01'),
(344, 1, '2026-09-23', 'Wednesday', 'Chemistry', 'Water Pollution & Heavy Metals', '2026-08-09 16:38:01'),
(345, 1, '2026-09-23', 'Wednesday', 'Maths', 'Distance Formula & Midpoint Formula', '2026-08-09 16:38:01'),
(346, 1, '2026-09-23', 'Wednesday', 'Urdu', 'Afsana: Aarni', '2026-08-09 16:38:01'),
(347, 1, '2026-09-23', 'Wednesday', 'English', 'Novel: Goodbye Mr. Chips (Ch 1-3)', '2026-08-09 16:38:01'),
(348, 1, '2026-09-23', 'Wednesday', 'Pst/Isl', 'Culture & Heritage of Pakistan', '2026-08-09 16:38:01'),
(349, 1, '2026-09-24', 'Thursday', 'Physics', 'Strain & Stress / Elastic Moduli', '2026-08-09 16:38:01'),
(350, 1, '2026-09-24', 'Thursday', 'Chemistry', 'Industrial Waste & Recycling', '2026-08-09 16:38:01'),
(351, 1, '2026-09-24', 'Thursday', 'Maths', 'Slope & Angle Between Two Lines', '2026-08-09 16:38:01'),
(352, 1, '2026-09-24', 'Thursday', 'Urdu', 'Ghazal: Ahmad Faraz', '2026-08-09 16:38:01'),
(353, 1, '2026-09-24', 'Thursday', 'English', 'Novel: Goodbye Mr. Chips (Ch 4-6)', '2026-08-09 16:38:01'),
(354, 1, '2026-09-24', 'Thursday', 'Pst/Isl', 'Tourism Potential in Pakistan', '2026-08-09 16:38:01'),
(355, 1, '2026-09-25', 'Friday', 'Physics', 'Energy Band Theory & Semiconductors', '2026-08-09 16:38:01'),
(356, 1, '2026-09-25', 'Friday', 'Chemistry', 'Chromatography Principles & Types', '2026-08-09 16:38:01'),
(357, 1, '2026-09-25', 'Friday', 'Maths', 'Equations of Straight Lines (Forms)', '2026-08-09 16:38:01'),
(358, 1, '2026-09-25', 'Friday', 'Urdu', 'Sabaq: Mirat-ul-Uroos Excerpt', '2026-08-09 16:38:01'),
(359, 1, '2026-09-25', 'Friday', 'English', 'Novel: Goodbye Mr. Chips (Ch 7-9)', '2026-08-09 16:38:01'),
(360, 1, '2026-09-25', 'Friday', 'Pst/Isl', 'Energy Crisis and Solutions', '2026-08-09 16:38:01'),
(361, 1, '2026-09-26', 'Saturday', 'Physics', 'P-N Junction & Diodes / Rectification', '2026-08-09 16:38:01'),
(362, 1, '2026-09-26', 'Saturday', 'Chemistry', 'Spectroscopy Intro (UV-Vis, IR)', '2026-08-09 16:38:01'),
(363, 1, '2026-09-26', 'Saturday', 'Maths', 'Parallel & Perpendicular Lines', '2026-08-09 16:38:01'),
(364, 1, '2026-09-26', 'Saturday', 'Urdu', 'Ghazal: Parveen Shakir', '2026-08-09 16:38:01'),
(365, 1, '2026-09-26', 'Saturday', 'English', 'Novel: Goodbye Mr. Chips (Ch 10-12)', '2026-08-09 16:38:01'),
(366, 1, '2026-09-26', 'Saturday', 'Pst/Isl', 'National Integration', '2026-08-09 16:38:01'),
(367, 1, '2026-09-27', 'Sunday', 'Physics', 'Transistors & Operational Amplifiers', '2026-08-09 16:38:01'),
(368, 1, '2026-09-27', 'Sunday', 'Chemistry', 'Mass Spectrometry Basics', '2026-08-09 16:38:01'),
(369, 1, '2026-09-27', 'Sunday', 'Maths', 'Position of Point Relative to Line', '2026-08-09 16:38:01'),
(370, 1, '2026-09-27', 'Sunday', 'Urdu', 'Nazm: Hikmat-e-Iqbal', '2026-08-09 16:38:01'),
(371, 1, '2026-09-27', 'Sunday', 'English', 'Novel: Goodbye Mr. Chips (Ch 13-15)', '2026-08-09 16:38:01'),
(372, 1, '2026-09-27', 'Sunday', 'Pst/Isl', 'Environmental Challenges', '2026-08-09 16:38:01'),
(373, 1, '2026-09-28', 'Monday', 'Physics', 'Black Body Radiation & Photoelectric Effect', '2026-08-09 16:38:01'),
(374, 1, '2026-09-28', 'Monday', 'Chemistry', 'Transition Elements & Coordination Complexes', '2026-08-09 16:38:01'),
(375, 1, '2026-09-28', 'Monday', 'Maths', 'Linear Inequalities in Two Variables', '2026-08-09 16:38:01'),
(376, 1, '2026-09-28', 'Monday', 'Urdu', 'Drama Review & Grammar', '2026-08-09 16:38:01'),
(377, 1, '2026-09-28', 'Monday', 'English', 'Novel: Goodbye Mr. Chips (Ch 16-18)', '2026-08-09 16:38:01'),
(378, 1, '2026-09-28', 'Monday', 'Pst/Isl', 'Democracy in Pakistan', '2026-08-09 16:38:01'),
(379, 1, '2026-09-29', 'Tuesday', 'Physics', 'Compton Effect & Pair Production', '2026-08-09 16:38:01'),
(380, 1, '2026-09-29', 'Tuesday', 'Chemistry', 'Crystal Field Theory Intro', '2026-08-09 16:38:01'),
(381, 1, '2026-09-29', 'Tuesday', 'Maths', 'Linear Programming Problem Solving', '2026-08-09 16:38:01'),
(382, 1, '2026-09-29', 'Tuesday', 'Urdu', 'Grammar: Tarkeeb-e-Nahvi', '2026-08-09 16:38:01'),
(383, 1, '2026-09-29', 'Tuesday', 'English', 'Unseen Passage & Comprehension', '2026-08-09 16:38:01'),
(384, 1, '2026-09-29', 'Tuesday', 'Pst/Isl', 'Human Resource Development', '2026-08-09 16:38:01'),
(385, 1, '2026-09-30', 'Wednesday', 'Physics', 'De Broglie Wavelength & Atomic Spectra', '2026-08-09 16:38:01'),
(386, 1, '2026-09-30', 'Wednesday', 'Chemistry', 'Metallurgy of Copper & Iron', '2026-08-09 16:38:01'),
(387, 1, '2026-09-30', 'Wednesday', 'Maths', 'Circle Equations & Tangents/Normals', '2026-08-09 16:38:01'),
(388, 1, '2026-09-30', 'Wednesday', 'Urdu', 'Comprehensive Revision Test', '2026-08-09 16:38:01'),
(389, 1, '2026-09-30', 'Wednesday', 'English', 'Full Mock Practice Paper', '2026-08-09 16:38:01'),
(390, 1, '2026-09-30', 'Wednesday', 'Pst/Isl', 'Full Syllabus Comprehensive Quiz', '2026-08-09 16:38:01'),
(391, 1, '2026-09-01', 'Tuesday', 'Physics', 'Coulomb\'s Law & Electric Field Intensity', '2026-08-09 16:45:41'),
(392, 1, '2026-09-01', 'Tuesday', 'Chemistry', 'Organic Nomenclature & Functional Groups', '2026-08-09 16:45:41'),
(393, 1, '2026-09-01', 'Tuesday', 'Maths', 'Functions, Domain & Range', '2026-08-09 16:45:41'),
(394, 1, '2026-09-01', 'Tuesday', 'Urdu', 'Munaqib-e-Umar bin Abdul Aziz', '2026-08-09 16:45:41'),
(395, 1, '2026-09-01', 'Tuesday', 'English', 'The Dying Sun (Reading & Vocab)', '2026-08-09 16:45:41'),
(396, 1, '2026-09-01', 'Tuesday', 'Pst/Isl', 'Ideology of Pakistan', '2026-08-09 16:45:41'),
(397, 1, '2026-09-02', 'Wednesday', 'Physics', 'Electric Flux & Gauss\'s Law', '2026-08-09 16:45:41'),
(398, 1, '2026-09-02', 'Wednesday', 'Chemistry', 'Alkanes & Free Radical Substitution', '2026-08-09 16:45:41'),
(399, 1, '2026-09-02', 'Wednesday', 'Maths', 'Types of Functions & Composition', '2026-08-09 16:45:41'),
(400, 1, '2026-09-02', 'Wednesday', 'Urdu', 'Tashkeel-e-Pakistan', '2026-08-09 16:45:41'),
(401, 1, '2026-09-02', 'Wednesday', 'English', 'Using the Scientific Method', '2026-08-09 16:45:41'),
(402, 1, '2026-09-02', 'Wednesday', 'Pst/Isl', 'Foreign Policy of Pakistan', '2026-08-09 16:45:41'),
(403, 1, '2026-09-03', 'Thursday', 'Physics', 'Electric Potential & Equipotential Surfaces', '2026-08-09 16:45:41'),
(404, 1, '2026-09-03', 'Thursday', 'Chemistry', 'Alkenes & Electrophilic Addition', '2026-08-09 16:45:41'),
(405, 1, '2026-09-03', 'Thursday', 'Maths', 'Limits of Algebraic Functions', '2026-08-09 16:45:41'),
(406, 1, '2026-09-03', 'Thursday', 'Urdu', 'Nawab Mohsin-ul-Mulk', '2026-08-09 16:45:41'),
(407, 1, '2026-09-03', 'Thursday', 'English', 'Boys Who Fail in College', '2026-08-09 16:45:41'),
(408, 1, '2026-09-03', 'Thursday', 'Pst/Isl', 'Initial Problems of 1947', '2026-08-09 16:45:41'),
(409, 1, '2026-09-04', 'Friday', 'Physics', 'Capacitors & Dielectric Polarization', '2026-08-09 16:45:41'),
(410, 1, '2026-09-04', 'Friday', 'Chemistry', 'Alkynes & Acidity of Terminal Alkynes', '2026-08-09 16:45:41'),
(411, 1, '2026-09-04', 'Friday', 'Maths', 'Limits Involving Exponential & Trig', '2026-08-09 16:45:41'),
(412, 1, '2026-09-04', 'Friday', 'Urdu', 'Ghazal 1: Mir Taqi Mir', '2026-08-09 16:45:41'),
(413, 1, '2026-09-04', 'Friday', 'English', 'End of Term', '2026-08-09 16:45:41'),
(414, 1, '2026-09-04', 'Friday', 'Pst/Isl', 'Economic Resources of Pakistan', '2026-08-09 16:45:41'),
(415, 1, '2026-09-05', 'Saturday', 'Physics', 'Energy Stored in Capacitor & Combinations', '2026-08-09 16:45:41'),
(416, 1, '2026-09-05', 'Saturday', 'Chemistry', 'Aromatic Hydrocarbons & Benzene Structure', '2026-08-09 16:45:41'),
(417, 1, '2026-09-05', 'Saturday', 'Maths', 'Continuity of a Function at a Point', '2026-08-09 16:45:41'),
(418, 1, '2026-09-05', 'Saturday', 'Urdu', 'Ghazal 2: Mirza Ghalib', '2026-08-09 16:45:41'),
(419, 1, '2026-09-05', 'Saturday', 'English', 'On Destroying Books', '2026-08-09 16:45:41'),
(420, 1, '2026-09-05', 'Saturday', 'Pst/Isl', 'Constitution of 1956 & 1962', '2026-08-09 16:45:41'),
(421, 1, '2026-09-06', 'Sunday', 'Physics', 'Ohm\'s Law & Temperature Dependence', '2026-08-09 16:45:41'),
(422, 1, '2026-09-06', 'Sunday', 'Chemistry', 'Electrophilic Aromatic Substitution', '2026-08-09 16:45:41'),
(423, 1, '2026-09-06', 'Sunday', 'Maths', 'Derivatives from First Principles', '2026-08-09 16:45:41'),
(424, 1, '2026-09-06', 'Sunday', 'Urdu', 'Nazm: Hamd & Naat', '2026-08-09 16:45:41'),
(425, 1, '2026-09-06', 'Sunday', 'English', 'The Man Who Was a Hospital', '2026-08-09 16:45:41'),
(426, 1, '2026-09-06', 'Sunday', 'Pst/Isl', 'Constitution of 1973', '2026-08-09 16:45:41'),
(427, 1, '2026-09-07', 'Monday', 'Physics', 'Resistors in Series/Parallel & EMF', '2026-08-09 16:45:41'),
(428, 1, '2026-09-07', 'Monday', 'Chemistry', 'Alkyl Halides (SN1 vs SN2)', '2026-08-09 16:45:41'),
(429, 1, '2026-09-07', 'Monday', 'Maths', 'Power Rule, Product & Quotient Rules', '2026-08-09 16:45:41'),
(430, 1, '2026-09-07', 'Monday', 'Urdu', 'Khutba-e-Allahabad', '2026-08-09 16:45:41'),
(431, 1, '2026-09-07', 'Monday', 'English', 'My Financial Career', '2026-08-09 16:45:41'),
(432, 1, '2026-09-07', 'Monday', 'Pst/Isl', 'Islamic Provisions in Constitution', '2026-08-09 16:45:41'),
(433, 1, '2026-09-08', 'Tuesday', 'Physics', 'Kirchhoff\'s First & Second Laws', '2026-08-09 16:45:41'),
(434, 1, '2026-09-08', 'Tuesday', 'Chemistry', 'Organometallic Compounds (Grignard)', '2026-08-09 16:45:41'),
(435, 1, '2026-09-08', 'Tuesday', 'Maths', 'Chain Rule & Implicit Differentiation', '2026-08-09 16:45:41'),
(436, 1, '2026-09-08', 'Tuesday', 'Urdu', 'Sabaq: Ai Khuda Ke Bando', '2026-08-09 16:45:41'),
(437, 1, '2026-09-08', 'Tuesday', 'English', 'Liberty & Discipline', '2026-08-09 16:45:42'),
(438, 1, '2026-09-08', 'Tuesday', 'Pst/Isl', 'Nuclear Program of Pakistan', '2026-08-09 16:45:42'),
(439, 1, '2026-09-09', 'Wednesday', 'Physics', 'Wheatstone Bridge & Potentiometer', '2026-08-09 16:45:42'),
(440, 1, '2026-09-09', 'Wednesday', 'Chemistry', 'Alcohols: Classification & Preparation', '2026-08-09 16:45:42'),
(441, 1, '2026-09-09', 'Wednesday', 'Maths', 'Derivatives of Trigonometric Functions', '2026-08-09 16:45:42'),
(442, 1, '2026-09-09', 'Wednesday', 'Urdu', 'Khatoot-e-Ghalib', '2026-08-09 16:45:42'),
(443, 1, '2026-09-09', 'Wednesday', 'English', 'Hero 1: First Year at Harrow', '2026-08-09 16:45:42'),
(444, 1, '2026-09-09', 'Wednesday', 'Pst/Isl', 'Geography & Climate of Pakistan', '2026-08-09 16:45:42'),
(445, 1, '2026-09-10', 'Thursday', 'Physics', 'Magnetic Field & Magnetic Force', '2026-08-09 16:45:42'),
(446, 1, '2026-09-10', 'Thursday', 'Chemistry', 'Phenols: Acidity & Electrophilic Reactions', '2026-08-09 16:45:42'),
(447, 1, '2026-09-10', 'Thursday', 'Maths', 'Derivatives of Inverse Trig Functions', '2026-08-09 16:45:42'),
(448, 1, '2026-09-10', 'Thursday', 'Urdu', 'Musaddas-e-Hali', '2026-08-09 16:45:42'),
(449, 1, '2026-09-10', 'Thursday', 'English', 'Hero 2: Hitch-Hiking Across Sahara', '2026-08-09 16:45:42'),
(450, 1, '2026-09-10', 'Thursday', 'Pst/Isl', 'Administrative Structure of Pakistan', '2026-08-09 16:45:42'),
(451, 1, '2026-09-11', 'Friday', 'Physics', 'Ampere\'s Law & Magnetic Flux', '2026-08-09 16:45:42'),
(452, 1, '2026-09-11', 'Friday', 'Chemistry', 'Ethers: Structure & Cleavage Reactions', '2026-08-09 16:45:42'),
(453, 1, '2026-09-11', 'Friday', 'Maths', 'Derivatives of Exponential & Log', '2026-08-09 16:45:42'),
(454, 1, '2026-09-11', 'Friday', 'Urdu', 'Drama: Anarkali Excerpts', '2026-08-09 16:45:42'),
(455, 1, '2026-09-11', 'Friday', 'English', 'Hero 3: Sir Alexander Fleming', '2026-08-09 16:45:42'),
(456, 1, '2026-09-11', 'Friday', 'Pst/Isl', 'Agriculture & Water Resources', '2026-08-09 16:45:42'),
(457, 1, '2026-09-12', 'Saturday', 'Physics', 'Force on Moving Charge & Lorentz Force', '2026-08-09 16:45:42'),
(458, 1, '2026-09-12', 'Saturday', 'Chemistry', 'Aldehydes: Preparation & Oxidation', '2026-08-09 16:45:42'),
(459, 1, '2026-09-12', 'Saturday', 'Maths', 'Tangents & Normals to Curves', '2026-08-09 16:45:42'),
(460, 1, '2026-09-12', 'Saturday', 'Urdu', 'Afsana: Naya Qanoon', '2026-08-09 16:45:42'),
(461, 1, '2026-09-12', 'Saturday', 'English', 'Hero 4: Louis Pasteur', '2026-08-09 16:45:42'),
(462, 1, '2026-09-12', 'Saturday', 'Pst/Isl', 'Industries & Trade of Pakistan', '2026-08-09 16:45:42'),
(463, 1, '2026-09-13', 'Sunday', 'Physics', 'Torque on Current Loop & Galvanometer', '2026-08-09 16:45:42'),
(464, 1, '2026-09-13', 'Sunday', 'Chemistry', 'Ketones: Addition Reactions & Tests', '2026-08-09 16:45:42'),
(465, 1, '2026-09-13', 'Sunday', 'Maths', 'Increasing/Decreasing Functions', '2026-08-09 16:45:42'),
(466, 1, '2026-09-13', 'Sunday', 'Urdu', 'Inshaiya: Parthan', '2026-08-09 16:45:42'),
(467, 1, '2026-09-13', 'Sunday', 'English', 'Hero 5: Mustafa Kemal', '2026-08-09 16:45:42'),
(468, 1, '2026-09-13', 'Sunday', 'Pst/Isl', 'Role of Youth in National Progress', '2026-08-09 16:45:42'),
(469, 1, '2026-09-14', 'Monday', 'Physics', 'Conversion of Galvanometer to Ammeter/Voltmeter', '2026-08-09 16:45:42'),
(470, 1, '2026-09-14', 'Monday', 'Chemistry', 'Carboxylic Acids: Synthesis & Derivatives', '2026-08-09 16:45:42'),
(471, 1, '2026-09-14', 'Monday', 'Maths', 'Maxima & Minima / Extreme Values', '2026-08-09 16:45:42'),
(472, 1, '2026-09-14', 'Monday', 'Urdu', 'Ghazal: Nasir Kazmi', '2026-08-09 16:45:42'),
(473, 1, '2026-09-14', 'Monday', 'English', 'Essay: My Favorite Personality', '2026-08-09 16:45:42'),
(474, 1, '2026-09-14', 'Monday', 'Pst/Isl', 'Human Rights in Islam', '2026-08-09 16:45:42'),
(475, 1, '2026-09-15', 'Tuesday', 'Physics', 'Faraday\'s Law of Induction & Lenz\'s Law', '2026-08-09 16:45:42'),
(476, 1, '2026-09-15', 'Tuesday', 'Chemistry', 'Amines: Basicity & Preparation', '2026-08-09 16:45:42'),
(477, 1, '2026-09-15', 'Tuesday', 'Maths', 'Indefinite Integration Concept & Rules', '2026-08-09 16:45:42'),
(478, 1, '2026-09-15', 'Tuesday', 'Urdu', 'Ghazal: Faiz Ahmad Faiz', '2026-08-09 16:45:42'),
(479, 1, '2026-09-15', 'Tuesday', 'English', 'Essay: Technical Education', '2026-08-09 16:45:42'),
(480, 1, '2026-09-15', 'Tuesday', 'Pst/Isl', 'Services of Sir Syed Ahmad Khan', '2026-08-09 16:45:42'),
(481, 1, '2026-09-16', 'Wednesday', 'Physics', 'Self-Induction & Mutual Induction', '2026-08-09 16:45:42'),
(482, 1, '2026-09-16', 'Wednesday', 'Chemistry', 'Amino Acids & Peptide Bonds', '2026-08-09 16:45:42'),
(483, 1, '2026-09-16', 'Wednesday', 'Maths', 'Integration by Substitution Method', '2026-08-09 16:45:42'),
(484, 1, '2026-09-16', 'Wednesday', 'Urdu', 'Sabaq: Ai Khuda Ke Bando (Part 2)', '2026-08-09 16:45:42'),
(485, 1, '2026-09-16', 'Wednesday', 'English', 'Essay: Science in Service of Man', '2026-08-09 16:45:42'),
(486, 1, '2026-09-16', 'Wednesday', 'Pst/Isl', 'Objectives Resolution 1949', '2026-08-09 16:45:42'),
(487, 1, '2026-09-17', 'Thursday', 'Physics', 'Energy Stored in Inductor & Generators', '2026-08-09 16:45:42'),
(488, 1, '2026-09-17', 'Thursday', 'Chemistry', 'Proteins & Enzymes Classification', '2026-08-09 16:45:42'),
(489, 1, '2026-09-17', 'Thursday', 'Maths', 'Integration using Trig Identities', '2026-08-09 16:45:42'),
(490, 1, '2026-09-17', 'Thursday', 'Urdu', 'Khutbat-e-Iqbal Overview', '2026-08-09 16:45:42'),
(491, 1, '2026-09-17', 'Thursday', 'English', 'Essay: Sports and Games', '2026-08-09 16:45:42'),
(492, 1, '2026-09-17', 'Thursday', 'Pst/Isl', 'Kashmir Issue & Regional Peace', '2026-08-09 16:45:42'),
(493, 1, '2026-09-18', 'Friday', 'Physics', 'Transformers & Energy Losses', '2026-08-09 16:45:42'),
(494, 1, '2026-09-18', 'Friday', 'Chemistry', 'Lipids, Fatty Acids & Waxes', '2026-08-09 16:45:42'),
(495, 1, '2026-09-18', 'Friday', 'Maths', 'Integration by Parts Formula', '2026-08-09 16:45:42'),
(496, 1, '2026-09-18', 'Friday', 'Urdu', 'Nazm: Khitab Ba Jawanan-e-Islam', '2026-08-09 16:45:42'),
(497, 1, '2026-09-18', 'Friday', 'English', 'Letter Writing: Principal & Editor', '2026-08-09 16:45:42'),
(498, 1, '2026-09-18', 'Friday', 'Pst/Isl', 'CPEC & Economic Growth', '2026-08-09 16:45:42');
INSERT INTO `scheme_of_studies` (`id`, `section_id`, `study_date`, `day_name`, `subject_name`, `topic_title`, `created_at`) VALUES
(499, 1, '2026-09-19', 'Saturday', 'Physics', 'AC Fundamentals & RMS Values', '2026-08-09 16:45:42'),
(500, 1, '2026-09-19', 'Saturday', 'Chemistry', 'Nucleic Acids: DNA and RNA', '2026-08-09 16:45:42'),
(501, 1, '2026-09-19', 'Saturday', 'Maths', 'Partial Fractions in Integration', '2026-08-09 16:45:42'),
(502, 1, '2026-09-19', 'Saturday', 'Urdu', 'Afsana: Overcoat', '2026-08-09 16:45:42'),
(503, 1, '2026-09-19', 'Saturday', 'English', 'Idioms & Phrasal Verbs (1-25)', '2026-08-09 16:45:42'),
(504, 1, '2026-09-19', 'Saturday', 'Pst/Isl', 'Education System in Pakistan', '2026-08-09 16:45:42'),
(505, 1, '2026-09-20', 'Sunday', 'Physics', 'AC through Resistor, Capacitor & Inductor', '2026-08-09 16:45:42'),
(506, 1, '2026-09-20', 'Sunday', 'Chemistry', 'Synthetic Polymers & Plastics', '2026-08-09 16:45:42'),
(507, 1, '2026-09-20', 'Sunday', 'Maths', 'Definite Integrals & Fundamental Theorem', '2026-08-09 16:45:42'),
(508, 1, '2026-09-20', 'Sunday', 'Urdu', 'Ghazal: Allama Iqbal', '2026-08-09 16:45:42'),
(509, 1, '2026-09-20', 'Sunday', 'English', 'Idioms & Phrasal Verbs (26-50)', '2026-08-09 16:45:42'),
(510, 1, '2026-09-20', 'Sunday', 'Pst/Isl', 'Local Self-Government', '2026-08-09 16:45:42'),
(511, 1, '2026-09-21', 'Monday', 'Physics', 'RC & RL Series Circuits', '2026-08-09 16:45:42'),
(512, 1, '2026-09-21', 'Monday', 'Chemistry', 'Dyes & Pesticides Chemistry', '2026-08-09 16:45:42'),
(513, 1, '2026-09-21', 'Monday', 'Maths', 'Area Under Curve Calculations', '2026-08-09 16:45:42'),
(514, 1, '2026-09-21', 'Monday', 'Urdu', 'Sabaq: Qahat-e-Rijal', '2026-08-09 16:45:42'),
(515, 1, '2026-09-21', 'Monday', 'English', 'Pair of Words (1-30)', '2026-08-09 16:45:42'),
(516, 1, '2026-09-21', 'Monday', 'Pst/Isl', 'Pakistan\'s Role in UN', '2026-08-09 16:45:42'),
(517, 1, '2026-09-22', 'Tuesday', 'Physics', 'RLC Series & Parallel Resonance', '2026-08-09 16:45:42'),
(518, 1, '2026-09-22', 'Tuesday', 'Chemistry', 'Air Pollution & Greenhouse Effect', '2026-08-09 16:45:42'),
(519, 1, '2026-09-22', 'Tuesday', 'Maths', 'Differential Equations (Separable Variable)', '2026-08-09 16:45:42'),
(520, 1, '2026-09-22', 'Tuesday', 'Urdu', 'Nazm: Insaan Aur Bazm-e-Qudrat', '2026-08-09 16:45:42'),
(521, 1, '2026-09-22', 'Tuesday', 'English', 'Correction of Sentences', '2026-08-09 16:45:42'),
(522, 1, '2026-09-22', 'Tuesday', 'Pst/Isl', 'Defense Policy of Pakistan', '2026-08-09 16:45:42'),
(523, 1, '2026-09-23', 'Wednesday', 'Physics', 'Electromagnetic Waves & Power in AC', '2026-08-09 16:45:42'),
(524, 1, '2026-09-23', 'Wednesday', 'Chemistry', 'Water Pollution & Heavy Metals', '2026-08-09 16:45:42'),
(525, 1, '2026-09-23', 'Wednesday', 'Maths', 'Distance Formula & Midpoint Formula', '2026-08-09 16:45:42'),
(526, 1, '2026-09-23', 'Wednesday', 'Urdu', 'Afsana: Aarni', '2026-08-09 16:45:42'),
(527, 1, '2026-09-23', 'Wednesday', 'English', 'Novel: Goodbye Mr. Chips (Ch 1-3)', '2026-08-09 16:45:42'),
(528, 1, '2026-09-23', 'Wednesday', 'Pst/Isl', 'Culture & Heritage of Pakistan', '2026-08-09 16:45:42'),
(529, 1, '2026-09-24', 'Thursday', 'Physics', 'Strain & Stress / Elastic Moduli', '2026-08-09 16:45:42'),
(530, 1, '2026-09-24', 'Thursday', 'Chemistry', 'Industrial Waste & Recycling', '2026-08-09 16:45:42'),
(531, 1, '2026-09-24', 'Thursday', 'Maths', 'Slope & Angle Between Two Lines', '2026-08-09 16:45:42'),
(532, 1, '2026-09-24', 'Thursday', 'Urdu', 'Ghazal: Ahmad Faraz', '2026-08-09 16:45:42'),
(533, 1, '2026-09-24', 'Thursday', 'English', 'Novel: Goodbye Mr. Chips (Ch 4-6)', '2026-08-09 16:45:42'),
(534, 1, '2026-09-24', 'Thursday', 'Pst/Isl', 'Tourism Potential in Pakistan', '2026-08-09 16:45:42'),
(535, 1, '2026-09-25', 'Friday', 'Physics', 'Energy Band Theory & Semiconductors', '2026-08-09 16:45:42'),
(536, 1, '2026-09-25', 'Friday', 'Chemistry', 'Chromatography Principles & Types', '2026-08-09 16:45:42'),
(537, 1, '2026-09-25', 'Friday', 'Maths', 'Equations of Straight Lines (Forms)', '2026-08-09 16:45:42'),
(538, 1, '2026-09-25', 'Friday', 'Urdu', 'Sabaq: Mirat-ul-Uroos Excerpt', '2026-08-09 16:45:42'),
(539, 1, '2026-09-25', 'Friday', 'English', 'Novel: Goodbye Mr. Chips (Ch 7-9)', '2026-08-09 16:45:42'),
(540, 1, '2026-09-25', 'Friday', 'Pst/Isl', 'Energy Crisis and Solutions', '2026-08-09 16:45:42'),
(541, 1, '2026-09-26', 'Saturday', 'Physics', 'P-N Junction & Diodes / Rectification', '2026-08-09 16:45:42'),
(542, 1, '2026-09-26', 'Saturday', 'Chemistry', 'Spectroscopy Intro (UV-Vis, IR)', '2026-08-09 16:45:42'),
(543, 1, '2026-09-26', 'Saturday', 'Maths', 'Parallel & Perpendicular Lines', '2026-08-09 16:45:42'),
(544, 1, '2026-09-26', 'Saturday', 'Urdu', 'Ghazal: Parveen Shakir', '2026-08-09 16:45:42'),
(545, 1, '2026-09-26', 'Saturday', 'English', 'Novel: Goodbye Mr. Chips (Ch 10-12)', '2026-08-09 16:45:42'),
(546, 1, '2026-09-26', 'Saturday', 'Pst/Isl', 'National Integration', '2026-08-09 16:45:42'),
(547, 1, '2026-09-27', 'Sunday', 'Physics', 'Transistors & Operational Amplifiers', '2026-08-09 16:45:42'),
(548, 1, '2026-09-27', 'Sunday', 'Chemistry', 'Mass Spectrometry Basics', '2026-08-09 16:45:42'),
(549, 1, '2026-09-27', 'Sunday', 'Maths', 'Position of Point Relative to Line', '2026-08-09 16:45:42'),
(550, 1, '2026-09-27', 'Sunday', 'Urdu', 'Nazm: Hikmat-e-Iqbal', '2026-08-09 16:45:42'),
(551, 1, '2026-09-27', 'Sunday', 'English', 'Novel: Goodbye Mr. Chips (Ch 13-15)', '2026-08-09 16:45:42'),
(552, 1, '2026-09-27', 'Sunday', 'Pst/Isl', 'Environmental Challenges', '2026-08-09 16:45:42'),
(553, 1, '2026-09-28', 'Monday', 'Physics', 'Black Body Radiation & Photoelectric Effect', '2026-08-09 16:45:42'),
(554, 1, '2026-09-28', 'Monday', 'Chemistry', 'Transition Elements & Coordination Complexes', '2026-08-09 16:45:42'),
(555, 1, '2026-09-28', 'Monday', 'Maths', 'Linear Inequalities in Two Variables', '2026-08-09 16:45:42'),
(556, 1, '2026-09-28', 'Monday', 'Urdu', 'Drama Review & Grammar', '2026-08-09 16:45:42'),
(557, 1, '2026-09-28', 'Monday', 'English', 'Novel: Goodbye Mr. Chips (Ch 16-18)', '2026-08-09 16:45:42'),
(558, 1, '2026-09-28', 'Monday', 'Pst/Isl', 'Democracy in Pakistan', '2026-08-09 16:45:42'),
(559, 1, '2026-09-29', 'Tuesday', 'Physics', 'Compton Effect & Pair Production', '2026-08-09 16:45:42'),
(560, 1, '2026-09-29', 'Tuesday', 'Chemistry', 'Crystal Field Theory Intro', '2026-08-09 16:45:42'),
(561, 1, '2026-09-29', 'Tuesday', 'Maths', 'Linear Programming Problem Solving', '2026-08-09 16:45:42'),
(562, 1, '2026-09-29', 'Tuesday', 'Urdu', 'Grammar: Tarkeeb-e-Nahvi', '2026-08-09 16:45:42'),
(563, 1, '2026-09-29', 'Tuesday', 'English', 'Unseen Passage & Comprehension', '2026-08-09 16:45:42'),
(564, 1, '2026-09-29', 'Tuesday', 'Pst/Isl', 'Human Resource Development', '2026-08-09 16:45:42'),
(565, 1, '2026-09-30', 'Wednesday', 'Physics', 'De Broglie Wavelength & Atomic Spectra', '2026-08-09 16:45:42'),
(566, 1, '2026-09-30', 'Wednesday', 'Chemistry', 'Metallurgy of Copper & Iron', '2026-08-09 16:45:42'),
(567, 1, '2026-09-30', 'Wednesday', 'Maths', 'Circle Equations & Tangents/Normals', '2026-08-09 16:45:42'),
(568, 1, '2026-09-30', 'Wednesday', 'Urdu', 'Comprehensive Revision Test', '2026-08-09 16:45:42'),
(569, 1, '2026-09-30', 'Wednesday', 'English', 'Full Mock Practice Paper', '2026-08-09 16:45:42'),
(570, 1, '2026-09-30', 'Wednesday', 'Pst/Isl', 'Full Syllabus Comprehensive Quiz', '2026-08-09 16:45:42');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `class_year` enum('XI','XII') NOT NULL,
  `group_id` int(10) UNSIGNED NOT NULL,
  `teacher_id` int(10) UNSIGNED DEFAULT NULL,
  `capacity` int(10) UNSIGNED NOT NULL DEFAULT 40,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `name`, `class_year`, `group_id`, `teacher_id`, `capacity`, `created_at`, `updated_at`) VALUES
(1, 'XII Pre-Engineering A', 'XII', 2, NULL, 50, '2026-08-09 15:41:01', '2026-08-09 18:12:53'),
(2, 'XI Computer Science A', 'XI', 3, NULL, 35, '2026-08-09 15:41:01', '2026-08-09 15:48:24'),
(3, 'XII Pre-Medical A', 'XII', 1, NULL, 40, '2026-08-09 15:41:01', '2026-08-09 15:48:24'),
(4, 'XI Humanities A', 'XI', 4, NULL, 30, '2026-08-09 15:41:01', '2026-08-09 15:48:24');

-- --------------------------------------------------------

--
-- Table structure for table `section_subjects`
--

CREATE TABLE `section_subjects` (
  `section_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `roll_no` varchar(30) NOT NULL,
  `section_id` int(10) UNSIGNED DEFAULT NULL,
  `guardian_contact` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `date_of_birth` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `user_id`, `name`, `roll_no`, `section_id`, `guardian_contact`, `email`, `status`, `date_of_birth`, `created_at`, `updated_at`) VALUES
(1, 17, 'Test Student One', 'STD-TEST1', 1, '0311-9988776', 'test.student1@horizon.edu.pk', 'Active', NULL, '2026-08-09 15:56:32', '2026-08-09 15:56:32'),
(2, 18, 'Ali Raza', 'STD-TEST2', 1, '0300-1234567', 'ali.raza@horizon.edu.pk', 'Active', NULL, '2026-08-09 22:51:58', '2026-08-09 22:51:58'),
(3, 19, 'Fatima Noor', 'STD-TEST3', 4, '0321-7654321', 'fatima.noor@horizon.edu.pk', 'Active', NULL, '2026-08-09 22:51:58', '2026-08-09 22:51:58');

-- --------------------------------------------------------

--
-- Table structure for table `student_fees`
--

CREATE TABLE `student_fees` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `due_date` date NOT NULL,
  `status` enum('Paid','Partial','Unpaid') NOT NULL DEFAULT 'Unpaid',
  `payment_date` date DEFAULT NULL,
  `receipt_no` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_notifications`
--

CREATE TABLE `student_notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL,
  `link_tab` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `study_materials`
--

CREATE TABLE `study_materials` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `faculty_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `material_url` varchar(500) DEFAULT NULL,
  `material_type` enum('Link','PDF','Notes','Presentation','Other') NOT NULL DEFAULT 'Link',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `credit_hours` int(10) UNSIGNED NOT NULL DEFAULT 3,
  `program` varchar(100) NOT NULL DEFAULT 'BS Computer Science',
  `semester` varchar(50) NOT NULL DEFAULT '1st Year',
  `course_type` enum('Core','Elective','Lab','General') NOT NULL DEFAULT 'Core',
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `name`, `code`, `description`, `credit_hours`, `program`, `semester`, `course_type`, `status`, `created_at`) VALUES
(1, 'Physics', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(2, 'Chemistry', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(3, 'Mathematics', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(4, 'Biology', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(5, 'Computer Science', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(6, 'English', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(7, 'Urdu', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(8, 'Pakistan Studies', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(9, 'Islamiat', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(10, 'Economics', NULL, NULL, 3, 'BS Computer Science', '1st Year', 'Core', 'Active', '2026-08-09 15:41:01'),
(11, 'Machine Learning', 'CS-401', NULL, 3, 'BS Computer Science', '2nd Year', 'Elective', 'Active', '2026-08-09 15:56:32'),
(12, 'Linear Algebra', 'MATH-202', NULL, 3, 'Pre-Engineering', '1st Year', 'Core', 'Active', '2026-08-09 15:56:32'),
(13, 'Pak Studies', 'PAKSTU', NULL, 3, 'General', '1st Year', 'Core', 'Active', '2026-08-09 19:04:01'),
(14, 'Chemistry Lab', 'CHEMIS', NULL, 3, 'General', '1st Year', 'Core', 'Active', '2026-08-09 19:04:01'),
(15, 'Physics Lab', 'PHYSIC', NULL, 3, 'General', '1st Year', 'Core', 'Active', '2026-08-09 19:04:01');

-- --------------------------------------------------------

--
-- Table structure for table `syllabus_progress`
--

CREATE TABLE `syllabus_progress` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `chapter` varchar(150) NOT NULL,
  `status` enum('Not started','In progress','Completed') NOT NULL DEFAULT 'Not started',
  `note` varchar(255) DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tests`
--

CREATE TABLE `tests` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `test_type` enum('Class Test','Monthly Test','Send-up') NOT NULL,
  `test_no` varchar(10) DEFAULT NULL,
  `test_date` date NOT NULL,
  `room` varchar(50) DEFAULT NULL,
  `total_marks` int(10) UNSIGNED NOT NULL DEFAULT 50,
  `syllabus` varchar(255) DEFAULT NULL,
  `status` enum('Scheduled','In Progress','Done') NOT NULL DEFAULT 'Scheduled',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test_results`
--

CREATE TABLE `test_results` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `test_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `marks_obtained` decimal(5,2) DEFAULT NULL,
  `grade` varchar(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test_schedule`
--

CREATE TABLE `test_schedule` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `test_date` date NOT NULL,
  `day_name` varchar(20) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `syllabus` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `test_schedule`
--

INSERT INTO `test_schedule` (`id`, `section_id`, `test_date`, `day_name`, `subject_name`, `syllabus`, `created_at`) VALUES
(241, 1, '2026-09-01', 'Tuesday', 'Physics', 'Chapter 12: Electrostatics', '2026-08-09 18:58:44'),
(242, 1, '2026-09-02', 'Wednesday', 'Chemistry', 'Chapter 7: Fundamental Principles of Organic Chemistry', '2026-08-09 18:58:44'),
(243, 1, '2026-09-03', 'Thursday', 'Mathematics', 'Chapter 1: Functions and Limits', '2026-08-09 18:58:44'),
(244, 1, '2026-09-04', 'Friday', 'English', 'Lesson 1: The Dying Sun & Essay Writing', '2026-08-09 18:58:44'),
(245, 1, '2026-09-05', 'Saturday', 'Urdu', 'Sabaq 1: Munaqib-e-Umar bin Abdul Aziz', '2026-08-09 18:58:44'),
(246, 1, '2026-09-06', 'Sunday', 'Pak Studies', 'Chapter 1: Genesis of the Islamic Republic of Pakistan', '2026-08-09 18:58:44'),
(247, 1, '2026-09-07', 'Monday', 'Physics', 'Chapter 13: Current Electricity', '2026-08-09 18:58:44'),
(248, 1, '2026-09-08', 'Tuesday', 'Chemistry', 'Chapter 8: Aliphatic Hydrocarbons', '2026-08-09 18:58:44'),
(249, 1, '2026-09-09', 'Wednesday', 'Mathematics', 'Chapter 2: Differentiation (Ex 2.1 - 2.5)', '2026-08-09 18:58:44'),
(250, 1, '2026-09-10', 'Thursday', 'English', 'Lesson 2: Using the Scientific Method & Grammar', '2026-08-09 18:58:44'),
(251, 1, '2026-09-11', 'Friday', 'Urdu', 'Sabaq 2: Tashkeel-e-Pakistan', '2026-08-09 18:58:44'),
(252, 1, '2026-09-12', 'Saturday', 'Physics', 'Chapter 14: Electromagnetism', '2026-08-09 18:58:44'),
(253, 1, '2026-09-13', 'Sunday', 'Chemistry', 'Chapter 9: Aromatic Hydrocarbons', '2026-08-09 18:58:44'),
(254, 1, '2026-09-14', 'Monday', 'Mathematics', 'Chapter 2: Differentiation (Ex 2.6 - 2.9)', '2026-08-09 18:58:44'),
(255, 1, '2026-09-15', 'Tuesday', 'English', 'Lesson 3: Boys Who Fail in College & Idioms', '2026-08-09 18:58:44'),
(256, 1, '2026-09-16', 'Wednesday', 'Pak Studies', 'Chapter 2: Initial Problems of Pakistan', '2026-08-09 18:58:44'),
(257, 1, '2026-09-17', 'Thursday', 'Physics', 'Chapter 15: Electromagnetic Induction', '2026-08-09 18:58:44'),
(258, 1, '2026-09-18', 'Friday', 'Chemistry', 'Chapter 10: Alkyl Halides', '2026-08-09 18:58:44'),
(259, 1, '2026-09-19', 'Saturday', 'Mathematics', 'Chapter 3: Integration (Ex 3.1 - 3.4)', '2026-08-09 18:58:44'),
(260, 1, '2026-09-20', 'Sunday', 'English', 'Lesson 4: End of Term & Letter Writing', '2026-08-09 18:58:44'),
(261, 1, '2026-09-21', 'Monday', 'Urdu', 'Sabaq 3: Nawab Mohsin-ul-Mulk', '2026-08-09 18:58:44'),
(262, 1, '2026-09-22', 'Tuesday', 'Physics', 'Chapter 16: Alternating Current', '2026-08-09 18:58:44'),
(263, 1, '2026-09-23', 'Wednesday', 'Chemistry', 'Chapter 11: Alcohols, Phenols and Ethers', '2026-08-09 18:58:44'),
(264, 1, '2026-09-24', 'Thursday', 'Mathematics', 'Chapter 3: Integration (Ex 3.5 - 3.8)', '2026-08-09 18:58:44'),
(265, 1, '2026-09-25', 'Friday', 'English', 'Lesson 5: On Destroying Books', '2026-08-09 18:58:44'),
(266, 1, '2026-09-26', 'Saturday', 'Pak Studies', 'Chapter 3: Location and Geography of Pakistan', '2026-08-09 18:58:44'),
(267, 1, '2026-09-27', 'Sunday', 'Physics', 'Chapter 17: Physics of Solids', '2026-08-09 18:58:44'),
(268, 1, '2026-09-28', 'Monday', 'Chemistry', 'Chapter 12: Aldehydes and Ketones', '2026-08-09 18:58:44'),
(269, 1, '2026-09-29', 'Tuesday', 'Mathematics', 'Chapter 4: Introduction to Analytic Geometry', '2026-08-09 18:58:44'),
(270, 1, '2026-09-30', 'Wednesday', 'English', 'Hero 1: First Year at Harrow & Translation', '2026-08-09 18:58:44'),
(271, 1, '2026-09-01', 'Tuesday', 'Physics', 'Chapter 12: Electrostatics', '2026-08-09 19:24:19'),
(272, 1, '2026-09-02', 'Wednesday', 'Chemistry', 'Chapter 7: Fundamental Principles of Organic Chemistry', '2026-08-09 19:24:19'),
(273, 1, '2026-09-03', 'Thursday', 'Mathematics', 'Chapter 1: Functions and Limits', '2026-08-09 19:24:19'),
(274, 1, '2026-09-04', 'Friday', 'English', 'Lesson 1: The Dying Sun & Essay Writing', '2026-08-09 19:24:19'),
(275, 1, '2026-09-05', 'Saturday', 'Urdu', 'Sabaq 1: Munaqib-e-Umar bin Abdul Aziz', '2026-08-09 19:24:19'),
(276, 1, '2026-09-06', 'Sunday', 'Pak Studies', 'Chapter 1: Genesis of the Islamic Republic of Pakistan', '2026-08-09 19:24:19'),
(277, 1, '2026-09-07', 'Monday', 'Physics', 'Chapter 13: Current Electricity', '2026-08-09 19:24:19'),
(278, 1, '2026-09-08', 'Tuesday', 'Chemistry', 'Chapter 8: Aliphatic Hydrocarbons', '2026-08-09 19:24:19'),
(279, 1, '2026-09-09', 'Wednesday', 'Mathematics', 'Chapter 2: Differentiation (Ex 2.1 - 2.5)', '2026-08-09 19:24:19'),
(280, 1, '2026-09-10', 'Thursday', 'English', 'Lesson 2: Using the Scientific Method & Grammar', '2026-08-09 19:24:19'),
(281, 1, '2026-09-11', 'Friday', 'Urdu', 'Sabaq 2: Tashkeel-e-Pakistan', '2026-08-09 19:24:19'),
(282, 1, '2026-09-12', 'Saturday', 'Physics', 'Chapter 14: Electromagnetism', '2026-08-09 19:24:19'),
(283, 1, '2026-09-13', 'Sunday', 'Chemistry', 'Chapter 9: Aromatic Hydrocarbons', '2026-08-09 19:24:19'),
(284, 1, '2026-09-14', 'Monday', 'Mathematics', 'Chapter 2: Differentiation (Ex 2.6 - 2.9)', '2026-08-09 19:24:19'),
(285, 1, '2026-09-15', 'Tuesday', 'English', 'Lesson 3: Boys Who Fail in College & Idioms', '2026-08-09 19:24:19'),
(286, 1, '2026-09-16', 'Wednesday', 'Pak Studies', 'Chapter 2: Initial Problems of Pakistan', '2026-08-09 19:24:19'),
(287, 1, '2026-09-17', 'Thursday', 'Physics', 'Chapter 15: Electromagnetic Induction', '2026-08-09 19:24:19'),
(288, 1, '2026-09-18', 'Friday', 'Chemistry', 'Chapter 10: Alkyl Halides', '2026-08-09 19:24:19'),
(289, 1, '2026-09-19', 'Saturday', 'Mathematics', 'Chapter 3: Integration (Ex 3.1 - 3.4)', '2026-08-09 19:24:19'),
(290, 1, '2026-09-20', 'Sunday', 'English', 'Lesson 4: End of Term & Letter Writing', '2026-08-09 19:24:19'),
(291, 1, '2026-09-21', 'Monday', 'Urdu', 'Sabaq 3: Nawab Mohsin-ul-Mulk', '2026-08-09 19:24:19'),
(292, 1, '2026-09-22', 'Tuesday', 'Physics', 'Chapter 16: Alternating Current', '2026-08-09 19:24:19'),
(293, 1, '2026-09-23', 'Wednesday', 'Chemistry', 'Chapter 11: Alcohols, Phenols and Ethers', '2026-08-09 19:24:19'),
(294, 1, '2026-09-24', 'Thursday', 'Mathematics', 'Chapter 3: Integration (Ex 3.5 - 3.8)', '2026-08-09 19:24:19'),
(295, 1, '2026-09-25', 'Friday', 'English', 'Lesson 5: On Destroying Books', '2026-08-09 19:24:19'),
(296, 1, '2026-09-26', 'Saturday', 'Pak Studies', 'Chapter 3: Location and Geography of Pakistan', '2026-08-09 19:24:19'),
(297, 1, '2026-09-27', 'Sunday', 'Physics', 'Chapter 17: Physics of Solids', '2026-08-09 19:24:19'),
(298, 1, '2026-09-28', 'Monday', 'Chemistry', 'Chapter 12: Aldehydes and Ketones', '2026-08-09 19:24:19'),
(299, 1, '2026-09-29', 'Tuesday', 'Mathematics', 'Chapter 4: Introduction to Analytic Geometry', '2026-08-09 19:24:19'),
(300, 1, '2026-09-30', 'Wednesday', 'English', 'Hero 1: First Year at Harrow & Translation', '2026-08-09 19:24:19');

-- --------------------------------------------------------

--
-- Table structure for table `timetable`
--

CREATE TABLE `timetable` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `faculty_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `timetable`
--

INSERT INTO `timetable` (`id`, `section_id`, `subject_id`, `faculty_id`, `day_of_week`, `start_time`, `end_time`, `room`, `created_at`) VALUES
(1, 3, 4, 1, 'Monday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 16:06:18'),
(2, 3, 4, 1, 'Tuesday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 16:06:18'),
(3, 3, 4, 1, 'Wednesday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 16:06:18'),
(4, 3, 4, 1, 'Thursday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 16:06:18'),
(5, 3, 4, 1, 'Friday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 16:06:18'),
(6, 3, 4, 1, 'Saturday', '09:30:00', '10:15:00', 'Lab 1', '2026-08-09 16:06:18'),
(7, 1, 1, 1, 'Monday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 19:04:01'),
(8, 1, 2, 1, 'Monday', '08:45:00', '09:30:00', 'Room 101', '2026-08-09 19:04:01'),
(9, 1, 3, 1, 'Monday', '09:30:00', '10:15:00', 'Room 101', '2026-08-09 19:04:01'),
(10, 1, 6, 1, 'Monday', '10:45:00', '11:30:00', 'Room 101', '2026-08-09 19:04:01'),
(11, 1, 7, 1, 'Monday', '11:30:00', '12:15:00', 'Room 101', '2026-08-09 19:04:01'),
(12, 1, 9, 1, 'Monday', '12:15:00', '13:00:00', 'Room 101', '2026-08-09 19:04:01'),
(13, 1, 3, 1, 'Tuesday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 19:04:01'),
(14, 1, 1, 1, 'Tuesday', '08:45:00', '09:30:00', 'Room 101', '2026-08-09 19:04:01'),
(15, 1, 2, 1, 'Tuesday', '09:30:00', '10:15:00', 'Room 101', '2026-08-09 19:04:01'),
(16, 1, 6, 1, 'Tuesday', '10:45:00', '11:30:00', 'Room 101', '2026-08-09 19:04:01'),
(17, 1, 13, 1, 'Tuesday', '11:30:00', '12:15:00', 'Room 101', '2026-08-09 19:04:01'),
(18, 1, 14, 1, 'Tuesday', '12:15:00', '13:00:00', 'Room 101', '2026-08-09 19:04:01'),
(19, 1, 3, 1, 'Wednesday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 19:04:01'),
(20, 1, 1, 1, 'Wednesday', '08:45:00', '09:30:00', 'Room 101', '2026-08-09 19:04:01'),
(21, 1, 2, 1, 'Wednesday', '09:30:00', '10:15:00', 'Room 101', '2026-08-09 19:04:01'),
(22, 1, 6, 1, 'Wednesday', '10:45:00', '11:30:00', 'Room 101', '2026-08-09 19:04:01'),
(23, 1, 7, 1, 'Wednesday', '11:30:00', '12:15:00', 'Room 101', '2026-08-09 19:04:01'),
(24, 1, 9, 1, 'Wednesday', '12:15:00', '13:00:00', 'Room 101', '2026-08-09 19:04:01'),
(25, 1, 1, 1, 'Thursday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 19:04:01'),
(26, 1, 2, 1, 'Thursday', '08:45:00', '09:30:00', 'Room 101', '2026-08-09 19:04:01'),
(27, 1, 3, 1, 'Thursday', '09:30:00', '10:15:00', 'Room 101', '2026-08-09 19:04:01'),
(28, 1, 6, 1, 'Thursday', '10:45:00', '11:30:00', 'Room 101', '2026-08-09 19:04:01'),
(29, 1, 7, 1, 'Thursday', '11:30:00', '12:15:00', 'Room 101', '2026-08-09 19:04:01'),
(30, 1, 15, 1, 'Thursday', '12:15:00', '13:00:00', 'Room 101', '2026-08-09 19:04:01'),
(31, 1, 1, 1, 'Friday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 19:04:01'),
(32, 1, 2, 1, 'Friday', '08:45:00', '09:30:00', 'Room 101', '2026-08-09 19:04:01'),
(33, 1, 3, 1, 'Friday', '09:30:00', '10:15:00', 'Room 101', '2026-08-09 19:04:01'),
(34, 1, 6, 1, 'Friday', '10:45:00', '11:30:00', 'Room 101', '2026-08-09 19:04:01'),
(35, 1, 7, 1, 'Friday', '11:30:00', '12:15:00', 'Room 101', '2026-08-09 19:04:01'),
(36, 1, 9, 1, 'Friday', '12:15:00', '13:00:00', 'Room 101', '2026-08-09 19:04:01'),
(37, 1, 1, 1, 'Saturday', '08:00:00', '08:45:00', 'Room 101', '2026-08-09 19:04:01'),
(38, 1, 2, 1, 'Saturday', '08:45:00', '09:30:00', 'Room 101', '2026-08-09 19:04:01'),
(39, 1, 3, 1, 'Saturday', '09:30:00', '10:15:00', 'Room 101', '2026-08-09 19:04:01'),
(40, 1, 6, 1, 'Saturday', '10:45:00', '11:30:00', 'Room 101', '2026-08-09 19:04:01'),
(41, 1, 7, 1, 'Saturday', '11:30:00', '12:15:00', 'Room 101', '2026-08-09 19:04:01'),
(42, 1, 9, 1, 'Saturday', '12:15:00', '13:00:00', 'Room 101', '2026-08-09 19:04:01');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `role` enum('admin','faculty','student','parent') NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role`, `is_admin`, `email`, `password_hash`, `full_name`, `phone`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'admin', 1, 'admin@horizon.edu.pk', '$2y$10$oC26pUWTCB2ma.Oo5y6qDuiL9Y2duAPmSCNQojnq.DVBZGJdGbVhe', 'College Admin', '0300-0000000', 1, '2026-08-09 15:41:01', '2026-08-09 15:48:24'),
(16, 'faculty', 0, 'test.prof@faculty.horizon.edu.pk', '$2y$10$Ou.bKAXLLmARYKccjBPTj.AS/bKm7P0srldh2ih7mnDK5zGSt9.S2', 'Dr. Test Professor', '0300-1234567', 1, '2026-08-09 15:56:32', '2026-08-10 00:59:20'),
(17, 'student', 0, 'test.student1@horizon.edu.pk', '$2y$10$6Ri9cjzl2m5em2xAmPqvD.vI7f6OfZtp6QFy4jUL18Hn.aInoBi8q', 'Test Student One', '0311-9988776', 1, '2026-08-09 15:56:32', '2026-08-09 22:51:58'),
(18, 'student', 0, 'ali.raza@horizon.edu.pk', '$2y$10$6Ri9cjzl2m5em2xAmPqvD.vI7f6OfZtp6QFy4jUL18Hn.aInoBi8q', 'Ali Raza', '0300-1234567', 1, '2026-08-09 22:51:58', '2026-08-09 22:51:58'),
(19, 'student', 0, 'fatima.noor@horizon.edu.pk', '$2y$10$6Ri9cjzl2m5em2xAmPqvD.vI7f6OfZtp6QFy4jUL18Hn.aInoBi8q', 'Fatima Noor', '0321-7654321', 1, '2026-08-09 22:51:58', '2026-08-09 22:51:58'),
(20, 'parent', 0, 'tariq.parent@horizon.edu.pk', '$2y$10$5yBZa9lEDZnKtgd/rRfETOJn6uJPzBaTAsDTRCZjCjs4bmiSRC9ym', 'Mr. Tariq Student (Parent)', '0300-9876543', 1, '2026-08-10 00:59:20', '2026-08-10 00:59:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_act_faculty` (`faculty_supervisor_id`),
  ADD KEY `fk_act_section` (`target_section_id`),
  ADD KEY `fk_act_group` (`target_group_id`);

--
-- Indexes for table `admission_applications`
--
ALTER TABLE `admission_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_adm_group` (`group_id`);

--
-- Indexes for table `admission_deadlines`
--
ALTER TABLE `admission_deadlines`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admission_seats`
--
ALTER TABLE `admission_seats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `group_id` (`group_id`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_asgn_section` (`section_id`),
  ADD KEY `fk_asgn_subject` (`subject_id`),
  ADD KEY `fk_asgn_faculty` (`faculty_id`);

--
-- Indexes for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_asgn_sub` (`assignment_id`,`student_id`),
  ADD KEY `fk_sub_student` (`student_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_attendance_day` (`student_id`,`attendance_date`),
  ADD KEY `fk_att_faculty` (`marked_by`),
  ADD KEY `idx_attendance_date` (`attendance_date`),
  ADD KEY `idx_attendance_section` (`section_id`,`attendance_date`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_events_user` (`created_by`),
  ADD KEY `idx_events_date` (`event_date`);

--
-- Indexes for table `exam_datesheet`
--
ALTER TABLE `exam_datesheet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `faculty`
--
ALTER TABLE `faculty`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `faculty_notices`
--
ALTER TABLE `faculty_notices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_fn_faculty` (`faculty_id`),
  ADD KEY `fk_fn_section` (`section_id`);

--
-- Indexes for table `faculty_sections`
--
ALTER TABLE `faculty_sections`
  ADD PRIMARY KEY (`faculty_id`,`section_id`,`subject_id`),
  ADD KEY `fk_fsec_section` (`section_id`),
  ADD KEY `fk_fsec_subject` (`subject_id`);

--
-- Indexes for table `faculty_subjects`
--
ALTER TABLE `faculty_subjects`
  ADD PRIMARY KEY (`faculty_id`,`subject_id`),
  ADD KEY `fk_fs_subject` (`subject_id`);

--
-- Indexes for table `groups_lookup`
--
ALTER TABLE `groups_lookup`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_lr_faculty` (`faculty_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_msg_faculty` (`faculty_id`),
  ADD KEY `fk_msg_student` (`student_id`),
  ADD KEY `idx_messages_thread` (`parent_id`,`faculty_id`,`student_id`,`sent_at`);

--
-- Indexes for table `parents`
--
ALTER TABLE `parents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `cnic` (`cnic`);

--
-- Indexes for table `parent_student`
--
ALTER TABLE `parent_student`
  ADD PRIMARY KEY (`parent_id`,`student_id`),
  ADD KEY `fk_ps_student` (`student_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pr_email_otp` (`email`,`otp`);

--
-- Indexes for table `scheme_of_studies`
--
ALTER TABLE `scheme_of_studies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sos_section` (`section_id`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sections_group` (`group_id`),
  ADD KEY `fk_sections_teacher` (`teacher_id`);

--
-- Indexes for table `section_subjects`
--
ALTER TABLE `section_subjects`
  ADD PRIMARY KEY (`section_id`,`subject_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roll_no` (`roll_no`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `idx_students_section` (`section_id`);

--
-- Indexes for table `student_fees`
--
ALTER TABLE `student_fees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sf_student` (`student_id`);

--
-- Indexes for table `student_notifications`
--
ALTER TABLE `student_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_notif_student` (`student_id`);

--
-- Indexes for table `study_materials`
--
ALTER TABLE `study_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_mat_section` (`section_id`),
  ADD KEY `fk_mat_subject` (`subject_id`),
  ADD KEY `fk_mat_faculty` (`faculty_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `syllabus_progress`
--
ALTER TABLE `syllabus_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_syl_section` (`section_id`),
  ADD KEY `fk_syl_subject` (`subject_id`),
  ADD KEY `fk_syl_faculty` (`updated_by`);

--
-- Indexes for table `tests`
--
ALTER TABLE `tests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_tests_section` (`section_id`),
  ADD KEY `fk_tests_subject` (`subject_id`),
  ADD KEY `fk_tests_faculty` (`created_by`),
  ADD KEY `idx_tests_date` (`test_date`);

--
-- Indexes for table `test_results`
--
ALTER TABLE `test_results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_result` (`test_id`,`student_id`),
  ADD KEY `fk_tr_student` (`student_id`);

--
-- Indexes for table `test_schedule`
--
ALTER TABLE `test_schedule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ts_section` (`section_id`);

--
-- Indexes for table `timetable`
--
ALTER TABLE `timetable`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_tt_section` (`section_id`),
  ADD KEY `fk_tt_subject` (`subject_id`),
  ADD KEY `fk_tt_faculty` (`faculty_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admission_applications`
--
ALTER TABLE `admission_applications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admission_deadlines`
--
ALTER TABLE `admission_deadlines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `admission_seats`
--
ALTER TABLE `admission_seats`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=239;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `exam_datesheet`
--
ALTER TABLE `exam_datesheet`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `faculty`
--
ALTER TABLE `faculty`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `faculty_notices`
--
ALTER TABLE `faculty_notices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `groups_lookup`
--
ALTER TABLE `groups_lookup`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `parents`
--
ALTER TABLE `parents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `scheme_of_studies`
--
ALTER TABLE `scheme_of_studies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=571;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `student_fees`
--
ALTER TABLE `student_fees`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_notifications`
--
ALTER TABLE `student_notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `study_materials`
--
ALTER TABLE `study_materials`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `syllabus_progress`
--
ALTER TABLE `syllabus_progress`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tests`
--
ALTER TABLE `tests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test_results`
--
ALTER TABLE `test_results`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test_schedule`
--
ALTER TABLE `test_schedule`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=301;

--
-- AUTO_INCREMENT for table `timetable`
--
ALTER TABLE `timetable`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=151;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `fk_act_faculty` FOREIGN KEY (`faculty_supervisor_id`) REFERENCES `faculty` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_act_group` FOREIGN KEY (`target_group_id`) REFERENCES `groups_lookup` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_act_section` FOREIGN KEY (`target_section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `admission_applications`
--
ALTER TABLE `admission_applications`
  ADD CONSTRAINT `fk_adm_group` FOREIGN KEY (`group_id`) REFERENCES `groups_lookup` (`id`);

--
-- Constraints for table `admission_seats`
--
ALTER TABLE `admission_seats`
  ADD CONSTRAINT `fk_seats_group` FOREIGN KEY (`group_id`) REFERENCES `groups_lookup` (`id`);

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `fk_asgn_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_asgn_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_asgn_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD CONSTRAINT `fk_sub_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sub_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_att_faculty` FOREIGN KEY (`marked_by`) REFERENCES `faculty` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_att_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `fk_events_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `exam_datesheet`
--
ALTER TABLE `exam_datesheet`
  ADD CONSTRAINT `exam_datesheet_ibfk_1` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `faculty`
--
ALTER TABLE `faculty`
  ADD CONSTRAINT `fk_faculty_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `faculty_notices`
--
ALTER TABLE `faculty_notices`
  ADD CONSTRAINT `fk_fn_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fn_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `faculty_sections`
--
ALTER TABLE `faculty_sections`
  ADD CONSTRAINT `fk_fsec_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fsec_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fsec_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `faculty_subjects`
--
ALTER TABLE `faculty_subjects`
  ADD CONSTRAINT `fk_fs_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fs_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `fk_lr_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_msg_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msg_parent` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msg_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `parents`
--
ALTER TABLE `parents`
  ADD CONSTRAINT `fk_parents_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `parent_student`
--
ALTER TABLE `parent_student`
  ADD CONSTRAINT `fk_ps_parent` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ps_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `scheme_of_studies`
--
ALTER TABLE `scheme_of_studies`
  ADD CONSTRAINT `fk_sos_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `fk_sections_group` FOREIGN KEY (`group_id`) REFERENCES `groups_lookup` (`id`),
  ADD CONSTRAINT `fk_sections_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `faculty` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `section_subjects`
--
ALTER TABLE `section_subjects`
  ADD CONSTRAINT `section_subjects_ibfk_1` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `section_subjects_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `student_fees`
--
ALTER TABLE `student_fees`
  ADD CONSTRAINT `fk_sf_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_notifications`
--
ALTER TABLE `student_notifications`
  ADD CONSTRAINT `fk_notif_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `study_materials`
--
ALTER TABLE `study_materials`
  ADD CONSTRAINT `fk_mat_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mat_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mat_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `syllabus_progress`
--
ALTER TABLE `syllabus_progress`
  ADD CONSTRAINT `fk_syl_faculty` FOREIGN KEY (`updated_by`) REFERENCES `faculty` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_syl_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_syl_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tests`
--
ALTER TABLE `tests`
  ADD CONSTRAINT `fk_tests_faculty` FOREIGN KEY (`created_by`) REFERENCES `faculty` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_tests_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tests_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `test_results`
--
ALTER TABLE `test_results`
  ADD CONSTRAINT `fk_tr_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tr_test` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `test_schedule`
--
ALTER TABLE `test_schedule`
  ADD CONSTRAINT `fk_ts_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `timetable`
--
ALTER TABLE `timetable`
  ADD CONSTRAINT `fk_tt_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tt_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tt_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
