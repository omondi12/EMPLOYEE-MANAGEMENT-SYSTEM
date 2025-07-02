-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 02, 2025 at 11:34 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `employee_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `audit_id` int(11) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action_details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`audit_id`, `action_type`, `entity_type`, `entity_id`, `user_id`, `action_details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 'login', 'employee', 3, 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-08 15:47:10'),
(2, 'register', 'employee', 4, 3, 'New employee registration', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-08 18:20:59'),
(3, 'create', 'employee', 5, 5, 'Initial admin account created during system setup', '::1', NULL, '2025-03-09 07:24:13'),
(4, 'login', 'employee', 5, 5, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-09 07:24:50'),
(5, 'register', 'employee', 6, 3, 'New employee registration', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-09 07:49:02'),
(6, 'login', 'employee', 3, 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-09 08:02:09'),
(7, 'login', 'employee', 3, 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-09 08:08:49'),
(8, 'login', 'employee', 3, 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-09 08:09:06'),
(9, 'login', 'employee', 3, 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-09 08:10:54'),
(10, 'login', 'employee', 3, 3, 'Successful login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-09 08:11:16'),
(11, 'status_change', 'employee', 4, 5, 'Changed status from inactive to active. Reason: New Hire', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-10 20:55:35'),
(12, 'status_change', 'employee', 7, 5, 'Changed status from inactive to active. Reason: New Hire', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36', '2025-03-10 21:23:26'),
(13, 'status_change', 'employee', 8, 5, 'Changed status from inactive to active. Reason: New Hire', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/134.0.0.0 Safari/537.36', '2025-03-11 06:45:06');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `dept_id` int(11) NOT NULL,
  `dept_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`dept_id`, `dept_name`, `created_at`) VALUES
(1, 'Environment & Natural Resources', '2025-03-08 15:41:57'),
(2, 'Youth, Sports, Gender, Culture, Social Services, Co-operatives & Special Programmes', '2025-03-08 15:41:57'),
(3, 'Finance, IT & Economic Planning', '2025-03-08 15:41:57'),
(4, 'Public Service', '2025-03-08 15:41:57'),
(5, 'Agriculture, Livestock & Irrigation', '2025-03-08 15:41:57'),
(6, 'Energy, Transport & Infrastructure Development', '2025-03-08 15:41:57'),
(7, 'Commerce, Trade, Industry & Investment', '2025-03-08 15:41:57'),
(8, 'Health, Water & Sanitation', '2025-03-08 15:41:57'),
(9, 'Education & Technical Training', '2025-03-08 15:41:57'),
(10, 'Lands, Housing & Planning', '2025-03-08 15:41:57'),
(12, 'Administration', '2025-03-09 07:24:13');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `employee_id` int(11) NOT NULL,
  `emp_unique_id` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `job_title` varchar(100) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default.jpg',
  `status` enum('inactive','active','suspended') DEFAULT 'inactive',
  `role_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`employee_id`, `emp_unique_id`, `first_name`, `last_name`, `email`, `password`, `phone`, `department_id`, `job_title`, `profile_picture`, `status`, `role_id`, `created_by`, `created_at`, `updated_at`, `last_login`) VALUES
(3, 'ENV-2025-000001', 'Noel', 'Oigo', 'noelomondi015@gmail.com', '$2y$10$Hl4yTMQVFHarEpzkKB68VuBivLi1TpntwVdR/hCWnFfVaiR7X4Dda', '0798185212', 1, 'officer', 'profile_3_1741631057.jpg', 'active', 3, NULL, '2025-03-08 15:42:27', '2025-03-26 06:02:19', '2025-03-26 06:02:19'),
(4, 'FIN-2025-000001', 'David', 'Baraka', 'baraka@gmail.com', '$2y$10$VCqIMRgx3mZIrzj4M1NMP.RS.5bM969ijAaf21at8X9PFEBvCFMw.', '0796480877', 3, 'secretary', 'default.jpg', 'active', 3, NULL, '2025-03-08 18:20:59', '2025-03-10 20:55:35', NULL),
(5, 'ADMIN-0001', 'Noel', 'Oigo', 'noeloigo@gmail.com', '$2y$10$R6Elu4g/qpURl9j8RXrr9.ItH5qPkN2RYYGSVSFhB8rzrtHYmFi7i', NULL, 12, 'System Administrator', 'default.jpg', 'active', 1, 1, '2025-03-09 07:24:13', '2025-03-26 06:02:45', '2025-03-26 06:02:45'),
(6, 'ENE-2025-000001', 'Johnson', 'Kamau', 'kamau@gmail.com', '$2y$10$jiCMoeWA5DqoOCFtWP/i0.RxP.vv.oBAr0u/dJDCz3UBvwhhG8juu', '9876545678', 6, 'ceo', 'default.jpg', 'inactive', 3, NULL, '2025-03-09 07:49:02', NULL, NULL),
(7, 'COM-2025-000001', 'Dorothy', 'Oigo', 'doty@gmail.com', '$2y$10$nH5aed4tmWxBpFa87xdvturTv6AgZm3H7BOt6r3PH4iw8pFD5KiWm', '0706866951', 7, 'secretary', 'default.jpg', 'active', 3, NULL, '2025-03-10 21:22:00', '2025-03-10 21:23:44', '2025-03-10 21:23:44'),
(8, 'HEA-2025-000001', 'Sheba', 'Oigo', 'shemoch@gmail.com', '$2y$10$ekzNA799.V1ESy9LSsA1DuC7T9SPSnprR8bRRi/KEx1VQwbXo7Ft6', '0702117798', 8, 'secretary', 'profile_8_1741675609.jpg', 'active', 3, NULL, '2025-03-11 06:43:11', '2025-03-11 06:46:49', '2025-03-11 06:46:24'),
(9, 'COM-2025-000002', 'James', 'Oigo', 'james@gmail.com', '$2y$10$Za1WYoZaRrv1.tmyKO7Kduah14L2CqGHREiTMQBgbxzRnaF3U96Cy', '0713434222', 7, 'secretary', 'default.jpg', 'inactive', 3, NULL, '2025-03-11 10:42:09', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `attempt_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`attempt_id`, `email`, `ip_address`, `attempt_time`) VALUES
(2, 'baraka@gmail.com', '::1', '2025-03-10 17:55:24'),
(3, 'doty@gmail.com', '::1', '2025-03-10 21:22:20'),
(4, 'shemoch@gmail.com', '::1', '2025-03-11 06:43:30'),
(5, 'james@gmail.com', '::1', '2025-03-11 10:42:32');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `reset_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `reset_token` varchar(255) NOT NULL,
  `expiry` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`reset_id`, `employee_id`, `reset_token`, `expiry`, `is_used`, `created_at`) VALUES
(2, 3, 'cd5a075c12c33ab0494a0a10806aef1a0644b9ae06377c8485bdaf48ea145c21', '2025-03-11 05:24:55', 0, '2025-03-11 06:24:55');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`, `created_at`) VALUES
(1, 'Admin', '2025-03-08 14:42:41'),
(2, 'Supervisor', '2025-03-08 14:42:41'),
(3, 'Employee', '2025-03-08 14:42:41');

-- --------------------------------------------------------

--
-- Table structure for table `status_logs`
--

CREATE TABLE `status_logs` (
  `log_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `previous_status` enum('inactive','active','suspended') DEFAULT NULL,
  `new_status` enum('inactive','active','suspended') NOT NULL,
  `reason` enum('New Hire','Resignation','Termination','Retirement','Leave','Other') NOT NULL,
  `reason_details` text DEFAULT NULL,
  `approved_by` int(11) NOT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status_logs`
--

INSERT INTO `status_logs` (`log_id`, `employee_id`, `previous_status`, `new_status`, `reason`, `reason_details`, `approved_by`, `action_date`) VALUES
(1, 5, 'inactive', 'active', 'New Hire', NULL, 5, '2025-03-09 07:24:13'),
(2, 4, 'inactive', 'active', 'New Hire', '', 5, '2025-03-10 20:55:35'),
(3, 7, 'inactive', 'active', 'New Hire', '', 5, '2025-03-10 21:23:26'),
(4, 8, 'inactive', 'active', 'New Hire', '', 5, '2025-03-11 06:45:06');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`dept_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`employee_id`),
  ADD UNIQUE KEY `emp_unique_id` (`emp_unique_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`attempt_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`reset_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`);

--
-- Indexes for table `status_logs`
--
ALTER TABLE `status_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `audit_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `dept_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `employee_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `attempt_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `reset_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `status_logs`
--
ALTER TABLE `status_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `employees` (`employee_id`);

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`dept_id`),
  ADD CONSTRAINT `employees_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`);

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`);

--
-- Constraints for table `status_logs`
--
ALTER TABLE `status_logs`
  ADD CONSTRAINT `status_logs_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`),
  ADD CONSTRAINT `status_logs_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `employees` (`employee_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
