-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 09, 2025 at 06:23 AM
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
-- Database: `rrmsp_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(11) NOT NULL,
  `donor_name` varchar(100) NOT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_type` varchar(50) NOT NULL,
  `donation_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`id`, `donor_name`, `contact_number`, `amount`, `expense_type`, `donation_date`) VALUES
(1, 'Juan Dela Cruz', '09123456789', 5000.00, 'Dog Food', '2025-09-01'),
(2, 'Maria Santos', '09987654321', 3500.00, 'Cleaning Materials', '2025-09-03'),
(3, 'Carlos Reyes', '09223334444', 7200.00, 'Medical Aid', '2025-09-05'),
(4, 'Gina Sarmiento', '09123456789', 5000.00, 'Dog Food', '2025-09-01'),
(5, 'Lukas Rosales', '09987654321', 3500.00, 'Cleaning Materials', '2025-09-03'),
(6, 'Andrew Santos', '09223334444', 7200.00, 'Medical Aid', '2025-09-05'),
(7, 'Juan Dela Cruz', '09123456789', 5000.00, 'Dog Food', '2025-09-01'),
(8, 'Maria Santos', '09987654321', 3500.00, 'Cleaning Materials', '2025-09-03'),
(9, 'Carlos Reyes', '09223334444', 7200.00, 'Medical Aid', '2025-09-05'),
(10, 'Gina Sarmiento', '09123456789', 5000.00, 'Dog Food', '2025-09-01'),
(11, 'Lukas Rosales', '09987654321', 3500.00, 'Cleaning Materials', '2025-09-03'),
(12, 'Andrew Santos', '09223334444', 7200.00, 'Medical Aid', '2025-09-05'),
(13, 'Mark Dizon', '09171234567', 1200.00, 'Veterinary Supplies', '2025-09-02'),
(14, 'Eliza Vivas', '09209876543', 2500.00, 'Toys', '2025-09-04'),
(15, 'Gina Sarmiento', '09123456789', 1000.00, 'Dog Food', '2025-09-04'),
(16, 'Carlos Reyes', '09223334444', 500.00, 'Cat Food', '2025-09-06'),
(17, 'Lukas Rosales', '09987654321', 1500.00, 'Cleaning Materials', '2025-09-07'),
(18, 'Andrew Santos', '09223334444', 2000.00, 'Medical Aid', '2025-09-08'),
(19, 'Maria Santos', '09987654321', 500.00, 'Dog Food', '2025-09-09'),
(20, 'Juan Dela Cruz', '09123456789', 1000.00, 'Cleaning Materials', '2025-09-10'),
(21, 'Mark Dizon', '09171234567', 3000.00, 'Medical Aid', '2025-09-11'),
(22, 'Eliza Vivas', '09209876543', 500.00, 'Cat Food', '2025-09-12'),
(23, 'Juan Dela Cruz', '09123456789', 2000.00, 'Dog Food', '2025-09-13'),
(24, 'Carlos Reyes', '09223334444', 1500.00, 'Medical Aid', '2025-09-14');

-- --------------------------------------------------------

--
-- Table structure for table `petassessments`
--

CREATE TABLE `petassessments` (
  `AssessmentID` int(11) NOT NULL,
  `PetKey` int(11) NOT NULL,
  `HealthStatus` varchar(255) DEFAULT NULL,
  `VaccinationDetails` varchar(255) DEFAULT NULL,
  `MedicalHistory` text DEFAULT NULL,
  `SpayNeuterStatus` varchar(50) DEFAULT NULL,
  `CareNeeds` varchar(255) DEFAULT NULL,
  `NextCheckupDate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pets`
--

CREATE TABLE `pets` (
  `PetKey` int(11) NOT NULL,
  `PetID` varchar(50) NOT NULL,
  `PetName` varchar(100) DEFAULT NULL,
  `Species` varchar(50) DEFAULT NULL,
  `Breed` varchar(50) DEFAULT NULL,
  `Gender` varchar(20) DEFAULT NULL,
  `Age` int(11) DEFAULT NULL,
  `CurrentStatus` varchar(50) DEFAULT NULL,
  `IntakeDate` date DEFAULT NULL,
  `PhotoPath` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pets`
--

INSERT INTO `pets` (`PetKey`, `PetID`, `PetName`, `Species`, `Breed`, `Gender`, `Age`, `CurrentStatus`, `IntakeDate`, `PhotoPath`) VALUES
(1, 'PET001', 'Buddy', 'Dog', 'Labrador', 'Male', 3, 'Available for Adoption', '2025-01-15', 'uploads/pet_buddy.jpg'),
(2, 'PET002', 'Mittens', 'Cat', 'Siamese', 'Female', 2, 'Rescue', '2025-02-10', 'uploads/pet_mittens.jpg'),
(3, 'PET003', 'Charlie', 'Dog', 'Beagle', 'Male', 4, 'Adopted', '2025-03-05', 'uploads/pet_charlie.jpg'),
(4, 'PET004', 'Luna', 'Cat', 'Persian', 'Female', 1, 'Under Caretaking', '2025-04-12', 'uploads/pet_luna.jpg'),
(5, 'PET005', 'Max', 'Dog', 'German Shepherd', 'Male', 5, 'Medical', '2025-05-20', 'uploads/pet_max.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `pet_rescue_admin_schedule`
--

CREATE TABLE `pet_rescue_admin_schedule` (
  `id` int(11) NOT NULL,
  `schedule_date` date NOT NULL,
  `volunteer_name` varchar(100) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `task_description` text NOT NULL,
  `task_status` varchar(50) DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pet_rescue_admin_schedule`
--

INSERT INTO `pet_rescue_admin_schedule` (`id`, `schedule_date`, `volunteer_name`, `start_time`, `end_time`, `task_description`, `task_status`) VALUES
(1, '2025-10-08', 'Annie', '08:00:00', '10:00:00', 'Morning dog walks for kennels 1-3.', 'Completed'),
(2, '2025-10-08', 'Annie', '10:00:00', '11:30:00', 'Clean and sanitize all cat litter boxes.', 'Completed'),
(3, '2025-10-09', 'Annie', '14:00:00', '16:00:00', 'Socialize with puppies in the play area.', 'Completed'),
(4, '2025-10-08', 'Ben', '12:00:00', '14:00:00', 'Restock dry food storage.', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `rescuehistory`
--

CREATE TABLE `rescuehistory` (
  `RescueID` int(11) NOT NULL,
  `PetKey` int(11) NOT NULL,
  `RescuerReportedBy` varchar(100) DEFAULT NULL,
  `DateEncoded` date DEFAULT NULL,
  `AgeAtRescue` int(11) DEFAULT NULL,
  `RescueDate` date DEFAULT NULL,
  `LocationOfRescue` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_access_db`
--

CREATE TABLE `user_access_db` (
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin','volunteer') DEFAULT 'user',
  `time_login` datetime DEFAULT NULL,
  `time_logout` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
  
--
-- Dumping data for table `user_access_db`
--

INSERT INTO `user_access_db` (`user_id`, `username`, `email`, `password`, `role`, `time_login`, `time_logout`, `created_at`) VALUES
(0, 'Mark Daniel', 'beatosenku@gmail.com', '$2y$10$HdIrQ2DJROigx9.vcNwhruos17zX7FjVcEbQhyc2R.kWzTzYC0lGW', 'admin', '2025-10-09 11:24:54', NULL, '2025-10-07 07:56:58'),
(0, 'hazel comb', 'hazel@email.com', '$2y$10$DWygKBcI44TKwpaXyBrXxemUX9Z/RKBJP.PGbzTtX.U0gnCShhQKW', 'user', '2025-10-09 11:24:54', NULL, '2025-10-07 08:24:32'),
(0, 'Braga', 'Angielou@gmail.com', 'Braga123', 'admin', '2025-10-09 11:24:54', NULL, '2025-10-07 12:47:58'),
(0, 'arabe', 'arabe@gmail.com', '$2y$10$YzZ.cGZlvvBApnbxf/o5Y.ExQvAru0mSdsFqSvDYsuxkvODRoo9cK', 'admin', '2025-10-09 11:24:54', NULL, '2025-10-07 12:51:24');

-- --------------------------------------------------------

--
-- Table structure for table `volunteer_info`
--

CREATE TABLE `volunteer_info` (
  `volunteer_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `contact_info` varchar(255) DEFAULT NULL,
  `application_status` varchar(50) DEFAULT 'Pending',
  `assigned_tasks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `petassessments`
--
ALTER TABLE `petassessments`
  ADD PRIMARY KEY (`AssessmentID`),
  ADD KEY `PetKey` (`PetKey`);

--
-- Indexes for table `pets`
--
ALTER TABLE `pets`
  ADD PRIMARY KEY (`PetKey`),
  ADD UNIQUE KEY `PetID` (`PetID`);

--
-- Indexes for table `pet_rescue_admin_schedule`
--
ALTER TABLE `pet_rescue_admin_schedule`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rescuehistory`
--
ALTER TABLE `rescuehistory`
  ADD PRIMARY KEY (`RescueID`),
  ADD KEY `PetKey` (`PetKey`);

--
-- Indexes for table `volunteer_info`
--
ALTER TABLE `volunteer_info`
  ADD PRIMARY KEY (`volunteer_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `petassessments`
--
ALTER TABLE `petassessments`
  MODIFY `AssessmentID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pets`
--
ALTER TABLE `pets`
  MODIFY `PetKey` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pet_rescue_admin_schedule`
--
ALTER TABLE `pet_rescue_admin_schedule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rescuehistory`
--
ALTER TABLE `rescuehistory`
  MODIFY `RescueID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `volunteer_info`
--
ALTER TABLE `volunteer_info`
  MODIFY `volunteer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `petassessments`
--
ALTER TABLE `petassessments`
  ADD CONSTRAINT `petassessments_ibfk_1` FOREIGN KEY (`PetKey`) REFERENCES `pets` (`PetKey`);

--
-- Constraints for table `rescuehistory`
--
ALTER TABLE `rescuehistory`
  ADD CONSTRAINT `rescuehistory_ibfk_1` FOREIGN KEY (`PetKey`) REFERENCES `pets` (`PetKey`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
