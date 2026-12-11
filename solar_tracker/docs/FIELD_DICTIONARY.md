# Field Dictionary (installation job and related records)

| Table | Field | Type | Required | Sample |
|---|---|---|:-:|---|
| customers | code | VARCHAR(30) UNIQUE | Yes | CUST001 |
| customers | name | VARCHAR(150) | Yes | Amit Shah |
| customers | phone | VARCHAR(20) | Yes | 9876501234 |
| customers | email | VARCHAR(150) | No | amit@example.com |
| customers | address | TEXT | Yes | Ahmedabad, Gujarat |
| sites | customer_id | INT FK→customers | Yes | 2 |
| sites | site_name | VARCHAR(150) | Yes | Amit Solar Home |
| sites | address | TEXT | Yes | Ahmedabad, Gujarat |
| sites | contact_person | VARCHAR(100) | No | Amit Shah |
| component_models | component_type | VARCHAR(100) | Yes | Solar Panel / Inverter / Battery |
| component_models | brand, model | VARCHAR(100) | Yes | Waaree / WS-540 |
| component_models | rated_capacity | DECIMAL(10,2) | No | 540.00 |
| installations | installation_no | VARCHAR(50) UNIQUE | Yes (auto-suggested) | INS-2026-003 |
| installations | site_id | INT FK→sites | Yes | 2 |
| installations | system_capacity | DECIMAL(10,2) kW, > 0 | Yes | 3.00 |
| installations | installation_date (planned / scheduled completion) | DATE | Yes | 2026-12-20 |
| installations | status | VARCHAR(50) | Yes | Planned → In Progress → Completed / Cancelled |
| installation_components | component_model_id | INT FK | Yes | 1 |
| installation_components | serial_no | VARCHAR(100) UNIQUE | Yes | PNL-SN-0001 |
| installation_components | quantity | INT, ≥ 1 | Yes | 1 |
| handover_items | checklist_item / result / note | VARCHAR / Pass-Fail-N/A / TEXT | Yes / Yes / No | Wiring and earthing checked / Pass |
| handover_items | checked_by | INT FK→users | auto | acting user |
| warranties | installation_component_id | INT FK | Yes | 3 |
| warranties | start_date, end_date | DATE, end ≥ start | Yes | 2026-12-20 / 2031-12-19 |
| warranties | provider | VARCHAR(150) | Yes | Waaree |
| service_requests | request_no | VARCHAR(50) UNIQUE | auto | SR-20261207-001 |
| service_requests | installation_id | INT FK | Yes | 3 |
| service_requests | issue_category, priority, status | VARCHAR | Yes | Inverter Issue / High / Open |
| service_requests | description | TEXT | Yes | Inverter shows error E05 |
| service_visits | request_id, technician_id | INT FK | Yes | 5 / 2 |
| service_visits | visit_date | DATETIME | Yes | 2026-12-10 10:00 |
| service_visits | findings, action_taken, customer_ack | TEXT / TEXT / VARCHAR | Yes at closure | Loose cable / Tightened / Yes |
| service_parts | part_description, quantity, charge_amount | VARCHAR / INT ≥1 / DECIMAL(10,2) ≥0 | Yes | Solar cable / 2 / 500.00 |

## Installation history, corrections and follow-up dates (no extra table)
The brief asks for team assignment history, correction/cancellation reasons and follow-up dates, but lists only 11 tables.
These are stored as **history rows inside `handover_items`** (`checklist_item` starts with `[LOG] `):

| `checklist_item` | `result` | `note` | `checked_by` / `created_at` |
|---|---|---|---|
| `[LOG] Team Assignment` | Assigned / Re-assigned | Team names, scheduled date, remarks | acting user / date |
| `[LOG] Status Change` | new status | From → To and reason (reason mandatory for Cancelled) | acting user / date |
| `[LOG] Correction` | Corrected | Reason + old → new values | acting user / date |
| `[LOG] Follow-up Due` | follow-up date (YYYY-MM-DD) | remarks | acting user / date |
| `[LOG] Follow-up Done` | date done | remarks | acting user / date |

Real checklist screens hide `[LOG]` rows; the installation page shows them in *Installation History*.
**Ask the mentor** whether to keep this design or approve a dedicated `installation_history` table (see MENTOR_QUESTIONS.md).
