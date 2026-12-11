<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("followups.view");
$canManage = can("followups.manage");
$today = date("Y-m-d");
$errors = [];

// Installations that can receive a follow-up (not cancelled)
$instList = $conn->query(
    "SELECT i.id, i.installation_no, s.site_name, c.name AS customer_name
     FROM installations i JOIN sites s ON s.id = i.site_id JOIN customers c ON c.id = s.customer_id
     WHERE i.status <> 'Cancelled' ORDER BY i.installation_no"
)->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_perm("followups.manage");
    $action = post("action");
    $instId = (int)post("installation_id");
    $chk = $conn->prepare("SELECT id, status FROM installations WHERE id = ?");
    $chk->execute([$instId]);
    $inst = $chk->fetch();

    if (!$inst || $inst["status"] === "Cancelled") {
        $errors[] = "Select a valid installation (cancelled installations cannot have follow-ups).";
    } elseif ($action === "set") {
        $due = post("due_date");
        $remarks = post("remarks");
        if (!valid_date($due)) {
            $errors[] = "Enter a valid follow-up date.";
        } elseif ($due < $today) {
            $errors[] = "Follow-up date cannot be in the past.";
        }
        if (mb_strlen($remarks) > 300) {
            $errors[] = "Remarks are too long (max 300 characters).";
        }
        if (!$errors) {
            history_add($conn, $instId, "Follow-up Due", $due, $remarks, current_user()["id"]);
            flash("success", "Follow-up date saved. It replaces any earlier follow-up for this installation.");
            redirect("service-requests/due.php");
        }
    } elseif ($action === "done") {
        history_add($conn, $instId, "Follow-up Done", $today, post("remarks"), current_user()["id"]);
        flash("success", "Follow-up marked as done.");
        redirect("service-requests/due.php");
    } else {
        $errors[] = "Unknown action.";
    }
}

$range = get("range");
$extra = "";
$params = [];
if ($range === "overdue") {
    $extra = " AND h.result < ?";
    $params[] = $today;
} elseif ($range === "30") {
    $extra = " AND h.result >= ? AND h.result <= ?";
    $params[] = $today;
    $params[] = date("Y-m-d", strtotime("+30 days"));
}
$base = followup_from_sql() . $extra;

$cnt = $conn->prepare("SELECT COUNT(*) " . $base);
$cnt->execute($params);
$pg = paginate((int)$cnt->fetchColumn());

$list = $conn->prepare(
    "SELECT h.id, h.installation_id, h.result AS due_date, h.note, h.created_at,
            u.name AS set_by, i.installation_no, s.site_name, c.name AS customer_name, c.phone
     " . $base . " ORDER BY h.result ASC, h.id ASC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$rows = $list->fetchAll();

$pageTitle = "Due Services (Follow-ups)";
$activeMenu = "followups";
include __DIR__ . "/../includes/header.php";
?>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<div class="row g-4">
    <?php if ($canManage): ?>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Set Follow-up / Next Service Date</div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?= csrf_field() ?><input type="hidden" name="action" value="set">
                    <div class="col-12"><label class="form-label req">Installation</label>
                        <select class="form-select" name="installation_id" required>
                            <option value="">— Select —</option>
                            <?php foreach ($instList as $i): ?>
                                <option value="<?= (int)$i["id"] ?>"><?= e($i["installation_no"] . " — " . $i["customer_name"] . " / " . $i["site_name"]) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="col-12"><label class="form-label req">Follow-up date</label>
                        <input class="form-control" type="date" name="due_date" min="<?= e($today) ?>" required></div>
                    <div class="col-12"><label class="form-label">Remarks</label>
                        <input class="form-control" name="remarks" maxlength="300"></div>
                    <div class="col-12"><button class="btn btn-gold w-100">Save Follow-up</button></div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <div class="<?= $canManage ? "col-lg-8" : "col-12" ?>">
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <span>Follow-ups (<?= (int)$pg["total"] ?>)</span>
                <form method="get" class="d-flex gap-2">
                    <select class="form-select form-select-sm" name="range">
                        <option value="">All upcoming &amp; overdue</option>
                        <option value="overdue" <?= $range === "overdue" ? "selected" : "" ?>>Overdue only</option>
                        <option value="30" <?= $range === "30" ? "selected" : "" ?>>Due in next 30 days</option>
                    </select>
                    <button class="btn btn-sm btn-navy">Filter</button>
                    <a class="btn btn-sm btn-outline-secondary" href="due.php">Clear</a>
                </form>
            </div>
            <div class="table-responsive"><table class="table mb-0 align-middle">
                <thead><tr><th>Due date</th><th>Installation</th><th>Customer / Site</th><th>Status</th><th>Remarks</th><th></th></tr></thead>
                <tbody>
                <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No follow-ups found.</td></tr><?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <?php
                        if ($r["due_date"] < $today) { $badge = badge("Overdue", "danger"); }
                        elseif ($r["due_date"] <= date("Y-m-d", strtotime("+30 days"))) { $badge = badge("Due soon", "warning"); }
                        else { $badge = badge("Scheduled", "secondary"); }
                    ?>
                    <tr>
                        <td><strong><?= fmt_date($r["due_date"]) ?></strong></td>
                        <td><a href="<?= e(url("installations/view.php?id=" . (int)$r["installation_id"])) ?>"><?= e($r["installation_no"]) ?></a></td>
                        <td><?= e($r["customer_name"]) ?><div class="small text-muted"><?= e($r["site_name"]) ?> · <?= e($r["phone"]) ?></div></td>
                        <td><?= $badge ?></td>
                        <td class="small"><?= e($r["note"] ?? "—") ?><div class="text-muted">Set by <?= e($r["set_by"] ?? "—") ?></div></td>
                        <td class="text-end text-nowrap">
                            <?php if (can("requests.create")): ?><a class="btn btn-sm btn-outline-dark" href="<?= e(url("service-requests/create.php?installation_id=" . (int)$r["installation_id"])) ?>">Raise Request</a><?php endif; ?>
                            <?php if ($canManage): ?>
                            <form method="post" class="d-inline" data-confirm="Mark this follow-up as done?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="done"><input type="hidden" name="installation_id" value="<?= (int)$r["installation_id"] ?>">
                                <button class="btn btn-sm btn-outline-success">Done</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <div class="card-footer bg-white"><?= render_pagination($pg) ?></div>
        </div>
    </div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
