-- phpMyAdmin SQL Dump
-- version 5.0.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 24, 2025 at 07:44 AM
-- Server version: 10.4.11-MariaDB
-- PHP Version: 7.4.2

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mceme_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `department_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `name`, `department_id`) VALUES
(1, 'DEE(NW)-71A', 1),
(2, 'DEE(R)-95', 4);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `faculty_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `faculty_id`) VALUES
(1, 'Computer System', 1),
(2, 'department of Avn tech', 2),
(3, 'CE Dept', 1),
(4, 'Radar Dept', 1);

-- --------------------------------------------------------

--
-- Table structure for table `document_categories`
--

CREATE TABLE `document_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `hod_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `document_categories`
--

INSERT INTO `document_categories` (`id`, `name`, `hod_id`) VALUES
(1, 'Feasibility report', 3),
(2, 'Project Presentation', 3),
(3, 'Project Report', 3);

-- --------------------------------------------------------

--
-- Table structure for table `faculties`
--

CREATE TABLE `faculties` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `faculties`
--

INSERT INTO `faculties` (`id`, `name`) VALUES
(2, 'FAE(Faculty of Aeronautical Engr)'),
(1, 'FEL(Faculty of Electronics)');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Pending','Approved') NOT NULL DEFAULT 'Pending',
  `approved_by_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `request_date`, `status`, `approved_by_id`) VALUES
(1, 42, '2025-10-23 06:31:22', 'Approved', 3);

-- --------------------------------------------------------

--
-- Table structure for table `presentation_allotments`
--

CREATE TABLE `presentation_allotments` (
  `id` int(11) NOT NULL,
  `presentation_id` int(11) DEFAULT NULL,
  `syndicate_id` int(11) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `upload_date` timestamp NULL DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `presentation_allotments`
--

INSERT INTO `presentation_allotments` (`id`, `presentation_id`, `syndicate_id`, `file_name`, `file_path`, `upload_date`, `status`) VALUES
(1, 1, 1, 'SYNDICATE 1.pptx', 'uploads/presentations/pres_68fb06de11abc0.73619383.pptx', '2025-10-24 04:55:58', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `syndicate_id` int(11) DEFAULT NULL,
  `status` enum('New','Allotted-Dept','Allotted-Syndicate','In Progress','Completed','Archived') NOT NULL DEFAULT 'New',
  `type` enum('Normal','Confidential') NOT NULL DEFAULT 'Normal',
  `project_password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `allotted_dept_at` timestamp NULL DEFAULT NULL,
  `allotted_syndicate_at` timestamp NULL DEFAULT NULL,
  `created_by_dean_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `title`, `description`, `requirements`, `image_path`, `category_id`, `faculty_id`, `department_id`, `syndicate_id`, `status`, `type`, `project_password`, `created_at`, `allotted_dept_at`, `allotted_syndicate_at`, `created_by_dean_id`) VALUES
(1, 'CWN based portal for centralised project repository management system', 'CWN based portal for centralised project repository management system', 'Desktop PC\r\nEstablished LAN\r\nApache \r\nSQL', '../uploads/images/proj_img_68f8f358ddb2a8.07007315.jpg', 1, 1, 1, 1, 'Allotted-Syndicate', 'Normal', NULL, '2025-10-23 07:13:28', '2025-10-23 07:19:04', '2025-10-23 07:19:31', 2),
(2, 'ai based radar survelance radar', 'ai based radar survelance radar', 'AI Based radar surveillance system based on BFSR\r\nHW- Desktop PC, established LAN\r\nS/W- Apache/IIS, SQL', '../uploads/images/proj_img_68f8f12601b2a4.50449482.jpg', 1, 1, 1, 2, 'Allotted-Syndicate', 'Confidential', '$2y$10$dmdudSIu3L0I4GkHvjkvBuVo2.X8C/hvW6PbH71hi.cpfyApKAWRa', '2025-10-23 07:13:28', '2025-10-23 07:19:39', '2025-10-23 07:19:53', 2),
(3, 'Modification on svl radar', 'Modification on svl radar', 'Modification on svl radar', NULL, 4, 1, 4, NULL, 'Allotted-Dept', 'Confidential', '$2y$10$Va3eN96Jxbslas1eyhsI0.4jgyjBRgGGE3zgNm8F7fiNm2NKqgTqm', '2025-10-23 07:13:28', '2025-10-23 07:19:48', NULL, 2),
(4, 'CWN based portal for library management system', 'Library Management System\r\nonline apply for book issue\r\nonline download of projects', 'Library Management System\r\nonline apply for book issue\r\nonline download of projects', NULL, 1, 1, 1, NULL, 'Allotted-Dept', 'Normal', NULL, '2025-10-24 04:43:13', NULL, NULL, 2),
(5, 'Web Based portal for salary management system', 'Payroll management system \r\ncivil employess of MCEME\r\nmanage all addl implementations', 'Payroll management system \r\ncivil employess of MCEME\r\nmanage all addl implementations', NULL, 1, 1, NULL, NULL, 'New', 'Normal', NULL, '2025-10-24 05:42:07', NULL, NULL, 2);

-- --------------------------------------------------------

--
-- Table structure for table `project_categories`
--

CREATE TABLE `project_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_by_dean_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `project_categories`
--

INSERT INTO `project_categories` (`id`, `name`, `created_by_dean_id`) VALUES
(1, 'Web Based Portals', 2),
(2, 'Web Based Portals', 2),
(3, 'ai based avn modification', 50),
(4, 'Radar Modification', 2);

-- --------------------------------------------------------

--
-- Table structure for table `project_diary`
--

CREATE TABLE `project_diary` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `entry_date` date NOT NULL,
  `entry_text` text NOT NULL,
  `status` enum('Pending','Approved') NOT NULL DEFAULT 'Pending',
  `approved_by_hod_id` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `project_diary`
--

INSERT INTO `project_diary` (`id`, `project_id`, `student_id`, `entry_date`, `entry_text`, `status`, `approved_by_hod_id`, `approved_at`, `created_at`) VALUES
(1, 1, 27, '2025-10-23', 'meet DS with feasibility content', 'Approved', 3, '2025-10-23 10:29:43', '2025-10-23 10:25:37');

-- --------------------------------------------------------

--
-- Table structure for table `project_documents`
--

CREATE TABLE `project_documents` (
  `id` int(11) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `project_documents`
--

INSERT INTO `project_documents` (`id`, `project_id`, `student_id`, `category_id`, `file_name`, `file_path`, `upload_date`, `status`, `notes`) VALUES
(1, 1, 27, 1, 'Feasibility Report.docx', '../uploads/documents/doc_68f98d14b447c8.37376006.docx', '2025-10-23 02:04:04', 'Approved', NULL),
(2, 1, 27, 2, 'SYNDICATE 1.pptx', 'uploads/documents/doc_68f9cb5675a800.69816511.pptx', '2025-10-23 06:29:42', 'Approved', NULL),
(3, 2, 42, 2, 'SYNDICATE 2.pptx', 'uploads/documents/doc_68f9cb8d583bc6.60850248.pptx', '2025-10-23 06:30:37', 'Approved', NULL),
(4, 1, 27, 3, 'Project Booklet.docx', 'uploads/documents/doc_68fb049007db47.45448176.docx', '2025-10-24 04:46:08', 'Pending', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `syndicates`
--

CREATE TABLE `syndicates` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `ds_name` varchar(100) DEFAULT NULL,
  `ads_name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `syndicates`
--

INSERT INTO `syndicates` (`id`, `name`, `department_id`, `ds_name`, `ads_name`) VALUES
(1, 'syndicate(01)-71A', 1, 'Maj Kaushal Joshi', 'Sub P S Ravaliya'),
(2, 'syndicate(02)-71A', 1, 'Capt Sushil Ayer', 'Sub NP Yadav');

-- --------------------------------------------------------

--
-- Table structure for table `technical_presentations`
--

CREATE TABLE `technical_presentations` (
  `id` int(11) NOT NULL,
  `topic` varchar(255) NOT NULL,
  `presentation_date` date DEFAULT NULL,
  `hod_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `technical_presentations`
--

INSERT INTO `technical_presentations` (`id`, `topic`, `presentation_date`, `hod_id`) VALUES
(1, 'AI Driven Devp Tools', '2025-10-16', 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','dean','hod','student') NOT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `syndicate_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `faculty_id`, `department_id`, `course_id`, `syndicate_id`, `created_at`) VALUES
(1, 'admin', '$2y$10$XP6ZUB9v2uO5klrU0mhTm.Y4bciHU/bGC8q4jeZst0ERMH4CMF8ES', 'Super Admin', NULL, 'admin', NULL, NULL, NULL, NULL, '2025-10-22 10:49:10'),
(2, 'dean_fel', '$2y$10$XP6ZUB9v2uO5klrU0mhTm.Y4bciHU/bGC8q4jeZst0ERMH4CMF8ES', 'brig vasudeva', 'dean_fel@mceme.com', 'dean', 1, NULL, NULL, NULL, '2025-10-22 11:08:19'),
(3, 'hod_cs', '$2y$10$XP6ZUB9v2uO5klrU0mhTm.Y4bciHU/bGC8q4jeZst0ERMH4CMF8ES', 'Col Mitesh rana', 'hod_cs@mceme.com', 'hod', 1, 1, NULL, NULL, '2025-10-22 12:54:47'),
(27, '17024239A', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'ATAPADKAR SANTOSH SOPAN', '17024239A@mceme.com', 'student', 1, 1, 1, 1, '2025-10-22 14:30:33'),
(28, '17026550Y', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'LALIT MUDGIL', '17026550Y@mceme.com', 'student', 1, 1, 1, 1, '2025-10-22 14:30:33'),
(29, '17026999F', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'VISHNU RP', '17026999F@mceme.com', 'student', 1, 1, 1, 1, '2025-10-22 14:30:33'),
(30, '17027310N', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'AS REDDY', '17027310N@mceme.com', 'student', 1, 1, 1, 1, '2025-10-22 14:30:33'),
(31, '17027488K', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'AVIJIT MIDYA', '17027488K@mceme.com', 'student', 1, 1, 1, 2, '2025-10-22 14:30:33'),
(32, '17017210P', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'TALAP SANTOSH', '17017210P@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(33, '17006048H', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'SUBODH KUMAR', '17006048H@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(34, '17024954H', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'SURJUT KUMAR', '17024954H@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(35, '17019182M', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'WERULKAR DEEPAK', '17019182M@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(36, '17012623P', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'RAMKISHAN BK', '17012623P@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(37, '17007441X', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'TIWARI ASHVINI', '17007441X@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(38, '17026744F', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'BIPIN KR SINGH', '17026744F@mceme.com', 'student', 1, 1, 1, 2, '2025-10-22 14:30:33'),
(39, '17026201P', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'JAKARUL ISLAM', '17026201P@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(40, '17016793W', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'S PARAMANIK', '17016793W@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(41, '17017004L', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'KARTIK JANA', '17017004L@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(42, '17026783A', '$2y$10$lLga89Qij6fOYsw85zuiGuUNKyzu9IrMuymA8CQRe5N/QypTw5XFC', 'AJAY KR NATH', '17026783A@mceme.com', 'student', 1, 1, 1, 2, '2025-10-22 14:30:33'),
(43, '17026167A', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'H VAIPHEI', '17026167A@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(44, '17019689N', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'VIKAS SINGH NEGI', '17019689N@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(45, '17014289X', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'AJIT SINGH', '17014289X@mceme.com', 'student', 1, 1, 1, 2, '2025-10-22 14:30:33'),
(46, '17016090P', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'NIVED AC', '17016090P@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(47, '17030175W', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'JITHIN A', '17030175W@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(48, '17026650K', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'LAKSHMAN RAO', '17026650K@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(49, '17029314H', '$2y$10$4wEkQt3UUQ.kfnNAZN5b9OGxiQpD0JqX/9CZWTVwEa6mxlbgu1TwO', 'S HOSSAIN', '17029314H@mceme.com', 'student', 1, 1, 1, NULL, '2025-10-22 14:30:33'),
(50, 'dean_fae', '$2y$10$Kgd7PZPr1oD.fPx/CmU2l.WKMH7Wu0nHoC2K//8s/uDhBO5IMa1Ya', 'Brig AAAA', 'dean_fae@mceme.com', 'dean', 2, NULL, NULL, NULL, '2025-10-23 06:57:40'),
(51, 'hod_avntech', '$2y$10$iNb.IJ7AOGRWcRr3q8rMsuwgYmqS8URSSAADX9l997RBmVYBewzGa', 'Col XXXXX', 'hod_avntech@mceme.com', 'hod', 2, 2, NULL, NULL, '2025-10-23 07:00:31'),
(52, 'hod_ce', '$2y$10$s72iIJIe.i3AD9J0diHHeewiVSIOQZ2rtvDAEUsXVi0r6I9tCTNjm', 'Col Ninadri Roy', 'hod_ce@mceme.com', 'hod', 1, 3, NULL, NULL, '2025-10-23 07:04:06'),
(53, 'hod_rc', '$2y$10$nnkbbis7NYohamQUVdQFTuV15CaKwQme/.kzvgmmksFV6GbDy7zKq', 'Col Henry Pasrija', 'hod_rc@mceme.com', 'hod', 1, 4, NULL, NULL, '2025-10-23 07:06:33');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `faculty_id` (`faculty_id`);

--
-- Indexes for table `document_categories`
--
ALTER TABLE `document_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hod_id` (`hod_id`);

--
-- Indexes for table `faculties`
--
ALTER TABLE `faculties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `approved_by_id` (`approved_by_id`);

--
-- Indexes for table `presentation_allotments`
--
ALTER TABLE `presentation_allotments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `presentation_id` (`presentation_id`),
  ADD KEY `fk_pa_syndicate` (`syndicate_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `faculty_id` (`faculty_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `created_by_dean_id` (`created_by_dean_id`),
  ADD KEY `fk_projects_syndicate` (`syndicate_id`);

--
-- Indexes for table `project_categories`
--
ALTER TABLE `project_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by_dean_id` (`created_by_dean_id`);

--
-- Indexes for table `project_diary`
--
ALTER TABLE `project_diary`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_entry` (`project_id`,`student_id`,`entry_date`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `approved_by_hod_id` (`approved_by_hod_id`);

--
-- Indexes for table `project_documents`
--
ALTER TABLE `project_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `syndicates`
--
ALTER TABLE `syndicates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `technical_presentations`
--
ALTER TABLE `technical_presentations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hod_id` (`hod_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `faculty_id` (`faculty_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `fk_users_syndicate` (`syndicate_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `document_categories`
--
ALTER TABLE `document_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `faculties`
--
ALTER TABLE `faculties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `presentation_allotments`
--
ALTER TABLE `presentation_allotments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `project_categories`
--
ALTER TABLE `project_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `project_diary`
--
ALTER TABLE `project_diary`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `project_documents`
--
ALTER TABLE `project_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `syndicates`
--
ALTER TABLE `syndicates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `technical_presentations`
--
ALTER TABLE `technical_presentations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `document_categories`
--
ALTER TABLE `document_categories`
  ADD CONSTRAINT `document_categories_ibfk_1` FOREIGN KEY (`hod_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `password_resets_ibfk_2` FOREIGN KEY (`approved_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `presentation_allotments`
--
ALTER TABLE `presentation_allotments`
  ADD CONSTRAINT `fk_pa_syndicate` FOREIGN KEY (`syndicate_id`) REFERENCES `syndicates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `presentation_allotments_ibfk_1` FOREIGN KEY (`presentation_id`) REFERENCES `technical_presentations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `presentation_allotments_ibfk_2` FOREIGN KEY (`syndicate_id`) REFERENCES `syndicates` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `fk_projects_syndicate` FOREIGN KEY (`syndicate_id`) REFERENCES `syndicates` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `project_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `projects_ibfk_2` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `projects_ibfk_3` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `projects_ibfk_4` FOREIGN KEY (`syndicate_id`) REFERENCES `syndicates` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `projects_ibfk_5` FOREIGN KEY (`created_by_dean_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `project_categories`
--
ALTER TABLE `project_categories`
  ADD CONSTRAINT `project_categories_ibfk_1` FOREIGN KEY (`created_by_dean_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `project_diary`
--
ALTER TABLE `project_diary`
  ADD CONSTRAINT `project_diary_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `project_diary_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `project_diary_ibfk_3` FOREIGN KEY (`approved_by_hod_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `project_documents`
--
ALTER TABLE `project_documents`
  ADD CONSTRAINT `project_documents_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `project_documents_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `project_documents_ibfk_3` FOREIGN KEY (`category_id`) REFERENCES `document_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `technical_presentations`
--
ALTER TABLE `technical_presentations`
  ADD CONSTRAINT `technical_presentations_ibfk_1` FOREIGN KEY (`hod_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_syndicate` FOREIGN KEY (`syndicate_id`) REFERENCES `syndicates` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_4` FOREIGN KEY (`syndicate_id`) REFERENCES `syndicates` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
