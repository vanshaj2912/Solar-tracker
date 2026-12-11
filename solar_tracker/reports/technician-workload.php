<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("reports.workload");

$from = get("from");
$to = get("to");
$dateSql = "";
$dateParams = [];
if ($from !== "" && valid_date($from)) { $dateSql .= " AND DATE(sv.visit_date) >= ?"; $dateParams[] = $from; }
if ($to !== "" && valid_date($to)) { $dateSql .= " AND DATE(sv.visit_date) <= ?"; $dateParams[] = $to; }

$today = date("Y-m-d");
$st = $conn->prepare(
    "SELECT u.id, u.name, u.email, u.active,
            COUNT(sv.id) AS total_visits,
            COALESCE(SUM(sr.status = 'Assigned'), 0) AS pending_visits,
            COALESCE(SUM(sr.status = 'Closed'), 0) AS completed_visits,
            COALESCE(SUM(sr.status = 'Assigned' AND DATE(sv.visit_date) < ?), 0) AS overdue_visits,
            COALESCE(SUM(sv.customer_ack = 'Yes' AND sr.status = 'Closed'), 0) AS acknowledged,
            (SELECT COALESCE(SUM(sp.quantity * sp.charge_amount), 0) FROM service_parts sp
             JOIN service_visits sv2 ON sv2.id = sp.visit_id WHERE sv2.technician_id = u.id) AS parts_charges
     FROM users u
     LEFT JOIN service_visits sv ON sv.technician_id = u.id $dateSql
     LEFT JOIN service_requests sr ON sr.id = sv.request_id
     WHERE u.role = 'Technician'
     GROUP BY u.id, u.name, u.email, u.active ORDER BY pending_visits DESC, u.name"
);
$st->execute(array_merge([$today], $dateParams));
$rows = $st->fetchAll();

$tot = ["total_visits" => 0, "pending_visits" => 0, "completed_visits" => 0, "overdue_visits" => 0];
foreach ($rows as $r) { foreach ($tot as $k => $_) { $tot[$k] += (int)$r[$k]; } }

$pageTitle = "Technician Workload";
$activeMenu = "reports/technician-workload.php";
include __DIR__ . "/../includes/header.php";
?>
<div class="card mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label">Visit from</label><input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>"></div>
        <div class="col-md-4"><label class="form-label">Visit to</label><input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>"></div>
        <div class="col-md-4 d-flex gap-2"><button class="btn btn-sm btn-navy">Apply</button><a class="btn btn-sm btn-outline-secondary" href="technician-workload.php">Clear</a>
            <button type="button" class="btn btn-sm btn-gold" onclick="window.print()">Print</button></div>
    </form>
</div></div>
<h4 class="d-none d-print-block">SunGrid Solar Solutions — Technician Workload (<?= e(date("d M Y")) ?>)</h4>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Technician</th><th>Total visits</th><th>Pending</th><th>Overdue</th><th>Completed</th><th>Customer acknowledged</th><th>Parts charges (all time)</th><th>Account</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No technicians found.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr><td><strong><?= e($r["name"]) ?></strong><div class="small text-muted"><?= e($r["email"]) ?></div></td>
            <td><?= (int)$r["total_visits"] ?></td><td><?= (int)$r["pending_visits"] ?></td>
            <td><?= (int)$r["overdue_visits"] > 0 ? badge((string)(int)$r["overdue_visits"], "danger") : "0" ?></td>
            <td><?= (int)$r["completed_visits"] ?></td><td><?= (int)$r["acknowledged"] ?></td>
            <td><?= money($r["parts_charges"]) ?></td><td><?= (int)$r["active"] ? badge("Active", "success") : badge("Inactive", "secondary") ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($rows): ?><tfoot><tr><th>Total</th><th><?= $tot["total_visits"] ?></th><th><?= $tot["pending_visits"] ?></th><th><?= $tot["overdue_visits"] ?></th><th><?= $tot["completed_visits"] ?></th><th colspan="3"></th></tr></tfoot><?php endif; ?>
</table></div></div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
