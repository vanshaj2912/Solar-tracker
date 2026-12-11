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
