<?php
/**
 * Command-line self check (Section 1 testing helper).
 *
 *   C:\xampp\php\php.exe tools\self_check.php                     -> run all checks
 *   C:\xampp\php\php.exe tools\self_check.php --reset-demo-passwords -> set every demo account to Sun@12345
 *
 * All "negative" tests run inside a transaction that is ALWAYS rolled back, so no data is changed.
 */
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Run this file from the command line only.");
}
$_SERVER["REQUEST_METHOD"] = "GET";
define("PUBLIC_PAGE", true);
require_once __DIR__ . "/../includes/bootstrap.php"; // gives $conn and helpers

const DEMO_PASSWORD = "Sun@12345";
const DEMO_EMAILS = [
    "vanshaj@sungrid.com", "sita@sungrid.com", "ishaan@sungrid.com",
    "sneha@sungrid.com", "rahul@sungrid.com", "meera@sungrid.com", "arjun@sungrid.com",
];

$passed = 0;
$failed = 0;
function check(string $name, bool $ok, string $detail = ""): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? "[PASS] " : "[FAIL] ") . $name . ($detail !== "" ? "  ($detail)" : "") . PHP_EOL;
}
function scalar_q(PDO $c, string $sql, array $p = [])
{
    $st = $c->prepare($sql);
    $st->execute($p);
    return $st->fetchColumn();
}

if (in_array("--reset-demo-passwords", $argv, true)) {
    $up = $conn->prepare("UPDATE users SET password_hash = ?, active = 1 WHERE email = ?");
    foreach (DEMO_EMAILS as $em) {
        $up->execute([password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT), $em]);
        echo $em . ": " . ($up->rowCount() ? "password set to " . DEMO_PASSWORD : "account not found") . PHP_EOL;
    }
    exit(0);
}

echo "== 1. Database structure ==" . PHP_EOL;
$tables = ["users", "customers", "sites", "component_models", "installations", "installation_components",
           "handover_items", "warranties", "service_requests", "service_visits", "service_parts"];
$engines = $conn->query("SELECT table_name AS t, engine AS e FROM information_schema.TABLES WHERE table_schema = DATABASE()")->fetchAll();
$engineOf = [];
foreach ($engines as $r) { $engineOf[strtolower($r["t"])] = $r["e"]; }
foreach ($tables as $t) {
    check("Table $t exists and is InnoDB", ($engineOf[$t] ?? "") === "InnoDB", $engineOf[$t] ?? "missing");
}
check("Exactly the 11 approved tables exist", count($engineOf) === 11, count($engineOf) . " tables found");

$uniques = [["users", "email"], ["customers", "code"], ["installations", "installation_no"],
            ["installation_components", "serial_no"], ["service_requests", "request_no"]];
foreach ($uniques as [$t, $col]) {
    $n = (int)scalar_q($conn, "SELECT COUNT(*) FROM information_schema.STATISTICS
        WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? AND non_unique = 0 AND index_name <> 'PRIMARY'", [$t, $col]);
    check("UNIQUE constraint on $t.$col", $n > 0);
}

echo PHP_EOL . "== 2. Foreign keys: no orphan rows ==" . PHP_EOL;
$fks = [
    ["sites", "customer_id", "customers"], ["installations", "site_id", "sites"],
    ["installation_components", "installation_id", "installations"], ["installation_components", "component_model_id", "component_models"],
    ["handover_items", "installation_id", "installations"], ["handover_items", "checked_by", "users"],
    ["warranties", "installation_component_id", "installation_components"], ["service_requests", "installation_id", "installations"],
    ["service_visits", "request_id", "service_requests"], ["service_visits", "technician_id", "users"],
    ["service_parts", "visit_id", "service_visits"],
];
foreach ($fks as [$child, $col, $parent]) {
    $n = (int)$conn->query("SELECT COUNT(*) FROM $child c LEFT JOIN $parent p ON p.id = c.$col WHERE c.$col IS NOT NULL AND p.id IS NULL")->fetchColumn();
    check("$child.$col -> $parent", $n === 0, $n . " orphan rows");
}

echo PHP_EOL . "== 3. Demo accounts and roles ==" . PHP_EOL;
foreach (DEMO_EMAILS as $em) {
    $st = $conn->prepare("SELECT password_hash, active, role FROM users WHERE email = ?");
    $st->execute([$em]);
    $u = $st->fetch();
    if (!$u) { check("Account $em exists", false, "missing"); continue; }
    check("$em ({$u["role"]}) active, bcrypt hash, password " . DEMO_PASSWORD . " works",
        (int)$u["active"] === 1 && strncmp($u["password_hash"], '$2y$', 4) === 0 && password_verify(DEMO_PASSWORD, $u["password_hash"]),
        "if FAIL run: php tools\\self_check.php --reset-demo-passwords");
}
foreach (ROLES as $role) {
    $n = (int)scalar_q($conn, "SELECT COUNT(*) FROM users WHERE role = ? AND active = 1", [$role]);
    check("At least one active user with role $role", $n > 0);
}
check("No plain-text passwords stored", (int)scalar_q($conn, "SELECT COUNT(*) FROM users WHERE password_hash NOT LIKE '$2y$%'") === 0);

echo PHP_EOL . "== 4. Business rules enforced by the database (rolled back) ==" . PHP_EOL;
$before = (int)scalar_q($conn, "SELECT COUNT(*) FROM installation_components");
function expect_db_error(PDO $conn, string $label, array $okCodes, callable $fn): void
{
    $conn->beginTransaction();
    try {
        $fn($conn);
        check($label, false, "the database accepted an invalid change");
    } catch (PDOException $e) {
        $code = (int)($e->errorInfo[1] ?? 0);
        check($label, in_array($code, $okCodes, true), "MySQL error $code" . (in_array($code, $okCodes, true) ? "" : " - unexpected reason: " . $e->getMessage()));
    } finally {
        if ($conn->inTransaction()) { $conn->rollBack(); }
    }
}
$comp = $conn->query("SELECT installation_id, component_model_id, serial_no FROM installation_components ORDER BY id LIMIT 1")->fetch();
if ($comp) {
    expect_db_error($conn, "Duplicate component serial number is rejected", [1062], function ($c) use ($comp) {
        $c->prepare("INSERT INTO installation_components (installation_id, component_model_id, serial_no, quantity) VALUES (?,?,?,1)")
          ->execute([$comp["installation_id"], $comp["component_model_id"], $comp["serial_no"]]);
    });
    expect_db_error($conn, "Warranty end date earlier than start date is rejected", [3819, 4025], function ($c) use ($comp) {
        $c->prepare("INSERT INTO installation_components (installation_id, component_model_id, serial_no, quantity) VALUES (?,?,?,1)")
          ->execute([$comp["installation_id"], $comp["component_model_id"], "SELFCHECK-TMP-001"]);
        $id = (int)$c->lastInsertId();
        $c->prepare("INSERT INTO warranties (installation_component_id, start_date, end_date, provider) VALUES (?, '2026-12-10', '2026-12-09', 'Self check')")
          ->execute([$id]);
    });
} else {
    check("Serial / warranty tests need at least one installed component", false, "no components in the database");
}
expect_db_error($conn, "Service visit without a valid service request is rejected", [1452], function ($c) {
    $tech = (int)$c->query("SELECT id FROM users WHERE role = 'Technician' LIMIT 1")->fetchColumn();
    $c->prepare("INSERT INTO service_visits (request_id, technician_id, visit_date) VALUES (999999, ?, NOW())")->execute([$tech]);
});
$cust = $conn->query("SELECT customer_id FROM sites LIMIT 1")->fetchColumn();
if ($cust) {
    expect_db_error($conn, "A customer that has sites (history) cannot be deleted", [1451], function ($c) use ($cust) {
        $c->prepare("DELETE FROM customers WHERE id = ?")->execute([$cust]);
    });
}
check("Self-check changed no data (component count unchanged)", (int)scalar_q($conn, "SELECT COUNT(*) FROM installation_components") === $before);

echo PHP_EOL . "== 5. Warranty status calculation (hand-calculated) ==" . PHP_EOL;
$d = fn(int $days) => date("Y-m-d", strtotime(($days >= 0 ? "+" : "") . $days . " days"));
$cases = [
    ["Active: ends in 200 days", $d(-30), $d(200), "Active"],
    ["Expiring Soon: ends in 10 days", $d(-300), $d(10), "Expiring Soon"],
    ["Expired: ended yesterday", $d(-400), $d(-1), "Expired"],
    ["Boundary: ends today is not expired", $d(-300), $d(0), "Expiring Soon"],
    ["Not Started: starts tomorrow", $d(1), $d(365), "Not Started"],
];
foreach ($cases as [$label, $start, $end, $expect]) {
    [$got] = warranty_status($start, $end);
    check($label . " -> $expect", $got === $expect, "got $got");
}

echo PHP_EOL . "== 6. Report totals reconcile ==" . PHP_EOL;
$total = (int)scalar_q($conn, "SELECT COUNT(*) FROM installations");
$byStatus = (int)scalar_q($conn, "SELECT COUNT(*) FROM installations WHERE status IN ('Planned','In Progress','Completed','Cancelled')");
check("Every installation has an allowed status", $total === $byStatus, "$byStatus of $total");
$line = (float)scalar_q($conn, "SELECT COALESCE(SUM(quantity * charge_amount),0) FROM service_parts");
$viaVisit = (float)scalar_q($conn, "SELECT COALESCE(SUM(sp.quantity * sp.charge_amount),0) FROM service_parts sp JOIN service_visits v ON v.id = sp.visit_id");
check("Service charges total matches through the visit join", abs($line - $viaVisit) < 0.005, "Rs " . number_format($line, 2));

echo PHP_EOL . "RESULT: $passed passed, $failed failed" . PHP_EOL;
exit($failed === 0 ? 0 : 1);
