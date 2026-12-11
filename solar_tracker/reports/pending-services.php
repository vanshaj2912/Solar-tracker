<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("reports.pending");

$priority = get("priority");
$status = get("status");
$where = ["sr.status IN ('Open','Assigned')"];
$params = [];
if (in_array($priority, PRIORITIES, true)) { $where[] = "sr.priority = ?"; $params[] = $priority; }
if (in_array($status, ["Open", "Assigned"], true)) { $where[] = "sr.status = ?"; $params[] = $status; }
$w = "WHERE " . implode(" AND ", $where);

$st = $conn->prepare(
    "SELECT sr.request_no, sr.issue_category, sr.priority, sr.status, sr.created_at,
            i.installation_no, c.name AS customer_name, c.phone, u.name AS technician, sv.visit_date
     FROM service_requests sr
     JOIN installations i ON i.id = sr.installation_id
     JOIN sites s ON s.id = i.site_id JOIN customers c ON c.id = s.customer_id
     LEFT JOIN service_visits sv ON sv.request_id = sr.id
     LEFT JOIN users u ON u.id = sv.technician_id
     $w ORDER BY FIELD(sr.priority,'Critical','High','Medium','Normal','Low'), sr.created_at ASC"
);
$st->execute($params);
$rows = $st->fetchAll();
$open = count(array_filter($rows, fn($r) => $r["status"] === "Open"));

$pageTitle = "Pending Services Report";
$activeMenu = "reports/pending-services.php";
include __DIR__ . "/../includes/header.php";
?>
<div class="card mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label">Status</label><select class="form-select form-select-sm" name="status"><option value="">Open + Assigned</option>
            <?php foreach (["Open", "Assigned"] as $s): ?><option <?= $status === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Priority</label><select class="form-select form-select-sm" name="priority"><option value="">All</option>
            <?php foreach (PRIORITIES as $s): ?><option <?= $priority === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4 d-flex gap-2"><button class="btn btn-sm btn-navy">Apply</button><a class="btn btn-sm btn-outline-secondary" href="pending-services.php">Clear</a>
            <button type="button" class="btn btn-sm btn-gold" onclick="window.print()">Print</button></div>
    </form>
</div></div>
<h4 class="d-none d-print-block">SunGrid Solar Solutions — Pending Services (<?= e(date("d M Y")) ?>)</h4>
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Pending total</div><div class="num"><?= count($rows) ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Unassigned (Open)</div><div class="num"><?= (int)$open ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Assigned</div><div class="num"><?= count($rows) - $open ?></div></div></div></div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Request</th><th>Customer</th><th>Installation</th><th>Issue</th><th>Priority</th><th>Status</th><th>Technician</th><th>Visit</th><th>Age (days)</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No pending services. 🎉</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $age = (int)floor((time() - strtotime($r["created_at"])) / 86400); ?>
        <tr><td><?= e($r["request_no"]) ?></td><td><?= e($r["customer_name"]) ?><div class="small text-muted"><?= e($r["phone"]) ?></div></td><td><?= e($r["installation_no"]) ?></td>
            <td><?= e($r["issue_category"]) ?></td><td><?= status_badge($r["priority"]) ?></td><td><?= status_badge($r["status"]) ?></td>
            <td><?= e($r["technician"] ?: "Not assigned") ?></td><td><?= $r["visit_date"] ? fmt_datetime($r["visit_date"]) : "—" ?></td><td><?= $age ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
