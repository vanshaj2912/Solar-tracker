<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("reports.installation");

$from = get("from");
$to = get("to");
$status = get("status");
$where = [];
$params = [];
if ($from !== "" && valid_date($from)) { $where[] = "i.installation_date >= ?"; $params[] = $from; }
if ($to !== "" && valid_date($to)) { $where[] = "i.installation_date <= ?"; $params[] = $to; }
if (in_array($status, INSTALLATION_STATUSES, true)) { $where[] = "i.status = ?"; $params[] = $status; }
$w = $where ? "WHERE " . implode(" AND ", $where) : "";

$st = $conn->prepare(
    "SELECT i.installation_no, i.installation_date, i.system_capacity, i.status, s.site_name, c.code, c.name AS customer_name,
            (SELECT COUNT(*) FROM installation_components x WHERE x.installation_id = i.id) AS comp_rows,
            (SELECT COALESCE(SUM(x.quantity),0) FROM installation_components x WHERE x.installation_id = i.id) AS comp_qty
     FROM installations i JOIN sites s ON s.id=i.site_id JOIN customers c ON c.id=s.customer_id
     $w ORDER BY i.installation_date DESC, i.id DESC"
);
$st->execute($params);
$rows = $st->fetchAll();

$totalKw = 0.0;
$byStatus = array_fill_keys(INSTALLATION_STATUSES, 0);
foreach ($rows as $r) {
    $totalKw += (float)$r["system_capacity"];
    $byStatus[$r["status"]] = ($byStatus[$r["status"]] ?? 0) + 1;
}

$pageTitle = "Installation Report";
$activeMenu = "reports/installation-report.php";
include __DIR__ . "/../includes/header.php";
?>
<div class="card mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">From</label><input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>"></div>
        <div class="col-md-3"><label class="form-label">To</label><input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>"></div>
        <div class="col-md-3"><label class="form-label">Status</label><select class="form-select form-select-sm" name="status"><option value="">All</option>
            <?php foreach (INSTALLATION_STATUSES as $s): ?><option <?= $status === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3 d-flex gap-2"><button class="btn btn-sm btn-navy">Apply</button><a class="btn btn-sm btn-outline-secondary" href="installation-report.php">Clear</a>
            <button type="button" class="btn btn-sm btn-gold" onclick="window.print()">Print</button></div>
    </form>
</div></div>

<h4 class="d-none d-print-block">SunGrid Solar Solutions — Installation Report (<?= e(date("d M Y")) ?>)</h4>
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Installations</div><div class="num"><?= count($rows) ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Total capacity</div><div class="num"><?= e(number_format($totalKw, 2)) ?> kW</div></div></div></div>
    <?php foreach ($byStatus as $s => $n): if ($n > 0): ?>
        <div class="col-6 col-md-2"><div class="card stat-card"><div class="card-body"><div class="lbl"><?= e($s) ?></div><div class="num"><?= (int)$n ?></div></div></div></div>
    <?php endif; endforeach; ?>
</div>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Installation</th><th>Date</th><th>Customer</th><th>Site</th><th>Capacity (kW)</th><th>Component rows</th><th>Total qty</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No installations match the filters.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= e($r["installation_no"]) ?></td><td><?= fmt_date($r["installation_date"]) ?></td><td><?= e($r["code"] . " — " . $r["customer_name"]) ?></td>
            <td><?= e($r["site_name"]) ?></td><td><?= e(number_format((float)$r["system_capacity"], 2)) ?></td><td><?= (int)$r["comp_rows"] ?></td>
            <td><?= (int)$r["comp_qty"] ?></td><td><?= status_badge($r["status"]) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($rows): ?><tfoot><tr><th colspan="4" class="text-end">Total</th><th><?= e(number_format($totalKw, 2)) ?></th><th colspan="3"></th></tr></tfoot><?php endif; ?>
</table></div></div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
