-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 01, 2025 at 06:34 AM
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
-- Database: `etts_7eleven`
--

-- --------------------------------------------------------

--
-- Table structure for table `absences`
--

CREATE TABLE `absences` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `absence_date` date NOT NULL,
  `absence_type` enum('sick','vacation','personal','emergency','unpaid') NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_by` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `absences`
--

INSERT INTO `absences` (`id`, `employee_id`, `absence_date`, `absence_type`, `reason`, `status`, `approved_by`, `created_at`, `updated_at`) VALUES
(1, 'EMP002', '2025-08-03', 'sick', 'Doctor appointment', 'pending', NULL, '2025-07-31 04:36:07', '2025-07-31 04:36:07'),
(2, 'EMP003', '2025-08-04', 'vacation', 'Family vacation planned', 'pending', NULL, '2025-07-31 04:36:07', '2025-07-31 04:36:07'),
(3, 'EMP002', '2025-08-01', 'sick', 'Doctor appointment - routine checkup', 'pending', NULL, '2025-07-31 04:58:58', '2025-07-31 04:58:58');

-- --------------------------------------------------------

--
-- Table structure for table `overtime_records`
--

CREATE TABLE `overtime_records` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `date` date NOT NULL,
  `overtime_hours` decimal(4,2) NOT NULL,
  `reason` text DEFAULT NULL,
  `rate_multiplier` decimal(3,2) DEFAULT 1.50,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_by` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `overtime_records`
--

INSERT INTO `overtime_records` (`id`, `employee_id`, `date`, `overtime_hours`, `reason`, `rate_multiplier`, `status`, `approved_by`, `created_at`, `updated_at`) VALUES
(1, 'EMP002', '2025-08-01', 2.50, 'Covered for sick colleague', 1.50, 'pending', NULL, '2025-07-31 04:36:07', '2025-07-31 04:36:07'),
(2, 'EMP003', '2025-08-02', 1.00, 'Project deadline', 1.50, 'approved', 'EMP001', '2025-07-31 04:36:07', '2025-07-31 04:39:15');

-- --------------------------------------------------------

--
-- Table structure for table `qr_approvals`
--

CREATE TABLE `qr_approvals` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `manager_id` varchar(20) DEFAULT NULL,
  `record_type` enum('time_in','time_out','break_start','break_end') NOT NULL,
  `record_id` int(11) DEFAULT NULL,
  `qr_token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `used_at` timestamp NULL DEFAULT NULL,
  `status` enum('pending','used','expired') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `qr_approvals`
--

INSERT INTO `qr_approvals` (`id`, `employee_id`, `manager_id`, `record_type`, `record_id`, `qr_token`, `expires_at`, `used_at`, `status`, `created_at`) VALUES
(5, 'EMP002', NULL, 'time_in', NULL, 'f936c5e01da64ebcb4761cd9ca05c8b202056cddee788d06edfa3d446ef131ff', '2025-07-31 04:09:35', NULL, 'expired', '2025-07-31 04:03:39'),
(6, 'EMP002', NULL, 'time_in', NULL, 'd97481803bf9d1aaf8541bf8c32b00911d20339c0503b593328a09aebdb84161', '2025-07-31 04:09:35', NULL, 'expired', '2025-07-31 04:03:49'),
(7, 'EMP003', NULL, 'time_in', NULL, '6e71111ca06d8e2c105de4d574352590df967890208d9555cc78ce95adab78c0', '2025-07-31 04:10:43', NULL, 'expired', '2025-07-31 04:05:08'),
(8, 'EMP003', NULL, 'time_in', NULL, 'f21acad7915ddfb3cb11e2c6d687dfd8ee6d33b481c3e67a6b4fdca5fd9337da', '2025-07-31 04:10:43', NULL, 'expired', '2025-07-31 04:05:16'),
(9, 'EMP003', NULL, 'time_in', NULL, 'c848f1064a4690872146e1b52ff96bb487bbdc975feec5a5024b26126801baa2', '2025-07-31 04:10:43', NULL, 'expired', '2025-07-31 04:05:27'),
(10, 'EMP003', NULL, 'time_in', NULL, 'd8bc7206513013931722f11354b5e43f2923cf671d918971c6244fd45eb5e52e', '2025-07-31 04:10:43', NULL, 'expired', '2025-07-31 04:05:27'),
(11, 'EMP003', NULL, 'time_in', NULL, '7a13a27a8af98537b1f86d64f60a0c9b512cf933f3a37d8772e26988b14d04fb', '2025-07-31 04:10:43', NULL, 'expired', '2025-07-31 04:05:27'),
(12, 'EMP003', NULL, 'time_in', NULL, '11c0f5321e64f590a5bc26392a4802cf0048154bf97691b78242845ee0ae49ca', '2025-07-31 04:10:43', NULL, 'expired', '2025-07-31 04:05:37'),
(13, 'EMP003', NULL, 'time_in', NULL, '2d86851c09a2b2ad3a3d70003065deb0b0c393eb742842bcc3c7ce3ff1a92033', '2025-07-31 04:38:21', NULL, 'expired', '2025-07-31 04:09:35'),
(14, 'EMP003', 'EMP001', 'time_in', NULL, 'cba57a8afcc1bfa87f697248d89d93dbb39688f6c38e6a2667a66e64b30842c8', '2025-07-31 04:13:11', '2025-07-31 04:13:11', 'used', '2025-07-31 04:10:43'),
(15, 'EMP003', NULL, 'time_in', NULL, 'c45c1034e765a868a00dedeec6f2233bcd9b052b6ab24fb1109aefb1be7a27e2', '2025-07-31 04:38:21', NULL, 'expired', '2025-07-31 04:11:00'),
(16, 'EMP003', NULL, 'time_in', NULL, '0c78752c09ad9c892e57ae2c565564c30ff67fd750c23726cefac7dd775279cb', '2025-07-31 04:38:21', NULL, 'expired', '2025-07-31 04:12:15'),
(17, 'EMP003', NULL, 'break_start', NULL, 'ff418293316a615cc03b712a9f7286900b05e390850a66782334fe74dd2e09c7', '2025-07-31 04:38:21', NULL, 'expired', '2025-07-31 04:13:40'),
(18, 'EMP003', NULL, 'time_out', NULL, 'a1224fe1252a8d53b80ffd87cf7631d657a3e8274692d6d11113300203b6489e', '2025-07-31 04:38:21', NULL, 'expired', '2025-07-31 04:13:44'),
(19, 'EMP004', NULL, 'time_in', NULL, '6561d2009d20b171c276d74c6ca84db217e5f41284abea79cf0571b5bb9eb87b', '2025-07-31 04:59:48', NULL, 'expired', '2025-07-31 04:38:21'),
(20, 'EMP004', NULL, 'time_in', NULL, '5a10d12cea756bfb3f4165071a778939003658ce6dc1c25e60f1d97b21995e3e', '2025-07-31 04:59:48', NULL, 'expired', '2025-07-31 04:38:26'),
(21, 'EMP004', NULL, 'time_in', NULL, '5e49ee195cde9e2ad29b83ee3e75a32eeddb3c2a96026b83a6165f6f46c092a6', '2025-07-31 05:04:48', NULL, 'pending', '2025-07-31 04:59:48');

-- --------------------------------------------------------

--
-- Table structure for table `shift_schedules`
--

CREATE TABLE `shift_schedules` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `date` date NOT NULL,
  `shift_start` time NOT NULL,
  `shift_end` time NOT NULL,
  `break_duration` int(11) DEFAULT 30,
  `created_by` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shift_schedules`
--

INSERT INTO `shift_schedules` (`id`, `employee_id`, `date`, `shift_start`, `shift_end`, `break_duration`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'EMP002', '2025-07-31', '08:00:00', '16:00:00', 30, 'EMP001', '2025-07-31 02:47:48', '2025-07-31 02:47:48'),
(2, 'EMP003', '2025-07-31', '16:00:00', '24:00:00', 30, 'EMP001', '2025-07-31 02:47:48', '2025-07-31 02:47:48'),
(3, 'EMP002', '2025-08-01', '08:00:00', '16:00:00', 30, 'EMP001', '2025-07-31 02:47:48', '2025-07-31 02:47:48'),
(4, 'EMP003', '2025-08-01', '16:00:00', '24:00:00', 30, 'EMP001', '2025-07-31 02:47:48', '2025-07-31 02:47:48');

-- --------------------------------------------------------

--
-- Table structure for table `time_records`
--

CREATE TABLE `time_records` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `date` date NOT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `total_hours` decimal(4,2) DEFAULT 0.00,
  `overtime_hours` decimal(4,2) DEFAULT 0.00,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `requires_qr_approval` tinyint(1) DEFAULT 0,
  `qr_approved_by` varchar(20) DEFAULT NULL,
  `qr_approved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `time_records`
--

INSERT INTO `time_records` (`id`, `employee_id`, `date`, `time_in`, `time_out`, `break_start`, `break_end`, `total_hours`, `overtime_hours`, `status`, `notes`, `created_at`, `updated_at`, `requires_qr_approval`, `qr_approved_by`, `qr_approved_at`) VALUES
(1, 'EMP002', '2025-07-31', '11:03:45', '11:14:25', '11:14:10', NULL, 0.18, 0.00, 'approved', '', '2025-07-31 03:03:45', '2025-07-31 03:18:54', 0, NULL, NULL),
(2, 'EMP003', '2025-07-31', '12:13:11', NULL, NULL, NULL, 0.00, 0.00, 'approved', NULL, '2025-07-31 04:13:11', '2025-07-31 04:13:11', 0, 'EMP001', '2025-07-31 04:13:11'),
(4, 'EMP002', '2025-08-01', '08:00:00', '17:00:00', '12:00:00', '12:30:00', 8.50, 0.50, 'approved', '', '2025-07-31 04:36:07', '2025-07-31 04:39:13', 0, NULL, NULL),
(5, 'EMP003', '2025-08-02', '16:00:00', NULL, NULL, NULL, 0.00, 0.00, 'approved', '', '2025-07-31 04:36:07', '2025-07-31 04:38:57', 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('employee','manager') DEFAULT 'employee',
  `department` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `hourly_rate` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `employee_id`, `first_name`, `last_name`, `email`, `password`, `role`, `department`, `hire_date`, `hourly_rate`, `status`, `created_at`, `updated_at`) VALUES
(1, 'EMP001', 'Admin', 'Manager', 'admin@7eleven.com', '$2y$10$PYy3S1hNZ4PccJ9EU/Yc3.Wmcv/RJXniLBfsd1MJJGzoO497/C11G', 'manager', 'Management', '2024-01-01', 25.00, 'active', '2025-07-31 02:47:48', '2025-07-31 05:41:06'),
(2, 'EMP002', 'John', 'Doe', 'john.doe@7eleven.com', '$2y$10$PYy3S1hNZ4PccJ9EU/Yc3.Wmcv/RJXniLBfsd1MJJGzoO497/C11G', 'employee', 'Sales', '2024-01-15', 15.00, 'active', '2025-07-31 02:47:48', '2025-07-31 05:41:06'),
(3, 'EMP003', 'Jane', 'Smith', 'jane.smith@7eleven.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'Sales', '2024-02-01', 15.00, 'active', '2025-07-31 02:47:48', '2025-07-31 02:47:48'),
(4, 'EMP004', 'test', 'test', 'test@gmail.com', '$2y$10$tuk9T7fbCXfPTpS742sG4.D89j4/jlk6EOKfb6VaqE464sSPVxHBe', 'employee', 'Kitchen', '2025-07-31', 150.00, 'active', '2025-07-31 04:37:51', '2025-07-31 04:37:51'),
(6, 'EMP005', 'Sarah', 'Johnson', 'sarah.johnson@7eleven.com', '$2y$10$xEDL4oe9YPjYYji7tomap.uT/WTqYFcj.DYOMy3pkeL9bQOTql4em', 'manager', 'Operations', '2025-07-31', 28.00, 'active', '2025-07-31 05:58:04', '2025-07-31 05:58:04'),
(7, 'EMP006', 'Mike', 'Rodriguez', 'mike.rodriguez@7eleven.com', '$2y$10$5xT08q7MYHjPlL5SHQ0vcu2Ucl/DMpAugoxUkuEnsSQARvgsKUD0O', 'employee', 'Sales', '2025-07-31', 16.50, 'active', '2025-07-31 05:58:04', '2025-07-31 05:58:04'),
(15, 'EMP007', 'Final', 'Test', 'finaltest@7eleven.com', '$2y$10$jbpfSk9ooPjT.oHTImK2ROeUlQBbo58DuDp3A1qWDXY0Zqa4x12TC', 'employee', 'Sales', '2025-07-31', 15.00, 'active', '2025-07-31 06:57:33', '2025-07-31 06:57:33');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absences`
--
ALTER TABLE `absences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `overtime_records`
--
ALTER TABLE `overtime_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `qr_approvals`
--
ALTER TABLE `qr_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `qr_token` (`qr_token`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `manager_id` (`manager_id`),
  ADD KEY `idx_qr_token` (`qr_token`),
  ADD KEY `idx_expires_at` (`expires_at`);

--
-- Indexes for table `shift_schedules`
--
ALTER TABLE `shift_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_schedule` (`employee_id`,`date`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `time_records`
--
ALTER TABLE `time_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_date` (`employee_id`,`date`),
  ADD KEY `idx_employee_date` (`employee_id`,`date`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absences`
--
ALTER TABLE `absences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `overtime_records`
--
ALTER TABLE `overtime_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `qr_approvals`
--
ALTER TABLE `qr_approvals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `shift_schedules`
--
ALTER TABLE `shift_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `time_records`
--
ALTER TABLE `time_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `absences`
--
ALTER TABLE `absences`
  ADD CONSTRAINT `absences_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`employee_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `absences_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`employee_id`);

--
-- Constraints for table `overtime_records`
--
ALTER TABLE `overtime_records`
  ADD CONSTRAINT `overtime_records_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`employee_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `overtime_records_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`employee_id`);

--
-- Constraints for table `qr_approvals`
--
ALTER TABLE `qr_approvals`
  ADD CONSTRAINT `qr_approvals_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`employee_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `qr_approvals_ibfk_2` FOREIGN KEY (`manager_id`) REFERENCES `users` (`employee_id`) ON DELETE CASCADE;

--
-- Constraints for table `shift_schedules`
--
ALTER TABLE `shift_schedules`
  ADD CONSTRAINT `shift_schedules_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`employee_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shift_schedules_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`employee_id`);

--
-- Constraints for table `time_records`
--
ALTER TABLE `time_records`
  ADD CONSTRAINT `time_records_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`employee_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
