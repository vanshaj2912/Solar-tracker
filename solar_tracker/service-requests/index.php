<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("requests.view");

$q = get("q");
$status = get("status");
$priority = get("priority");
$from = get("from");
$to = get("to");

$where = [];
$params = [];
if ($q !== "") {
    $where[] = "(sr.request_no LIKE ? OR sr.issue_category LIKE ? OR c.name LIKE ? OR i.installation_no LIKE ?)";
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if (in_array($status, ["Open", "Assigned", "Closed"], true)) { $where[] = "sr.status = ?"; $params[] = $status; }
if (in_array($priority, PRIORITIES, true)) { $where[] = "sr.priority = ?"; $params[] = $priority; }
if ($from !== "" && valid_date($from)) { $where[] = "DATE(sr.created_at) >= ?"; $params[] = $from; }
if ($to !== "" && valid_date($to)) { $where[] = "DATE(sr.created_at) <= ?"; $params[] = $to; }
$w = $where ? "WHERE " . implode(" AND ", $where) : "";

$base = "FROM service_requests sr
         JOIN installations i ON i.id = sr.installation_id
         JOIN sites s ON s.id = i.site_id
         JOIN customers c ON c.id = s.customer_id
         LEFT JOIN service_visits sv ON sv.request_id = sr.id
         LEFT JOIN users u ON u.id = sv.technician_id";
$cnt = $conn->prepare("SELECT COUNT(DISTINCT sr.id) $base $w");
$cnt->execute($params);
$pg = paginate((int)$cnt->fetchColumn());
$list = $conn->prepare(
    "SELECT sr.*, i.installation_no, c.name AS customer_name, GROUP_CONCAT(DISTINCT u.name SEPARATOR ', ') AS technician
     $base $w GROUP BY sr.id ORDER BY sr.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$rows = $list->fetchAll();

$pageTitle = "Service Requests";
$activeMenu = "requests";
include __DIR__ . "/../includes/header.php";
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Service Requests (<?= (int)$pg["total"] ?>)</span>
        <?php if (can("requests.create")): ?><a class="btn btn-sm btn-gold" href="create.php"><i class="bi bi-plus-lg"></i> New Request</a><?php endif; ?>
    </div>
    <div class="card-body border-bottom">
        <form method="get" class="row g-2">
            <div class="col-md-3"><input class="form-control form-control-sm" name="q" placeholder="Search no., customer, issue" value="<?= e($q) ?>"></div>
            <div class="col-md-2"><select class="form-select form-select-sm" name="status"><option value="">All statuses</option>
                <?php foreach (["Open", "Assigned", "Closed"] as $s): ?><option <?= $status === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><select class="form-select form-select-sm" name="priority"><option value="">All priorities</option>
                <?php foreach (PRIORITIES as $s): ?><option <?= $priority === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>"></div>
            <div class="col-md-2"><input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>"></div>
            <div class="col-md-1 d-flex gap-1"><button class="btn btn-sm btn-navy">Go</button><a class="btn btn-sm btn-outline-secondary" href="index.php">&times;</a></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Request</th><th>Installation</th><th>Customer</th><th>Issue</th><th>Priority</th><th>Technician</th><th>Status</th><th>Raised</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No service requests found.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><strong><?= e($r["request_no"]) ?></strong></td>
                <td><?= e($r["installation_no"]) ?></td>
                <td><?= e($r["customer_name"]) ?></td>
                <td><?= e($r["issue_category"]) ?><div class="small text-muted"><?= e(mb_strimwidth($r["description"], 0, 60, "…")) ?></div></td>
                <td><?= status_badge($r["priority"]) ?></td>
                <td><?= e($r["technician"] ?: "—") ?></td>
                <td><?= status_badge($r["status"]) ?></td>
                <td><?= fmt_date($r["created_at"]) ?></td>
                <td class="text-end"><?php if (can("requests.assign") && $r["status"] !== "Closed"): ?>
                    <a class="btn btn-sm btn-outline-dark" href="assign.php?id=<?= (int)$r["id"] ?>"><?= $r["status"] === "Open" ? "Assign" : "Reassign" ?></a><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= render_pagination($pg) ?></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
