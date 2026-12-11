<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("installations.view");
$canManage = can("handover.manage");
const HANDOVER_RESULTS = ["Pass", "Fail", "N/A"];

$instId = (int)get("installation_id");
$st = $conn->prepare(
    "SELECT i.id, i.installation_no, i.status, s.site_name, c.name AS customer_name
     FROM installations i JOIN sites s ON s.id=i.site_id JOIN customers c ON c.id=s.customer_id WHERE i.id = ?"
);
$st->execute([$instId]);
$inst = $st->fetch();
if (!$inst) {
    flash("danger", "Select an installation first.");
    redirect("installations/index.php");
}

$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_perm("handover.manage");
    $action = post("action");
    $userId = current_user()["id"];

    if ($inst["status"] === "Cancelled") {
        $errors[] = "This installation is cancelled; its checklist cannot be changed.";
    } elseif ($action === "add") {
        $items = [];
        $std = $_POST["std"] ?? [];
        if (is_array($std)) {
            foreach (HANDOVER_DEFAULTS as $k => $label) {
                $res = isset($std[$k]) && is_string($std[$k]) ? $std[$k] : "";
                if ($res !== "") {
                    if (!in_array($res, HANDOVER_RESULTS, true)) {
                        $errors[] = "Invalid result for '$label'.";
                    } else {
                        $items[] = [$label, $res, ""];
                    }
                }
            }
        }
        $custom = post("custom_item");
        $customResult = post("custom_result");
        if ($custom !== "") {
            if (stripos($custom, trim(LOG_PREFIX)) === 0) {
                $errors[] = "A checklist item cannot start with [LOG] (reserved for the system history).";
            } elseif (mb_strlen($custom) > 255) {
                $errors[] = "Custom item is too long (max 255).";
            } elseif (!in_array($customResult, HANDOVER_RESULTS, true)) {
                $errors[] = "Select a result for the custom item.";
            } else {
                $items[] = [$custom, $customResult, post("custom_note")];
            }
        }
        if (!$items && !$errors) {
            $errors[] = "Choose a result for at least one checklist item.";
        }
        if (!$errors) {
            $exists = $conn->prepare("SELECT id FROM handover_items WHERE installation_id = ? AND checklist_item = ? LIMIT 1");
            $insert = $conn->prepare("INSERT INTO handover_items (installation_id, checklist_item, result, note, checked_by) VALUES (?,?,?,?,?)");
            $added = 0;
            $skipped = 0;
            try {
                $conn->beginTransaction();
                foreach ($items as [$label, $res, $note]) {
                    $exists->execute([$instId, $label]);
                    if ($exists->fetch()) {
                        $skipped++;
                        continue;
                    }
                    $insert->execute([$instId, $label, $res, $note !== "" ? $note : null, $userId]);
                    $added++;
                }
                $conn->commit();
                flash("success", "$added checklist item(s) saved." . ($skipped ? " $skipped already existed and were skipped (use Update below)." : ""));
                redirect("handover/checklist.php?installation_id=" . $instId);
            } catch (PDOException $ex) {
                if ($conn->inTransaction()) { $conn->rollBack(); }
                $errors[] = "Could not save the checklist.";
            }
        }
    } elseif ($action === "update") {
        $hid = (int)post("item_id");
        $res = post("result");
        if (!in_array($res, HANDOVER_RESULTS, true)) {
            $errors[] = "Invalid result.";
        } else {
            $up = $conn->prepare("UPDATE handover_items SET result=?, note=?, checked_by=? WHERE id=? AND installation_id=? AND LEFT(checklist_item, 6) <> '" . LOG_PREFIX . "'");
            $up->execute([$res, post("note") ?: null, $userId, $hid, $instId]);
            flash($up->rowCount() >= 0 ? "success" : "danger", "Checklist item updated.");
            redirect("handover/checklist.php?installation_id=" . $instId);
        }
    }
}

$list = $conn->prepare("SELECT h.*, u.name AS checker FROM handover_items h LEFT JOIN users u ON u.id=h.checked_by WHERE h.installation_id=? AND " . real_checklist_sql() . " ORDER BY h.id");
$list->execute([$instId]);
$items = $list->fetchAll();
$done = array_column($items, "checklist_item");

$pageTitle = "Handover Checklist — " . $inst["installation_no"];
$activeMenu = "installations";
include __DIR__ . "/../includes/header.php";
?>
<p><a href="<?= e(url("installations/view.php?id=" . $instId)) ?>">&larr; Back to installation</a>
   &middot; <?= e($inst["customer_name"]) ?> / <?= e($inst["site_name"]) ?> <?= status_badge($inst["status"]) ?></p>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Recorded Items (<?= count($items) ?>)</div>
            <div class="table-responsive"><table class="table mb-0 align-middle">
                <thead><tr><th>Item</th><th>Result</th><th>Note</th><th>Checked by</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
                <tbody>
                <?php if (!$items): ?><tr><td colspan="5" class="text-center text-muted py-4">Nothing recorded yet.</td></tr><?php endif; ?>
                <?php foreach ($items as $h): ?>
                    <tr>
                        <?php if ($canManage && $inst["status"] !== "Cancelled"): ?>
                            <?php $fid = "hf" . (int)$h["id"]; ?>
                            <td><?= e($h["checklist_item"]) ?></td>
                            <td><select class="form-select form-select-sm" name="result" form="<?= $fid ?>">
                                <?php foreach (HANDOVER_RESULTS as $r): ?><option <?= $h["result"] === $r ? "selected" : "" ?>><?= e($r) ?></option><?php endforeach; ?>
                            </select></td>
                            <td><input class="form-control form-control-sm" name="note" form="<?= $fid ?>" value="<?= e($h["note"]) ?>"></td>
                            <td><?= e($h["checker"] ?? "—") ?></td>
                            <td>
                                <form method="post" id="<?= $fid ?>">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="item_id" value="<?= (int)$h["id"] ?>">
                                    <button class="btn btn-sm btn-outline-dark">Update</button>
                                </form>
                            </td>
                        <?php else: ?>
                            <td><?= e($h["checklist_item"]) ?></td><td><?= status_badge($h["result"]) ?></td>
                            <td><?= e($h["note"] ?? "—") ?></td><td><?= e($h["checker"] ?? "—") ?></td>
                            <?php if ($canManage): ?><td></td><?php endif; ?>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <?php if ($canManage && $inst["status"] !== "Cancelled"): ?>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Add Checklist Items</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="add">
                    <?php foreach (HANDOVER_DEFAULTS as $k => $label): ?>
                        <?php if (in_array($label, $done, true)) { continue; } ?>
                        <div class="row g-2 mb-2 align-items-center">
                            <div class="col-7 small"><?= e($label) ?></div>
                            <div class="col-5"><select class="form-select form-select-sm" name="std[<?= (int)$k ?>]">
                                <option value="">— skip —</option>
                                <?php foreach (HANDOVER_RESULTS as $r): ?><option><?= e($r) ?></option><?php endforeach; ?>
                            </select></div>
                        </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="mb-2"><label class="form-label">Custom item</label>
                        <input class="form-control form-control-sm" name="custom_item" maxlength="255"></div>
                    <div class="row g-2 mb-3">
                        <div class="col-5"><select class="form-select form-select-sm" name="custom_result">
                            <option value="">Result…</option><?php foreach (HANDOVER_RESULTS as $r): ?><option><?= e($r) ?></option><?php endforeach; ?>
                        </select></div>
                        <div class="col-7"><input class="form-control form-control-sm" name="custom_note" placeholder="Note (optional)"></div>
                    </div>
                    <button class="btn btn-gold w-100">Save Items</button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
