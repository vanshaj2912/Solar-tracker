-- Sample data for solar_tracker_db (run AFTER schema.sql).
-- Demo accounts: ALL accounts use the temporary password  Sun@12345  (change before the final demo).
-- admin@sungrid.com and rahul@sungrid.com also use Sun@12345 in this package (change after first login).
USE `solar_tracker_db`;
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
