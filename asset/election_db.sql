-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Oct 27, 2025 at 12:11 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int NOT NULL,
  `position_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `candidates`
--

INSERT INTO `candidates` (`id`, `position_id`, `name`, `image`, `created_at`) VALUES
(1, 1, 'ADESOLA YUSUF', NULL, '2025-10-26 22:52:08'),
(2, 6, 'MORUF FARUQ GBOLAHAN', NULL, '2025-10-26 22:53:31'),
(3, 6, 'RAHMON AZEEZ AKOREDE', NULL, '2025-10-26 22:54:01'),
(4, 3, 'RASHEED AZEEZ TIMILEYIN', NULL, '2025-10-26 22:54:31'),
(5, 3, 'AKANJI TAIWO SHUKUROH', NULL, '2025-10-26 22:54:59'),
(6, 12, 'OLADAPO TIMILEYIN', NULL, '2025-10-26 22:55:43'),
(7, 12, 'KAZEEM FAISHAT KEHINDE', NULL, '2025-10-26 22:56:23'),
(8, 7, 'AKINADE GLORY ESTHER', NULL, '2025-10-26 22:57:01'),
(9, 13, 'KAREEM FATHIA OMODOLAPO', NULL, '2025-10-26 22:57:30'),
(10, 11, 'SIYANBOLA SODIQ OLAMIDE', NULL, '2025-10-26 22:58:01'),
(11, 10, 'OLADIPUPO SHUAIB AKOREDE', NULL, '2025-10-26 22:58:36'),
(12, 9, 'MONSURU KHALID AYOBAMI', NULL, '2025-10-26 22:59:02'),
(13, 5, 'ADEGBOYEGA AWANAT YETUNDE', NULL, '2025-10-26 22:59:37'),
(14, 17, 'MAKINDE GIFT OLAITAN', NULL, '2025-10-26 23:00:13'),
(15, 14, 'ADEDAPO TOHEEB OPEYEMI', NULL, '2025-10-26 23:00:46'),
(16, 16, 'AYEDUN TAYO IDOWU', NULL, '2025-10-26 23:01:13'),
(17, 15, 'ADELEKE A ADEMOLA', NULL, '2025-10-26 23:02:04');

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

CREATE TABLE `positions` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `positions`
--

INSERT INTO `positions` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'President', NULL, '2025-10-15 14:22:12'),
(2, 'Vice President', NULL, '2025-10-15 14:22:12'),
(3, 'General Secretary', NULL, '2025-10-15 14:22:12'),
(4, 'Treasurer', NULL, '2025-10-15 14:22:12'),
(5, 'Welfare Director 1', NULL, '2025-10-15 14:22:12'),
(6, 'Financial Secretary', NULL, '2025-10-26 22:47:19'),
(7, 'Social Director', NULL, '2025-10-26 22:48:02'),
(8, 'P.R.O 1', NULL, '2025-10-26 22:48:22'),
(9, 'P.R.O 2', NULL, '2025-10-26 22:48:34'),
(10, 'A.G.S', NULL, '2025-10-26 22:48:48'),
(11, 'Auditor', NULL, '2025-10-26 22:49:06'),
(12, 'Sport Director', NULL, '2025-10-26 22:49:22'),
(13, 'Iyalode', NULL, '2025-10-26 22:49:39'),
(14, 'E.I.C', NULL, '2025-10-26 22:50:11'),
(15, 'Welfare Director 2', NULL, '2025-10-26 22:50:34'),
(16, 'FOSSU REP 1', NULL, '2025-10-26 22:50:51'),
(17, 'FOSSU REP 2', NULL, '2025-10-26 22:51:03');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `pass` varchar(100) NOT NULL,
  `matricno` varchar(100) NOT NULL,
  `assoc_id` varchar(100) NOT NULL,
  `image1` varchar(255) DEFAULT NULL,
  `image2` varchar(255) DEFAULT NULL,
  `verify_token` varchar(100) NOT NULL,
  `role` enum('voter','admin') DEFAULT 'voter',
  `is_verified` tinyint(1) DEFAULT '0',
  `is_acredit` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `pass`, `matricno`, `assoc_id`, `image1`, `image2`, `verify_token`, `role`, `is_verified`, `is_acredit`, `created_at`, `updated_at`) VALUES
(1, 'TEST', 'test@example.com', '$2y$10$jfpHa5fxt0wajkth0YFvnOoNXy8595dBwm1wiyGGUf6RP1rF.yKUa', 'TEST', 'TEST', NULL, NULL, '', 'voter', 1, 1, '2025-10-26 22:43:52', '2025-10-26 23:57:57'),
(2, 'Admin User', 'admin@admin.com', '$2y$10$jfpHa5fxt0wajkth0YFvnOoNXy8595dBwm1wiyGGUf6RP1rF.yKUa', 'ADMIN001', 'ADMIN', 'images/admin1.jpg', 'images/admin2.jpg', 'admintoken', 'admin', 1, 1, '2025-10-15 14:22:12', '2025-10-26 22:42:43');

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `id` int NOT NULL,
  `voter_id` int NOT NULL,
  `candidate_id` int NOT NULL,
  `is_valid` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `position_id` (`position_id`);

--
-- Indexes for table `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `votes`
--
ALTER TABLE `votes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `voter_id` (`voter_id`),
  ADD KEY `candidate_id` (`candidate_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `positions`
--
ALTER TABLE `positions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `votes`
--
ALTER TABLE `votes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `candidates`
--
ALTER TABLE `candidates`
  ADD CONSTRAINT `candidates_ibfk_1` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `votes_ibfk_1` FOREIGN KEY (`voter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `votes_ibfk_2` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
