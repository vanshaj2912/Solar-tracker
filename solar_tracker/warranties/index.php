<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("warranties.view");
$canManage = can("warranties.manage");

$errors = [];
$form = ["component_id" => (int)get("component_id"), "start_date" => date("Y-m-d"), "end_date" => "", "provider" => ""];
$filterInst = (int)get("installation_id");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_perm("warranties.manage");
    $action = post("action");

    if ($action === "add") {
        $form = ["component_id" => (int)post("component_id"), "start_date" => post("start_date"),
                 "end_date" => post("end_date"), "provider" => post("provider")];

        $c = $conn->prepare(
            "SELECT ic.id, i.status FROM installation_components ic JOIN installations i ON i.id = ic.installation_id WHERE ic.id = ?"
        );
        $c->execute([$form["component_id"]]);
        $comp = $c->fetch();
        if (!$comp) {
            $errors[] = "Select a valid installed component.";
        } elseif ($comp["status"] === "Cancelled") {
            $errors[] = "That installation is cancelled.";
        }
        if (!valid_date($form["start_date"]) || !valid_date($form["end_date"])) {
            $errors[] = "Enter valid start and end dates.";
        } elseif ($form["end_date"] < $form["start_date"]) {
            $errors[] = "Warranty end date cannot be earlier than the start date.";
        }
        if ($form["provider"] === "" || mb_strlen($form["provider"]) > 150) {
            $errors[] = "Warranty provider is required (max 150 characters).";
        }
        if (!$errors) {
            $d = $conn->prepare("SELECT 1 FROM warranties WHERE installation_component_id = ? LIMIT 1");
            $d->execute([$form["component_id"]]);
            if ($d->fetch()) {
                $errors[] = "This component already has a warranty record. Edit it below instead.";
            }
        }
        if (!$errors) {
            try {
                $conn->prepare("INSERT INTO warranties (installation_component_id, start_date, end_date, provider) VALUES (?,?,?,?)")
                     ->execute([$form["component_id"], $form["start_date"], $form["end_date"], $form["provider"]]);
                flash("success", "Warranty saved.");
                redirect("warranties/index.php");
            } catch (PDOException $ex) {
                $errors[] = "Could not save the warranty.";
            }
        }
    } elseif ($action === "update") {
        $wid = (int)post("warranty_id");
        $sd = post("start_date");
        $ed = post("end_date");
        $pr = post("provider");
        if (!valid_date($sd) || !valid_date($ed) || $ed < $sd) {
            flash("danger", "Update failed: dates must be valid and the end date cannot be before the start date.");
        } elseif ($pr === "" || mb_strlen($pr) > 150) {
            flash("danger", "Update failed: provider is required.");
        } else {
            $conn->prepare("UPDATE warranties SET start_date=?, end_date=?, provider=? WHERE id=?")->execute([$sd, $ed, $pr, $wid]);
            flash("success", "Warranty updated.");
        }
        redirect("warranties/index.php");
    }
}

// Components without a warranty (for the add form)
$free = $conn->query(
    "SELECT ic.id, ic.serial_no, i.installation_no, m.component_type, m.brand, m.model
     FROM installation_components ic
     JOIN installations i ON i.id = ic.installation_id AND i.status <> 'Cancelled'
     JOIN component_models m ON m.id = ic.component_model_id
     LEFT JOIN warranties w ON w.installation_component_id = ic.id
     WHERE w.id IS NULL ORDER BY i.installation_no, ic.id"
)->fetchAll();

$statusFilter = get("status");
$q = get("q");
$where = [];
$params = [];
if ($filterInst > 0) { $where[] = "i.id = ?"; $params[] = $filterInst; }
if ($q !== "") {
    $where[] = "(ic.serial_no LIKE ? OR i.installation_no LIKE ? OR w.provider LIKE ? OR m.brand LIKE ? OR m.model LIKE ?)";
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%");
}
$today = date("Y-m-d");
$soon = date("Y-m-d", strtotime("+" . WARRANTY_SOON_DAYS . " days"));
if ($statusFilter === "Expired") { $where[] = "w.end_date < ?"; $params[] = $today; }
elseif ($statusFilter === "Active") { $where[] = "w.start_date <= ? AND w.end_date > ?"; array_push($params, $today, $soon); }
elseif ($statusFilter === "Expiring Soon") { $where[] = "w.end_date >= ? AND w.end_date <= ?"; array_push($params, $today, $soon); }
$w = $where ? "WHERE " . implode(" AND ", $where) : "";

$from = "FROM warranties w
         JOIN installation_components ic ON ic.id = w.installation_component_id
         JOIN installations i ON i.id = ic.installation_id
         JOIN component_models m ON m.id = ic.component_model_id";
$cnt = $conn->prepare("SELECT COUNT(*) $from $w");
$cnt->execute($params);
$pg = paginate((int)$cnt->fetchColumn());
$list = $conn->prepare(
    "SELECT w.*, ic.serial_no, i.installation_no, m.component_type, m.brand, m.model $from $w
     ORDER BY w.end_date ASC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$warranties = $list->fetchAll();

$pageTitle = "Warranties";
$activeMenu = "warranties";
include __DIR__ . "/../includes/header.php";
?>
<?php if ($canManage): ?>
<div class="card mb-4">
    <div class="card-header">Add Component Warranty</div>
    <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?><input type="hidden" name="action" value="add">
            <div class="col-md-4"><label class="form-label req">Installed component (without warranty)</label>
                <select class="form-select" name="component_id" required>
                    <option value="">— Select component —</option>
                    <?php foreach ($free as $f): ?>
                        <option value="<?= (int)$f["id"] ?>" <?= $form["component_id"] === (int)$f["id"] ? "selected" : "" ?>>
                            <?= e($f["installation_no"] . " | " . $f["component_type"] . " " . $f["brand"] . " " . $f["model"] . " | SN " . $f["serial_no"]) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-2"><label class="form-label req">Start date</label>
                <input class="form-control" type="date" name="start_date" value="<?= e($form["start_date"]) ?>" required></div>
            <div class="col-md-2"><label class="form-label req">End date</label>
                <input class="form-control" type="date" name="end_date" value="<?= e($form["end_date"]) ?>" required></div>
            <div class="col-md-4"><label class="form-label req">Provider</label>
                <input class="form-control" name="provider" maxlength="150" value="<?= e($form["provider"]) ?>" required></div>
            <div class="col-12"><button class="btn btn-gold">Save Warranty</button></div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Warranty Records (<?= (int)$pg["total"] ?>)</span>
        <form method="get" class="d-flex gap-2">
            <?php if ($filterInst): ?><input type="hidden" name="installation_id" value="<?= (int)$filterInst ?>"><?php endif; ?>
            <input class="form-control form-control-sm" name="q" placeholder="Search serial, installation, provider" value="<?= e($q) ?>">
            <select class="form-select form-select-sm" name="status" style="width:auto">
                <option value="">All</option>
                <?php foreach (["Active", "Expiring Soon", "Expired"] as $s): ?><option <?= $statusFilter === $s ? "selected" : "" ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-navy">Filter</button>
            <a class="btn btn-sm btn-outline-secondary" href="index.php">Clear</a>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
        <thead><tr><th>Installation</th><th>Component</th><th>Serial</th><th>Start</th><th>End</th><th>Provider</th><th>Status</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (!$warranties): ?><tr><td colspan="8" class="text-center text-muted py-4">No warranty records found.</td></tr><?php endif; ?>
        <?php foreach ($warranties as $w): ?>
            <tr>
                <?php if ($canManage): ?>
                    <?php $fid = "wf" . (int)$w["id"]; ?>
                    <td><?= e($w["installation_no"]) ?></td>
                    <td><?= e($w["component_type"] . " — " . $w["brand"] . " " . $w["model"]) ?></td>
                    <td><code><?= e($w["serial_no"]) ?></code></td>
                    <td><input class="form-control form-control-sm" type="date" name="start_date" form="<?= $fid ?>" value="<?= e($w["start_date"]) ?>"></td>
                    <td><input class="form-control form-control-sm" type="date" name="end_date" form="<?= $fid ?>" value="<?= e($w["end_date"]) ?>"></td>
                    <td><input class="form-control form-control-sm" name="provider" form="<?= $fid ?>" value="<?= e($w["provider"]) ?>"></td>
                    <td><?= warranty_badge($w["start_date"], $w["end_date"]) ?></td>
                    <td>
                        <form method="post" id="<?= $fid ?>">
                            <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="warranty_id" value="<?= (int)$w["id"] ?>">
                            <button class="btn btn-sm btn-outline-dark">Save</button>
                        </form>
                    </td>
                <?php else: ?>
                    <td><?= e($w["installation_no"]) ?></td>
                    <td><?= e($w["component_type"] . " — " . $w["brand"] . " " . $w["model"]) ?></td>
                    <td><code><?= e($w["serial_no"]) ?></code></td>
                    <td><?= fmt_date($w["start_date"]) ?></td><td><?= fmt_date($w["end_date"]) ?></td>
                    <td><?= e($w["provider"]) ?></td><td><?= warranty_badge($w["start_date"], $w["end_date"]) ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= render_pagination($pg) ?></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
