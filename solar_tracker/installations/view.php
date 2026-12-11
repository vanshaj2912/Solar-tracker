<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("installations.view");

$id = (int)get("id");
$st = $conn->prepare(
    "SELECT i.*, s.site_name, s.address AS site_address, s.contact_person, c.id AS customer_id, c.code AS customer_code,
            c.name AS customer_name, c.phone AS customer_phone
     FROM installations i JOIN sites s ON s.id=i.site_id JOIN customers c ON c.id=s.customer_id WHERE i.id = ?"
);
$st->execute([$id]);
$inst = $st->fetch();
if (!$inst) {
    flash("danger", "Installation not found.");
    redirect("installations/index.php");
}

// Status change (allowed transitions + business rules + history)
if ($_SERVER["REQUEST_METHOD"] === "POST" && post("action") === "status") {
    require_perm("installations.manage");
    $new = post("status");
    $reason = post("reason");
    $allowed = INSTALLATION_TRANSITIONS[$inst["status"]] ?? [];
    $problem = null;

    if (!in_array($new, $allowed, true)) {
        $problem = "Status change from {$inst["status"]} to " . ($new ?: "—") . " is not allowed.";
    } elseif (mb_strlen($reason) > 500) {
        $problem = "Reason is too long (max 500 characters).";
    } elseif ($new === "In Progress") {
        $c = $conn->prepare("SELECT COUNT(*) FROM handover_items WHERE installation_id = ? AND checklist_item = ?");
        $c->execute([$id, LOG_PREFIX . "Team Assignment"]);
        if ((int)$c->fetchColumn() === 0) {
            $problem = "Assign an installation team and scheduled date before starting the installation.";
        }
    } elseif ($new === "Completed") {
        $c = $conn->prepare(
            "SELECT COUNT(*) AS total, COALESCE(SUM(h.result = 'Fail'), 0) AS failed
             FROM handover_items h WHERE h.installation_id = ? AND " . real_checklist_sql()
        );
        $c->execute([$id]);
        $chk = $c->fetch();
        if ((int)$chk["total"] === 0) {
            $problem = "Complete the handover checklist before marking the installation Completed.";
        } elseif ((int)$chk["failed"] > 0) {
            $problem = "Handover checklist has failed items. Fix them (set to Pass or N/A) before completing.";
        }
    } elseif ($new === "Cancelled") {
        if (mb_strlen($reason) < 5) {
            $problem = "A cancellation reason (at least 5 characters) is required.";
        } else {
            $c = $conn->prepare("SELECT COUNT(*) FROM service_requests WHERE installation_id = ? AND status <> 'Closed'");
            $c->execute([$id]);
            if ((int)$c->fetchColumn() > 0) {
                $problem = "This installation has service requests that are not closed. Close them first.";
            }
        }
    }

    if ($problem !== null) {
        flash("danger", $problem);
    } else {
        try {
            $conn->beginTransaction();
            $up = $conn->prepare("UPDATE installations SET status = ? WHERE id = ? AND status = ?");
            $up->execute([$new, $id, $inst["status"]]);
            if ($up->rowCount() !== 1) {
                throw new RuntimeException("Status was changed by someone else. Reload and try again.");
            }
            history_add($conn, $id, "Status Change", $new,
                "From {$inst["status"]} to $new." . ($reason !== "" ? " Reason: $reason" : ""), current_user()["id"]);
            $conn->commit();
            flash("success", "Status changed to $new.");
        } catch (Throwable $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            flash("danger", $ex instanceof RuntimeException ? $ex->getMessage() : "Could not change the status.");
        }
    }
    redirect("installations/view.php?id=" . $id);
}

$comps = $conn->prepare(
    "SELECT ic.*, m.component_type, m.brand, m.model, m.rated_capacity,
            w.id AS warranty_id, w.start_date, w.end_date, w.provider
     FROM installation_components ic
     JOIN component_models m ON m.id = ic.component_model_id
     LEFT JOIN warranties w ON w.installation_component_id = ic.id
     WHERE ic.installation_id = ? ORDER BY ic.id"
);
$comps->execute([$id]);
$components = $comps->fetchAll();

$hand = $conn->prepare(
    "SELECT h.*, u.name AS checker FROM handover_items h LEFT JOIN users u ON u.id = h.checked_by
     WHERE h.installation_id = ? AND " . real_checklist_sql() . " ORDER BY h.id"
);
$hand->execute([$id]);
$handover = $hand->fetchAll();

// History (team assignment, corrections, status changes, follow-ups) - newest first
$hist = $conn->prepare(
    "SELECT h.*, u.name AS actor FROM handover_items h LEFT JOIN users u ON u.id = h.checked_by
     WHERE h.installation_id = ? AND LEFT(h.checklist_item, 6) = '" . LOG_PREFIX . "' ORDER BY h.id DESC"
);
$hist->execute([$id]);
$history = $hist->fetchAll();
$team = null;
foreach ($history as $hrow) {
    if ($hrow["checklist_item"] === LOG_PREFIX . "Team Assignment") { $team = $hrow; break; }
}

$reqs = $conn->prepare("SELECT * FROM service_requests WHERE installation_id = ? ORDER BY id DESC");
$reqs->execute([$id]);
$requests = $reqs->fetchAll();

$pageTitle = "Installation " . $inst["installation_no"];
$activeMenu = "installations";
include __DIR__ . "/../includes/header.php";
$nextStatuses = INSTALLATION_TRANSITIONS[$inst["status"]] ?? [];
?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Installation Details</span><?= status_badge($inst["status"]) ?>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Installation no.</dt><dd class="col-sm-8"><?= e($inst["installation_no"]) ?></dd>
                    <dt class="col-sm-4">Customer</dt><dd class="col-sm-8"><?= e($inst["customer_code"] . " — " . $inst["customer_name"]) ?> (<?= e($inst["customer_phone"]) ?>)</dd>
                    <dt class="col-sm-4">Site</dt><dd class="col-sm-8"><?= e($inst["site_name"]) ?> — <?= e($inst["site_address"]) ?></dd>
                    <dt class="col-sm-4">Contact person</dt><dd class="col-sm-8"><?= e($inst["contact_person"] ?: "—") ?></dd>
                    <dt class="col-sm-4">System capacity</dt><dd class="col-sm-8"><?= e(number_format((float)$inst["system_capacity"], 2)) ?> kW</dd>
                    <dt class="col-sm-4">Scheduled / installation date</dt><dd class="col-sm-8"><?= fmt_date($inst["installation_date"]) ?></dd>
                    <dt class="col-sm-4">Assigned team</dt><dd class="col-sm-8"><?= $team ? e($team["note"]) : "<span class=\"text-muted\">Not assigned yet</span>" ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Actions</div>
            <div class="card-body d-grid gap-2">
                <?php if (can("installations.manage") && !in_array($inst["status"], ["Completed", "Cancelled"], true)): ?>
                    <a class="btn btn-navy" href="<?= e(url("installations/assign-team.php?id=" . $id)) ?>"><i class="bi bi-people"></i> Assign Team &amp; Schedule</a>
                <?php endif; ?>
                <?php if (can("installations.manage") && $inst["status"] !== "Cancelled" && ($inst["status"] !== "Completed" || current_user()["role"] === "Admin")): ?>
                    <a class="btn btn-outline-dark" href="<?= e(url("installations/edit.php?id=" . $id)) ?>"><i class="bi bi-pencil"></i> Edit / Correct</a>
                <?php endif; ?>
                <?php if (can("handover.manage")): ?><a class="btn btn-navy" href="<?= e(url("handover/checklist.php?installation_id=" . $id)) ?>">Handover Checklist</a><?php endif; ?>
                <?php if (can("warranties.manage")): ?><a class="btn btn-navy" href="<?= e(url("warranties/index.php?installation_id=" . $id)) ?>">Manage Warranties</a><?php endif; ?>
                <?php if (can("requests.create") && $inst["status"] !== "Cancelled"): ?><a class="btn btn-gold" href="<?= e(url("service-requests/create.php?installation_id=" . $id)) ?>">Raise Service Request</a><?php endif; ?>
                <?php if (can("installations.manage") && $nextStatuses): ?>
                    <form method="post" class="mt-2" data-confirm="Change installation status?">
                        <?= csrf_field() ?><input type="hidden" name="action" value="status">
                        <div class="d-flex gap-2 mb-2">
                            <select class="form-select form-select-sm" name="status" required>
                                <option value="">Change status…</option>
                                <?php foreach ($nextStatuses as $n): ?><option><?= e($n) ?></option><?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-dark">Apply</button>
                        </div>
                        <input class="form-control form-control-sm" name="reason" maxlength="500" placeholder="Reason (required for Cancelled)">
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header">Installed Components &amp; Warranty</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Type</th><th>Brand / Model</th><th>Serial no.</th><th>Qty</th><th>Warranty</th><th>Provider</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($components as $c): ?>
                    <tr>
                        <td><?= e($c["component_type"]) ?></td>
                        <td><?= e($c["brand"] . " " . $c["model"]) ?></td>
                        <td><code><?= e($c["serial_no"]) ?></code></td>
                        <td><?= (int)$c["quantity"] ?></td>
                        <td><?= $c["warranty_id"] ? fmt_date($c["start_date"]) . " → " . fmt_date($c["end_date"]) : "—" ?></td>
                        <td><?= e($c["provider"] ?? "—") ?></td>
                        <td><?= $c["warranty_id"] ? warranty_badge($c["start_date"], $c["end_date"]) : badge("No warranty", "secondary") ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Handover Checklist</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Item</th><th>Result</th><th>Checked by</th></tr></thead>
                <tbody>
                <?php if (!$handover): ?><tr><td colspan="3" class="text-muted text-center py-3">No checklist items recorded.</td></tr><?php endif; ?>
                <?php foreach ($handover as $h): ?>
                    <tr><td><?= e($h["checklist_item"]) ?><?php if ($h["note"]): ?><div class="small text-muted"><?= e($h["note"]) ?></div><?php endif; ?></td>
                        <td><?= status_badge($h["result"]) ?></td><td><?= e($h["checker"] ?? "—") ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Service Requests</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Request</th><th>Issue</th><th>Priority</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!$requests): ?><tr><td colspan="4" class="text-muted text-center py-3">No service requests.</td></tr><?php endif; ?>
                <?php foreach ($requests as $r): ?>
                    <tr><td><?= e($r["request_no"]) ?></td><td><?= e($r["issue_category"]) ?></td>
                        <td><?= status_badge($r["priority"]) ?></td><td><?= status_badge($r["status"]) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-12">
        <div class="card">
            <div class="card-header">Installation History (team, corrections, status, follow-ups)</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Date</th><th>Action</th><th>Decision / value</th><th>By</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php if (!$history): ?><tr><td colspan="5" class="text-muted text-center py-3">No history recorded yet.</td></tr><?php endif; ?>
                <?php foreach ($history as $hr): ?>
                    <tr><td><?= fmt_datetime($hr["created_at"]) ?></td>
                        <td><?= e(substr($hr["checklist_item"], strlen(LOG_PREFIX))) ?></td>
                        <td><?= e($hr["result"]) ?></td>
                        <td><?= e($hr["actor"] ?? "—") ?></td>
                        <td><?= e($hr["note"] ?? "—") ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    </div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
