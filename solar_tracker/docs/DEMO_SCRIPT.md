# Demo script (Day 30) - follow in this order, about 20 minutes
Password for all accounts: `Sun@12345`.

1. **Intro (1 min)**: 11 tables, 6 roles, no extra tables. Show `docs/ERD.png`.
2. **Sita (Sales)** `sita@sungrid.com`: Customers → add `CUST003 / Neha Joshi / 9822012345 / Surat`. Add a site "Joshi Villa". Try the same code again → duplicate rejected.
3. **Ishaan (Supervisor)** `ishaan@sungrid.com`: Installations → New: site Joshi Villa, 4.50 kW, date next week, 3 component rows (panel ×10, inverter ×1, battery ×1) with serials `DEMO-PNL-001`, `DEMO-INV-001`, `DEMO-BAT-001`. Repeat a serial → rejected (**business-rule exception**).
4. Open the installation → **Assign Team & Schedule** (Rahul + Meera). Show history. Try *Start* before assigning on another job to show the status rule.
5. Status → In Progress. **Handover Checklist**: 3 items Pass. **Warranties**: panel 25 years, inverter 5 years; enter end before start → rejected. Status → Completed.
6. **Sneha (Service)** `sneha@sungrid.com`: Service Requests → New: type phone `9822012345`, installation appears, category *Inverter Issue*, priority High. Assign Rahul, tomorrow 10:00. Show **Due Services**.
7. **Meera (Technician 2)**: try to open Rahul's visit → access denied.
8. **Rahul (Technician)** `rahul@sungrid.com`: Service Visits → close: findings, action, part "DC connector" ×2 @ 250.00, customer acknowledgement Yes.
9. **Arjun (Accounts)** `arjun@sungrid.com`: Service Charges shows 2 × 250.00 = 500.00 (**important calculation**: quantity × amount, recalculated in PHP).
10. **Vanshaj (Admin)** `vanshaj@sungrid.com`: Users page; Reports → Warranty report (expiring list, pending visits), Installation report (print preview), Sales & Analytics graphs, dashboard cards linking to lists.
11. **Close (1 min)**: run `php tools\self_check.php` to show all checks pass; show the test sheets.
