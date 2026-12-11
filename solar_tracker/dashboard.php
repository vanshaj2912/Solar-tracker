<?php
require_once __DIR__ . "/includes/bootstrap.php";
$user = current_user();
$isTech = $user["role"] === "Technician";

function scalar(PDO $conn, string $sql, array $p = []): int
{
    $st = $conn->prepare($sql);
    $st->execute($p);
    return (int)$st->fetchColumn();
}

$today = date("Y-m-d");
$monthStart = date("Y-m-01");
$soon = date("Y-m-d", strtotime("+" . WARRANTY_SOON_DAYS . " days"));

$cards = [];
if ($isTech) {
    $cards[] = ["My pending visits", scalar($conn, "SELECT COUNT(*) FROM service_visits sv JOIN service_requests sr ON sr.id=sv.request_id WHERE sv.technician_id=? AND sr.status='Assigned'", [$user["id"]]), "visits/index.php?status=Pending"];
    $cards[] = ["My visits today", scalar($conn, "SELECT COUNT(*) FROM service_visits sv JOIN service_requests sr ON sr.id=sv.request_id WHERE sv.technician_id=? AND sr.status='Assigned' AND DATE(sv.visit_date)=?", [$user["id"], $today]), "visits/index.php?status=Pending"];
    $cards[] = ["My overdue visits", scalar($conn, "SELECT COUNT(*) FROM service_visits sv JOIN service_requests sr ON sr.id=sv.request_id WHERE sv.technician_id=? AND sr.status='Assigned' AND DATE(sv.visit_date)<?", [$user["id"], $today]), "visits/index.php?status=Pending"];
    $cards[] = ["Completed by me", scalar($conn, "SELECT COUNT(*) FROM service_visits sv JOIN service_requests sr ON sr.id=sv.request_id WHERE sv.technician_id=? AND sr.status='Closed'", [$user["id"]]), "visits/index.php?status=Completed"];
} else {
    if (can("customers.view")) {
        $cards[] = ["Customers", scalar($conn, "SELECT COUNT(*) FROM customers"), "customers/index.php"];
    }
    if (can("installations.view")) {
        $cards[] = ["Installations", scalar($conn, "SELECT COUNT(*) FROM installations"), "installations/index.php"];
        $cards[] = ["Installed this month", scalar($conn, "SELECT COUNT(*) FROM installations WHERE installation_date >= ? AND installation_date <= LAST_DAY(?) AND status <> 'Cancelled'", [$monthStart, $monthStart]), "installations/index.php?from=$monthStart&to=" . date("Y-m-t")];
    }
    if (can("requests.view")) {
        $cards[] = ["Open requests", scalar($conn, "SELECT COUNT(*) FROM service_requests WHERE status='Open'"), "service-requests/index.php?status=Open"];
        $cards[] = ["Assigned requests", scalar($conn, "SELECT COUNT(*) FROM service_requests WHERE status='Assigned'"), "service-requests/index.php?status=Assigned"];
        $cards[] = ["Overdue visits", scalar($conn, "SELECT COUNT(*) FROM service_visits sv JOIN service_requests sr ON sr.id=sv.request_id WHERE sr.status='Assigned' AND DATE(sv.visit_date) < ?", [$today]), "visits/index.php?status=Pending"];
        $cards[] = ["Visits today", scalar($conn, "SELECT COUNT(*) FROM service_visits sv JOIN service_requests sr ON sr.id=sv.request_id WHERE sr.status='Assigned' AND DATE(sv.visit_date) = ?", [$today]), "visits/index.php?status=Pending"];
        $cards[] = ["Closed (raised this month)", scalar($conn, "SELECT COUNT(*) FROM service_requests WHERE status='Closed' AND created_at >= ?", [$monthStart]), "service-requests/index.php?status=Closed"];
    }
    if (can("followups.view")) {
        $fu = followup_from_sql();
        $cards[] = ["Follow-ups overdue", scalar($conn, "SELECT COUNT(*) " . $fu . " AND h.result < ?", [$today]), "service-requests/due.php?range=overdue"];
        $cards[] = ["Follow-ups due (30d)", scalar($conn, "SELECT COUNT(*) " . $fu . " AND h.result >= ? AND h.result <= ?", [$today, date("Y-m-d", strtotime("+30 days"))]), "service-requests/due.php?range=30"];
    }
    if (can("warranties.view")) {
        $cards[] = ["Warranties expiring (" . WARRANTY_SOON_DAYS . "d)", scalar($conn, "SELECT COUNT(*) FROM warranties WHERE end_date >= ? AND end_date <= ?", [$today, $soon]), "warranties/index.php?status=Expiring+Soon"];
        $cards[] = ["Expired warranties", scalar($conn, "SELECT COUNT(*) FROM warranties WHERE end_date < ?", [$today]), "warranties/index.php?status=Expired"];
    }
    if (can("charges.view")) {
        $cards[] = ["Service charges (total)", null, "accounts/charges.php"];
    }
}

$recent = [];
if (!$isTech && can("requests.view")) {
    $recent = $conn->query(
        "SELECT sr.request_no, sr.issue_category, sr.priority, sr.status, c.name AS customer_name, sr.created_at
         FROM service_requests sr JOIN installations i ON i.id=sr.installation_id JOIN sites s ON s.id=i.site_id JOIN customers c ON c.id=s.customer_id
         ORDER BY sr.id DESC LIMIT 6"
    )->fetchAll();
}
$expiring = [];
if (!$isTech && can("warranties.view")) {
    $st = $conn->prepare(
        "SELECT w.start_date, w.end_date, w.provider, ic.serial_no, i.installation_no, m.component_type
         FROM warranties w JOIN installation_components ic ON ic.id=w.installation_component_id
         JOIN installations i ON i.id=ic.installation_id JOIN component_models m ON m.id=ic.component_model_id
         WHERE w.end_date >= ? ORDER BY w.end_date ASC LIMIT 6"
    );
    $st->execute([$today]);
    $expiring = $st->fetchAll();
}
$chargesTotal = null;
if (!$isTech && can("charges.view")) {
    $chargesTotal = (float)$conn->query("SELECT COALESCE(SUM(quantity*charge_amount),0) FROM service_parts")->fetchColumn();
}

$pageTitle = "Dashboard";
$activeMenu = "dashboard";
include __DIR__ . "/includes/header.php";
?>
<p class="lead mb-4" style="font-family:Georgia,serif">Welcome, <?= e($user["name"]) ?> <span class="badge badge-gold fs-6"><?= e($user["role"]) ?></span></p>
<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $num, $link]): ?>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(url($link)) ?>" class="text-decoration-none">
            <div class="card stat-card h-100"><div class="card-body">
                <div class="lbl"><?= e($label) ?></div>
                <div class="num"><?= $num === null ? money($chargesTotal) : (int)$num ?></div>
            </div></div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <?php if ($recent): ?>
    <div class="col-lg-7"><div class="card h-100">
        <div class="card-header">Recent Service Requests</div>
        <div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Request</th><th>Customer</th><th>Issue</th><th>Priority</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($recent as $r): ?>
                <tr><td><?= e($r["request_no"]) ?></td><td><?= e($r["customer_name"]) ?></td><td><?= e($r["issue_category"]) ?></td>
                    <td><?= status_badge($r["priority"]) ?></td><td><?= status_badge($r["status"]) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </div></div>
    <?php endif; ?>
    <?php if ($expiring): ?>
    <div class="col-lg-5"><div class="card h-100">
        <div class="card-header">Next Warranty Expiries</div>
        <div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Installation</th><th>Component</th><th>Ends</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($expiring as $w): ?>
                <tr><td><?= e($w["installation_no"]) ?></td><td><?= e($w["component_type"]) ?><div class="small text-muted"><?= e($w["serial_no"]) ?></div></td>
                    <td><?= fmt_date($w["end_date"]) ?></td><td><?= warranty_badge($w["start_date"], $w["end_date"]) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </div></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . "/includes/footer.php"; ?>
