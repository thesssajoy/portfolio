-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 23, 2025 at 03:02 PM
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
-- Database: `portfolio`
--

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(255) NOT NULL,
  `category` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `title`, `description`, `image_url`, `category`, `created_at`) VALUES
(3, 'CALCULATOR ACTIVITY', 'MANUAL CALCULATOR', 'uploads/6830565822a3d.png', 'Java Projects', '2025-05-23 11:04:56'),
(4, 'NUMBER CONVERSION', 'Converting without using built in function', 'uploads/683056b176c0c.png', 'Java Projects', '2025-05-23 11:06:25'),
(5, 'LIBRARY', 'MAKING LIBRARY USING JAVA', 'uploads/683056fb92aad.png', 'Java Projects', '2025-05-23 11:07:39'),
(6, 'PROBLEM SET 10', 'REVERSING', 'uploads/683057699de56.png', 'Python Projects', '2025-05-23 11:09:29'),
(7, 'PROBLEM SET 11', 'Storing using append', 'uploads/683057c968256.png', 'Python Projects', '2025-05-23 11:11:05'),
(8, 'PROBLEM SET 12', 'CALCULATING USING PYTHON', 'uploads/683058306f670.png', 'Python Projects', '2025-05-23 11:12:48'),
(9, 'ACTIVITY 2', 'ACTIVITY 3', 'uploads/68305abd22938.png', 'Web Development', '2025-05-23 11:17:48'),
(10, 'ACTIVITY 2', 'ACTIVITY 2', 'uploads/68305979b1274.png', 'Web Development', '2025-05-23 11:18:17');

-- --------------------------------------------------------

--
-- Table structure for table `thoughts`
--

CREATE TABLE `thoughts` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `thought` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `thoughts`
--

INSERT INTO `thoughts` (`id`, `name`, `thought`, `created_at`) VALUES
(4, 'SELF', 'JUST BE HAPPY, YOU DON\'T NEED PEOPLE TO MAKE U HAPPY.', '2025-05-23 12:14:21'),
(5, 'SAMMY', 'I LOVE HER, BUT I\'M NOT THAT TYPE OF PEOPLE WHO PLEASING FOR', '2025-05-23 12:15:40'),
(6, 'SAMMY', 'LOVE. BECAUSE I KNOW HOW TO BE MORE PATIENTLY WAITING.', '2025-05-23 12:16:19');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `thoughts`
--
ALTER TABLE `thoughts`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `thoughts`
--
ALTER TABLE `thoughts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
