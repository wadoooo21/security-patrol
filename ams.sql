-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 01, 2025 at 08:26 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.1.17

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ams`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `logID` int(11) NOT NULL,
  `userID` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `timestamp` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`logID`, `userID`, `action`, `timestamp`) VALUES
(9, 2, 'Deleted student ID 1223', '2025-08-12 21:46:15'),
(10, 2, 'Deleted student ID 1', '2025-08-12 21:46:19'),
(11, 2, 'Deleted student ID 444', '2025-08-12 21:46:22'),
(12, 2, 'Deleted student ID 3', '2025-08-12 21:46:26'),
(13, 2, 'Deleted student ID 222', '2025-08-12 21:46:29'),
(14, 2, 'Registered student: 12345 - RIZAL, JOSE', '2025-08-12 21:48:44'),
(15, 2, 'Registered student: 34567 - BONIFACIO, ANDRES', '2025-08-12 21:51:35'),
(16, 2, 'Registered student: 89123 - YARA, KRISTELLE', '2025-08-13 06:37:53'),
(17, 2, 'Registered student: 112233 - RIÑON, JAIRA MITCH', '2025-08-13 10:56:47'),
(18, 2, 'Registered student: 445566 - RIÑON, KYLA', '2025-08-13 10:59:15'),
(19, 2, 'Registered student: 12345 - RIÑON, JAIRA MITCH', '2025-08-20 10:55:26'),
(20, 2, 'Registered student: 221-0180-1 - RIÑON, IRISH JINGLE', '2025-08-25 10:43:25'),
(21, 2, 'Registered student: 221-0178-1 - MARCELLA, ARIANE YESHA', '2025-08-27 05:38:39'),
(22, 2, 'Registered student: 221-0111-1 - CALICA, DELWIN', '2025-09-01 06:16:13');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attendanceID` int(11) NOT NULL,
  `studentID` varchar(20) NOT NULL,
  `RFID` varbinary(255) NOT NULL,
  `AMlogin` time DEFAULT NULL,
  `AMlogout` time DEFAULT NULL,
  `PMlogin` time DEFAULT NULL,
  `PMlogout` time DEFAULT NULL,
  `scanDate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`attendanceID`, `studentID`, `RFID`, `AMlogin`, `AMlogout`, `PMlogin`, `PMlogout`, `scanDate`) VALUES
(33, '12345', 0x30303935333537353431, '18:41:02', '18:53:14', NULL, NULL, '2025-08-25'),
(34, '221-0180-1', 0x30303935313036333032, '18:51:56', '18:54:17', NULL, NULL, '2025-08-25'),
(35, '221-0181-1', 0x30303935313236313035, '18:52:14', '18:54:35', NULL, NULL, '2025-08-25'),
(36, '221-0178-1', 0x30303935333731373339, '13:38:55', '13:39:08', NULL, NULL, '2025-08-27'),
(37, '221-0111-1', 0x30303935323432373435, '14:16:20', NULL, NULL, NULL, '2025-09-01');

-- --------------------------------------------------------

--
-- Table structure for table `class_sections`
--

CREATE TABLE `class_sections` (
  `sectionID` int(11) NOT NULL,
  `sectionName` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_sections`
--

INSERT INTO `class_sections` (`sectionID`, `sectionName`, `created_at`) VALUES
(1, 'I-DIAMOND', '2025-08-09 05:26:31'),
(2, 'II-MAYA', '2025-08-09 05:26:38'),
(3, 'III-SAMPAGUITA', '2025-08-09 05:26:51'),
(4, 'IV-RIZAL', '2025-08-09 05:26:57');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `studentID` varchar(20) NOT NULL,
  `RFID` varbinary(255) NOT NULL,
  `lastname` varchar(50) NOT NULL,
  `firstname` varchar(50) NOT NULL,
  `middlename` varchar(50) DEFAULT NULL,
  `birthdate` date NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `classSection` varchar(50) DEFAULT NULL,
  `parentsname` varchar(100) DEFAULT NULL,
  `picturePath` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_active` varchar(3) DEFAULT 'YES'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`studentID`, `RFID`, `lastname`, `firstname`, `middlename`, `birthdate`, `address`, `classSection`, `parentsname`, `picturePath`, `created_at`, `is_active`) VALUES
('12345', 0x30303935333537353431, 'RIÑON', 'JAIRA MITCH', 'BUEN', '2025-08-20', 'CABAROAN BACNOTAN LA UNION', '2', 'MARILYN RIÑON', 'uploads/1755687326_321301752_824254161993001_7507509076558124910_n.jpg', '2025-08-20 10:55:26', 'YES'),
('221-0111-1', 0x30303935323432373435, 'CALICA', 'DELWIN', '', '2025-09-01', 'NAGUILIAN', '1', 'TEODORA ALONZO', 'uploads/1756707373_8e8018e19dfd6902163744b474228751.jpg', '2025-09-01 06:16:13', 'YES'),
('221-0178-1', 0x30303935333731373339, 'MARCELLA', 'ARIANE YESHA', 'MONES', '2009-08-27', 'LISQUEB', '4', 'LIZA RIÑON', 'uploads/1756273119_8e8018e19dfd6902163744b474228751.jpg', '2025-08-27 05:38:39', 'YES'),
('221-0180-1', 0x30303935313036333032, 'RIÑON', 'IRISH JINGLE', 'ADER', '2004-05-08', 'CABAROAN WEST, BACNOTAN, LA UNION', '4', 'DELIA ADER RIÑON', 'uploads/1756118605_191.png', '2025-08-25 10:43:25', 'YES'),
('221-0181-1', 0x30303935313236313035, 'RIÑON', 'RENALIE', 'BALMEO', '2003-09-24', 'CABAROAN WEST, BACNOTAN, LA UNION', '4', 'LIZA RIÑON', 'uploads/1756118764_146-1466755_nearby-transparent-background-address-icon-hd-png-download.png', '2025-08-25 10:46:04', 'YES');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `userID` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `passwordHash` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`userID`, `username`, `passwordHash`, `fullname`, `role`, `created_at`) VALUES
(2, 'admin', '$2y$10$ZLbKhfjyxHSKCpUy8CImpOFeXNyqcyDpH3usDRpsQje1SBWzvthgK', 'Administrator', 'admin', '2025-08-09 05:52:26'),
(3, 'user1', '$2y$10$ZLbKhfjyxHSKCpUy8CImpOFeXNyqcyDpH3usDRpsQje1SBWzvthgK', 'User1', 'staff', '2025-08-09 13:42:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`logID`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendanceID`);

--
-- Indexes for table `class_sections`
--
ALTER TABLE `class_sections`
  ADD PRIMARY KEY (`sectionID`),
  ADD UNIQUE KEY `sectionName` (`sectionName`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`studentID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`userID`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `logID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendanceID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `class_sections`
--
ALTER TABLE `class_sections`
  MODIFY `sectionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `userID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
