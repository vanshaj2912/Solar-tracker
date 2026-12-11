# Role-Permission Matrix (generated from `config/app.php`)

Enforced on the server by `require_perm()` on every page and again inside sensitive transactions.
Extra rule: a Technician can open / close **only their own** visits (checked in `visits/close.php`, also inside the DB transaction).
Only an Admin can correct a *Completed* installation.

| Permission | Admin | Sales | Inst. Sup. | Service Co. | Technician | Accounts |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| `customers.manage` | ✔ | ✔ | – | – | – | – |
| `customers.view` | ✔ | ✔ | ✔ | ✔ | – | – |
| `sites.manage` | ✔ | ✔ | – | – | – | – |
| `sites.view` | ✔ | ✔ | ✔ | ✔ | – | – |
| `components.manage` | ✔ | – | ✔ | – | – | – |
| `components.view` | ✔ | ✔ | ✔ | ✔ | – | – |
| `installations.manage` | ✔ | – | ✔ | – | – | – |
| `installations.view` | ✔ | ✔ | ✔ | ✔ | – | ✔ |
| `handover.manage` | ✔ | – | ✔ | – | – | – |
| `warranties.manage` | ✔ | – | ✔ | – | – | – |
| `warranties.view` | ✔ | ✔ | ✔ | ✔ | – | ✔ |
| `requests.create` | ✔ | – | – | ✔ | – | – |
| `requests.assign` | ✔ | – | – | ✔ | – | – |
| `requests.view` | ✔ | – | ✔ | ✔ | – | ✔ |
| `visits.view` | ✔ | – | ✔ | ✔ | ✔ | ✔ |
| `visits.close` | ✔ | – | – | – | ✔ | – |
| `visits.viewall` | ✔ | – | ✔ | ✔ | – | ✔ |
| `charges.view` | ✔ | – | – | – | – | ✔ |
| `users.manage` | ✔ | – | – | – | – | – |
| `reports.installation` | ✔ | ✔ | ✔ | – | – | ✔ |
| `reports.warranty` | ✔ | – | ✔ | ✔ | – | ✔ |
| `reports.pending` | ✔ | – | ✔ | ✔ | – | – |
| `reports.workload` | ✔ | – | – | ✔ | – | – |
| `reports.sales` | ✔ | ✔ | ✔ | – | – | ✔ |
| `followups.view` | ✔ | – | ✔ | ✔ | – | – |
| `followups.manage` | ✔ | – | ✔ | ✔ | – | – |

## Menu map (what each role sees in the sidebar)
Dashboard (all) · Customers · Sites · Component Models · Installations · Warranties · Service Requests · **Due Services** · Service Visits · Service Charges · Users · Reports (Installation / Warranty / Pending Services / Technician Workload).
Items are hidden when the role lacks the `*.view` permission, and the page itself is still blocked with HTTP 403 if opened by URL.
