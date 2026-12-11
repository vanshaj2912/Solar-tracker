# User Guide (short)

Open http://localhost/solar_tracker/ and log in. All demo accounts use **Sun@12345** (change it in Admin → Users).

| Role | Email |
|---|---|
| Admin | vanshaj@sungrid.com |
| Sales Coordinator | sita@sungrid.com |
| Installation Supervisor | ishaan@sungrid.com |
| Service Coordinator | sneha@sungrid.com |
| Technician | rahul@sungrid.com, meera@sungrid.com |
| Accounts Clerk | arjun@sungrid.com |

## Typical workflow
1. **Sales Coordinator** – *Customers → Add* (unique code), then *Sites → Add* (linked to the customer).
2. **Installation Supervisor** – *Component Models* (add panel/inverter/battery models), then *Installations → New Installation*: pick site, capacity (kW), date, and add one row per component with a **unique serial number**.
3. Open the installation → **Assign Team & Schedule** (choose technicians and date). History records who did it.
4. Change status **Planned → In Progress** (needs a team) while work is done.
5. **Handover Checklist** – record items as Pass / Fail / N/A. **Warranties** – save start/end date and provider for each component (end date cannot be before start).
6. Change status to **Completed** (needs a checklist with no Fail items).
7. **Service Coordinator** – the customer phones the office. In *Service Requests → New* type the caller's **phone number** (any format, 4+ digits) in the search box; the matching customer's installations appear (a single match is pre-selected). Then choose category and priority, then **Assign** a technician and visit date/time. *Due Services* shows follow-up dates and overdue items.
8. **Technician** – *Service Visits* → open own visit → *Record & Close*: findings, action taken, parts used, customer acknowledgement.
9. **Accounts Clerk** – *Service Charges* shows part charges (quantity × amount).
10. **Sales & Analytics (Graphs)** – *Reports → Sales & Analytics*: pick a year to see installations per month, kW installed, service requests, service charges, status split, top customers and top complaint categories (Admin, Sales, Supervisor, Accounts). Print supported.
11. **Reports** – Installation, Warranty (expiry + pending services), Pending Services, Technician Workload. Use the Print button.

## Corrections and cancellations
*Installation → Edit / Correct* needs a reason and keeps the old/new values in history. *Cancel* needs a reason and is blocked while service requests are open. Records are never deleted when they have history (customers, sites and models that are in use cannot be deleted).

## Dashboard
Every card is a link to the matching filtered list (overdue visits, follow-ups, expiring warranties, this month's installations).
