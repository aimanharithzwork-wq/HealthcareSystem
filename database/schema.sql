-- ============================================================
-- ClinicAI Healthcare System - Database Schema
-- Run this file in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS `healthcare_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `healthcare_system`;

-- ============================================================
-- USERS TABLE (patients & doctors share this table via role)
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(150) NOT NULL,
  `email`         VARCHAR(191) NOT NULL UNIQUE,
  `password`      VARCHAR(255) NOT NULL,
  `role`          ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient',
  `phone`         VARCHAR(20),
  `avatar`        VARCHAR(255),
  `date_of_birth` DATE,
  `gender`        ENUM('male','female','other'),
  `address`       TEXT,
  `blood_type`    ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-'),
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `email_verified_at` TIMESTAMP NULL,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- DOCTOR PROFILES
-- ============================================================
CREATE TABLE IF NOT EXISTS `doctor_profiles` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`          INT UNSIGNED NOT NULL UNIQUE,
  `specialization`   VARCHAR(150) NOT NULL,
  `license_number`   VARCHAR(100),
  `years_experience` INT UNSIGNED DEFAULT 0,
  `bio`              TEXT,
  `consultation_fee` DECIMAL(10,2) DEFAULT 0.00,
  `available_days`   VARCHAR(100) DEFAULT 'Mon,Tue,Wed,Thu,Fri',
  `start_time`       TIME DEFAULT '08:00:00',
  `end_time`         TIME DEFAULT '17:00:00',
  `slot_duration`    INT UNSIGNED DEFAULT 30,
  `rating`           DECIMAL(3,2) DEFAULT 0.00,
  `total_reviews`    INT UNSIGNED DEFAULT 0,
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- APPOINTMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `appointments` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `patient_id`     INT UNSIGNED NOT NULL,
  `doctor_id`      INT UNSIGNED NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `duration`       INT UNSIGNED DEFAULT 30,
  `status`         ENUM('pending','confirmed','cancelled','completed','no_show') NOT NULL DEFAULT 'pending',
  `type`           ENUM('in_person','telemedicine') NOT NULL DEFAULT 'in_person',
  `reason`         TEXT,
  `notes`          TEXT,
  `doctor_notes`   TEXT,
  `prescription`   TEXT,
  `follow_up_date` DATE,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX idx_doctor_date (`doctor_id`, `appointment_date`),
  INDEX idx_patient (`patient_id`),
  INDEX idx_status (`status`)
) ENGINE=InnoDB;

-- ============================================================
-- SYMPTOM CHECKER LOGS (AI Interactions)
-- ============================================================
CREATE TABLE IF NOT EXISTS `symptom_checks` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`          INT UNSIGNED,
  `session_id`       VARCHAR(64),
  `symptoms`         TEXT NOT NULL,
  `age`              INT UNSIGNED,
  `gender`           VARCHAR(10),
  `medical_history`  TEXT,
  `ai_response`      JSON,
  `suggested_specialization` VARCHAR(150),
  `urgency_level`    ENUM('low','medium','high','emergency') DEFAULT 'medium',
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX idx_user (`user_id`),
  INDEX idx_session (`session_id`)
) ENGINE=InnoDB;

-- ============================================================
-- MEDICAL RECORDS
-- ============================================================
CREATE TABLE IF NOT EXISTS `medical_records` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `patient_id`    INT UNSIGNED NOT NULL,
  `doctor_id`     INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED,
  `diagnosis`     TEXT,
  `treatment`     TEXT,
  `prescription`  TEXT,
  `lab_results`   TEXT,
  `vitals`        JSON,
  `attachments`   JSON,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- NOTIFICATIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT UNSIGNED NOT NULL,
  `type`       VARCHAR(50) NOT NULL,
  `title`      VARCHAR(255) NOT NULL,
  `message`    TEXT NOT NULL,
  `data`       JSON,
  `is_read`    TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX idx_user_read (`user_id`, `is_read`)
) ENGINE=InnoDB;

-- ============================================================
-- REVIEWS / RATINGS
-- ============================================================
CREATE TABLE IF NOT EXISTS `reviews` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `patient_id`     INT UNSIGNED NOT NULL,
  `doctor_id`      INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED,
  `rating`         TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
  `comment`        TEXT,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- REFRESH TOKENS (JWT)
-- ============================================================
CREATE TABLE IF NOT EXISTS `refresh_tokens` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT UNSIGNED NOT NULL,
  `token`      VARCHAR(255) NOT NULL UNIQUE,
  `expires_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin user (password: Admin@1234)
INSERT INTO `users` (`name`,`email`,`password`,`role`,`phone`,`gender`,`is_active`,`email_verified_at`) VALUES
('System Admin', 'admin@clinicai.com', '$2y$12$LQNbWi84bYj0bqbWjOl2N.RHv/X/S7BRVm4d8sezHqR9ZUmg7MBiK', 'admin', '+60123456789', 'male', 1, NOW());

-- Doctor users (password: Doctor@1234)
INSERT INTO `users` (`name`,`email`,`password`,`role`,`phone`,`gender`,`date_of_birth`,`is_active`,`email_verified_at`) VALUES
('Dr. Sarah Mitchell', 'sarah.mitchell@clinicai.com', '$2y$12$YtHi9Bd3mU5kTaSzSm0XK.JKVm5PRPjhBXi4P9ZEt2wqO3GCRVM.G', 'doctor', '+60123456780', 'female', '1985-03-15', 1, NOW()),
('Dr. James Tan', 'james.tan@clinicai.com', '$2y$12$YtHi9Bd3mU5kTaSzSm0XK.JKVm5PRPjhBXi4P9ZEt2wqO3GCRVM.G', 'doctor', '+60123456781', 'male', '1979-07-22', 1, NOW()),
('Dr. Aisha Rahman', 'aisha.rahman@clinicai.com', '$2y$12$YtHi9Bd3mU5kTaSzSm0XK.JKVm5PRPjhBXi4P9ZEt2wqO3GCRVM.G', 'doctor', '+60123456782', 'female', '1990-11-08', 1, NOW()),
('Dr. Michael Chen', 'michael.chen@clinicai.com', '$2y$12$YtHi9Bd3mU5kTaSzSm0XK.JKVm5PRPjhBXi4P9ZEt2wqO3GCRVM.G', 'doctor', '+60123456783', 'male', '1983-05-12', 1, NOW()),
('Dr. Priya Nair', 'priya.nair@clinicai.com', '$2y$12$YtHi9Bd3mU5kTaSzSm0XK.JKVm5PRPjhBXi4P9ZEt2wqO3GCRVM.G', 'doctor', '+60123456784', 'female', '1988-09-30', 1, NOW());

-- Doctor profiles
INSERT INTO `doctor_profiles` (`user_id`,`specialization`,`license_number`,`years_experience`,`bio`,`consultation_fee`,`available_days`,`start_time`,`end_time`,`slot_duration`,`rating`,`total_reviews`) VALUES
(2, 'General Practitioner', 'MMC-12345', 14, 'Experienced GP with focus on preventive care and chronic disease management.', 80.00, 'Mon,Tue,Wed,Thu,Fri', '08:00:00', '17:00:00', 30, 4.85, 127),
(3, 'Cardiologist', 'MMC-23456', 20, 'Board-certified cardiologist specializing in heart disease prevention and treatment.', 200.00, 'Mon,Wed,Fri', '09:00:00', '16:00:00', 45, 4.92, 89),
(4, 'Dermatologist', 'MMC-34567', 9, 'Expert in skin conditions, cosmetic dermatology, and skin cancer screening.', 150.00, 'Tue,Thu,Sat', '09:00:00', '18:00:00', 30, 4.78, 203),
(5, 'Pediatrician', 'MMC-45678', 16, 'Dedicated pediatrician committed to child health from newborns to teenagers.', 100.00, 'Mon,Tue,Wed,Thu,Fri', '08:00:00', '17:00:00', 30, 4.95, 312),
(6, 'Neurologist', 'MMC-56789', 11, 'Specialist in neurological disorders including migraines, epilepsy, and stroke.', 250.00, 'Mon,Thu', '10:00:00', '15:00:00', 60, 4.88, 67);

-- Patient users (password: Patient@1234)
INSERT INTO `users` (`name`,`email`,`password`,`role`,`phone`,`gender`,`date_of_birth`,`blood_type`,`address`,`is_active`,`email_verified_at`) VALUES
('John Doe', 'john.doe@email.com', '$2y$12$F.v2rlr0dIWqcN2m8/HOSe4lBaHAoZ3BHGLImM9ILYoKFjS9HBpUa', 'patient', '+60111111111', 'male', '1990-04-20', 'O+', '123 Jalan Ampang, Kuala Lumpur', 1, NOW()),
('Mary Wong', 'mary.wong@email.com', '$2y$12$F.v2rlr0dIWqcN2m8/HOSe4lBaHAoZ3BHGLImM9ILYoKFjS9HBpUa', 'patient', '+60122222222', 'female', '1985-08-15', 'A+', '45 Jalan Bukit Bintang, KL', 1, NOW()),
('Ahmad Razali', 'ahmad.razali@email.com', '$2y$12$F.v2rlr0dIWqcN2m8/HOSe4lBaHAoZ3BHGLImM9ILYoKFjS9HBpUa', 'patient', '+60133333333', 'male', '1978-12-03', 'B+', '78 Taman Melati, Selangor', 1, NOW());

-- Sample appointments
INSERT INTO `appointments` (`patient_id`,`doctor_id`,`appointment_date`,`appointment_time`,`status`,`type`,`reason`) VALUES
(7, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', 'confirmed', 'in_person', 'Annual health checkup and blood pressure monitoring'),
(8, 3, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00:00', 'pending', 'in_person', 'Chest pain and shortness of breath'),
(9, 4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'confirmed', 'in_person', 'Skin rash and itching on arms'),
(7, 5, DATE_ADD(CURDATE(), INTERVAL -7 DAY), '09:30:00', 'completed', 'in_person', 'Fever and cold symptoms'),
(8, 2, DATE_ADD(CURDATE(), INTERVAL -14 DAY), '11:00:00', 'completed', 'telemedicine', 'Follow-up consultation');

-- Sample review
INSERT INTO `reviews` (`patient_id`,`doctor_id`,`appointment_id`,`rating`,`comment`) VALUES
(7, 5, 4, 5, 'Dr. Mitchell was very thorough and caring. Highly recommend!'),
(8, 2, 5, 5, 'Excellent doctor, very professional and helpful.');
