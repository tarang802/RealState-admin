-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Aug 01, 2025 at 03:57 PM
-- Server version: 10.11.10-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u247884947_realestate_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `email`) VALUES
(1, 'admin', '$2y$10$m8XjUcWTsugB6l.jyaqvjO.MhkVa8TkX8sDv6BJ7YtCpXskAEOA3e', 'dropwinggroups@gmail.com');

-- --------------------------------------------------------

--
-- Table structure for table `blog_posts`
--

CREATE TABLE `blog_posts` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blog_posts`
--

INSERT INTO `blog_posts` (`id`, `title`, `slug`, `content`, `image`, `created_at`) VALUES
(4, 'Do you gave a plot to build a plot?', 'do-you-gave-a-plot-to-build-a-plot', 'This article delves into the topic of \"Do you gave a plot to build a plot?\", offering key insights and analysis for prospective buyers and sellers in the current market.\r\n\r\n[Your main content goes here. You can expand on the key points, provide examples, and give your expert opinion.]\r\n\r\nIn conclusion, understanding \"Do you gave a plot to build a plot?\" is crucial for making informed real estate decisions. By keeping these points in mind, you can navigate the market with confidence.\r\n\r\nFor more personalized advice, feel free to contact one of our expert agents today.', '', '2025-07-03 17:11:59'),
(5, 'How to invest in Real Estate!', 'how-to-invest-in-real-estate', 'This article delves into the topic of \"How to invest in Real Estate!\", offering key insights and analysis for prospective buyers and sellers in the current market.\r\n\r\n[Your main content goes here. You can expand on the key points, provide examples, and give your expert opinion.]\r\n\r\nIn conclusion, understanding \"How to invest in Real Estate!\" is crucial for making informed real estate decisions. By keeping these points in mind, you can navigate the market with confidence.\r\n\r\nFor more personalized advice, feel free to contact one of our expert agents today.', '', '2025-07-03 17:12:17');

-- --------------------------------------------------------

--
-- Table structure for table `hero_images`
--

CREATE TABLE `hero_images` (
  `id` int(11) NOT NULL,
  `image_filename` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `display_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hero_images`
--

INSERT INTO `hero_images` (`id`, `image_filename`, `uploaded_at`, `display_order`) VALUES
(6, '1751544711_Demo - Test (2).png', '2025-07-03 12:11:51', 2),
(7, '1751544718_Demo - Test (1).png', '2025-07-03 12:11:58', 0),
(9, '1751984609_Demo - Test.png', '2025-07-08 14:23:29', 1);

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
--

CREATE TABLE `inquiries` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `property_name` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `configurations_interested` varchar(255) DEFAULT NULL,
  `wants_home_loan` tinyint(1) NOT NULL DEFAULT 0,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inquiries`
--

INSERT INTO `inquiries` (`id`, `property_id`, `property_name`, `name`, `phone`, `email`, `configurations_interested`, `wants_home_loan`, `submitted_at`) VALUES
(1, 6, 'Think Realty Housing', 'Santhosh V', '08838388566', 'iamsanthosh2425@gmail.com', '1BHK', 1, '2025-07-04 19:50:06'),
(2, 3, 'DDS', 'Kavin', '12344', 'dropwinggroups@gmail.com', '1BHK, 3BHK', 0, '2025-07-04 19:52:33'),
(3, 3, 'DDS', 'asasd', 'adadad', 'asda@sddd', '1BHK', 0, '2025-07-04 19:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `expires_at`) VALUES
(1, 'dropwinggroups@gmail.com', '57f62a84058227f32c71c72dc07fd1393f7fa2c1b977ce41f8c225d5c060dcb4', '2025-07-01 16:45:43');

-- --------------------------------------------------------

--
-- Table structure for table `properties`
--

CREATE TABLE `properties` (
  `id` int(11) NOT NULL,
  `property_code` varchar(20) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `property_type` varchar(100) DEFAULT NULL,
  `configuration` varchar(50) DEFAULT NULL,
  `facing` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `listing_type` varchar(50) DEFAULT 'For Sale',
  `location` varchar(100) DEFAULT NULL,
  `project_name` varchar(255) DEFAULT NULL,
  `size` varchar(100) DEFAULT NULL,
  `floor` varchar(100) DEFAULT NULL,
  `parking` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `price_unit` varchar(20) DEFAULT NULL,
  `rent` varchar(100) DEFAULT NULL,
  `deposit` varchar(100) DEFAULT NULL,
  `move_in_date` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `video_url` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`id`, `property_code`, `name`, `property_type`, `configuration`, `facing`, `status`, `listing_type`, `location`, `project_name`, `size`, `floor`, `parking`, `price`, `price_unit`, `rent`, `deposit`, `move_in_date`, `description`, `video_url`, `created_at`) VALUES
(28, 'DG-1753636038', 'Spacious Apartment ', 'Apartment', '4 BHK', 'North', 'Ready to move-in', 'For Sale', 'Koramangala ', 'Prestige Acropolis', '2998', '5', '1', 58000000.00, '0', '', '', 'Immediately', 'Experience the epitome of Koramangala luxury in this stunning 4BHK apartment at Prestige Acropolis.  Spanning an expansive 2998 sq. ft., this ready-to-move-in residence offers unparalleled space and sophistication.  Imagine waking up to breathtaking city views from your spacious balcony,  entertaining guests in your elegant living area, or retreating to the peace of your private sanctuary.  Prestige Acropolis provides an enviable lifestyle, with resort-style amenities and a prime Koramangala location that puts you within easy reach of everything this vibrant neighborhood offers.  Schedule your exclusive viewing today; this exceptional apartment won\'t last long.\r\n', 'uploads/videos/1753636036_68865cc427954_20240513_133214.mp4', '2025-07-27 17:07:18'),
(29, 'DG-1753636581', 'Lake Facing Apartment ', 'Apartment', '3 BHK', 'West', 'Ready to move-in', 'For Sale', 'Sarjapur Road', 'Apls Estates ', '2270', '6', '1', 20000000.00, '0', '', '', 'Immediately', 'Experience upscale living at Apls Estates, Sarjapur Road, in this stunning 3BHK apartment, now ready for immediate occupancy.  Boasting a generous 2270 sq ft of meticulously designed space, this home offers an exceptional blend of comfort and sophistication.  Imagine waking to abundant natural light, entertaining in elegant living areas, and retiring to spacious bedrooms, all within a thriving community.  Sarjapur Road\'s vibrant energy is at your doorstep, yet the tranquility of your private haven is perfectly preserved.  Schedule your viewing today and discover the epitome of modern apartment living.  Don\'t miss this opportunity!\r\n', 'uploads/videos/1753636579_68865ee394097_1000429937.mp4', '2025-07-27 17:16:21');

-- --------------------------------------------------------

--
-- Table structure for table `property_images`
--

CREATE TABLE `property_images` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `thumbnail_filename` varchar(255) NOT NULL,
  `display_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `property_images`
--

INSERT INTO `property_images` (`id`, `property_id`, `original_filename`, `thumbnail_filename`, `display_order`) VALUES
(15, 28, '28_1753636038_68865cc666b5f_20240513_133659.jpg', '28_1753636038_68865cc666b5f_20240513_133659.jpg', 0),
(16, 28, '28_1753636038_68865cc667a02_20240513_133704.jpg', '28_1753636038_68865cc667a02_20240513_133704.jpg', 1),
(17, 28, '28_1753636038_68865cc6685c6_20240513_133646.jpg', '28_1753636038_68865cc6685c6_20240513_133646.jpg', 2),
(18, 28, '28_1753636038_68865cc668f08_20240513_133635.jpg', '28_1753636038_68865cc668f08_20240513_133635.jpg', 3),
(19, 28, '28_1753636038_68865cc66c817_20240513_133623.jpg', '28_1753636038_68865cc66c817_20240513_133623.jpg', 4),
(20, 28, '28_1753636038_68865cc671d74_20240513_133614.jpg', '28_1753636038_68865cc671d74_20240513_133614.jpg', 5),
(21, 28, '28_1753636038_68865cc67679c_20240513_133605.jpg', '28_1753636038_68865cc67679c_20240513_133605.jpg', 6),
(22, 28, '28_1753636038_68865cc67a614_20240513_133554.jpg', '28_1753636038_68865cc67a614_20240513_133554.jpg', 7),
(23, 28, '28_1753636038_68865cc67f048_20240513_133544.jpg', '28_1753636038_68865cc67f048_20240513_133544.jpg', 8),
(24, 28, '28_1753636038_68865cc684644_20240513_133523.jpg', '28_1753636038_68865cc684644_20240513_133523.jpg', 9),
(25, 28, '28_1753636038_68865cc689533_20240513_133516.jpg', '28_1753636038_68865cc689533_20240513_133516.jpg', 10),
(26, 28, '28_1753636038_68865cc68e2f8_20240513_133508.jpg', '28_1753636038_68865cc68e2f8_20240513_133508.jpg', 11),
(27, 28, '28_1753636038_68865cc693d2c_20240513_133500.jpg', '28_1753636038_68865cc693d2c_20240513_133500.jpg', 12),
(28, 28, '28_1753636038_68865cc6992dc_20240513_133210.jpg', '28_1753636038_68865cc6992dc_20240513_133210.jpg', 13);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `hero_images`
--
ALTER TABLE `hero_images`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `properties`
--
ALTER TABLE `properties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `property_code` (`property_code`);

--
-- Indexes for table `property_images`
--
ALTER TABLE `property_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `property_id` (`property_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `blog_posts`
--
ALTER TABLE `blog_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `hero_images`
--
ALTER TABLE `hero_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `inquiries`
--
ALTER TABLE `inquiries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `properties`
--
ALTER TABLE `properties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `property_images`
--
ALTER TABLE `property_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `property_images`
--
ALTER TABLE `property_images`
  ADD CONSTRAINT `property_images_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
