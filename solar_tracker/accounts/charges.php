<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("charges.view");

$from = get("from");
$to = get("to");
$where = [];
$params = [];
if ($from !== "" && valid_date($from)) { $where[] = "DATE(sv.visit_date) >= ?"; $params[] = $from; }
if ($to !== "" && valid_date($to)) { $where[] = "DATE(sv.visit_date) <= ?"; $params[] = $to; }
$w = $where ? "WHERE " . implode(" AND ", $where) : "";

$base = "FROM service_parts sp
         JOIN service_visits sv ON sv.id = sp.visit_id
         JOIN service_requests sr ON sr.id = sv.request_id
         JOIN installations i ON i.id = sr.installation_id
         JOIN sites s ON s.id = i.site_id
         JOIN customers c ON c.id = s.customer_id";
$cnt = $conn->prepare("SELECT COUNT(*), COALESCE(SUM(sp.quantity * sp.charge_amount),0) $base $w");
$cnt->execute($params);
[$total, $grand] = array_values($cnt->fetch(PDO::FETCH_NUM));
$pg = paginate((int)$total);
$list = $conn->prepare(
    "SELECT sp.*, sv.visit_date, sr.request_no, c.code AS customer_code, c.name AS customer_name, i.installation_no
     $base $w ORDER BY sv.visit_date DESC, sp.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$rows = $list->fetchAll();

$pageTitle = "Service Charges";
$activeMenu = "charges";
include __DIR__ . "/../includes/header.php";
?>
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="lbl">Total charges (filtered)</div><div class="num"><?= money($grand) ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="lbl">Part lines</div><div class="num"><?= (int)$total ?></div></div></div></div>
</div>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Parts &amp; Service Charges</span>
        <form method="get" class="d-flex gap-2 no-print">
            <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>">
            <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-navy">Filter</button>
            <a class="btn btn-sm btn-outline-secondary" href="charges.php">Clear</a>
            <button type="button" class="btn btn-sm btn-gold" onclick="window.print()">Print</button>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Visit date</th><th>Request</th><th>Customer</th><th>Installation</th><th>Part</th><th>Qty</th><th>Charge (each)</th><th>Line total</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No service charges found.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= fmt_date($r["visit_date"]) ?></td><td><?= e($r["request_no"]) ?></td>
                <td><?= e($r["customer_code"] . " — " . $r["customer_name"]) ?></td><td><?= e($r["installation_no"]) ?></td>
                <td><?= e($r["part_description"]) ?></td><td><?= (int)$r["quantity"] ?></td>
                <td><?= money($r["charge_amount"]) ?></td><td><strong><?= money($r["quantity"] * $r["charge_amount"]) ?></strong></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= render_pagination($pg) ?></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
