# Setup guide - install on a second computer (Day 29 evidence)

Requirements: Windows with XAMPP (PHP 8.x, MySQL/MariaDB). No internet needed (Bootstrap is in `assets/vendor/`).

1. Install XAMPP and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the folder `solar_tracker` to `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin → **Import** → choose `database/solar_tracker_db_full.sql` → **Go**.
   (If a database `solar_tracker_db` already exists, drop it first.)
4. `config/database.php` defaults: host localhost, user root, empty password. Change only if yours differ.
5. Open a Command Prompt and run the self check:
   `C:\xampp\php\php.exe C:\xampp\htdocs\solar_tracker\tools\self_check.php`
   Every line should say [PASS]. If a demo-password line fails, run
   `C:\xampp\php\php.exe C:\xampp\htdocs\solar_tracker\tools\self_check.php --reset-demo-passwords`
6. Open http://localhost/solar_tracker/ and log in (accounts in README.md, password `Sun@12345`).
7. Different folder name or port? Edit `BASE_URL` in `config/app.php`.

Install is successful when: self check shows 0 failed, all 6 roles can log in, and the dashboard shows data.

Troubleshooting
| Problem | Fix |
|---|---|
| "Database connection failed" | MySQL not started, wrong password in `config/database.php`, or the SQL was not imported |
| Page has no styling | `assets/vendor/` files missing → internet needed (CDN fallback), or wrong `BASE_URL` |
| 404 on every page | Folder is not named `solar_tracker` → change `BASE_URL` |
| Login says wrong password | Run the `--reset-demo-passwords` command above |

Evidence to keep: screenshot of the import success, the self-check output, and the login page on the second computer.
