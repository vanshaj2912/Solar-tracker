<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("reports.warranty");

$statusFilter = get("status");
$provider = get("provider");
$where = [];
$params = [];
if ($provider !== "") { $where[] = "w.provider LIKE ?"; $params[] = "%$provider%"; }
$w = $where ? "WHERE " . implode(" AND ", $where) : "";

$st = $conn->prepare(
    "SELECT w.start_date, w.end_date, w.provider, ic.serial_no, i.installation_no, m.component_type, m.brand, m.model, c.name AS customer_name
     FROM warranties w
     JOIN installation_components ic ON ic.id = w.installation_component_id
     JOIN installations i ON i.id = ic.installation_id
     JOIN component_models m ON m.id = ic.component_model_id
     JOIN sites s ON s.id = i.site_id JOIN customers c ON c.id = s.customer_id
     $w ORDER BY w.end_date ASC"
);
$st->execute($params);
$all = $st->fetchAll();

$counts = ["Active" => 0, "Expiring Soon" => 0, "Expired" => 0, "Not Started" => 0];
$rows = [];
foreach ($all as $r) {
    [$label] = warranty_status($r["start_date"], $r["end_date"]);
    $counts[$label]++;
    if ($statusFilter === "" || $statusFilter === $label) {
        $rows[] = $r;
    }
}

$pageTitle = "Warranty Report";
$activeMenu = "reports/warranty.php";
include __DIR__ . "/../includes/header.php";
?>
<div class="card mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label">Status</label><select class="form-select form-select-sm" name="status"><option value="">All</option>
            <?php foreach (array_keys($counts) as $s): ?><option <?= $statusFilter === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Provider</label><input class="form-control form-control-sm" name="provider" value="<?= e($provider) ?>"></div>
        <div class="col-md-4 d-flex gap-2"><button class="btn btn-sm btn-navy">Apply</button><a class="btn btn-sm btn-outline-secondary" href="warranty.php">Clear</a>
            <button type="button" class="btn btn-sm btn-gold" onclick="window.print()">Print</button></div>
    </form>
</div></div>
<h4 class="d-none d-print-block">SunGrid Solar Solutions — Warranty Report (<?= e(date("d M Y")) ?>)</h4>
<div class="row g-3 mb-3">
    <?php foreach ($counts as $label => $n): ?>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl"><?= e($label) ?></div><div class="num"><?= (int)$n ?></div></div></div></div>
    <?php endforeach; ?>
</div>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Installation</th><th>Customer</th><th>Component</th><th>Serial</th><th>Provider</th><th>Start</th><th>End</th><th>Days left</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No warranty records match.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r):
        $days = (int)floor((strtotime($r["end_date"]) - strtotime(date("Y-m-d"))) / 86400); ?>
        <tr><td><?= e($r["installation_no"]) ?></td><td><?= e($r["customer_name"]) ?></td><td><?= e($r["component_type"] . " — " . $r["brand"] . " " . $r["model"]) ?></td>
            <td><code><?= e($r["serial_no"]) ?></code></td><td><?= e($r["provider"]) ?></td><td><?= fmt_date($r["start_date"]) ?></td><td><?= fmt_date($r["end_date"]) ?></td>
            <td><?= $days >= 0 ? $days : "—" ?></td><td><?= warranty_badge($r["start_date"], $r["end_date"]) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
