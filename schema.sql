-- ============================================================================
-- Crime Reporting System - Database Schema & Sample Data
-- Database: crime_reporting_system
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `crime_reporting_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `crime_reporting_system`;

-- Drop tables in reverse dependency order for clean re-import
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `status_logs`;
DROP TABLE IF EXISTS `assignments`;
DROP TABLE IF EXISTS `evidence`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `crime_types`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Table: users (Citizens, Police Officers, and Admins)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` VARCHAR(255) DEFAULT NULL,
    `badge_number` VARCHAR(30) DEFAULT NULL,
    `department` VARCHAR(80) DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('citizen', 'officer', 'admin') NOT NULL DEFAULT 'citizen',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_badge` (`badge_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Table: crime_types (Crime Categories)
-- ----------------------------------------------------------------------------
CREATE TABLE `crime_types` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `severity` ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_crime_types_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Table: complaints (Core Crime Reports)
-- ----------------------------------------------------------------------------
CREATE TABLE `complaints` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `complaint_code` VARCHAR(20) NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `crime_type_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `incident_date` DATE NOT NULL,
    `location` VARCHAR(150) NOT NULL,
    `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('Pending', 'Under Investigation', 'Resolved', 'Rejected') NOT NULL DEFAULT 'Pending',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_complaints_code` (`complaint_code`),
    KEY `idx_complaints_user` (`user_id`),
    KEY `idx_complaints_type` (`crime_type_id`),
    KEY `idx_complaints_status` (`status`),
    KEY `idx_complaints_date` (`incident_date`),
    CONSTRAINT `fk_complaints_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_complaints_crime_type` FOREIGN KEY (`crime_type_id`) REFERENCES `crime_types` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Table: evidence (Uploaded Image Evidence)
-- ----------------------------------------------------------------------------
CREATE TABLE `evidence` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `complaint_id` INT UNSIGNED NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `file_type` VARCHAR(50) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL,
    `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_evidence_complaint` (`complaint_id`),
    CONSTRAINT `fk_evidence_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Table: assignments (Complaint Assigned to Police Officer)
-- ----------------------------------------------------------------------------
CREATE TABLE `assignments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `complaint_id` INT UNSIGNED NOT NULL,
    `officer_id` INT UNSIGNED NOT NULL,
    `assigned_by` INT UNSIGNED NOT NULL,
    `notes` VARCHAR(255) DEFAULT NULL,
    `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_assignments_complaint` (`complaint_id`),
    KEY `idx_assignments_officer` (`officer_id`),
    CONSTRAINT `fk_assignments_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_assignments_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_assignments_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Table: status_logs (Audit Trail & Investigation Remarks)
-- ----------------------------------------------------------------------------
CREATE TABLE `status_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `complaint_id` INT UNSIGNED NOT NULL,
    `updated_by` INT UNSIGNED NOT NULL,
    `old_status` VARCHAR(30) DEFAULT NULL,
    `new_status` VARCHAR(30) NOT NULL,
    `remarks` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_status_logs_complaint` (`complaint_id`),
    CONSTRAINT `fk_status_logs_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_status_logs_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Table: notifications (Citizen & Officer Alerts)
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `complaint_id` INT UNSIGNED NOT NULL,
    `message` VARCHAR(255) NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user` (`user_id`, `is_read`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_notifications_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SAMPLE DATA FOR TESTING
-- Passwords:
--   Admin   : Admin@123
--   Officer : Officer@123
--   Citizen : Citizen@123
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `address`, `badge_number`, `department`, `password_hash`, `role`, `status`) VALUES
(1, 'System Administrator', 'admin@crimereport.gov', '9800000001', 'Police Headquarters, Central Avenue', NULL, 'Central Command', '$2y$12$Fwg80lW5s4m.OIvypqmDae5evgCMIe6.B.XSp0BUs/70IJzNdKxBS', 'admin', 'active'),
(2, 'Inspector Rajesh Verma', 'officer1@crimereport.gov', '9800000011', 'Central Police Station', 'POL-1042', 'Cyber & Fraud Cell', '$2y$12$wkLs7G7tsJqE11JQhDwCR.DgLrd4QzKPb3IWn4nusTMmjQmmiki0a', 'officer', 'active'),
(3, 'SI Priya Nair', 'officer2@crimereport.gov', '9800000012', 'North Zone Police Station', 'POL-1088', 'Property & Theft Unit', '$2y$12$wkLs7G7tsJqE11JQhDwCR.DgLrd4QzKPb3IWn4nusTMmjQmmiki0a', 'officer', 'active'),
(4, 'Aarav Sharma', 'citizen1@example.com', '9876543210', '42 MG Road, City Center', NULL, NULL, '$2y$12$mG40XaFkifwicFb3AFispu1aC7q9EyKrTCIoKtu6.G3cq/oHP2S/6', 'citizen', 'active'),
(5, 'Meera Patel', 'citizen2@example.com', '9876543211', '18 Sector 14, Green Park', NULL, NULL, '$2y$12$mG40XaFkifwicFb3AFispu1aC7q9EyKrTCIoKtu6.G3cq/oHP2S/6', 'citizen', 'active');

INSERT INTO `crime_types` (`id`, `name`, `description`, `severity`) VALUES
(1, 'Theft & Burglary', 'Stealing of personal property, house break-ins, or vehicle theft.', 'High'),
(2, 'Cyber Crime', 'Online financial fraud, phishing, identity theft, or hacking.', 'High'),
(3, 'Assault & Harassment', 'Physical assault, threats, stalking, or public harassment.', 'Critical'),
(4, 'Vandalism & Property Damage', 'Intentional damage to public or private property.', 'Medium'),
(5, 'Traffic & Hit-and-Run', 'Reckless driving incidents, hit-and-run accidents, or road rage.', 'High'),
(6, 'Missing Person / Property', 'Reports of missing individuals, documents, or valuables.', 'Medium');

INSERT INTO `complaints` (`id`, `complaint_code`, `user_id`, `crime_type_id`, `title`, `description`, `incident_date`, `location`, `is_anonymous`, `status`, `created_at`) VALUES
(1, 'CR-2026-0001', 4, 1, 'Two-Wheeler Stolen Outside Metro Station', 'My black commuter motorcycle was parked near Gate 2 of MG Road Metro Station at 6:30 PM and was missing when I returned at 8:00 PM.', '2026-01-14', 'MG Road', 0, 'Resolved', '2026-01-14 20:45:00'),
(2, 'CR-2026-0002', 5, 2, 'UPI Phishing Fraud Call', 'Received a fraudulent customer care call claiming KYC expiry and lost Rs. 15,000 via an unauthorized UPI link.', '2026-02-09', 'Sector 14', 0, 'Under Investigation', '2026-02-09 14:20:00'),
(3, 'CR-2026-0003', 4, 4, 'Streetlight & Park Bench Vandalism', 'Several newly installed benches and two streetlights in the community park were damaged late at night.', '2026-03-21', 'Civil Lines', 1, 'Resolved', '2026-03-22 09:10:00'),
(4, 'CR-2026-0004', 5, 5, 'Hit-and-Run Near Railway Crossing', 'A speeding white sedan hit a parked delivery scooter near Station Road and fled without stopping.', '2026-04-17', 'Station Road', 0, 'Under Investigation', '2026-04-17 19:05:00'),
(5, 'CR-2026-0005', 4, 2, 'Fake E-Commerce Website Scam', 'Ordered electronics from a sponsored social media store that never delivered and blocked all communication.', '2026-06-11', 'MG Road', 0, 'Rejected', '2026-06-11 11:30:00'),
(6, 'CR-2026-0006', 5, 3, 'Late Night Shop Disturbance & Threat', 'Two individuals threatened the shopkeeper and broke display glass outside the pharmacy.', '2026-08-05', 'Sector 14', 0, 'Under Investigation', '2026-08-05 22:15:00'),
(7, 'CR-2026-0007', 4, 1, 'Laptop Bag Snatched at Bus Stop', 'While waiting at the MG Road central bus stop, a person on a scooter snatched my backpack containing my laptop.', '2026-10-19', 'MG Road', 0, 'Pending', '2026-10-19 17:40:00'),
(8, 'CR-2026-0008', 5, 6, 'Lost Original Property Deed Folder', 'A blue document folder containing property registration papers went missing during travel.', '2026-11-28', 'Indira Nagar', 0, 'Pending', '2026-11-28 16:00:00');

INSERT INTO `assignments` (`complaint_id`, `officer_id`, `assigned_by`, `notes`, `assigned_at`) VALUES
(1, 3, 1, 'Check metro station CCTV footage between 6 PM and 8 PM.', '2026-01-15 09:00:00'),
(2, 2, 1, 'Coordinate with bank nodal officer to freeze beneficiary account.', '2026-02-10 10:15:00'),
(3, 3, 1, 'Dispatch night patrol team for local witness inquiry.', '2026-03-22 11:00:00'),
(4, 3, 1, 'Collect traffic camera recordings from Station Road junction.', '2026-04-18 09:30:00'),
(5, 2, 1, 'Verify domain registration and payment gateway details.', '2026-06-12 10:00:00'),
(6, 2, 1, 'Record complainant statement and inspect pharmacy CCTV.', '2026-08-06 08:45:00');

INSERT INTO `status_logs` (`complaint_id`, `updated_by`, `old_status`, `new_status`, `remarks`, `created_at`) VALUES
(1, 4, NULL, 'Pending', 'Complaint submitted by citizen.', '2026-01-14 20:45:00'),
(1, 3, 'Pending', 'Under Investigation', 'CCTV footage from Metro Gate 2 reviewed; suspect vehicle identified.', '2026-01-16 14:30:00'),
(1, 3, 'Under Investigation', 'Resolved', 'Stolen motorcycle recovered near Ring Road checkpoint and returned to owner.', '2026-01-25 16:45:00'),
(2, 5, NULL, 'Pending', 'Complaint submitted by citizen.', '2026-02-09 14:20:00'),
(2, 2, 'Pending', 'Under Investigation', 'Transaction reference forwarded to Cyber Cell banking desk for lien marking.', '2026-02-11 11:20:00'),
(3, 4, NULL, 'Pending', 'Anonymous complaint submitted.', '2026-03-22 09:10:00'),
(3, 3, 'Pending', 'Resolved', 'Patrol unit identified culprits; municipal repair and warning issued.', '2026-03-29 15:00:00'),
(4, 5, NULL, 'Pending', 'Complaint submitted by citizen.', '2026-04-17 19:05:00'),
(4, 3, 'Pending', 'Under Investigation', 'Partial license plate extracted from Station Road camera.', '2026-04-19 12:10:00'),
(5, 4, NULL, 'Pending', 'Complaint submitted by citizen.', '2026-06-11 11:30:00'),
(5, 2, 'Pending', 'Rejected', 'Insufficient transaction proof provided; advised to resubmit with bank statement.', '2026-06-15 17:00:00'),
(6, 5, NULL, 'Pending', 'Complaint submitted by citizen.', '2026-08-05 22:15:00'),
(6, 2, 'Pending', 'Under Investigation', 'Witness statements recorded; suspect identification underway.', '2026-08-07 13:40:00'),
(7, 4, NULL, 'Pending', 'Complaint submitted by citizen.', '2026-10-19 17:40:00'),
(8, 5, NULL, 'Pending', 'Complaint submitted by citizen.', '2026-11-28 16:00:00');

INSERT INTO `notifications` (`user_id`, `complaint_id`, `message`, `is_read`, `created_at`) VALUES
(4, 1, 'Your complaint CR-2026-0001 has been marked as Resolved.', 1, '2026-01-25 16:45:00'),
(5, 2, 'Your complaint CR-2026-0002 is now Under Investigation by Inspector Rajesh Verma.', 0, '2026-02-11 11:20:00'),
(5, 4, 'Your complaint CR-2026-0004 is now Under Investigation by SI Priya Nair.', 0, '2026-04-19 12:10:00'),
(4, 5, 'Status updated for CR-2026-0005: Rejected. Please check investigation remarks.', 0, '2026-06-15 17:00:00'),
(5, 6, 'Your complaint CR-2026-0006 is now Under Investigation.', 0, '2026-08-07 13:40:00'),
(2, 6, 'New complaint CR-2026-0006 has been assigned to you.', 1, '2026-08-06 08:45:00');
