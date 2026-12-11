<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("reports.sales");

/* Draws a responsive bar chart as inline SVG (no JavaScript library, works offline and prints). */
function bar_chart(array $labels, array $values, string $color = "#0b2545", int $decimals = 0, string $prefix = ""): string
{
    $w = 640; $h = 250; $padL = 52; $padR = 10; $padT = 22; $padB = 30;
    $n = max(count($values), 1);
    $max = $values ? max($values) : 0;
    if ($max <= 0) { $max = 1; }
    $unit = pow(10, floor(log10($max)));
    $niceMax = ceil($max / $unit) * $unit;
    if ($decimals === 0) { $niceMax = max(4, ceil($niceMax / 4) * 4); } // whole-number ticks for counts and rupees
    $plotH = $h - $padT - $padB;
    $slot = ($w - $padL - $padR) / $n;
    $barW = $slot * 0.6;
    $f = fn($x) => number_format($x, 1, ".", "");

    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="w-100 chart" role="img" style="max-height:260px">';
    for ($g = 0; $g <= 4; $g++) {
        $y = $padT + $plotH - ($plotH * $g / 4);
        $val = $niceMax * $g / 4;
        $svg .= '<line x1="' . $padL . '" y1="' . $f($y) . '" x2="' . ($w - $padR) . '" y2="' . $f($y) . '" stroke="#d8dee6" stroke-width="1"/>';
        $svg .= '<text x="' . ($padL - 6) . '" y="' . $f($y + 4) . '" text-anchor="end" font-size="11" fill="#6b7785">'
              . e($prefix . number_format($val, $decimals === 0 ? 0 : ($niceMax < 10 ? 1 : 0))) . '</text>';
    }
    foreach ($values as $i => $v) {
        $bh = $plotH * ($v / $niceMax);
        $x = $padL + $slot * $i + ($slot - $barW) / 2;
        $y = $padT + $plotH - $bh;
        $svg .= '<rect x="' . $f($x) . '" y="' . $f($y) . '" width="' . $f($barW) . '" height="' . $f($bh) . '" rx="3" fill="' . e($color) . '"><title>'
              . e(($labels[$i] ?? "") . ": " . $prefix . number_format($v, $decimals)) . '</title></rect>';
        if ($v > 0) {
            $svg .= '<text x="' . $f($x + $barW / 2) . '" y="' . $f($y - 5) . '" text-anchor="middle" font-size="11" font-weight="600" fill="#0c2340">'
                  . e($prefix . number_format($v, $decimals)) . '</text>';
        }
        $svg .= '<text x="' . $f($x + $barW / 2) . '" y="' . ($h - 10) . '" text-anchor="middle" font-size="11" fill="#6b7785">' . e($labels[$i] ?? "") . '</text>';
    }
    return $svg . '</svg>';
}

$months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
$year = (int)get("year");
if ($year < 2000 || $year > 2100) { $year = (int)date("Y"); }

$span = $conn->query("SELECT MIN(YEAR(installation_date)) AS a, MAX(YEAR(installation_date)) AS b FROM installations")->fetch();
$yFrom = min((int)($span["a"] ?: date("Y")), (int)date("Y"), $year);
$yTo = max((int)($span["b"] ?: date("Y")), (int)date("Y"), $year);

// "Sales" = installation jobs (not cancelled) by installation date; capacity in kW.
$inst = array_fill(1, 12, 0);
$kw = array_fill(1, 12, 0.0);
$st = $conn->prepare(
    "SELECT MONTH(installation_date) AS m, COUNT(*) AS c, COALESCE(SUM(system_capacity),0) AS kw
     FROM installations WHERE YEAR(installation_date) = ? AND status <> 'Cancelled' GROUP BY MONTH(installation_date)"
);
$st->execute([$year]);
foreach ($st->fetchAll() as $r) { $inst[(int)$r["m"]] = (int)$r["c"]; $kw[(int)$r["m"]] = (float)$r["kw"]; }

$reqs = array_fill(1, 12, 0);
$st = $conn->prepare("SELECT MONTH(created_at) AS m, COUNT(*) AS c FROM service_requests WHERE YEAR(created_at) = ? GROUP BY MONTH(created_at)");
$st->execute([$year]);
foreach ($st->fetchAll() as $r) { $reqs[(int)$r["m"]] = (int)$r["c"]; }

$rev = array_fill(1, 12, 0.0);
$st = $conn->prepare(
    "SELECT MONTH(v.visit_date) AS m, COALESCE(SUM(sp.quantity * sp.charge_amount),0) AS amt
     FROM service_parts sp JOIN service_visits v ON v.id = sp.visit_id
     WHERE YEAR(v.visit_date) = ? GROUP BY MONTH(v.visit_date)"
);
$st->execute([$year]);
foreach ($st->fetchAll() as $r) { $rev[(int)$r["m"]] = (float)$r["amt"]; }

$byStatus = array_fill_keys(INSTALLATION_STATUSES, 0);
$st = $conn->prepare("SELECT status, COUNT(*) AS c FROM installations WHERE YEAR(installation_date) = ? GROUP BY status");
$st->execute([$year]);
foreach ($st->fetchAll() as $r) { $byStatus[$r["status"]] = (int)$r["c"]; }

$st = $conn->prepare(
    "SELECT c.code, c.name, COUNT(*) AS n, COALESCE(SUM(i.system_capacity),0) AS kw
     FROM installations i JOIN sites s ON s.id = i.site_id JOIN customers c ON c.id = s.customer_id
     WHERE YEAR(i.installation_date) = ? AND i.status <> 'Cancelled'
     GROUP BY c.id, c.code, c.name ORDER BY kw DESC, n DESC LIMIT 5"
);
$st->execute([$year]);
$topCustomers = $st->fetchAll();

$st = $conn->prepare(
    "SELECT issue_category, COUNT(*) AS c FROM service_requests WHERE YEAR(created_at) = ?
     GROUP BY issue_category ORDER BY c DESC LIMIT 5"
);
$st->execute([$year]);
$topIssues = $st->fetchAll();

$totalInst = array_sum($inst);
$totalKw = array_sum($kw);
$totalReqs = array_sum($reqs);
$totalRev = array_sum($rev);
$bestIdx = $totalInst > 0 ? array_search(max($inst), $inst, true) : null;

$pageTitle = "Sales & Analytics";
$activeMenu = "reports/sales.php";
include __DIR__ . "/../includes/header.php";
?>
<div class="card mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">Year</label>
            <select class="form-select form-select-sm" name="year">
                <?php for ($y = $yTo; $y >= $yFrom; $y--): ?><option <?= $y === $year ? "selected" : "" ?>><?= $y ?></option><?php endfor; ?>
            </select></div>
        <div class="col-md-5 d-flex gap-2">
            <button class="btn btn-sm btn-navy">Show</button>
            <button type="button" class="btn btn-sm btn-gold" onclick="window.print()">Print</button>
        </div>
    </form>
</div></div>
<h4 class="d-none d-print-block">SunGrid Solar Solutions — Sales &amp; Analytics <?= (int)$year ?> (<?= e(date("d M Y")) ?>)</h4>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Installations (sales) <?= (int)$year ?></div><div class="num"><?= (int)$totalInst ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Capacity sold</div><div class="num"><?= e(number_format($totalKw, 2)) ?> kW</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Service requests</div><div class="num"><?= (int)$totalReqs ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="lbl">Service charges</div><div class="num"><?= e(money($totalRev)) ?></div></div></div></div>
</div>
<?php if ($bestIdx !== null): ?>
    <p class="text-muted small">Best month: <strong><?= e($months[$bestIdx - 1]) ?></strong> with <?= (int)$inst[$bestIdx] ?> installation(s).
    “Sales” means installation jobs that are not cancelled, counted by installation date.</p>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-6"><div class="card"><div class="card-header">Installations per month</div><div class="card-body">
        <?= bar_chart($months, array_values($inst), "#0c2340", 0) ?></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Capacity installed per month (kW)</div><div class="card-body">
        <?= bar_chart($months, array_values($kw), "#f59e0b", 2) ?></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Service requests per month</div><div class="card-body">
        <?= bar_chart($months, array_values($reqs), "#2b7de9", 0) ?></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Service charges per month (₹)</div><div class="card-body">
        <?= bar_chart($months, array_values($rev), "#12a150", 0, "₹") ?></div></div></div>

    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Installations by status</div><div class="card-body">
        <?php $sMax = max(1, max($byStatus)); foreach ($byStatus as $name => $cnt): ?>
            <div class="d-flex justify-content-between small"><span><?= e($name) ?></span><strong><?= (int)$cnt ?></strong></div>
            <div class="progress mb-2" style="height:10px"><div class="progress-bar" style="width:<?= (int)round($cnt / $sMax * 100) ?>%;background:#0c2340"></div></div>
        <?php endforeach; ?>
    </div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Top customers by capacity</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Customer</th><th class="text-end">Jobs</th><th class="text-end">kW</th></tr></thead>
            <tbody>
            <?php if (!$topCustomers): ?><tr><td colspan="3" class="text-center text-muted py-3">No records found.</td></tr><?php endif; ?>
            <?php foreach ($topCustomers as $c): ?>
                <tr><td><?= e($c["name"]) ?> <span class="text-muted small"><?= e($c["code"]) ?></span></td>
                    <td class="text-end"><?= (int)$c["n"] ?></td><td class="text-end"><?= e(number_format((float)$c["kw"], 2)) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Top complaint categories</div><div class="card-body">
        <?php if (!$topIssues): ?><div class="text-muted text-center py-3">No records found.</div><?php endif; ?>
        <?php $iMax = $topIssues ? max(1, (int)$topIssues[0]["c"]) : 1; foreach ($topIssues as $t): ?>
            <div class="d-flex justify-content-between small"><span><?= e($t["issue_category"]) ?></span><strong><?= (int)$t["c"] ?></strong></div>
            <div class="progress mb-2" style="height:10px"><div class="progress-bar" style="width:<?= (int)round($t["c"] / $iMax * 100) ?>%;background:#f59e0b"></div></div>
        <?php endforeach; ?>
    </div></div></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
