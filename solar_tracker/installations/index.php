<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("installations.view");

$q = get("q");
$status = get("status");
$from = get("from");
$to = get("to");

$where = [];
$params = [];
if ($q !== "") {
    $where[] = "(i.installation_no LIKE ? OR s.site_name LIKE ? OR c.name LIKE ? OR c.code LIKE ?
                 OR EXISTS (SELECT 1 FROM installation_components x WHERE x.installation_id = i.id AND x.serial_no LIKE ?))";
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($status !== "" && in_array($status, INSTALLATION_STATUSES, true)) {
    $where[] = "i.status = ?";
    $params[] = $status;
}
if ($from !== "" && valid_date($from)) {
    $where[] = "i.installation_date >= ?";
    $params[] = $from;
}
if ($to !== "" && valid_date($to)) {
    $where[] = "i.installation_date <= ?";
    $params[] = $to;
}
$w = $where ? "WHERE " . implode(" AND ", $where) : "";

$cnt = $conn->prepare("SELECT COUNT(*) FROM installations i JOIN sites s ON s.id=i.site_id JOIN customers c ON c.id=s.customer_id $w");
$cnt->execute($params);
$pg = paginate((int)$cnt->fetchColumn());

$list = $conn->prepare(
    "SELECT i.*, s.site_name, c.code AS customer_code, c.name AS customer_name,
            (SELECT COUNT(*) FROM installation_components x WHERE x.installation_id = i.id) AS comp_rows
     FROM installations i JOIN sites s ON s.id=i.site_id JOIN customers c ON c.id=s.customer_id
     $w ORDER BY i.installation_date DESC, i.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$rows = $list->fetchAll();

$pageTitle = "Installations";
$activeMenu = "installations";
include __DIR__ . "/../includes/header.php";
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Installations (<?= (int)$pg["total"] ?>)</span>
        <?php if (can("installations.manage")): ?><a class="btn btn-sm btn-gold" href="create.php"><i class="bi bi-plus-lg"></i> New Installation</a><?php endif; ?>
    </div>
    <div class="card-body border-bottom">
        <form method="get" class="row g-2">
            <div class="col-md-4"><input class="form-control form-control-sm" name="q" placeholder="Search no., site, customer, serial" value="<?= e($q) ?>"></div>
            <div class="col-md-2"><select class="form-select form-select-sm" name="status">
                <option value="">All statuses</option>
                <?php foreach (INSTALLATION_STATUSES as $s): ?><option <?= $status === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?>
            </select></div>
            <div class="col-md-2"><input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>" title="From date"></div>
            <div class="col-md-2"><input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>" title="To date"></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-sm btn-navy">Filter</button><a class="btn btn-sm btn-outline-secondary" href="index.php">Clear</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Installation No.</th><th>Customer</th><th>Site</th><th>Capacity (kW)</th><th>Date</th><th>Components</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No installations found.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><strong><?= e($r["installation_no"]) ?></strong></td>
                    <td><?= e($r["customer_code"] . " — " . $r["customer_name"]) ?></td>
                    <td><?= e($r["site_name"]) ?></td>
                    <td><?= e(number_format((float)$r["system_capacity"], 2)) ?></td>
                    <td><?= fmt_date($r["installation_date"]) ?></td>
                    <td><?= (int)$r["comp_rows"] ?></td>
                    <td><?= status_badge($r["status"]) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-dark" href="view.php?id=<?= (int)$r["id"] ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white"><?= render_pagination($pg) ?></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
