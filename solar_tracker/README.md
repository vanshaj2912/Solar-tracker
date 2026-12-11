# SunGrid Solar Solutions — Solar Installation, Warranty & Service Visit Tracker

Core PHP 8 · PDO · MySQL/MariaDB · Bootstrap 5 · XAMPP. Same 11 approved tables (no tables added).

## 1. Install (XAMPP, Windows)
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the folder **solar_tracker** into `C:\xampp\htdocs\` (replace the old one; back it up first).
3. Open phpMyAdmin → **Import** → choose `database/solar_tracker_db_full.sql` → Go.
   (It creates the database `solar_tracker_db`, 11 tables and the sample data. If the old database exists, drop it first for a clean import.)
4. Check `config/database.php` (default: user `root`, empty password).
5. Open **http://localhost/solar_tracker/** (Bootstrap and icons are bundled in `assets/vendor/`, no internet needed).
6. If you use another folder name/port, edit `BASE_URL` in `config/app.php`.

## 2. Login accounts (every password: **Sun@12345** - change after first login)
| Role | Email |
|---|---|
| Admin | vanshaj@sungrid.com |
| Sales Coordinator | sita@sungrid.com |
| Installation Supervisor | ishaan@sungrid.com |
| Service Coordinator | sneha@sungrid.com |
| Technician | rahul@sungrid.com |
| Technician (2nd, for ownership test) | meera@sungrid.com |
| Accounts Clerk | arjun@sungrid.com |

Passwords are stored only as bcrypt hashes. To reset one: `UPDATE users SET password_hash='$2y$12$GDGTtdWsnOhRtNLvrhKVSu3O6QGgEfo.JmJ11y83pvHIZVCaQNyeG' WHERE email='vanshaj@sungrid.com';` (sets Sun@12345).

## 3. Who can do what (enforced on the server, not just hidden menus)
| Area | Admin | Sales | Inst. Supervisor | Service Coord. | Technician | Accounts |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| Customers / Sites | manage | manage | view | view | – | – |
| Component models | manage | view | manage | view | – | – |
| Installations (create, edit, assign team, status) | manage | view | manage | view | – | view |
| Handover checklist | manage | – | manage | – | – | – |
| Warranties | manage | view | manage | view | – | view |
| Service requests: create / assign | yes | – | view | yes | – | view |
| Service visits: view all | yes | – | yes | yes | own only | yes |
| Close a visit | yes | – | – | – | **own visits only** | – |
| Due services / follow-ups | manage | – | manage | manage | – | – |
| Service charges | yes | – | – | – | – | yes |
| Users | yes | – | – | – | – | – |
| Reports | all | installation | installation, warranty, pending | warranty, pending, workload | – | installation, warranty |

## 4. Security built in
Password hashing (bcrypt), session ID regeneration, login throttling, CSRF token on **every** POST form, prepared statements everywhere, output escaping, 60-min idle timeout, per-request role + active check, POST-only logout, technician ownership check on visit closure (also inside the DB transaction), `.htaccess` blocking `config/`, `includes/` and `database/`.

## 5. Business rules
Unique customer code / installation no. / serial no. / request no. / email · warranty end ≥ start (also a DB CHECK) · one warranty per installed component · quantities ≥ 1 · charges ≥ 0 · installation status flow Planned → In Progress → Completed (or Cancelled); *In Progress* needs an assigned team, *Completed* needs a handover checklist with no Fail item, *Cancelled* needs a reason and no open service requests · visit can close only an *Assigned* request · installation + components saved in one transaction (rollback on any error).
Warranty status: **Expired** (end < today) · **Expiring Soon** (≤ 30 days) · **Active** · **Not Started**.

## 6. Backup / restore
Full steps: `docs/BACKUP_RESTORE.md`. Self check after install: `C:\xampp\php\php.exe tools\self_check.php` (add `--reset-demo-passwords` if a demo login fails).
Backup: phpMyAdmin → select `solar_tracker_db` → Export → Quick → SQL. Restore: Import that file (drop the old database first). Also copy the project folder.

## 7. Folder map
`config/` settings · `includes/` shared code/layout · `auth/` login/logout · `customers sites components installations handover warranties service-requests visits accounts admin reports/` modules · `assets/` CSS/JS · `database/` SQL files · `docs/` test sheet.

## 8. Installation history, corrections and follow-ups (no extra tables)
Team assignment, status changes, corrections (with reason) and follow-up dates are saved as `[LOG]` rows in the approved `handover_items` table
(acting user = `checked_by`, date = `created_at`, remarks = `note`). See `docs/FIELD_DICTIONARY.md` - approved by the mentor (`docs/MENTOR_QUESTIONS.md`).

## 9. Documents in `docs/`
SETUP_GUIDE · BACKUP_RESTORE · SECURITY_TESTS · DEMO_SCRIPT · USER_GUIDE · ROLE_PERMISSION_MATRIX · FIELD_DICTIONARY · ERD.png / ERD.md · CALCULATION_EXAMPLES · ACCEPTANCE_TESTS (test sheet to fill) · BUG_LIST · DAILY_WORK_LOG · DEMO_CHECKLIST · MENTOR_QUESTIONS.
Still to be done by you: run the tests, take real screenshots, fill the work log/bug list.
