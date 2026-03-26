-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Mar 26, 2026 at 03:26 PM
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
-- Database: `attendance_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `session_id` int(11) DEFAULT NULL,
  `date` date NOT NULL,
  `time` time DEFAULT '00:00:00',
  `status` enum('present','absent') NOT NULL,
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `session_id`, `date`, `time`, `status`, `marked_at`) VALUES
(1, 1, NULL, '2026-03-09', '18:18:09', 'present', '2026-03-09 15:18:09'),
(2, 7, NULL, '2026-03-09', '18:18:10', 'present', '2026-03-09 15:18:10'),
(3, 8, NULL, '2026-03-09', '18:18:10', 'absent', '2026-03-09 15:18:10'),
(7, 1, NULL, '2026-03-10', '12:37:31', 'present', '2026-03-10 09:37:31'),
(9, 1, NULL, '2026-03-11', '23:03:04', 'present', '2026-03-11 20:03:04'),
(10, 8, NULL, '2026-03-11', '23:03:04', 'absent', '2026-03-11 20:03:04'),
(13, 1, 1, '2026-03-12', '11:18:52', 'present', '2026-03-12 08:18:52'),
(16, 16, 2, '2026-03-18', '08:17:23', 'present', '2026-03-18 05:17:23'),
(19, 9, 3, '2026-03-18', '11:25:16', 'present', '2026-03-18 08:25:16'),
(20, 1, 3, '2026-03-18', '11:25:16', 'present', '2026-03-18 08:25:16'),
(21, 20, 3, '2026-03-18', '11:25:16', 'present', '2026-03-18 08:25:16'),
(22, 17, 3, '2026-03-18', '11:25:16', 'present', '2026-03-18 08:25:16'),
(23, 12, 3, '2026-03-18', '11:25:16', 'present', '2026-03-18 08:25:16'),
(59, 9, 8, '2026-03-22', '13:17:21', 'absent', '2026-03-22 10:17:21'),
(60, 20, 8, '2026-03-22', '13:17:21', 'present', '2026-03-22 10:17:21'),
(61, 17, 8, '2026-03-22', '13:17:21', 'absent', '2026-03-22 10:17:21'),
(62, 12, 8, '2026-03-22', '13:17:21', 'absent', '2026-03-22 10:17:21');

-- --------------------------------------------------------

--
-- Table structure for table `class_sessions`
--

CREATE TABLE `class_sessions` (
  `session_id` int(11) NOT NULL,
  `course_unit_id` int(11) NOT NULL,
  `instructor_id` int(11) DEFAULT NULL,
  `session_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `topic` varchar(255) DEFAULT NULL,
  `room` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_sessions`
--

INSERT INTO `class_sessions` (`session_id`, `course_unit_id`, `instructor_id`, `session_date`, `start_time`, `end_time`, `topic`, `room`, `created_at`) VALUES
(1, 1, 2, '2026-03-17', '08:00:00', '04:00:00', 'Writing proposal', 'Library', '2026-03-11 21:00:43'),
(2, 3, NULL, '2026-03-20', '08:00:00', '10:00:00', 'Letter writing', 'R006', '2026-03-18 05:07:33'),
(3, 5, 3, '2026-03-18', '08:00:00', '10:00:00', 'Tree Diagrams', 'Library', '2026-03-18 05:34:07'),
(4, 4, 3, '2026-03-18', '02:00:00', '04:00:00', 'PHP Language', 'Library', '2026-03-18 06:11:29'),
(5, 6, 2, '2026-03-18', '08:00:00', '10:00:00', 'Project Proposal Documentation', 'Computer Lab', '2026-03-18 06:50:04'),
(6, 7, 2, '2026-03-23', '08:00:00', '10:00:00', 'Theory', 'CR 04', '2026-03-22 10:02:35'),
(7, 5, 3, '2026-03-22', '13:09:00', '13:10:00', 'structures', '', '2026-03-22 10:08:32'),
(8, 4, 3, '2026-03-22', '13:14:00', '13:15:00', '', 'Lab', '2026-03-22 10:13:34');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `course_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) NOT NULL,
  `department_id` int(11) NOT NULL,
  `duration_years` int(11) DEFAULT 4,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`course_id`, `name`, `code`, `department_id`, `duration_years`, `description`, `created_at`) VALUES
(1, 'National Diploma in Information Technology', 'NDIT', 1, 2, NULL, '2026-03-11 20:54:15'),
(2, 'National Diploma in Civil Engineering', 'NDCE', 4, 2, NULL, '2026-03-12 16:32:18'),
(3, 'National Diploma in Electrical Engineering', 'NDEE', 3, 2, NULL, '2026-03-12 16:32:18'),
(4, 'National Certificate in Information Communication Technology', 'NCICT', 1, 2, '', '2026-03-18 05:03:20'),
(5, 'Diploma in Chinese Language and Culture', 'DCLC', 2, 2, '', '2026-03-18 05:27:01');

-- --------------------------------------------------------

--
-- Table structure for table `coursework`
--

CREATE TABLE `coursework` (
  `coursework_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `course_unit_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `due_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coursework`
--

INSERT INTO `coursework` (`coursework_id`, `instructor_id`, `course_id`, `course_unit_id`, `title`, `description`, `file_path`, `due_date`, `created_at`) VALUES
(1, 3, 1, 4, 'Test', '', 'uploads/coursework/cwork_69bec5ded3fbd.docx', '2026-03-23', '2026-03-21 16:22:54');

-- --------------------------------------------------------

--
-- Table structure for table `course_units`
--

CREATE TABLE `course_units` (
  `course_unit_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) NOT NULL,
  `course_id` int(11) NOT NULL,
  `credits` int(11) DEFAULT 3,
  `semester` int(11) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_units`
--

INSERT INTO `course_units` (`course_unit_id`, `name`, `code`, `course_id`, `credits`, `semester`, `year`, `description`, `created_at`) VALUES
(1, 'Final Project', 'TDIT224', 1, 4, 2, 2, 'Individual project', '2026-03-11 20:56:14'),
(2, 'Site Organization & Management', 'DTCE223', 2, 3, 2, 2, NULL, '2026-03-12 16:37:19'),
(3, 'Basic Communication Skills', 'BCCS112', 4, 3, 1, 1, '', '2026-03-18 05:04:24'),
(4, 'Web-Based Application Development', 'TDIT222', 1, 3, 2, 3, 'Web Development', '2026-03-18 05:12:58'),
(5, 'Programming Algorithms & Data Structures', 'TDIT124', 1, 3, 2, 1, '', '2026-03-18 05:28:53'),
(6, 'Website Design and Development', 'NCITM212', 4, 3, 1, 2, '', '2026-03-18 06:47:33'),
(7, 'Computer Repair and Maintenace', 'TDIT221', 1, 3, 2, 3, '', '2026-03-18 08:16:58'),
(8, 'Entrepreneurship', 'TDCH222', 1, 4, 2, 3, '', '2026-03-18 08:18:17'),
(9, 'Ethics in Computing', 'TDIT223', 1, 3, 2, 3, '', '2026-03-18 08:19:31'),
(10, 'Kiswahili', 'TDCH221', 1, 4, 2, 3, '', '2026-03-18 08:20:33');

-- --------------------------------------------------------

--
-- Table structure for table `course_unit_instructors`
--

CREATE TABLE `course_unit_instructors` (
  `course_unit_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_unit_instructors`
--

INSERT INTO `course_unit_instructors` (`course_unit_id`, `instructor_id`) VALUES
(3, 10),
(5, 3),
(6, 2);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `department_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`department_id`, `name`, `code`, `description`, `created_at`) VALUES
(1, 'Information Technology', 'IT', NULL, '2026-03-10 01:26:00'),
(2, 'Chinese Language', 'CL', NULL, '2026-03-10 01:26:00'),
(3, 'Electrical Engineering', 'EC', NULL, '2026-03-10 01:27:28'),
(4, 'Civil Engineering', 'CE', NULL, '2026-03-10 01:27:28'),
(5, 'Mechanical Engineering', 'ME', NULL, '2026-03-10 01:28:38'),
(6, 'Fashion & Design', 'FD', NULL, '2026-03-10 01:28:38'),
(7, 'Hotel & Catering', 'HC', NULL, '2026-03-10 01:29:16');

-- --------------------------------------------------------

--
-- Table structure for table `instructors`
--

CREATE TABLE `instructors` (
  `instructor_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `email` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `instructors`
--

INSERT INTO `instructors` (`instructor_id`, `name`, `email`, `phone`, `department_id`, `hire_date`, `created_at`, `user_id`) VALUES
(2, 'Ziraye Hassan', 'ziraye@outlook.com', '0761735463', 1, '2018-03-08', '2026-03-13 12:01:53', 5),
(3, 'Kasula Hassan', 'kasule@example.com', '', 1, '2023-01-18', '2026-03-17 14:41:06', 11),
(10, 'Diana Mulindwa', 'dianam@gmail.com', '070663227664', 7, '2023-01-18', '2026-03-18 06:04:33', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `used`, `created_at`) VALUES
(1, 15, '2323f058df7db0e6cd973006bf2053be48523901760cc3235f5066195762c49f', '2026-03-22 14:10:46', 1, '2026-03-21 13:10:46'),
(4, 2, '8988ec82a319df51a60f760a23d4df3d5d609027581f7ec64b3d0b2831756f6a', '2026-03-22 14:44:26', 0, '2026-03-21 13:44:26'),
(11, 7, '039dbcbd7c8cfe18ab333e3902e22cb46ca5d93300debc36dea9abf523b1b9b8', '2026-03-22 16:13:04', 0, '2026-03-21 15:13:04'),
(14, 16, '4256b9f053b887fdf5ff4a3547ac42f8c2ce87e47c908d75c20081f17e846ba3', '2026-03-22 16:49:32', 0, '2026-03-21 15:49:32');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `students_id` varchar(50) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `roll_number` varchar(50) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `year` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `class` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `students_id`, `fullname`, `roll_number`, `department_id`, `year`, `email`, `phone`, `class`, `created_at`, `user_id`) VALUES
(8, 'STU20260311202222', 'Pedo David', '2024/CE/102', 4, '3', 'pedodavid@gmail.com', '0786564567', NULL, '2026-03-11 19:22:22', 4),
(9, 'STU20260311231844', 'Bullon Dismas Lomongin', '2024/IT/110', 1, '3', 'bullondismas7@gmail.com', '0785465345', 'Day', '2026-03-11 22:18:44', 2),
(11, 'STU20260312142452593', 'Lokeris Michael', '2024/CL/192', 2, '3', 'michaellokeris69@gmail.com', '0781265237', '1', '2026-03-12 13:24:52', NULL),
(12, 'STU20260312143837907', 'Were Scholarstica', '2024/IT/012', 1, '3', 'werescholarstica@gmail.com', '0765342633', '3', '2026-03-12 13:38:37', 6),
(13, 'STU20260312174144163', 'Okello Jonathan', '2024/CE/210', 4, '3', 'okellojonathan@gmail.com', '0770890993', '2', '2026-03-12 16:41:44', NULL),
(16, 'STU20260317111703963', 'Katusabe Ireen', 'TEMP8', 1, '1', 'katusabeiryn03@gmail.com', '0782560049', '2', '2026-03-17 10:17:03', 8),
(17, 'STU20260317112518719', 'Nakasagga Faridah', 'TEMP9', 1, '3', 'faridahnaks63@gmail.com', '0758962660', '2', '2026-03-17 10:25:18', 9),
(18, 'STU20260317153626344', 'Angura Ronald', 'TEMP10', 2, '3', '', '', '', '2026-03-17 14:36:26', 10),
(19, 'STU20260318073501963', 'namono peace angel', 'TEMP13', 1, '2', 'peaceangel307@gmail.com', '0745243746', '2 grade', '2026-03-18 06:35:01', 13),
(20, 'STU20260318080656706', 'Lodum Emmanuel', 'TEMP14', 1, '3', 'lodumemmanuel2@gmail.com', '0786046288', 'Day', '2026-03-18 07:06:56', 14),
(21, 'STU20260321085643213', 'Longora Samuel Iyootum', 'TEMP15', NULL, '1', NULL, NULL, NULL, '2026-03-21 07:56:43', 15),
(22, 'STU20260321090609339', 'Nangiro King Manasseh', 'TEMP16', NULL, '1', NULL, NULL, NULL, '2026-03-21 08:06:09', 16),
(23, 'STU20260321091118676', 'Longora Samuel Iyootum', 'TEMP17', 1, '2', 'longorasamueliyootum@gmail.com', '0763585108', 'Day', '2026-03-21 08:11:18', 17),
(24, 'STU20260321162355491', 'MIREMBE MARIA CYNYHIA', 'TEMP18', NULL, '1', NULL, NULL, NULL, '2026-03-21 15:23:55', 18);

-- --------------------------------------------------------

--
-- Table structure for table `student_course_enrollment`
--

CREATE TABLE `student_course_enrollment` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `enrollment_date` date NOT NULL,
  `status` enum('active','completed','dropped') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_course_enrollment`
--

INSERT INTO `student_course_enrollment` (`id`, `student_id`, `course_id`, `enrollment_date`, `status`) VALUES
(1, 7, 3, '2024-08-28', 'active'),
(2, 1, 1, '2026-03-12', 'active'),
(3, 2, 1, '2026-03-12', 'active'),
(4, 3, 1, '2026-03-12', 'active'),
(6, 16, 4, '2026-03-18', 'active'),
(7, 17, 1, '2026-03-18', 'active'),
(8, 9, 1, '2026-03-18', 'active'),
(9, 12, 1, '2026-03-18', 'active'),
(10, 8, 2, '2026-03-18', 'active'),
(11, 13, 2, '2026-03-18', 'active'),
(12, 11, 5, '2026-03-18', 'active'),
(13, 18, 5, '2026-03-18', 'active'),
(14, 19, 4, '2026-03-18', 'active'),
(15, 20, 1, '2026-03-18', 'active'),
(16, 23, 4, '2026-03-21', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

CREATE TABLE `submissions` (
  `submission_id` int(11) NOT NULL,
  `coursework_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `marks` int(11) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `marked_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `submissions`
--

INSERT INTO `submissions` (`submission_id`, `coursework_id`, `student_id`, `file_path`, `submitted_at`, `marks`, `feedback`, `marked_at`) VALUES
(1, 1, 20, 'uploads/submissions/sub_20_69bec69a92946.pdf', '2026-03-21 16:26:02', 80, '', '2026-03-21 17:09:50');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(25) NOT NULL,
  `fullname` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `face_image` varchar(55) DEFAULT NULL,
  `role` enum('admin','student','instructor') NOT NULL DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `fullname`, `email`, `password`, `face_image`, `role`, `created_at`) VALUES
(1, 'admin', 'Humble Emma', 'learntechnow256@gmail.com', '$2y$10$JUTRsMvybSkxaCEI/vLzIew1nbjGao/ARpfENGzuxX6pNsBNIrP4O', 'uploads/faces/face_69af5ddb905f01.19896703.jpg', 'admin', '2026-03-09 23:55:07'),
(2, 'blonscy', 'Bullon Dismas Lomongin', NULL, '$2y$10$t/xAOT7R9ziO/IKnlzjJQuA1Q7vvaXmKUnTx8GcEHFwyh9Hk9GmJ2', 'uploads/faces/face_69afba8de4ad51.75975544.jpg', 'student', '2026-03-10 06:30:38'),
(3, 'cynthia', 'Chemutai Cynthia', NULL, '$2y$10$KJzJ9VFjQCf3xjwAChcBm.N.hLgjo4HH/P3S1T6TayCG3sCH.3dGe', 'uploads/faces/face_69afbbfcd09346.42688661.jpg', 'student', '2026-03-10 06:36:44'),
(4, 'dawei', 'Pedo David', NULL, '$2y$10$xIL5Edi6N7QYJHhaXWrCReQDpWGc/Anrtudnc9GWcss.7U0JXg9sS', 'uploads/faces/face_69afbf3820ef91.66865699.jpg', 'student', '2026-03-10 06:50:32'),
(5, 'ziraye', 'Ziraye Hassan', NULL, '$2y$10$IXbwXI/P4VwGWurcL4a/Meoz54pqlKDf11P5u94EfP5kdapBMQDgu', 'uploads/faces/face_69b3fcad74c296.20813080.jpg', 'instructor', '2026-03-13 12:01:53'),
(6, 'were', 'Were Scholastica', NULL, '$2y$10$i6/0UHCUcK7oQ/qqaG1XHOe5NDSlYobfrXSNCBxXIXeOHUlR0jZ/.', 'uploads/faces/face_69b90b79871c40.35829131.jpg', 'student', '2026-03-17 08:06:17'),
(7, 'abaaahorobert', 'ABAAHO ROBERT', 'abahoorobert@gmail.com', '$2y$10$kbScaOWOGnGtwFk5KReTU.ZPwIqHgEcvlVSMyWPuCShDAUhphSDZ.', 'uploads/faces/face_69b926605c27c6.68791221.jpg', 'student', '2026-03-17 10:01:04'),
(8, 'AKKY', 'Katusabe Ireen', NULL, '$2y$10$l0rr6mymkcMqICt4yiXpoO4IebRV7q6aftx9eW2eGywyia3ka1E1y', 'uploads/faces/face_69b92a1f21da16.03343648.jpg', 'student', '2026-03-17 10:17:03'),
(9, 'praise', 'Nakasagga Faridah', NULL, '$2y$10$7.r54x2vGnEK/tpf2c4sdOFFp8Rv9zHA33yWSzGhCWgG3ovoYihTe', 'uploads/faces/face_69b92c0defcfd2.41741960.jpg', 'student', '2026-03-17 10:25:18'),
(10, 'ailang', 'Angura Ronald', NULL, '$2y$10$1oI/becVhNIruk29Pcwc1.dQiCtfaetIsPPxypYZ3QApxra1', 'uploads/faces/face_69b966ea349a89.27151560.jpg', 'student', '2026-03-17 14:36:26'),
(11, 'kasule', 'Kasula Hassan', NULL, '$2y$10$3m/djnktinoYeTJp/AaGH.TOUtsjVYrKBB.PoaD3OrdOqR2jOmFnK', 'uploads/faces/face_69b96802900775.46941199.jpg', 'instructor', '2026-03-17 14:41:06'),
(12, 'diana', 'Diana', NULL, '$2y$10$Q5yL3ayXI1Z0eAK43ygDkOCuQLdsH/Xu4YY7Kjy53gESBc1aPhj3W', 'uploads/faces/face_69ba3b4bb22df5.61643788.jpg', 'instructor', '2026-03-18 05:42:35'),
(13, 'angel', 'namono peace angel', NULL, '$2y$10$KGzmPo36nefvFLgJirwzs.qEh1sqcv7me49kLnSnV6qE8JBgectqK', 'uploads/faces/face_69ba47959fcaf8.38925928.jpg', 'student', '2026-03-18 06:35:01'),
(14, 'hemma', 'Lodum Emmanuel', NULL, '$2y$10$i38WsdFVuJg0TSmSV8OebuUz/tPbe/Oi41ZxUWE/ISwHiXBknk9Z.', 'uploads/faces/face_69ba4f10a05dd6.44049984.jpg', 'student', '2026-03-18 07:06:56'),
(15, 'Sammy', 'Longora Samuel Iyootum', 'iyootumsamuellongora@gmail.com', '$2y$10$nR.vKd1mIuRVO0CTm0MZZ.ozN4OcwQQ8IVekVZltY1mhjQiLBJQsS', 'uploads/faces/face_69be4f3b657735.16180351.jpg', 'student', '2026-03-21 07:56:43'),
(16, 'king', 'Nangiro King Manasseh', 'lodumemmanuel2@gmail.com', '$2y$10$6OFOkUaCDKUvYYQQ13i6CeWoR4LaOLjI1HUGZAKmavQVqObzF6qOS', 'uploads/faces/face_69be5170cbacd7.06927834.jpg', 'student', '2026-03-21 08:06:08'),
(17, 'Longora', 'Longora Samuel Iyootum', NULL, '$2y$10$o0oAugBC8KKEIFwId.n8UO23zeAtw9tIShLg29AtC3X7Op3HvvMZm', 'uploads/faces/face_69be52a5d15704.70467334.jpg', 'student', '2026-03-21 08:11:17'),
(18, 'maria', 'MIREMBE MARIA CYNYHIA', NULL, '$2y$10$h0xtVUymkyEi56YUgW8ORuWJcFN.hRODDxxGyFMhwNKRVAYkIXddq', 'uploads/faces/face_69beb80b07eb25.41254676.jpg', 'student', '2026-03-21 15:23:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`student_id`,`date`),
  ADD UNIQUE KEY `unique_session_student` (`session_id`,`student_id`),
  ADD UNIQUE KEY `unique_student_session` (`student_id`,`session_id`),
  ADD KEY `session_id` (`session_id`);

--
-- Indexes for table `class_sessions`
--
ALTER TABLE `class_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `fk_session_unit` (`course_unit_id`),
  ADD KEY `fk_session_instructor` (`instructor_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`course_id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `fk_courses_department` (`department_id`);

--
-- Indexes for table `coursework`
--
ALTER TABLE `coursework`
  ADD PRIMARY KEY (`coursework_id`),
  ADD KEY `instructor_id` (`instructor_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `course_unit_id` (`course_unit_id`);

--
-- Indexes for table `course_units`
--
ALTER TABLE `course_units`
  ADD PRIMARY KEY (`course_unit_id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `fk_units_course` (`course_id`);

--
-- Indexes for table `course_unit_instructors`
--
ALTER TABLE `course_unit_instructors`
  ADD PRIMARY KEY (`course_unit_id`,`instructor_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`department_id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `instructors`
--
ALTER TABLE `instructors`
  ADD PRIMARY KEY (`instructor_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_instructors_department` (`department_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `students_id` (`students_id`),
  ADD UNIQUE KEY `roll_number` (`roll_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_students_department` (`department_id`);

--
-- Indexes for table `student_course_enrollment`
--
ALTER TABLE `student_course_enrollment`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enrollment` (`student_id`,`course_id`),
  ADD UNIQUE KEY `unique_student_course` (`student_id`,`course_id`);

--
-- Indexes for table `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`submission_id`),
  ADD UNIQUE KEY `unique_submission` (`coursework_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `class_sessions`
--
ALTER TABLE `class_sessions`
  MODIFY `session_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `coursework`
--
ALTER TABLE `coursework`
  MODIFY `coursework_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `course_units`
--
ALTER TABLE `course_units`
  MODIFY `course_unit_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `department_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `instructors`
--
ALTER TABLE `instructors`
  MODIFY `instructor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `student_course_enrollment`
--
ALTER TABLE `student_course_enrollment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `submission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `class_sessions`
--
ALTER TABLE `class_sessions`
  ADD CONSTRAINT `fk_session_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`instructor_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_session_unit` FOREIGN KEY (`course_unit_id`) REFERENCES `course_units` (`course_unit_id`) ON DELETE CASCADE;

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `fk_courses_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE CASCADE;

--
-- Constraints for table `coursework`
--
ALTER TABLE `coursework`
  ADD CONSTRAINT `coursework_ibfk_1` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`instructor_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coursework_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coursework_ibfk_3` FOREIGN KEY (`course_unit_id`) REFERENCES `course_units` (`course_unit_id`) ON DELETE CASCADE;

--
-- Constraints for table `course_units`
--
ALTER TABLE `course_units`
  ADD CONSTRAINT `course_units_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_units_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;

--
-- Constraints for table `instructors`
--
ALTER TABLE `instructors`
  ADD CONSTRAINT `fk_instructors_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `instructors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `submissions`
--
ALTER TABLE `submissions`
  ADD CONSTRAINT `submissions_ibfk_1` FOREIGN KEY (`coursework_id`) REFERENCES `coursework` (`coursework_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
