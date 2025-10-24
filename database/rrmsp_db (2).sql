-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 22, 2025 at 07:45 AM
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
-- Table structure for table `activity_timeline`
--

CREATE TABLE `activity_timeline` (
  `activity_id` int(11) NOT NULL,
  `timeline_start` date NOT NULL,
  `timeline_end` date NOT NULL,
  `time_slot_text` varchar(50) NOT NULL,
  `schedule_days` varchar(100) DEFAULT NULL,
  `volunteer_id` int(11) NOT NULL,
  `volunteer_name` varchar(100) NOT NULL,
  `task_type` enum('Pet Care','Feeding','Grooming','Maintenance') NOT NULL,
  `status` enum('In progress','Completed','Cancelled') DEFAULT 'In progress',
  `assigned_date` date NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `assigned_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `adoptionapplications`
--

CREATE TABLE `adoptionapplications` (
  `AdoptionAppID` int(11) NOT NULL,
  `PetID` varchar(20) DEFAULT NULL,
  `PetName` varchar(100) DEFAULT NULL,
  `ApplicantFirstName` varchar(100) NOT NULL,
  `ApplicantLastName` varchar(100) NOT NULL,
  `Email` varchar(255) NOT NULL,
  `MobileNumber` varchar(20) NOT NULL,
  `Birthday` date DEFAULT NULL,
  `Sex` varchar(20) DEFAULT NULL,
  `Age` int(11) DEFAULT NULL,
  `Address` varchar(255) DEFAULT NULL,
  `City` varchar(100) DEFAULT NULL,
  `Province` varchar(100) DEFAULT NULL,
  `LiveIn` varchar(50) DEFAULT NULL,
  `HomeIs` varchar(100) DEFAULT NULL,
  `LandlordAllowsPets` varchar(10) DEFAULT NULL,
  `HasAllergies` varchar(10) DEFAULT NULL,
  `RefFirstName` varchar(100) DEFAULT NULL,
  `RefLastName` varchar(100) DEFAULT NULL,
  `RefEmail` varchar(255) DEFAULT NULL,
  `RefMobile` varchar(20) DEFAULT NULL,
  `RefRelationship` varchar(100) DEFAULT NULL,
  `RefYearsKnown` int(11) DEFAULT NULL,
  `SubmissionDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `Status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `adoptionapplications`
--

INSERT INTO `adoptionapplications` (`AdoptionAppID`, `PetID`, `PetName`, `ApplicantFirstName`, `ApplicantLastName`, `Email`, `MobileNumber`, `Birthday`, `Sex`, `Age`, `Address`, `City`, `Province`, `LiveIn`, `HomeIs`, `LandlordAllowsPets`, `HasAllergies`, `RefFirstName`, `RefLastName`, `RefEmail`, `RefMobile`, `RefRelationship`, `RefYearsKnown`, `SubmissionDate`, `Status`, `UpdatedAt`) VALUES
(1, '0', '0', 'mark daniel', 'beato', 'beatosenku@gmail.com', '09932584599', '2006-01-31', 'Male', 23, '156 Kapayapaan na Magulo St.w, Manila, caloocan', NULL, 'caloocan', 'House', 'Owned by you or spouse', '0993279340', 'fever', 'AdopterContact', 'Convicto', 'beatosenku@gmail.com', 'hazelannconvicto@gma', 'marriage', 2002, '2025-10-21 19:49:19', '', '2025-10-21 19:49:19'),
(2, '0', '0', 'mark daniel', 'beato', 'beatosenku@gmail.com', '09932584599', '2025-11-08', 'Male', 2, '156 Kapayapaan na Magulo St.w, Manila, caloocan', NULL, 'caloocan', 'Apartment', 'Owned by someone else', 'casd', 'dasda', 'fdfd', 'dfd', 'mikasensano1@gmail.com', '09859829455', 'dsds', 0, '2025-10-22 01:13:46', '', '2025-10-22 01:13:46'),
(3, '0', '0', 'mark daniels', 'beato', 'beatosenku@gmail.com', '09932584599', '2025-11-08', 'Male', 2, '156 Kapayapaan na Magulo St.w, Manila, caloocan', NULL, 'caloocan', 'Apartment', 'Owned by someone else', 'casd', 'dasda', 'fdfd', 'dfd', 'mikasensano1@gmail.com', '09859829455', 'dsds', 0, '2025-10-22 01:19:41', '', '2025-10-22 01:19:41'),
(4, '0', '0', 'mark daniels', 'beato', 'beatosenku@gmail.com', '09932584599', '2025-11-08', 'Male', 2, '156 Kapayapaan na Magulo St.w, Manila, caloocan', NULL, 'caloocan', 'Apartment', 'Owned by someone else', 'casd', 'dasda', 'fdfd', 'dfd', 'mikasensano1@gmail.com', '09859829455', 'dsds', 0, '2025-10-22 01:48:06', '', '2025-10-22 01:48:06'),
(5, '0', '0', 'mark daniels', 'beato', 'beatosenku@gmail.com', '09932584599', '2025-11-08', 'Male', 2, '156 Kapayapaan na Magulo St.w, Manila, caloocan', NULL, 'caloocan', 'Apartment', 'Owned by someone else', 'casd', 'dasda', 'fdfd', 'dfd', 'mikasensano1@gmail.com', '09859829455', 'dsds', 0, '2025-10-22 01:48:09', '', '2025-10-22 01:48:09'),
(6, '0', '0', 'mark daniels', 'beato', 'beatosenku@gmail.com', '09932584599', '2025-11-08', 'Male', 2, '156 Kapayapaan na Magulo St.w, Manila, caloocan', NULL, 'caloocan', 'House', 'Owned by someone else', 'casd', 'dasda', 'fdfd', 'dfd', 'mikasensano1@gmail.com', '09859829455', 'dsds', 0, '2025-10-22 01:48:47', '', '2025-10-22 01:48:47');

-- --------------------------------------------------------

--
-- Table structure for table `caretakers`
--

CREATE TABLE `caretakers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `registration_date` date DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `password_hash` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `caretaking`
--

CREATE TABLE `caretaking` (
  `log_id` int(11) NOT NULL COMMENT 'Primary Key for Caretaking Log',
  `pet_id` varchar(50) NOT NULL COMMENT 'Foreign Key or ID of the Pet',
  `owner_name` varchar(100) DEFAULT NULL COMMENT 'Name of the owner/contact person',
  `type_of_support` varchar(100) NOT NULL COMMENT 'Type of support (e.g., Food, Medicine, Grooming)',
  `quantity_amount` varchar(50) DEFAULT NULL COMMENT 'Quantity or amount of support provided',
  `date_of_support` date NOT NULL COMMENT 'Date when the support was provided',
  `remarks_notes` text DEFAULT NULL COMMENT 'Detailed notes or remarks about the support'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Daily logs for caretaking activities and support';

-- --------------------------------------------------------

--
-- Table structure for table `dailycaretaking`
--

CREATE TABLE `dailycaretaking` (
  `DailyRecordID` int(11) NOT NULL,
  `PetKey` int(11) NOT NULL,
  `CaretakerAssigned` varchar(100) DEFAULT NULL,
  `FeedingSchedule` text DEFAULT NULL,
  `ExerciseSchedule` text DEFAULT NULL,
  `MedicalNeeds` text DEFAULT NULL,
  `Hygiene` text DEFAULT NULL,
  `BehaviorNotes` text DEFAULT NULL,
  `DateUpdated` date NOT NULL,
  `DateofPickup` date DEFAULT NULL,
  `status` enum('start','working','done') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dailycaretaking`
--

INSERT INTO `dailycaretaking` (`DailyRecordID`, `PetKey`, `CaretakerAssigned`, `FeedingSchedule`, `ExerciseSchedule`, `MedicalNeeds`, `Hygiene`, `BehaviorNotes`, `DateUpdated`, `DateofPickup`, `status`) VALUES
(1, 15, 'May Lopez', '5:00 PM - Dry Food', '', 'None', '', '', '2025-10-21', '2025-12-12', 'start'),
(3, 15, 'May Lopez', '7:30 AM - Wet Food', '1x daily - Walking', 'None', 'Bath Weekly', 'Moody', '2025-10-21', '2025-12-12', 'done');

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `donation_id` int(11) NOT NULL,
  `donor_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL COMMENT 'Denormalized for quick access',
  `mobile` varchar(11) NOT NULL COMMENT 'Denormalized for quick access',
  `amount` decimal(10,2) NOT NULL,
  `expenses` varchar(100) DEFAULT NULL COMMENT 'Legacy field',
  `expense_category` varchar(100) DEFAULT NULL COMMENT 'Categorized expense type',
  `ref_number` varchar(13) DEFAULT NULL COMMENT 'GCash reference number',
  `payment_method` varchar(100) DEFAULT NULL,
  `donation_date` date NOT NULL DEFAULT curdate(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`donation_id`, `donor_id`, `name`, `mobile`, `amount`, `expenses`, `expense_category`, `ref_number`, `payment_method`, `donation_date`, `created_at`) VALUES
(7, 0, 'Mark daniel', '09932584599', 200.00, 'Foods', NULL, NULL, NULL, '2025-10-22', '2025-10-22 03:50:44'),
(9, 0, 'Mark daniel', '09932584599', 200.00, 'Foods', NULL, NULL, NULL, '2025-10-22', '2025-10-22 03:51:03'),
(10, 0, 'Mark daniel', '09932584599', 200.00, 'Foods', NULL, NULL, NULL, '2025-10-22', '2025-10-22 03:53:18'),
(11, 0, 'Mark daniel', '09932584599', 200.00, 'Foods', NULL, NULL, NULL, '2025-10-22', '2025-10-22 03:54:22'),
(13, 0, 'Mark daniel', '09932584599', 200.00, 'Foods', NULL, NULL, NULL, '2025-10-22', '2025-10-22 03:55:13'),
(15, 0, 'Mark arabe', '09932584599', 200564.00, 'Foods', NULL, NULL, NULL, '2025-10-22', '2025-10-22 03:58:18'),
(16, 0, 'Mark arabe', '09932584599', 200564.00, 'Foods', NULL, '1312313131313', NULL, '2025-10-22', '2025-10-22 04:00:58');

-- --------------------------------------------------------

--
-- Table structure for table `donation_report`
--

CREATE TABLE `donation_report` (
  `DonationID` int(11) NOT NULL,
  `DonorName` varchar(255) NOT NULL,
  `Type` varchar(100) NOT NULL,
  `Amount` varchar(255) DEFAULT NULL,
  `DateReceived` date NOT NULL,
  `Notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `donors`
--

CREATE TABLE `donors` (
  `donor_id` int(11) NOT NULL,
  `donor_name` varchar(255) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'https://placehold.co/40x40/cd8c5f/ffffff?text=D'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donors`
--

INSERT INTO `donors` (`donor_id`, `donor_name`, `contact_number`, `profile_image`) VALUES
(1, 'Hazel Anne', '09123456780', 'https://placehold.co/40x40/d3a37c/ffffff?text=HA'),
(2, 'Mark Daniel', '09987654329', 'https://placehold.co/40x40/a0522d/ffffff?text=MD'),
(3, 'Mark Beato', '09987654329', 'https://placehold.co/40x40/8b4513/ffffff?text=MB'),
(4, 'Hazel Convict', '09123456783', 'https://placehold.co/40x40/f4a460/ffffff?text=HC'),
(5, 'Andrew Santos', '09223334445', 'https://placehold.co/40x40/e9967a/ffffff?text=AS'),
(6, 'Sarah Lee', '09171234567', 'https://placehold.co/40x40/fa8072/ffffff?text=SL'),
(7, 'John Doe', '09187654321', 'https://placehold.co/40x40/b0c4de/ffffff?text=JD'),
(8, 'Jane Smith', '09205551234', 'https://placehold.co/40x40/5f9ea0/ffffff?text=JS'),
(9, 'Ken Chan', '09998887777', 'https://placehold.co/40x40/4682b4/ffffff?text=KC'),
(10, 'Liza Soberano', '09081112222', 'https://placehold.co/40x40/87cefa/ffffff?text=LS'),
(11, 'Enrique Gil', '09153334444', 'https://placehold.co/40x40/6495ed/ffffff?text=EG'),
(12, 'Maja Salvador', '09216667777', 'https://placehold.co/40x40/00bfff/ffffff?text=MS'),
(13, 'Coco Martin', '09279990000', 'https://placehold.co/40x40/1e90ff/ffffff?text=CM'),
(14, 'Angel Locsin', '09451239876', 'https://placehold.co/40x40/add8e6/ffffff?text=AL'),
(15, 'Bea Alonzo', '09365432109', 'https://placehold.co/40x40/87ceeb/ffffff?text=BA'),
(16, 'Dingdong Dantes', '09190001111', 'https://placehold.co/40x40/40e0d0/ffffff?text=DD'),
(17, 'Marian Rivera', '09224445555', 'https://placehold.co/40x40/20b2aa/ffffff?text=MR'),
(18, 'Vice Ganda', '09056789012', 'https://placehold.co/40x40/008b8b/ffffff?text=VG'),
(19, 'Dorothy', '09932699678', 'https://placehold.co/40x40/cd8c5f/ffffff?text=D');

-- --------------------------------------------------------

--
-- Table structure for table `ownersupport`
--

CREATE TABLE `ownersupport` (
  `SupportLogID` int(11) NOT NULL,
  `PetKey` int(11) NOT NULL,
  `OwnerNameContact` varchar(255) DEFAULT NULL,
  `TypeOfSupport` varchar(100) DEFAULT NULL,
  `QuantityAmount` varchar(100) DEFAULT NULL,
  `DateOfSupport` date NOT NULL,
  `Remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ownersupport`
--

INSERT INTO `ownersupport` (`SupportLogID`, `PetKey`, `OwnerNameContact`, `TypeOfSupport`, `QuantityAmount`, `DateOfSupport`, `Remarks`) VALUES
(1, 15, 'Maria Santos / 09171234567', 'Food donation (Dry/Wet Food)', '5 kg', '2025-05-15', 'For 2 month supply');

-- --------------------------------------------------------

--
-- Table structure for table `performance_evaluations`
--

CREATE TABLE `performance_evaluations` (
  `evaluation_id` int(11) NOT NULL,
  `volunteer_id` int(11) NOT NULL,
  `volunteer_name` varchar(100) NOT NULL,
  `volunteer_code` varchar(20) NOT NULL,
  `evaluation_date` date NOT NULL,
  `punctuality_rating` int(11) DEFAULT NULL CHECK (`punctuality_rating` between 1 and 5),
  `punctuality_note` text DEFAULT NULL,
  `task_completion_rating` int(11) DEFAULT NULL CHECK (`task_completion_rating` between 1 and 5),
  `task_completion_note` text DEFAULT NULL,
  `communication_rating` int(11) DEFAULT NULL CHECK (`communication_rating` between 1 and 5),
  `communication_note` text DEFAULT NULL,
  `teamwork_rating` int(11) DEFAULT NULL CHECK (`teamwork_rating` between 1 and 5),
  `teamwork_note` text DEFAULT NULL,
  `attitude_rating` int(11) DEFAULT NULL CHECK (`attitude_rating` between 1 and 5),
  `attitude_note` text DEFAULT NULL,
  `average_rating` decimal(3,2) NOT NULL,
  `additional_comments` text DEFAULT NULL,
  `evaluated_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `petassessments`
--

CREATE TABLE `petassessments` (
  `AssessmentID` int(11) NOT NULL,
  `PetKey` int(11) NOT NULL,
  `HealthStatus` varchar(100) DEFAULT NULL,
  `VaccinationDetails` text DEFAULT NULL,
  `MedicalHistory` text DEFAULT NULL,
  `SpayNeuterStatus` varchar(50) DEFAULT NULL,
  `CareNeeds` text DEFAULT NULL,
  `NextCheckupDate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `petassessments`
--

INSERT INTO `petassessments` (`AssessmentID`, `PetKey`, `HealthStatus`, `VaccinationDetails`, `MedicalHistory`, `SpayNeuterStatus`, `CareNeeds`, `NextCheckupDate`) VALUES
(1, 1, 'Healthy', 'Rabies (Up to date), 5-in-1 (Completed), Deworming (Monthly)', 'None', 'Yes', 'None', '2025-10-15'),
(2, 2, 'Under Treatment', 'Rabies (Up to date), 4-in-1 (Completed), Deworming (Monthly)', 'Skin disease before, now eye infection', 'Scheduled', 'Dietary restrictions (wet food only)', '2025-09-20');

-- --------------------------------------------------------

--
-- Table structure for table `pets`
--

CREATE TABLE `pets` (
  `PetKey` int(11) NOT NULL,
  `PetID` varchar(10) DEFAULT NULL,
  `PetName` varchar(100) NOT NULL,
  `Species` varchar(50) DEFAULT NULL,
  `Breed` varchar(50) DEFAULT NULL,
  `Gender` char(1) DEFAULT NULL,
  `Age` varchar(50) DEFAULT NULL,
  `CurrentStatus` enum('Available for Adoption','Adopted','Rehomed','Rescue','Under Caretaking','With Medical Condition','Deceased / Cremated') DEFAULT NULL,
  `IntakeDate` date DEFAULT NULL,
  `PhotoPath` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pets`
--

INSERT INTO `pets` (`PetKey`, `PetID`, `PetName`, `Species`, `Breed`, `Gender`, `Age`, `CurrentStatus`, `IntakeDate`, `PhotoPath`) VALUES
(1, 'P001', 'Bini', 'Cat', 'Puspin', 'M', '1y/o', 'Available for Adoption', '2024-12-22', 'uploads/bini.jpg'),
(2, 'P002', 'Callie', 'Dog', 'Shih tzu', 'M', '9 month old', 'Available for Adoption', '2025-03-15', 'uploads/callie.jpg'),
(3, 'P003', 'Tobby', 'Dog', 'Shih tzu', 'M', '9 month old', 'Adopted', '2025-03-15', 'uploads/tobby.jpg'),
(5, 'P004', 'Coco', 'Dog', 'Shih tzu', 'M', '1y/o', 'Rescue', '2024-10-13', 'uploads/Coco.jpg'),
(7, 'P005', 'Stitch', 'Dog', 'Ponzu', 'M', '2y/o', 'Rescue', '2023-03-24', 'uploads/stitch.jpg'),
(8, 'P008', 'Hinata', 'Dog', 'Aspin', 'M', '4 years old', 'Under Caretaking', '2021-07-23', 'uploads/hinata.jpg'),
(9, 'P009', 'Kurenai', 'Dog', 'Aspin', 'M', '4 years old', 'Available for Adoption', '2021-07-23', 'uploads/kurenai.jpg'),
(10, 'P010', 'Sasuke', 'Dog', 'Aspin', 'M', '5y/o', 'Deceased / Cremated', '2017-04-23', 'uploads/sasuke.jpg'),
(11, 'P011', 'Sirca', 'Dog', 'Belgian Malinois/Askal', 'M', '1y/o', 'Available for Adoption', '2023-12-31', 'uploads/sirca.jpg'),
(12, 'P012', 'Zoey', 'Dog', 'Aspin', 'M', '4y/o', 'Rehomed', '2021-04-03', 'uploads/zoey.jpg'),
(13, 'P013', 'Zues', 'Cat', 'Puspin', 'M', '4y/o', 'Adopted', '2021-07-27', 'uploads/zues.jpg'),
(14, 'P0014', 'Hunter', 'Dog', 'Beljan Malinwa', 'M', '3y/o', 'Adopted', '2021-11-10', 'uploads/Hunter.jpg'),
(15, 'P0015', 'ningning', 'Cat', 'Puspin', 'M', '2 years old', 'Under Caretaking', '2025-10-21', 'uploads/ningning.jpg'),
(16, 'P0016', 'Loco', 'Cat', 'Puspin', 'M', '1 year old', 'Available for Adoption', '2025-10-22', 'uploads/loco.jpg'),
(17, 'P0017', 'Allise', 'Cat', 'Puspin', 'F', '10 years old', 'Deceased / Cremated', '2022-08-14', 'uploads/allise.jpg'),
(18, 'P0018', 'Angie', 'Cat', 'Puspin', 'F', '3 years old', 'Rescue', '2023-06-18', 'uploads/angie.jpg'),
(19, 'P0019', 'Ashcole', 'Cat', 'Puspin', 'M', '8 years old', 'Deceased / Cremated', '2023-08-12', 'uploads/ashcole.jpg'),
(20, 'P0020', 'Pedong', 'Dog', 'Aspin', 'M', '12 years old', 'Rescue', '2024-07-24', 'uploads/pedong.jpg'),
(21, 'P0021', 'Haru', 'Dog', 'Shih tzu', 'M', '3 months old', 'Available for Adoption', '2025-08-10', 'uploads/haru.jpg'),
(22, 'P0022', 'Jack', 'Cat', 'Puspin', 'M', '2 years old', 'Rescue', '2023-07-29', 'uploads/jack.jpg'),
(23, 'P0023', 'Lt', 'Cat', 'puspin', 'F', '5 years old', 'With Medical Condition', '2023-04-08', 'uploads/Lt.jpg'),
(24, 'P0024', 'Nezu', 'Cat', 'Puspin', 'M', '4 years old', 'Available for Adoption', '2023-05-28', 'uploads/nezu.jpg'),
(25, 'P0025', 'Lhily', 'Cat', 'puspin', 'F', '3 years old', 'Available for Adoption', '2022-02-22', 'uploads/Lhily.jpg');

--
-- Triggers `pets`
--
DELIMITER $$
CREATE TRIGGER `before_insert_pets` BEFORE INSERT ON `pets` FOR EACH ROW BEGIN
    SET NEW.PetID = CONCAT('P', LPAD( (SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_name = 'Pets' AND table_schema = DATABASE()), 3, '0'));
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `pet_rescue_admin_schedule`
--

CREATE TABLE `pet_rescue_admin_schedule` (
  `id` int(11) NOT NULL,
  `schedule_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `volunteer_name` varchar(100) NOT NULL,
  `volunteer_id` int(11) DEFAULT NULL,
  `task_description` text NOT NULL,
  `task_category` enum('Pet Care','Feeding','Grooming','Maintenance') NOT NULL,
  `task_status` enum('Scheduled','In Progress','Completed','Cancelled') DEFAULT 'Scheduled',
  `actual_start_time` time DEFAULT NULL,
  `actual_end_time` time DEFAULT NULL,
  `assigned_date` date NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rehomedpets`
--

CREATE TABLE `rehomedpets` (
  `RehomeID` int(11) NOT NULL,
  `PetKey` int(11) NOT NULL,
  `DateRehomed` date NOT NULL,
  `AdopterName` varchar(100) NOT NULL,
  `AdopterContact` varchar(100) DEFAULT NULL,
  `Notes` text DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rehomedpets`
--

INSERT INTO `rehomedpets` (`RehomeID`, `PetKey`, `DateRehomed`, `AdopterName`, `AdopterContact`, `Notes`, `CreatedAt`) VALUES
(1, 2, '2025-03-12', 'Juan Dela Cruz', NULL, 'Healthy and playful', '2025-10-21 15:21:59'),
(2, 3, '2025-07-10', 'Marco Reyes', NULL, 'Good with kids', '2025-10-21 15:21:59');

-- --------------------------------------------------------

--
-- Table structure for table `rehomingapplications`
--

CREATE TABLE `rehomingapplications` (
  `ApplicationID` int(11) NOT NULL,
  `ApplicantName` varchar(255) NOT NULL,
  `Email` varchar(255) NOT NULL,
  `MobileNumber` varchar(20) DEFAULT NULL,
  `SubmissionDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `Status` enum('Pending','Review','Approved','Rejected') DEFAULT 'Pending',
  `PetType` varchar(50) DEFAULT NULL,
  `PetBreed` varchar(100) DEFAULT NULL,
  `PetAge` varchar(20) DEFAULT NULL,
  `PetGender` varchar(20) DEFAULT NULL,
  `IsVaccinated` varchar(10) DEFAULT NULL,
  `PetHealthIssues` text DEFAULT NULL,
  `RehomeReason` text DEFAULT NULL,
  `OwnershipDuration` varchar(100) DEFAULT NULL,
  `KeepUntil` varchar(100) DEFAULT NULL,
  `OwnerFirstName` varchar(100) DEFAULT NULL,
  `OwnerLastName` varchar(100) DEFAULT NULL,
  `OwnerBirthday` date DEFAULT NULL,
  `OwnerSex` varchar(20) DEFAULT NULL,
  `OwnerAge` int(11) DEFAULT NULL,
  `OwnerAddress` varchar(255) DEFAULT NULL,
  `OwnerStreet` varchar(255) DEFAULT NULL,
  `OwnerCity` varchar(100) DEFAULT NULL,
  `OwnerProvince` varchar(100) DEFAULT NULL,
  `ApplicationNotes` text DEFAULT NULL,
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `PetKey` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rehomingapplications`
--

INSERT INTO `rehomingapplications` (`ApplicationID`, `ApplicantName`, `Email`, `MobileNumber`, `SubmissionDate`, `Status`, `PetType`, `PetBreed`, `PetAge`, `PetGender`, `IsVaccinated`, `PetHealthIssues`, `RehomeReason`, `OwnershipDuration`, `KeepUntil`, `OwnerFirstName`, `OwnerLastName`, `OwnerBirthday`, `OwnerSex`, `OwnerAge`, `OwnerAddress`, `OwnerStreet`, `OwnerCity`, `OwnerProvince`, `ApplicationNotes`, `UpdatedAt`, `PetKey`) VALUES
(1, 'Andy Zein', 'andyzein20@gmail.com', '09859829455', '2025-10-21 18:47:33', 'Approved', 'CAT', 'Aspin', '1', 'Female', 'yes', 'dfaa', 'adasd', 'fdfdfd', 'asdasd', 'Andy', 'Zein', '2000-10-03', 'Male', 25, '156 Kapayapaan na Magulo St.w', 'blk 22 lot 56', 'Manila', 'caloocan', '', '2025-10-22 00:47:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rescuehistory`
--

CREATE TABLE `rescuehistory` (
  `HistoryID` int(11) NOT NULL,
  `PetKey` int(11) NOT NULL,
  `RescuerReportedBy` varchar(100) DEFAULT NULL,
  `DateEncoded` date DEFAULT NULL,
  `AgeAtRescue` varchar(50) DEFAULT NULL,
  `RescueDate` date DEFAULT NULL,
  `LocationOfRescue` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rescuehistory`
--

INSERT INTO `rescuehistory` (`HistoryID`, `PetKey`, `RescuerReportedBy`, `DateEncoded`, `AgeAtRescue`, `RescueDate`, `LocationOfRescue`) VALUES
(1, 1, 'Juan Dela Cruz', '2025-04-05', '8 months old', '2025-04-04', 'Bagong Barrio, Caloocan City');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `task_id` int(11) NOT NULL,
  `pet_id_name` varchar(255) NOT NULL,
  `caretaker_name` varchar(100) NOT NULL,
  `feeding_schedule` text DEFAULT NULL,
  `exercise_schedule` text DEFAULT NULL,
  `medical_needs` text DEFAULT NULL,
  `hygiene_notes` text DEFAULT NULL,
  `behavior_notes` text DEFAULT NULL,
  `status` enum('Not Started','Working','Done') NOT NULL DEFAULT 'Not Started',
  `time_group` enum('morning','afternoon','evening') NOT NULL,
  `group_label` varchar(50) NOT NULL,
  `date_assigned` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_access_db`
--

CREATE TABLE `user_access_db` (
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `reset_token_hash` varchar(64) DEFAULT NULL,
  `reset_token_expires_at` datetime DEFAULT NULL,
  `role` enum('user','admin','volunteer','caretaker') DEFAULT 'user',
  `desired_role` varchar(50) NOT NULL DEFAULT 'user',
  `time_login` datetime DEFAULT NULL,
  `time_logout` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_access_db`
--

INSERT INTO `user_access_db` (`user_id`, `username`, `email`, `password`, `reset_token_hash`, `reset_token_expires_at`, `role`, `desired_role`, `time_login`, `time_logout`, `created_at`) VALUES
(1, 'mark', 'beatosenku@gmail.com', '$2y$10$0eAY0mlPhDDlLk6e5JFCaOgNdtjllh/u05oqzOGLhlya.XTc1i3NK', 'e4e8c6332c64a91a041110e52e46b9b12023944bc4d450c7469cc621dbea94f4', '2025-10-18 11:55:14', 'admin', 'admin', '2025-10-22 11:35:21', NULL, '2025-10-18 07:47:11'),
(5, 'Andy', 'andyzein20@gmail.com', '$2y$10$oLtMgNDJv8Zdr6t5.stoxOBAdlOpXyK8nJc9Nn727o0j774Q0zyv.', NULL, NULL, 'caretaker', 'user', '2025-10-22 05:57:35', NULL, '2025-10-20 23:33:57'),
(6, 'daniel', 'danielbeato098@gmail.com', '$2y$10$tURFl8prz6Pa3yWm2Gy/.eO/iKljmUF4WOlFa2paBhH6p5bN8gsWK', NULL, NULL, 'caretaker', 'caretaker', '2025-10-22 13:24:32', NULL, '2025-10-21 04:52:58'),
(7, 'Angielou', 'Angielou2-24@gmail.com', '$2y$10$3giSW17Og2YFGdcuDgUGI.L7icm3KleDY1xWXU4eOeo.3olXBOe3.', NULL, NULL, 'user', 'volunteer', NULL, NULL, '2025-10-21 05:52:20'),
(8, 'Angielou23', 'Angielou@gmail.com', '$2y$10$zkoQGrfQWC7CPebRPwmaPOuRBBZSgRK8GYvDzBDoFvi7ti4jndJqa', NULL, NULL, 'user', 'user', '2025-10-21 13:53:49', NULL, '2025-10-21 05:53:32'),
(10, 'hazela', 'haze@gmail.com', '$2y$10$nbJOIG4SrFA2KZfMWYNxbexKg77EU5R8IVRmFQWOdeesI54N7M.DC', NULL, NULL, 'volunteer', 'user', '2025-10-22 11:21:06', NULL, '2025-10-22 03:20:20'),
(11, 'mark', 'markarabearabe@gmail.com', '$2y$10$g6Mp4CnYQ/C5CzGPPSp8FOg3SGp.o60xJbS0FTS/PX1kNi1i/y0Fm', 'a8bf81542a910a1f388130009506a4ae2eaa7a50330caf886208b59b99becfd1', '2025-10-22 06:33:14', 'volunteer', 'volunteer', '2025-10-22 12:04:04', NULL, '2025-10-22 04:02:45'),
(12, 'princess', 'princessmapagmahal@gmail.com', '$2y$10$O3BqlPXrGdSi8C7x1qy9yOLQDc3zyuCfylg.OHDgR6J5V06xHX.pW', NULL, NULL, 'volunteer', 'user', '2025-10-22 12:13:53', NULL, '2025-10-22 04:13:36'),
(13, 'Braga', 'Angielou22@gmail.com', '$2y$10$rTxWKC.NBAioOdYq6WT2VOQbROsQSaXeya2FtAUWh.yeB5z/3fRWm', NULL, NULL, 'caretaker', 'user', '2025-10-22 12:28:27', NULL, '2025-10-22 04:27:52'),
(14, 'MARKY', 'mary@mark', '$2y$10$lyZKslapF2Gj9/RIcr3WvuuLkpHnCHXYo0vCrjdbJ7.VJSlhAaqiq', NULL, NULL, 'volunteer', 'user', '2025-10-22 12:32:42', NULL, '2025-10-22 04:32:19');

-- --------------------------------------------------------

--
-- Table structure for table `volunteers`
--

CREATE TABLE `volunteers` (
  `volunteer_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `application_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `contact_number` varchar(20) NOT NULL,
  `registration_date` date NOT NULL,
  `approval_date` date NOT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `total_hours_completed` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `volunteer_info`
--

CREATE TABLE `volunteer_info` (
  `application_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `birthday` date NOT NULL,
  `sex` enum('Male','Female','Other') NOT NULL,
  `age` int(11) NOT NULL,
  `street_address` varchar(200) NOT NULL,
  `city` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `work` varchar(100) DEFAULT NULL,
  `workplace_school` varchar(100) DEFAULT NULL,
  `community_service_interest` text DEFAULT NULL,
  `volunteer_reason` text DEFAULT NULL,
  `pet_experience` text DEFAULT NULL,
  `special_skills` text DEFAULT NULL,
  `availability_frequency` text DEFAULT NULL,
  `availability_weekdays` tinyint(1) DEFAULT 0,
  `availability_evenings` tinyint(1) DEFAULT 0,
  `availability_weekends` tinyint(1) DEFAULT 0,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approval_date` date DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `volunteer_info`
--

INSERT INTO `volunteer_info` (`application_id`, `first_name`, `last_name`, `email`, `phone_number`, `birthday`, `sex`, `age`, `street_address`, `city`, `province`, `work`, `workplace_school`, `community_service_interest`, `volunteer_reason`, `pet_experience`, `special_skills`, `availability_frequency`, `availability_weekdays`, `availability_evenings`, `availability_weekends`, `submission_date`, `approval_status`, `approval_date`, `approved_by`) VALUES
(8, 'mark', 'benjie', 'markarabe/2@gmail.com', '091111111111', '2025-10-09', 'Female', 25, 'caloocan', 'caloocan', 'ncr', 'tambay', 'grc', 'yes', 'yes', 'yes', 'yesye', 'yes', 1, 1, 0, '2025-10-20 09:15:57', 'pending', NULL, NULL),
(9, 'mark', 'benjie', 'markarabe/2@gmail.com', '091111111111', '2025-10-09', 'Female', 25, 'caloocan', 'caloocan', 'ncr', 'tambay', 'grc', 'yes', 'yes', 'yes', 'yesye', 'yes', 1, 1, 0, '2025-10-20 09:16:15', 'pending', NULL, NULL),
(10, 'dog', 'adsa', 'asda@adas', 'dad', '2025-10-10', 'Male', 32, 'asds', 'asda', 'ada', 'asda', 'adas', 'adas', 'adsa', 'asda', 'DASD', 'ADA', 0, 1, 0, '2025-10-20 09:17:08', 'pending', NULL, NULL),
(11, 'Hazel', 'Convicto', 'hazelannconvicto@gmail.com', '092388382', '2003-12-16', 'Female', 21, '156 Kapayapaan na Magulo St.', 'caloocan', 'Manila', 'Barista', 'Dikoalam', 'yes', 'cause i just want it', 'bastaaa', 'walking and running', 'once a month', 1, 0, 0, '2025-10-21 17:36:10', 'pending', NULL, NULL),
(12, 'Hazel', 'Convicto', 'haze@gmail.com', '092928317', '2006-12-17', 'Female', 19, 'hshhs', 'shhshhs', 'shhsshs', 'ewan', 'hshshs', 'gsgsg', 'hshshsh', 'shhshsh', 'shshsh', 'idk..', 1, 0, 0, '2025-10-22 03:22:21', 'pending', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_timeline`
--
ALTER TABLE `activity_timeline`
  ADD PRIMARY KEY (`activity_id`),
  ADD KEY `volunteer_id` (`volunteer_id`),
  ADD KEY `assigned_by` (`assigned_by`);

--
-- Indexes for table `adoptionapplications`
--
ALTER TABLE `adoptionapplications`
  ADD PRIMARY KEY (`AdoptionAppID`);

--
-- Indexes for table `caretakers`
--
ALTER TABLE `caretakers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `caretaking`
--
ALTER TABLE `caretaking`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `dailycaretaking`
--
ALTER TABLE `dailycaretaking`
  ADD PRIMARY KEY (`DailyRecordID`),
  ADD KEY `PetKey` (`PetKey`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`donation_id`);

--
-- Indexes for table `donation_report`
--
ALTER TABLE `donation_report`
  ADD PRIMARY KEY (`DonationID`);

--
-- Indexes for table `donors`
--
ALTER TABLE `donors`
  ADD PRIMARY KEY (`donor_id`);

--
-- Indexes for table `ownersupport`
--
ALTER TABLE `ownersupport`
  ADD PRIMARY KEY (`SupportLogID`),
  ADD KEY `PetKey` (`PetKey`);

--
-- Indexes for table `performance_evaluations`
--
ALTER TABLE `performance_evaluations`
  ADD PRIMARY KEY (`evaluation_id`),
  ADD KEY `volunteer_id` (`volunteer_id`),
  ADD KEY `evaluated_by` (`evaluated_by`);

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
  ADD PRIMARY KEY (`id`),
  ADD KEY `volunteer_id` (`volunteer_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `rehomedpets`
--
ALTER TABLE `rehomedpets`
  ADD PRIMARY KEY (`RehomeID`),
  ADD KEY `PetKey` (`PetKey`);

--
-- Indexes for table `rehomingapplications`
--
ALTER TABLE `rehomingapplications`
  ADD PRIMARY KEY (`ApplicationID`),
  ADD KEY `fk_rhm_id` (`PetKey`);

--
-- Indexes for table `rescuehistory`
--
ALTER TABLE `rescuehistory`
  ADD PRIMARY KEY (`HistoryID`),
  ADD KEY `PetKey` (`PetKey`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`task_id`),
  ADD KEY `idx_caretaker` (`caretaker_name`);

--
-- Indexes for table `user_access_db`
--
ALTER TABLE `user_access_db`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `volunteers`
--
ALTER TABLE `volunteers`
  ADD PRIMARY KEY (`volunteer_id`),
  ADD UNIQUE KEY `application_id` (`application_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `volunteer_info`
--
ALTER TABLE `volunteer_info`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `created_by_fk` (`approved_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_timeline`
--
ALTER TABLE `activity_timeline`
  MODIFY `activity_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `adoptionapplications`
--
ALTER TABLE `adoptionapplications`
  MODIFY `AdoptionAppID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `caretakers`
--
ALTER TABLE `caretakers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `caretaking`
--
ALTER TABLE `caretaking`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'Primary Key for Caretaking Log';

--
-- AUTO_INCREMENT for table `dailycaretaking`
--
ALTER TABLE `dailycaretaking`
  MODIFY `DailyRecordID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `donation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `donation_report`
--
ALTER TABLE `donation_report`
  MODIFY `DonationID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `donors`
--
ALTER TABLE `donors`
  MODIFY `donor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `ownersupport`
--
ALTER TABLE `ownersupport`
  MODIFY `SupportLogID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `performance_evaluations`
--
ALTER TABLE `performance_evaluations`
  MODIFY `evaluation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `petassessments`
--
ALTER TABLE `petassessments`
  MODIFY `AssessmentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pets`
--
ALTER TABLE `pets`
  MODIFY `PetKey` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `pet_rescue_admin_schedule`
--
ALTER TABLE `pet_rescue_admin_schedule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rehomedpets`
--
ALTER TABLE `rehomedpets`
  MODIFY `RehomeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `rehomingapplications`
--
ALTER TABLE `rehomingapplications`
  MODIFY `ApplicationID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rescuehistory`
--
ALTER TABLE `rescuehistory`
  MODIFY `HistoryID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `task_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_access_db`
--
ALTER TABLE `user_access_db`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `volunteers`
--
ALTER TABLE `volunteers`
  MODIFY `volunteer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `volunteer_info`
--
ALTER TABLE `volunteer_info`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_timeline`
--
ALTER TABLE `activity_timeline`
  ADD CONSTRAINT `activity_timeline_ibfk_1` FOREIGN KEY (`volunteer_id`) REFERENCES `volunteers` (`volunteer_id`),
  ADD CONSTRAINT `activity_timeline_ibfk_2` FOREIGN KEY (`assigned_by`) REFERENCES `user_access_db` (`user_id`);

--
-- Constraints for table `dailycaretaking`
--
ALTER TABLE `dailycaretaking`
  ADD CONSTRAINT `dailycaretaking_ibfk_1` FOREIGN KEY (`PetKey`) REFERENCES `pets` (`PetKey`);

--
-- Constraints for table `ownersupport`
--
ALTER TABLE `ownersupport`
  ADD CONSTRAINT `ownersupport_ibfk_1` FOREIGN KEY (`PetKey`) REFERENCES `pets` (`PetKey`);

--
-- Constraints for table `performance_evaluations`
--
ALTER TABLE `performance_evaluations`
  ADD CONSTRAINT `performance_evaluations_ibfk_1` FOREIGN KEY (`volunteer_id`) REFERENCES `volunteers` (`volunteer_id`),
  ADD CONSTRAINT `performance_evaluations_ibfk_2` FOREIGN KEY (`evaluated_by`) REFERENCES `user_access_db` (`user_id`);

--
-- Constraints for table `petassessments`
--
ALTER TABLE `petassessments`
  ADD CONSTRAINT `petassessments_ibfk_1` FOREIGN KEY (`PetKey`) REFERENCES `pets` (`PetKey`);

--
-- Constraints for table `pet_rescue_admin_schedule`
--
ALTER TABLE `pet_rescue_admin_schedule`
  ADD CONSTRAINT `pet_rescue_admin_schedule_ibfk_1` FOREIGN KEY (`volunteer_id`) REFERENCES `volunteers` (`volunteer_id`),
  ADD CONSTRAINT `pet_rescue_admin_schedule_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `user_access_db` (`user_id`);

--
-- Constraints for table `rehomedpets`
--
ALTER TABLE `rehomedpets`
  ADD CONSTRAINT `rehomedpets_ibfk_1` FOREIGN KEY (`PetKey`) REFERENCES `pets` (`PetKey`);

--
-- Constraints for table `rehomingapplications`
--
ALTER TABLE `rehomingapplications`
  ADD CONSTRAINT `fk_rhm_id` FOREIGN KEY (`PetKey`) REFERENCES `pets` (`PetKey`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `rescuehistory`
--
ALTER TABLE `rescuehistory`
  ADD CONSTRAINT `rescuehistory_ibfk_1` FOREIGN KEY (`PetKey`) REFERENCES `pets` (`PetKey`);

--
-- Constraints for table `volunteers`
--
ALTER TABLE `volunteers`
  ADD CONSTRAINT `volunteers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user_access_db` (`user_id`),
  ADD CONSTRAINT `volunteers_ibfk_2` FOREIGN KEY (`application_id`) REFERENCES `volunteer_info` (`application_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
