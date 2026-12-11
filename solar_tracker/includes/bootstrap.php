<?php
/**
 * Shared bootstrap: session, database, helpers, login guard, CSRF guard.
 * Every page includes this first. A page that must be reachable without
 * login (only auth/login.php) defines PUBLIC_PAGE before including it.
 */
require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    ini_set("session.use_strict_mode", "1");
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "secure"   => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();
}

/* ---------- small helpers ---------- */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function url(string $path = ""): string
{
    return BASE_URL . "/" . ltrim($path, "/");
}

function redirect(string $path): void
{
    header("Location: " . url($path));
    exit;
}

function post(string $key): string
{
    $v = $_POST[$key] ?? "";
    return is_string($v) ? trim($v) : "";
}

function get(string $key): string
{
    $v = $_GET[$key] ?? "";
    return is_string($v) ? trim($v) : "";
}

function money($v): string
{
    return "₹" . number_format((float)$v, 2);
}

function valid_date(string $s): bool
{
    $d = DateTime::createFromFormat("Y-m-d", $s);
    return $d !== false && $d->format("Y-m-d") === $s;
}

function fmt_date(?string $s): string
{
    if (!$s) {
        return "—";
    }
    $t = strtotime($s);
    return $t ? date("d M Y", $t) : e($s);
}

function fmt_datetime(?string $s): string
{
    if (!$s) {
        return "—";
    }
    $t = strtotime($s);
    return $t ? date("d M Y, h:i A", $t) : e($s);
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Every POST request in the whole project must carry a valid token.
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST" && !defined("SKIP_CSRF")) {
    $sent = $_POST["csrf_token"] ?? "";
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit("Security check failed (invalid or expired form token). Go back, refresh the page and try again.");
    }
}

/* ---------- flash messages ---------- */
function flash(string $type, string $msg): void
{
    $_SESSION["flash"][] = ["type" => $type, "msg" => $msg];
}

function render_flash(): string
{
    $out = "";
    foreach ($_SESSION["flash"] ?? [] as $f) {
        $cls = $f["type"] === "success" ? "success" : ($f["type"] === "warning" ? "warning" : "danger");
        $out .= '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">'
              . e($f["msg"])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION["flash"]);
    return $out;
}

/* ---------- authentication / authorisation ---------- */
function current_user(): ?array
{
    return $_SESSION["user"] ?? null;
}

function can(string $permission): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    return in_array($u["role"], PERMISSIONS[$permission] ?? [], true);
}

function deny(string $msg = "You are not authorised to do this."): void
{
    http_response_code(403);
    $user = current_user();
    $pageTitle = "Access Denied";
    $activeMenu = "";
    if ($user) {
        include __DIR__ . "/header.php";
        echo '<div class="alert alert-danger"><strong>Access denied.</strong> ' . e($msg) . '</div>';
        echo '<a class="btn btn-outline-dark" href="' . e(url("dashboard.php")) . '">Back to Dashboard</a>';
        include __DIR__ . "/footer.php";
    } else {
        echo e($msg);
    }
    exit;
}

function require_perm(string $permission): void
{
    if (!can($permission)) {
        deny();
    }
}

if (!defined("PUBLIC_PAGE")) {
    if (empty($_SESSION["user"]["id"])) {
        redirect("auth/login.php");
    }
    // Re-check the account on every request: deactivated users or changed roles take effect immediately.
    $st = $conn->prepare("SELECT id, name, email, role, active FROM users WHERE id = ? LIMIT 1");
    $st->execute([$_SESSION["user"]["id"]]);
    $fresh = $st->fetch();
    if (!$fresh || (int)$fresh["active"] !== 1 || !in_array($fresh["role"], ROLES, true)) {
        $_SESSION = [];
        session_destroy();
        session_start();
        flash("danger", "Your account is not active. Contact the administrator.");
        redirect("auth/login.php");
    }
    $_SESSION["user"] = [
        "id" => (int)$fresh["id"], "name" => $fresh["name"],
        "email" => $fresh["email"], "role" => $fresh["role"],
    ];
    // 60 minutes of inactivity logs the user out.
    if (isset($_SESSION["last_seen"]) && time() - $_SESSION["last_seen"] > 3600) {
        $_SESSION = [];
        session_destroy();
        session_start();
        flash("warning", "Session expired. Please log in again.");
        redirect("auth/login.php");
    }
    $_SESSION["last_seen"] = time();
}

/* ---------- pagination ---------- */
function paginate(int $total, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = (int)($_GET["page"] ?? 1);
    $page  = max(1, min($pages, $page));
    return ["page" => $page, "pages" => $pages, "offset" => ($page - 1) * $perPage, "per" => $perPage, "total" => $total];
}

function render_pagination(array $p): string
{
    if ($p["pages"] <= 1) {
        return "";
    }
    $q = $_GET;
    $link = function (int $n, string $label, bool $active = false, bool $disabled = false) use ($q) {
        $q["page"] = $n;
        $href = "?" . http_build_query($q);
        return '<li class="page-item' . ($active ? " active" : "") . ($disabled ? " disabled" : "") . '">'
             . '<a class="page-link" href="' . e($href) . '">' . $label . '</a></li>';
    };
    $out = '<nav class="no-print"><ul class="pagination pagination-sm justify-content-center mb-0">';
    $out .= $link($p["page"] - 1, "&laquo;", false, $p["page"] <= 1);
    $from = max(1, $p["page"] - 2);
    $to   = min($p["pages"], $p["page"] + 2);
    for ($i = $from; $i <= $to; $i++) {
        $out .= $link($i, (string)$i, $i === $p["page"]);
    }
    $out .= $link($p["page"] + 1, "&raquo;", false, $p["page"] >= $p["pages"]);
    return $out . "</ul></nav>";
}

/* ---------- status badges / business rules ---------- */
function badge(string $text, string $color): string
{
    return '<span class="badge badge-' . e($color) . '">' . e($text) . '</span>';
}

function warranty_status(string $start, string $end): array
{
    $today = date("Y-m-d");
    if ($end < $today) {
        return ["Expired", "danger"];
    }
    if ($start > $today) {
        return ["Not Started", "secondary"];
    }
    $soon = date("Y-m-d", strtotime("+" . WARRANTY_SOON_DAYS . " days"));
    if ($end <= $soon) {
        return ["Expiring Soon", "warning"];
    }
    return ["Active", "success"];
}

function warranty_badge(string $start, string $end): string
{
    [$t, $c] = warranty_status($start, $end);
    return badge($t, $c);
}

function status_badge(string $status): string
{
    $map = [
        "Planned" => "secondary", "In Progress" => "primary", "Completed" => "success", "Cancelled" => "danger",
        "Open" => "warning", "Assigned" => "primary", "Closed" => "success",
        "Pass" => "success", "Fail" => "danger", "N/A" => "secondary",
        "Low" => "secondary", "Medium" => "primary", "Normal" => "primary", "High" => "warning", "Critical" => "danger",
    ];
    return badge($status, $map[$status] ?? "secondary");
}

function next_code(PDO $conn, string $table, string $column, string $prefix, int $pad = 3): string
{
    // Allowed identifiers only (never user input).
    $stmt = $conn->query("SELECT $column FROM $table WHERE $column LIKE " . $conn->quote($prefix . "%"));
    $max = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $code) {
        if (preg_match('/(\d+)$/', (string)$code, $m)) {
            $max = max($max, (int)$m[1]);
        }
    }
    return $prefix . str_pad((string)($max + 1), $pad, "0", STR_PAD_LEFT);
}

function is_duplicate_error(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? 0) === 1062;
}

function is_fk_error(PDOException $e): bool
{
    return in_array(($e->errorInfo[1] ?? 0), [1451, 1452], true);
}


/* ---------- installation history (stored in handover_items, no extra table) ---------- */
// Save one history row: who (acting user), what (type + decision/result), when (created_at) and remarks (note).
function history_add(PDO $conn, int $installationId, string $type, string $result, ?string $note, int $userId): void
{
    $st = $conn->prepare(
        "INSERT INTO handover_items (installation_id, checklist_item, result, note, checked_by) VALUES (?,?,?,?,?)"
    );
    $st->execute([$installationId, LOG_PREFIX . $type, mb_substr($result, 0, 50), $note !== "" ? $note : null, $userId]);
}

// SQL fragment: keep only REAL handover checklist rows (hides history rows). Use with alias h.
function real_checklist_sql(): string
{
    return "LEFT(h.checklist_item, 6) <> '" . LOG_PREFIX . "'";
}

// Shared FROM/WHERE for the due-service (follow-up) list and dashboard cards.
// Only the latest follow-up row per installation counts, and only if it is a "Due" row (not "Done").
function followup_from_sql(): string
{
    return "FROM handover_items h
        JOIN (SELECT installation_id, MAX(id) AS max_id FROM handover_items
              WHERE checklist_item IN ('" . LOG_PREFIX . "Follow-up Due', '" . LOG_PREFIX . "Follow-up Done')
              GROUP BY installation_id) l ON l.max_id = h.id
        JOIN installations i ON i.id = h.installation_id
        JOIN sites s ON s.id = i.site_id
        JOIN customers c ON c.id = s.customer_id
        LEFT JOIN users u ON u.id = h.checked_by
        WHERE h.checklist_item = '" . LOG_PREFIX . "Follow-up Due' AND i.status <> 'Cancelled'";
}


// Local copy of a front-end library if it was downloaded into assets/vendor/, otherwise the CDN address.
function vendor_asset(string $localPath, string $cdnUrl): string
{
    return is_file(__DIR__ . "/../assets/vendor/" . $localPath)
        ? url("assets/vendor/" . $localPath)
        : $cdnUrl;
}
