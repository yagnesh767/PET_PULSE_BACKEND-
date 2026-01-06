-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 06, 2026 at 05:08 AM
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
-- Database: `petpulse`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_pet_memory`
--

CREATE TABLE `ai_pet_memory` (
  `id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `memory_type` varchar(100) NOT NULL,
  `memory_value` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_vet_chat`
--

CREATE TABLE `ai_vet_chat` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pet_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `sender` enum('user','ai') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `vet_id` int(11) DEFAULT NULL,
  `appointment_date` datetime NOT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `status` enum('Scheduled','Completed','Cancelled') DEFAULT 'Scheduled',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grooming_logs`
--

CREATE TABLE `grooming_logs` (
  `id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `grooming_type` varchar(100) NOT NULL,
  `grooming_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_activity`
--

CREATE TABLE `login_activity` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `monthly_health_summary`
--

CREATE TABLE `monthly_health_summary` (
  `id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `summary_month` varchar(7) NOT NULL,
  `summary_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `online_stores`
--

CREATE TABLE `online_stores` (
  `id` int(11) NOT NULL,
  `store_name` varchar(200) NOT NULL,
  `website_url` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pets`
--

CREATE TABLE `pets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pet_name` varchar(100) NOT NULL,
  `species` enum('Dog','Cat','Other') NOT NULL,
  `breed` varchar(100) DEFAULT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `birth_date` date DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pets`
--

INSERT INTO `pets` (`id`, `user_id`, `pet_name`, `species`, `breed`, `gender`, `birth_date`, `weight`, `image_url`, `created_at`) VALUES
(1, 2, 'helloooo', 'Dog', 'german shepherd ', 'Male', '2021-01-05', 20.00, NULL, '2026-01-05 17:15:05'),
(2, 2, 'hello ', 'Cat', 'german shepherd ', 'Male', '2021-01-05', 22.00, NULL, '2026-01-05 17:26:24'),
(3, 2, 'hello', 'Cat', 'googled ', 'Female', '2023-01-05', 15.00, NULL, '2026-01-05 18:01:19'),
(4, 2, 'shiry', 'Dog', 'hudco kk', 'Female', '2021-01-05', 23.00, NULL, '2026-01-05 18:11:40');

-- --------------------------------------------------------

--
-- Table structure for table `pet_medical_history`
--

CREATE TABLE `pet_medical_history` (
  `id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `record_type` enum('Medical','Grooming','Vaccine','Report','AI','Behavior') NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `record_date` date DEFAULT NULL,
  `veterinarian` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `severity` enum('Low','Medium','High') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pet_reminders`
--

CREATE TABLE `pet_reminders` (
  `id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `reminder_type` varchar(100) NOT NULL,
  `reminder_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `is_completed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pet_stores`
--

CREATE TABLE `pet_stores` (
  `id` int(11) NOT NULL,
  `store_name` varchar(200) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,6) DEFAULT NULL,
  `longitude` decimal(10,6) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pet_vaccines`
--

CREATE TABLE `pet_vaccines` (
  `id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `vaccine_name` varchar(150) NOT NULL,
  `vaccination_date` date NOT NULL,
  `next_due_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_premium` tinyint(1) NOT NULL DEFAULT 0,
  `verification_code` varchar(10) DEFAULT NULL,
  `verification_expiry` datetime DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `is_premium`, `verification_code`, `verification_expiry`, `is_verified`, `created_at`) VALUES
(1, 'Test User', 'test@example.com', '$2y$10$n9DJNL4Eo.9h0m8ZnY6fkO7nfuBt84d9lIvRxJgkJvs6X766Nit/e', 0, '949561', '2026-01-05 06:32:21', 0, '2026-01-05 05:22:21'),
(2, 'yagnesh', 'yagneshbattu07@gmail.com', '$2y$10$nVKz.m1OVIgaXlZfUVWc2./.PA.DS.ocIK/LasMTdMtEUZ4ZEQAkq', 0, NULL, NULL, 1, '2026-01-05 07:31:39');

-- --------------------------------------------------------

--
-- Table structure for table `vets`
--

CREATE TABLE `vets` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `clinic_name` varchar(200) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_pet_memory`
--
ALTER TABLE `ai_pet_memory`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pet_id` (`pet_id`);

--
-- Indexes for table `ai_vet_chat`
--
ALTER TABLE `ai_vet_chat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_pet_id` (`pet_id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pet_id` (`pet_id`),
  ADD KEY `idx_vet_id` (`vet_id`);

--
-- Indexes for table `grooming_logs`
--
ALTER TABLE `grooming_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pet_id` (`pet_id`);

--
-- Indexes for table `login_activity`
--
ALTER TABLE `login_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `monthly_health_summary`
--
ALTER TABLE `monthly_health_summary`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_pet_month` (`pet_id`,`summary_month`);

--
-- Indexes for table `online_stores`
--
ALTER TABLE `online_stores`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pets`
--
ALTER TABLE `pets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `pet_medical_history`
--
ALTER TABLE `pet_medical_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pet_id` (`pet_id`);

--
-- Indexes for table `pet_reminders`
--
ALTER TABLE `pet_reminders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pet_id` (`pet_id`);

--
-- Indexes for table `pet_stores`
--
ALTER TABLE `pet_stores`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pet_vaccines`
--
ALTER TABLE `pet_vaccines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pet_id` (`pet_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_email` (`email`);

--
-- Indexes for table `vets`
--
ALTER TABLE `vets`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_pet_memory`
--
ALTER TABLE `ai_pet_memory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_vet_chat`
--
ALTER TABLE `ai_vet_chat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `grooming_logs`
--
ALTER TABLE `grooming_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_activity`
--
ALTER TABLE `login_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `monthly_health_summary`
--
ALTER TABLE `monthly_health_summary`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `online_stores`
--
ALTER TABLE `online_stores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pets`
--
ALTER TABLE `pets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pet_medical_history`
--
ALTER TABLE `pet_medical_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pet_reminders`
--
ALTER TABLE `pet_reminders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pet_stores`
--
ALTER TABLE `pet_stores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pet_vaccines`
--
ALTER TABLE `pet_vaccines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vets`
--
ALTER TABLE `vets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_pet_memory`
--
ALTER TABLE `ai_pet_memory`
  ADD CONSTRAINT `fk_memory_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_vet_chat`
--
ALTER TABLE `ai_vet_chat`
  ADD CONSTRAINT `fk_chat_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_chat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `fk_appointment_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_appointment_vet` FOREIGN KEY (`vet_id`) REFERENCES `vets` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `grooming_logs`
--
ALTER TABLE `grooming_logs`
  ADD CONSTRAINT `fk_grooming_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `login_activity`
--
ALTER TABLE `login_activity`
  ADD CONSTRAINT `fk_login_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `monthly_health_summary`
--
ALTER TABLE `monthly_health_summary`
  ADD CONSTRAINT `fk_summary_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pets`
--
ALTER TABLE `pets`
  ADD CONSTRAINT `fk_pets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pet_medical_history`
--
ALTER TABLE `pet_medical_history`
  ADD CONSTRAINT `fk_medical_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pet_reminders`
--
ALTER TABLE `pet_reminders`
  ADD CONSTRAINT `fk_reminder_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pet_vaccines`
--
ALTER TABLE `pet_vaccines`
  ADD CONSTRAINT `fk_vaccine_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
