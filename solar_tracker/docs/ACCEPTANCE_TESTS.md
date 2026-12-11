# Acceptance & Negative Test Sheet
Fill the Actual result, Pass/Fail and Screenshot columns yourself while testing (do not pre-fill). Login password for every demo account: Sun@12345

## Acceptance tests
| ID | Role | Steps | Expected | Actual result | Pass/Fail | Screenshot |
|---|---|---|---|---|---|---|
| A1 | Installation Supervisor | Installations → New. Add 3 component rows with different serials, save. | One installation with 3 component rows. Repeating a serial is rejected, nothing saved. |  |  |  |
| A2 | Installation Supervisor | Open installation → Handover Checklist → save items; Warranties → add dates for a component. | Items/warranty appear on the installation page for the right component. |  |  |  |
| A3 | Service Coordinator | Service Requests → New (pick installation) → Assign technician. | Request status Assigned; correct installation + technician. |  |  |  |
| A4 | Technician (assigned one) | Service Visits → Record & Close: findings, action, parts, acknowledgement. | Visit saved, parts saved, request Closed. |  |  |  |
| A5 | Installation Supervisor | Add warranties ending in the past, in 10 days, and in 3 years. | Expired / Expiring Soon / Active badges; counts match Warranty Report. |  |  |  |

## Negative tests (must be rejected safely)
| ID | Action | Expected | Actual result | Pass/Fail | Screenshot |
|---|---|---|---|---|---|
| N1 | Create installation with an existing serial | Error message, no rows saved |  |  |  |
| N2 | Warranty end date before start date | Rejected |  |  |  |
| N3 | Close an already closed visit (reload / second tab) | "not open … already closed" |  |  |  |
| N4 | Log in as meera@sungrid.com, open visits/close.php?visit_id=<Rahul's visit id> | Access denied (403) |  |  |  |
| N5 | Log out, press Back, open dashboard.php | Redirected to login |  |  |  |
| N6 | Sales Coordinator opens /solar_tracker/admin/users.php or /accounts/charges.php | Access denied |  |  |  |
| N7 | Negative quantity, negative charge, blank required field, bad foreign-key id | Validation error |  |  |  |
| N8 | Submit any form after removing the csrf_token field (browser dev tools) | "Security check failed" |  |  |  |

## Additional tests for the new features
| ID | Role | Steps | Expected | Actual result | Pass/Fail | Screenshot |
|---|---|---|---|---|---|---|
| F1 | Installation Supervisor | Installation → Assign Team & Schedule: pick technicians, date, remarks | Saved; shown under *Assigned team* and in *Installation History* with your name | | | |
| F2 | Installation Supervisor | Try Planned → In Progress on an installation with NO team assigned | Blocked with message | | | |
| F3 | Installation Supervisor | Try Completed with no checklist or with a Fail item | Blocked with message | | | |
| F4 | Installation Supervisor | Cancel an installation with empty reason / with open service request | Blocked; with reason and no open requests it cancels and history shows reason + user | | | |
| F5 | Installation Supervisor | Edit / Correct: change a serial to one that exists elsewhere | Rejected, nothing changed | | | |
| F6 | Installation Supervisor | Edit / Correct: change capacity with a reason | Saved; history shows old → new + reason + user | | | |
| F7 | Sales Coordinator | Open installations/edit.php?id=1 and installations/assign-team.php?id=1 | Access denied (403) | | | |
| F8 | Service Coordinator | Due Services: set a follow-up date in the past | Rejected | | | |
| F9 | Service Coordinator | Due Services: set a future date; check dashboard cards; click card | List filtered correctly; counts match | | | |
| F10 | Service Coordinator | Mark follow-up Done | Row disappears from list | | | |
| S1 | Sales Coordinator | Reports → Sales & Analytics, year 2026 | 4 bar charts and 3 summary blocks load; installations total equals Installation Report (non-cancelled) | | | |
| S2 | Technician | Open reports/sales.php by URL | Access denied (403) | | | |
