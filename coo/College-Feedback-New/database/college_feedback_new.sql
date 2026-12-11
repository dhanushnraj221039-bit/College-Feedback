-- ============================================================================
-- College Feedback Management System (College-Feedback-New)
-- Database Schema & Sample Demonstration Seed Data
-- Target RDBMS: MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
--
-- DEMO LOGIN CREDENTIALS (documented for prototype demonstration):
--   Admin Portal:
--     Username : admin   (or Email: admin@apextech.edu)
--     Password : Admin@123
--
--   Student Portal (all sample students use Password: Student@123):
--     1. Roll No: 24CSE001 | Name: Aarav Mehta  | Dept: CSE Sem 5 (0 submitted - ready for live demo!)
--     2. Roll No: 24CSE002 | Name: Diya Patel   | Dept: CSE Sem 5
--     3. Roll No: 24ECE001 | Name: Rohan Verma  | Dept: ECE Sem 5 (0 submitted - ready for live demo!)
--     4. Roll No: 24ECE002 | Name: Sneha Iyer   | Dept: ECE Sem 3
--
-- NOTE ON SAMPLE FEEDBACK:
--   Rows in `feedback` with `is_demo = 1` are explicitly flagged as pre-loaded
--   DEMONSTRATION DATA so reviewers can inspect reports immediately without
--   mistaking them for real student submissions.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `college_feedback_new`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `college_feedback_new`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `feedback_responses`;
DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `feedback_parameters`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `faculty`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `system_settings`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. System Settings (Active Feedback Period & Institution Branding)
-- ----------------------------------------------------------------------------
CREATE TABLE `system_settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Admins Table
-- ----------------------------------------------------------------------------
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(60) NOT NULL DEFAULT 'System Administrator',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admins_username` (`username`),
  UNIQUE KEY `uniq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Departments Table
-- ----------------------------------------------------------------------------
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `hod_name` VARCHAR(120) DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_departments_code` (`code`),
  UNIQUE KEY `uniq_departments_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Students Table
-- ----------------------------------------------------------------------------
CREATE TABLE `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `roll_number` VARCHAR(40) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026-27',
  `password_hash` VARCHAR(255) NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_students_roll` (`roll_number`),
  UNIQUE KEY `uniq_students_email` (`email`),
  KEY `idx_students_dept_sem` (`department_id`, `semester`),
  CONSTRAINT `fk_students_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Faculty Table
-- ----------------------------------------------------------------------------
CREATE TABLE `faculty` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` VARCHAR(40) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `designation` VARCHAR(100) NOT NULL DEFAULT 'Assistant Professor',
  `department_id` INT UNSIGNED NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_faculty_empid` (`employee_id`),
  UNIQUE KEY `uniq_faculty_email` (`email`),
  KEY `idx_faculty_department` (`department_id`),
  CONSTRAINT `fk_faculty_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Subjects Table
-- ----------------------------------------------------------------------------
CREATE TABLE `subjects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_code` VARCHAR(30) NOT NULL,
  `subject_name` VARCHAR(150) NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `faculty_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `credits` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_subjects_code` (`subject_code`),
  KEY `idx_subjects_dept_sem` (`department_id`, `semester`),
  KEY `idx_subjects_faculty` (`faculty_id`),
  CONSTRAINT `fk_subjects_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_subjects_faculty`
    FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Feedback Parameters Table
-- ----------------------------------------------------------------------------
CREATE TABLE `feedback_parameters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_parameters_title` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Feedback Submissions Table
-- ----------------------------------------------------------------------------
CREATE TABLE `feedback` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `faculty_id` INT UNSIGNED NOT NULL,
  `feedback_period` VARCHAR(60) NOT NULL,
  `average_rating` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  `comments` TEXT DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = pre-loaded demonstration data, 0 = real submission',
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_student_subject_faculty_period` (`student_id`, `subject_id`, `faculty_id`, `feedback_period`),
  KEY `idx_feedback_faculty` (`faculty_id`),
  KEY `idx_feedback_subject` (`subject_id`),
  KEY `idx_feedback_period` (`feedback_period`),
  CONSTRAINT `fk_feedback_student`
    FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_faculty`
    FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Feedback Parameter Responses Table
-- ----------------------------------------------------------------------------
CREATE TABLE `feedback_responses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `feedback_id` INT UNSIGNED NOT NULL,
  `parameter_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_feedback_param` (`feedback_id`, `parameter_id`),
  KEY `idx_responses_parameter` (`parameter_id`),
  CONSTRAINT `fk_responses_feedback`
    FOREIGN KEY (`feedback_id`) REFERENCES `feedback` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_responses_parameter`
    FOREIGN KEY (`parameter_id`) REFERENCES `feedback_parameters` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_rating_range` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

-- System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('active_feedback_period', '2026-27 ODD Semester'),
('college_name', 'Apex Institute of Technology'),
('college_tagline', 'Academic Quality & Faculty Feedback Portal');

-- 1 Administrator (Password: Admin@123)
INSERT INTO `admins` (`id`, `full_name`, `username`, `email`, `password_hash`, `role`) VALUES
(1, 'Dr. Rajesh Kulkarni', 'admin', 'admin@apextech.edu', '$2y$10$VDgR8LSv7KLT917AtrIcj.WXfQrihEBSeFG/blu2vyZbXTxmYCpci', 'Chief Academic Administrator');

-- 2 Departments
INSERT INTO `departments` (`id`, `code`, `name`, `hod_name`, `description`) VALUES
(1, 'CSE', 'Computer Science & Engineering', 'Dr. Ananya Sharma', 'Undergraduate and postgraduate programs in computing, algorithms, and software systems.'),
(2, 'ECE', 'Electronics & Communication Engineering', 'Dr. Vikram Nair', 'Programs in VLSI, embedded systems, telecommunications, and signal processing.');

-- 4 Students (Password for all sample students: Student@123)
INSERT INTO `students` (`id`, `roll_number`, `full_name`, `email`, `department_id`, `semester`, `academic_year`, `password_hash`, `status`) VALUES
(1, '24CSE001', 'Aarav Mehta', 'aarav.mehta@apextech.edu', 1, 5, '2026-27', '$2y$10$Entz/FTZ2lMsyvyAAr1Z2eAdg2xICA6eAEs6ZGA2sJrGTkNvdjEEe', 'active'),
(2, '24CSE002', 'Diya Patel', 'diya.patel@apextech.edu', 1, 5, '2026-27', '$2y$10$Entz/FTZ2lMsyvyAAr1Z2eAdg2xICA6eAEs6ZGA2sJrGTkNvdjEEe', 'active'),
(3, '24ECE001', 'Rohan Verma', 'rohan.verma@apextech.edu', 2, 5, '2026-27', '$2y$10$Entz/FTZ2lMsyvyAAr1Z2eAdg2xICA6eAEs6ZGA2sJrGTkNvdjEEe', 'active'),
(4, '24ECE002', 'Sneha Iyer', 'sneha.iyer@apextech.edu', 2, 3, '2026-27', '$2y$10$Entz/FTZ2lMsyvyAAr1Z2eAdg2xICA6eAEs6ZGA2sJrGTkNvdjEEe', 'active');

-- 4 Faculty Members
INSERT INTO `faculty` (`id`, `employee_id`, `full_name`, `email`, `designation`, `department_id`, `phone`, `status`) VALUES
(1, 'FAC101', 'Dr. Meera Krishnan', 'meera.krishnan@apextech.edu', 'Professor', 1, '9876543210', 'active'),
(2, 'FAC102', 'Prof. Arjun Deshmukh', 'arjun.deshmukh@apextech.edu', 'Associate Professor', 1, '9876543211', 'active'),
(3, 'FAC201', 'Dr. Kavita Menon', 'kavita.menon@apextech.edu', 'Professor', 2, '9876543212', 'active'),
(4, 'FAC202', 'Prof. Siddharth Rao', 'siddharth.rao@apextech.edu', 'Assistant Professor', 2, '9876543213', 'active');

-- 6 Subjects
INSERT INTO `subjects` (`id`, `subject_code`, `subject_name`, `department_id`, `faculty_id`, `semester`, `credits`, `status`) VALUES
(1, 'CS501', 'Database Management Systems', 1, 1, 5, 4, 'active'),
(2, 'CS502', 'Web Technologies & PHP', 1, 2, 5, 4, 'active'),
(3, 'CS503', 'Software Engineering', 1, 1, 5, 3, 'active'),
(4, 'EC501', 'Digital Signal Processing', 2, 3, 5, 4, 'active'),
(5, 'EC502', 'Microcontrollers & Embedded Systems', 2, 4, 5, 4, 'active'),
(6, 'EC301', 'Analog Electronic Circuits', 2, 3, 3, 4, 'active');

-- 6 Feedback Parameters
INSERT INTO `feedback_parameters` (`id`, `title`, `description`, `display_order`, `is_active`) VALUES
(1, 'Subject Knowledge', 'Command over the subject, conceptual depth, and practical examples.', 1, 1),
(2, 'Communication Skills', 'Clarity of explanation, voice projection, and classroom engagement.', 2, 1),
(3, 'Teaching Method', 'Structured delivery, visual demonstrations, and organized materials.', 3, 1),
(4, 'Time Management', 'Punctuality, balanced syllabus pacing, and effective lecture utilization.', 4, 1),
(5, 'Doubt Clarification', 'Responsiveness and patience while resolving student questions.', 5, 1),
(6, 'Overall Performance', 'Overall teaching effectiveness and learning value of the course.', 6, 1);

-- ----------------------------------------------------------------------------
-- Pre-loaded Demonstration Sample Feedback (Explicitly flagged is_demo = 1)
-- Note: 24CSE001 (Aarav Mehta) and 24ECE001 (Rohan Verma) intentionally have
-- zero submissions so they are completely ready for live demo submissions.
-- ----------------------------------------------------------------------------
INSERT INTO `feedback` (`id`, `student_id`, `subject_id`, `faculty_id`, `feedback_period`, `average_rating`, `comments`, `is_demo`, `submitted_at`) VALUES
(1, 2, 1, 1, '2026-27 ODD Semester', 4.67, '[Demonstration Data] Clear explanation of normalization and SQL query optimization with real schema examples.', 1, '2026-12-08 10:30:00'),
(2, 4, 6, 3, '2026-27 ODD Semester', 4.33, '[Demonstration Data] Well-paced lab demonstrations on operational amplifiers and circuit analysis.', 1, '2026-12-08 11:15:00');

INSERT INTO `feedback_responses` (`feedback_id`, `parameter_id`, `rating`) VALUES
(1, 1, 5), (1, 2, 5), (1, 3, 4), (1, 4, 4), (1, 5, 5), (1, 6, 5),
(2, 1, 5), (2, 2, 4), (2, 3, 4), (2, 4, 4), (2, 5, 5), (2, 6, 4);
