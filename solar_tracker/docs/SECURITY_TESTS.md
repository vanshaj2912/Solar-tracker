# Security tests (Day 25) - do each one and record Expected / Actual / Pass-Fail / screenshot

Login password for demo accounts: `Sun@12345`. Base URL: http://localhost/solar_tracker/

## A. SQL injection must fail safely
| ID | Steps | Expected | Actual | Pass/Fail |
|---|---|---|---|---|
| SQ1 | Login page: email `' OR '1'='1`, any password | Login rejected, no SQL error shown | | |
| SQ2 | Log in as Sales. Customers search box: `' OR 1=1 -- ` | Treated as plain text: "No records found" (no error, no extra rows) | | |
| SQ3 | Open `installations/view.php?id=1 OR 1=1` | Shows installation 1 only or "not found"; no SQL error | | |
| SQ4 | Installations search: `%'; DROP TABLE users; --` | No effect; users table still exists | | |

## B. Role bypass (type the URL directly while logged in)
| ID | Logged in as | Open | Expected |
|---|---|---|---|
| RB1 | sita (Sales) | installations/edit.php?id=1 and installations/assign-team.php?id=1 | Access denied (403) |
| RB2 | sita (Sales) | admin/users.php, accounts/charges.php, reports/pending-services.php | Access denied |
| RB3 | rahul (Technician) | customers/index.php, installations/index.php, reports/sales.php | Access denied |
| RB4 | meera (Technician) | visits/close.php for a visit assigned to Rahul | Access denied |
| RB5 | arjun (Accounts) | customers/index.php, service-requests/create.php | Access denied |
| RB6 | sneha (Service) | installations/create.php, admin/users.php | Access denied |
| RB7 | not logged in | dashboard.php | Redirect to login page |
Record Actual + Pass/Fail for each URL.

## C. CSRF
| ID | Steps | Expected |
|---|---|---|
| CS1 | Open any form (e.g. new customer). In Chrome DevTools (F12) → Elements, delete the hidden `csrf_token` input, submit | Message "Security check failed…" (HTTP 419); nothing saved |
| CS2 | Change the token value to `abc`, submit | Same rejection |
| CS3 | Open `auth/logout.php` by typing the URL (GET) | You are NOT logged out; only the Logout button (POST) logs out |

## D. Output escaping (XSS)
| ID | Steps | Expected |
|---|---|---|
| XS1 | Create a customer named `<script>alert(1)</script>` | Name appears as text everywhere; no alert popup |

## E. Passwords and sessions
| ID | Steps | Expected |
|---|---|---|
| PW1 | phpMyAdmin → users table | `password_hash` values start with `$2y$`; no plain text |
| PW2 | Admin deactivates a user; that user tries to continue / log in | Blocked immediately ("account is not active") |
| PW3 | Log out, press browser Back, refresh | Login page (no protected data) |
| PW4 | Five wrong passwords in a row | "Too many failed attempts" message |

Defects found → add to BUG_LIST.md with severity. Mentor reviews this sheet for the Day 25 checklist.
