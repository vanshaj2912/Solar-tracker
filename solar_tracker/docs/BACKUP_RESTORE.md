# Database backup and restore

## Backup
Option A - phpMyAdmin: open `solar_tracker_db` → **Export** → Quick → SQL → Go. Save e.g. `backup_2026-12-07.sql`.
Option B - command line:
`C:\xampp\mysql\bin\mysqldump.exe -u root --databases solar_tracker_db > backup_2026-12-07.sql`
Also copy the project folder (`C:\xampp\htdocs\solar_tracker`).

## Restore
1. Start MySQL.
2. phpMyAdmin → drop the old `solar_tracker_db` (or restore to a new computer where it does not exist).
3. **Import** the backup file → Go.
   Command line: `C:\xampp\mysql\bin\mysql.exe -u root < backup_2026-12-07.sql`
4. Run `php tools\self_check.php` to verify tables, keys and demo accounts.

## Test the backup (do it once, keep screenshots)
1. Export a backup. 2. Create a customer "Backup Test". 3. Restore the backup. 4. The "Backup Test" customer must be gone and all other data present.

## Before submitting
Use `database/solar_tracker_db_full.sql` (schema + sample data). Remove any private data (real names, phones, e-mails) from the export first.
