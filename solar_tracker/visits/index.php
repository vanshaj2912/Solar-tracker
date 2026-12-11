<?php
require_once __DIR__ . "/../includes/bootstrap.php";
$user = current_user();
$isTech = $user["role"] === "Technician";
if (!$isTech && !can("visits.viewall")) {
    deny();
}

$status = get("status");
$where = [];
$params = [];
if ($isTech) {                       // Technicians only ever see their own visits.
    $where[] = "sv.technician_id = ?";
    $params[] = $user["id"];
}
if ($status === "Pending") { $where[] = "sr.status = 'Assigned'"; }
elseif ($status === "Completed") { $where[] = "sr.status = 'Closed'"; }
$w = $where ? "WHERE " . implode(" AND ", $where) : "";

$base = "FROM service_visits sv
         JOIN service_requests sr ON sr.id = sv.request_id
         JOIN installations i ON i.id = sr.installation_id
         JOIN sites s ON s.id = i.site_id
         JOIN customers c ON c.id = s.customer_id
         JOIN users u ON u.id = sv.technician_id";
$cnt = $conn->prepare("SELECT COUNT(*) $base $w");
$cnt->execute($params);
$pg = paginate((int)$cnt->fetchColumn());
$list = $conn->prepare(
    "SELECT sv.*, sr.request_no, sr.status AS request_status, sr.issue_category, sr.priority,
            i.installation_no, c.name AS customer_name, s.address AS site_address, u.name AS tech_name,
            (SELECT COALESCE(SUM(sp.quantity * sp.charge_amount),0) FROM service_parts sp WHERE sp.visit_id = sv.id) AS parts_total
     $base $w ORDER BY sv.visit_date DESC, sv.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$rows = $list->fetchAll();

$pageTitle = $isTech ? "My Service Visits" : "Service Visits";
$activeMenu = "visits";
include __DIR__ . "/../includes/header.php";
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Visits (<?= (int)$pg["total"] ?>)</span>
        <form method="get" class="d-flex gap-2">
            <select class="form-select form-select-sm" name="status">
                <option value="">All</option>
                <?php foreach (["Pending", "Completed"] as $s): ?><option <?= $status === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-navy">Filter</button>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Visit date</th><th>Request</th><th>Customer / Site</th><th>Issue</th><th>Technician</th><th>Status</th><th>Acknowledged</th><th>Parts</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No visits found.</td></tr><?php endif; ?>
        <?php foreach ($rows as $v): ?>
            <tr>
                <td><?= fmt_datetime($v["visit_date"]) ?></td>
                <td><strong><?= e($v["request_no"]) ?></strong><div class="small text-muted"><?= e($v["installation_no"]) ?></div></td>
                <td><?= e($v["customer_name"]) ?><div class="small text-muted"><?= e($v["site_address"]) ?></div></td>
                <td><?= e($v["issue_category"]) ?> <?= status_badge($v["priority"]) ?></td>
                <td><?= e($v["tech_name"]) ?></td>
                <td><?= status_badge($v["request_status"] === "Closed" ? "Closed" : "Assigned") ?></td>
                <td><?= e($v["customer_ack"]) ?></td>
                <td><?= money($v["parts_total"]) ?></td>
                <td class="text-end">
                    <?php if ($v["request_status"] === "Assigned" && can("visits.close") && ($user["role"] === "Admin" || (int)$v["technician_id"] === $user["id"])): ?>
                        <a class="btn btn-sm btn-gold" href="close.php?visit_id=<?= (int)$v["id"] ?>">Record &amp; Close</a>
                    <?php elseif ($v["request_status"] === "Closed"): ?>
                        <a class="btn btn-sm btn-outline-dark" href="close.php?visit_id=<?= (int)$v["id"] ?>">View</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= render_pagination($pg) ?></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
