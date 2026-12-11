<?php
// Shared page layout (top). Set $pageTitle and $activeMenu before including.
$u = current_user();
$pageTitle  = $pageTitle  ?? APP_NAME;
$activeMenu = $activeMenu ?? "";

$menu = [
    ["dashboard", "Dashboard", "dashboard.php", null, "bi-speedometer2"],
    ["customers", "Customers", "customers/index.php", "customers.view", "bi-people"],
    ["sites", "Sites", "sites/index.php", "sites.view", "bi-geo-alt"],
    ["components", "Component Models", "components/index.php", "components.view", "bi-cpu"],
    ["installations", "Installations", "installations/index.php", "installations.view", "bi-lightning-charge"],
    ["warranties", "Warranties", "warranties/index.php", "warranties.view", "bi-shield-check"],
    ["requests", "Service Requests", "service-requests/index.php", "requests.view", "bi-tools"],
    ["followups", "Due Services", "service-requests/due.php", "followups.view", "bi-calendar-check"],
    ["visits", "Service Visits", "visits/index.php", "visits.view", "bi-truck"],
    ["charges", "Service Charges", "accounts/charges.php", "charges.view", "bi-cash-coin"],
    ["users", "Users", "admin/users.php", "users.manage", "bi-person-gear"],
];
$reports = [
    ["Sales & Analytics (Graphs)", "reports/sales.php", "reports.sales"],
    ["Installation Report", "reports/installation-report.php", "reports.installation"],
    ["Warranty Report", "reports/warranty.php", "reports.warranty"],
    ["Pending Services", "reports/pending-services.php", "reports.pending"],
    ["Technician Workload", "reports/technician-workload.php", "reports.workload"],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link href="<?= e(vendor_asset("bootstrap/bootstrap.min.css", "https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css")) ?>" rel="stylesheet">
    <link href="<?= e(vendor_asset("bootstrap-icons/bootstrap-icons.css", "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css")) ?>" rel="stylesheet">
    <link href="<?= e(url("assets/css/style.css")) ?>" rel="stylesheet">
</head>
<body>
<?php if ($u): ?>
<div class="app-shell">
    <aside class="sidebar no-print" id="sidebar">
        <div class="brand">
            <i class="bi bi-brightness-high-fill"></i>
            <div><span>SunGrid</span><small>Solar Solutions</small></div>
        </div>
        <nav class="nav flex-column">
            <?php foreach ($menu as [$key, $label, $path, $perm, $icon]): ?>
                <?php if ($perm === null || can($perm)): ?>
                    <a class="nav-link<?= $activeMenu === $key ? " active" : "" ?>" href="<?= e(url($path)) ?>">
                        <i class="bi <?= e($icon) ?>"></i> <?= e($label) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
            <div class="nav-section">Reports</div>
            <?php foreach ($reports as [$label, $path, $perm]): ?>
                <?php if (can($perm)): ?>
                    <a class="nav-link<?= $activeMenu === $path ? " active" : "" ?>" href="<?= e(url($path)) ?>">
                        <i class="bi bi-file-earmark-bar-graph"></i> <?= e($label) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="main">
        <header class="topbar no-print">
            <button class="btn btn-sm btn-outline-dark d-lg-none" type="button"
                    onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list"></i></button>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
            <div class="user-box">
                <div class="text-end">
                    <div class="fw-semibold"><?= e($u["name"]) ?></div>
                    <span class="badge badge-gold"><?= e($u["role"]) ?></span>
                </div>
                <form method="post" action="<?= e(url("auth/logout.php")) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-dark" type="submit"><i class="bi bi-box-arrow-right"></i> Logout</button>
                </form>
            </div>
        </header>
        <main class="content">
            <?= render_flash() ?>
<?php endif; ?>
