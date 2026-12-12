-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 07:46 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dss_university`
--

-- --------------------------------------------------------

--
-- Table structure for table `criteria`
--

CREATE TABLE `criteria` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('max','min') NOT NULL,
  `weight` decimal(3,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `criteria`
--

INSERT INTO `criteria` (`id`, `name`, `type`, `weight`) VALUES
(1, 'Programming', 'max', 0.20),
(2, 'Mathematics', 'max', 0.15),
(3, 'Alignment with student competencies', 'max', 0.20),
(4, 'Career opportunities', 'max', 0.20),
(5, 'Difficulty', 'min', 0.10),
(6, 'Personal interest', 'max', 0.15);

-- --------------------------------------------------------

--
-- Table structure for table `evaluations`
--

CREATE TABLE `evaluations` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `specialization_id` int(11) DEFAULT NULL,
  `criteria_id` int(11) DEFAULT NULL,
  `score` decimal(5,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `evaluations`
--

INSERT INTO `evaluations` (`id`, `student_id`, `specialization_id`, `criteria_id`, `score`) VALUES
(1, 1, 1, 1, 1.01),
(2, 1, 1, 2, 1.16),
(3, 1, 1, 3, 1.96),
(4, 1, 1, 4, 1.00),
(5, 1, 1, 5, 1.00),
(6, 1, 1, 6, 1.00),
(7, 1, 2, 1, 1.00),
(8, 1, 2, 2, 1.02),
(9, 1, 2, 3, 1.25),
(10, 1, 2, 4, 1.00),
(11, 1, 2, 5, 1.00),
(12, 1, 2, 6, 1.00),
(13, 1, 3, 1, 1.00),
(14, 1, 3, 2, 1.00),
(15, 1, 3, 3, 1.28),
(16, 1, 3, 4, 1.00),
(17, 1, 3, 5, 1.00),
(18, 1, 3, 6, 1.00),
(19, 1, 4, 1, 1.17),
(20, 1, 4, 2, 1.00),
(21, 1, 4, 3, 1.44),
(22, 1, 4, 4, 1.00),
(23, 1, 4, 5, 1.00),
(24, 1, 4, 6, 1.17),
(27, 2, 1, 1, 2.00),
(28, 2, 1, 2, 0.00),
(29, 2, 1, 3, 5.00),
(30, 2, 1, 4, 2.00),
(31, 2, 1, 5, 9.00),
(32, 2, 1, 6, 9.00),
(33, 2, 2, 1, 10.00),
(34, 2, 2, 2, 8.00),
(35, 2, 2, 3, 4.00),
(36, 2, 2, 4, 4.00),
(37, 2, 2, 5, 3.00),
(38, 2, 2, 6, 6.00),
(39, 2, 3, 1, 2.00),
(40, 2, 3, 2, 6.00),
(41, 2, 3, 3, 0.00),
(42, 2, 3, 4, 7.00),
(43, 2, 3, 5, 1.00),
(44, 2, 3, 6, 4.00),
(45, 2, 4, 1, 10.00),
(46, 2, 4, 2, 4.00),
(47, 2, 4, 3, 3.00),
(48, 2, 4, 4, 1.00),
(49, 2, 4, 5, 0.00),
(50, 2, 4, 6, 5.00);

-- --------------------------------------------------------

--
-- Table structure for table `specializations`
--

CREATE TABLE `specializations` (
  `id` int(11) NOT NULL,
  `code` varchar(10) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `specializations`
--

INSERT INTO `specializations` (`id`, `code`, `name`, `description`) VALUES
(1, 'P1', 'Artificial Intelligence', 'AI and Machine Learning specialization'),
(2, 'P2', 'Cybersecurity', 'Network and system security specialization'),
(3, 'P3', 'Data Science', 'Data analysis and big data specialization'),
(4, 'P4', 'Information Systems and Software Engineering', 'Software design and IS management');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `name`, `email`) VALUES
(1, 'Samy Triafa', 'samy@univ.dz'),
(2, 'akrem', 'samitraifa08@gmail.com');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `criteria`
--
ALTER TABLE `criteria`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `specialization_id` (`specialization_id`),
  ADD KEY `criteria_id` (`criteria_id`);

--
-- Indexes for table `specializations`
--
ALTER TABLE `specializations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `criteria`
--
ALTER TABLE `criteria`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `evaluations`
--
ALTER TABLE `evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `specializations`
--
ALTER TABLE `specializations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_2` FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_3` FOREIGN KEY (`criteria_id`) REFERENCES `criteria` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
