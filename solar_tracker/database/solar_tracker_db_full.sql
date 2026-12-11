-- FULL IMPORT FILE: schema + sample data in one file (phpMyAdmin > Import).
-- SunGrid Solar Solutions - Solar Installation, Warranty & Service Visit Tracker
-- Schema only (11 tables, InnoDB, utf8mb4). Import with phpMyAdmin > Import.
-- Same 11 approved tables as the original database; CHECK rules added for data safety.

CREATE DATABASE IF NOT EXISTS `solar_tracker_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `solar_tracker_db`;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `sites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `site_name` varchar(150) NOT NULL,
  `address` text NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_sites_customer` (`customer_id`),
  CONSTRAINT `fk_sites_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `component_models` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `component_type` varchar(100) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `model` varchar(100) NOT NULL,
  `rated_capacity` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `installations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `installation_no` varchar(50) NOT NULL,
  `site_id` int(11) NOT NULL,
  `system_capacity` decimal(10,2) NOT NULL,
  `installation_date` date NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `installation_no` (`installation_no`),
  KEY `fk_installations_site` (`site_id`),
  CONSTRAINT `fk_installations_site` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_installation_capacity` CHECK (`system_capacity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `installation_components` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `installation_id` int(11) NOT NULL,
  `component_model_id` int(11) NOT NULL,
  `serial_no` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `serial_no` (`serial_no`),
  KEY `fk_components_installation` (`installation_id`),
  KEY `fk_components_model` (`component_model_id`),
  CONSTRAINT `fk_components_installation` FOREIGN KEY (`installation_id`) REFERENCES `installations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_components_model` FOREIGN KEY (`component_model_id`) REFERENCES `component_models` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_component_qty` CHECK (`quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `handover_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `installation_id` int(11) NOT NULL,
  `checklist_item` varchar(255) NOT NULL,
  `result` varchar(50) NOT NULL,
  `note` text DEFAULT NULL,
  `checked_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_handover_installation` (`installation_id`),
  KEY `fk_handover_user` (`checked_by`),
  CONSTRAINT `fk_handover_installation` FOREIGN KEY (`installation_id`) REFERENCES `installations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_handover_user` FOREIGN KEY (`checked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `warranties` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `installation_component_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `provider` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_warranty_component` (`installation_component_id`),
  KEY `idx_warranty_dates` (`start_date`,`end_date`),
  CONSTRAINT `fk_warranty_component` FOREIGN KEY (`installation_component_id`) REFERENCES `installation_components` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_warranty_dates` CHECK (`end_date` >= `start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `service_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_no` varchar(50) NOT NULL,
  `installation_id` int(11) NOT NULL,
  `issue_category` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `priority` varchar(30) NOT NULL DEFAULT 'Normal',
  `status` varchar(50) NOT NULL DEFAULT 'Open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_no` (`request_no`),
  KEY `fk_requests_installation` (`installation_id`),
  CONSTRAINT `fk_requests_installation` FOREIGN KEY (`installation_id`) REFERENCES `installations` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `service_visits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `technician_id` int(11) NOT NULL,
  `visit_date` datetime NOT NULL,
  `findings` text DEFAULT NULL,
  `action_taken` text DEFAULT NULL,
  `customer_ack` varchar(255) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_visits_request` (`request_id`),
  KEY `fk_visits_technician` (`technician_id`),
  CONSTRAINT `fk_visits_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_visits_technician` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `service_parts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visit_id` int(11) NOT NULL,
  `part_description` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `charge_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_parts_visit` (`visit_id`),
  CONSTRAINT `fk_parts_visit` FOREIGN KEY (`visit_id`) REFERENCES `service_visits` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_part_qty` CHECK (`quantity` > 0),
  CONSTRAINT `chk_part_charge` CHECK (`charge_amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS=1;

-- Sample data for solar_tracker_db (run AFTER schema.sql).
-- Demo accounts: ALL accounts use the temporary password  Sun@12345  (change before the final demo).
-- admin@sungrid.com and rahul@sungrid.com also use Sun@12345 in this package (change after first login).
SET FOREIGN_KEY_CHECKS=0;

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `active`, `created_at`) VALUES
(1, 'Vanshaj', 'vanshaj@sungrid.com', '$2y$12$GDGTtdWsnOhRtNLvrhKVSu3O6QGgEfo.JmJ11y83pvHIZVCaQNyeG', 'Admin', 1, '2026-12-04 15:26:40'),
(2, 'Rahul Technician', 'rahul@sungrid.com', '$2y$12$GDGTtdWsnOhRtNLvrhKVSu3O6QGgEfo.JmJ11y83pvHIZVCaQNyeG', 'Technician', 1, '2026-12-04 16:46:54'),
(3, 'Sita Sales', 'sita@sungrid.com', '$2y$12$GDGTtdWsnOhRtNLvrhKVSu3O6QGgEfo.JmJ11y83pvHIZVCaQNyeG', 'Sales Coordinator', 1, NOW()),
(4, 'Ishaan Supervisor', 'ishaan@sungrid.com', '$2y$12$2eFZl8PPmKo1bA5bY8ODKO2S7OYX2cDafAlsBOXGuZs7sdXwohkFC', 'Installation Supervisor', 1, NOW()),
(5, 'Sneha Service', 'sneha@sungrid.com', '$2y$12$bLlLq0tyHs6k0kqXo5QVZeMf8glsNf187p64j6Hn4UfAU0R1WkTPW', 'Service Coordinator', 1, NOW()),
(6, 'Meera Technician', 'meera@sungrid.com', '$2y$12$pqgUbPOBjpH8Zoxkox0vGOSVaMfE9yZHl086sk4AUZHmN41Ibo5S2', 'Technician', 1, NOW()),
(7, 'Arjun Accounts', 'arjun@sungrid.com', '$2y$12$/d7N8CuOz7rRahOZauCYvO0B/rkxOXR3fWmN161DxPVXLo/itYYru', 'Accounts Clerk', 1, NOW());

INSERT INTO `customers` (`id`, `code`, `name`, `phone`, `email`, `address`, `created_at`) VALUES
(1, 'CUST001', 'Rahul Patel', '9876543210', 'rahul.patel@example.com', 'Gandhinagar, Gujarat', '2026-12-04 15:57:06'),
(2, 'CUST002', 'Amit Shah', '9876501234', 'amit@example.com', 'Ahmedabad, Gujarat', '2026-12-05 14:27:00');

INSERT INTO `sites` (`id`, `customer_id`, `site_name`, `address`, `contact_person`, `created_at`) VALUES
(1, 1, 'Patel Home Rooftop', 'Gandhinagar, Gujarat', 'Rahul Patel', '2026-12-04 16:07:26'),
(2, 2, 'Amit Solar Home', 'Ahmedabad, Gujarat', 'Amit Shah', '2026-12-05 14:30:05');

INSERT INTO `component_models` (`id`, `component_type`, `brand`, `model`, `rated_capacity`, `created_at`) VALUES
(1, 'Battery', 'Luminous', 'LB-100', 1.00, '2026-12-04 16:20:45'),
(2, 'Solar Panel', 'Waaree', 'WS-540', 540.00, '2026-12-04 16:21:00'),
(3, 'Inverter', 'Growatt', 'MIN-3000', 3.00, '2026-12-04 16:22:00');

INSERT INTO `installations` (`id`, `installation_no`, `site_id`, `system_capacity`, `installation_date`, `status`, `created_at`) VALUES
(1, 'INS-2026-001', 1, 5.00, '2025-12-28', 'Completed', '2026-12-04 16:31:13'),
(3, 'INS-2026-002', 2, 3.00, '2026-05-12', 'Completed', '2026-12-05 14:36:28');

INSERT INTO `installation_components` (`id`, `installation_id`, `component_model_id`, `serial_no`, `quantity`, `created_at`) VALUES
(1, 1, 1, 'BAT-SN-001', 1, '2026-12-04 16:31:13'),
(3, 3, 1, 'BAT-SN-002', 1, '2026-12-05 14:36:28');

INSERT INTO `handover_items` (`id`, `installation_id`, `checklist_item`, `result`, `note`, `checked_by`, `created_at`) VALUES
(1, 1, 'Solar panel installation checked', 'Pass', 'Installation checked successfully', 1, '2026-12-04 16:36:37'),
(2, 3, 'Solar panels properly installed', 'Pass', 'Installation checked successfully', 1, '2026-12-05 14:39:03');

INSERT INTO `handover_items` (`id`, `installation_id`, `checklist_item`, `result`, `note`, `checked_by`, `created_at`) VALUES
(3, 1, '[LOG] Team Assignment', 'Assigned', 'Team: Rahul Technician | Scheduled: 2025-12-28 | Remarks: Initial installation team', 4, '2026-12-04 16:32:00'),
(4, 3, '[LOG] Team Assignment', 'Assigned', 'Team: Rahul Technician, Meera Technician | Scheduled: 2026-05-12', 4, '2026-12-05 14:37:00'),
(5, 3, '[LOG] Follow-up Due', '2026-12-20', 'Routine inverter check', 5, '2026-12-06 10:00:00'),
(6, 1, '[LOG] Follow-up Due', '2027-01-15', 'Annual maintenance visit', 5, '2026-12-06 10:05:00');

INSERT INTO `warranties` (`id`, `installation_component_id`, `start_date`, `end_date`, `provider`, `created_at`) VALUES
(1, 1, '2025-12-28', '2026-12-28', 'Tata Power', '2026-12-04 16:39:15'),
(2, 3, '2026-05-12', '2031-04-12', 'SunGrid Solar Solutions', '2026-12-05 14:41:41');

INSERT INTO `service_requests` (`id`, `request_no`, `installation_id`, `issue_category`, `description`, `priority`, `status`, `created_at`) VALUES
(1, 'SR-20261204-001', 1, 'Inverter Issue', 'Inverter is not generating power properly', 'High', 'Closed', '2026-12-04 16:41:43'),
(2, 'SR-20261205-001', 3, 'Low Power Generation', 'Power generation has dropped since last week', 'Medium', 'Open', '2026-12-05 15:39:53'),
(3, 'SR-20261205-002', 3, 'Inverter Issue', 'Inverter display shows error code E05', 'High', 'Open', '2026-12-05 15:40:10');

INSERT INTO `service_visits` (`id`, `request_id`, `technician_id`, `visit_date`, `findings`, `action_taken`, `customer_ack`, `created_at`) VALUES
(1, 1, 2, '2026-12-05 11:00:00', 'Inverter connection was loose', 'Connection tightened and system tested', 'Yes', '2026-12-04 16:51:56');

INSERT INTO `service_parts` (`id`, `visit_id`, `part_description`, `quantity`, `charge_amount`, `created_at`) VALUES
(1, 1, 'Solar DC cable', 1, 500.00, '2026-12-04 16:55:43');

SET FOREIGN_KEY_CHECKS=1;
