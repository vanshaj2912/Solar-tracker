<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("installations.manage");

$id = (int)get("id");
$st = $conn->prepare(
    "SELECT i.*, s.site_name, c.name AS customer_name
     FROM installations i JOIN sites s ON s.id = i.site_id JOIN customers c ON c.id = s.customer_id WHERE i.id = ?"
);
$st->execute([$id]);
$inst = $st->fetch();
if (!$inst) {
    flash("danger", "Installation not found.");
    redirect("installations/index.php");
}
if (in_array($inst["status"], ["Completed", "Cancelled"], true)) {
    flash("danger", "Team cannot be changed: installation is {$inst["status"]}.");
    redirect("installations/view.php?id=" . $id);
}

// Active technicians are the installation team members.
$techs = $conn->query("SELECT id, name FROM users WHERE role = 'Technician' AND active = 1 ORDER BY name")->fetchAll();
$techNames = [];
foreach ($techs as $t) {
    $techNames[(int)$t["id"]] = $t["name"];
}

$prev = $conn->prepare("SELECT COUNT(*) FROM handover_items WHERE installation_id = ? AND checklist_item = ?");
$prev->execute([$id, LOG_PREFIX . "Team Assignment"]);
$hasPrevious = (int)$prev->fetchColumn() > 0;

$today = date("Y-m-d");
$form = [
    "members" => [],
    "scheduled_date" => $inst["installation_date"] >= $today ? $inst["installation_date"] : $today,
    "remarks" => "",
];
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $members = [];
    $in = $_POST["members"] ?? [];
    if (is_array($in)) {
        foreach ($in as $m) {
            if (is_string($m) && ctype_digit($m) && isset($techNames[(int)$m])) {
                $members[(int)$m] = true;
            }
        }
    }
    $form["members"] = array_keys($members);
    $form["scheduled_date"] = post("scheduled_date");
    $form["remarks"] = post("remarks");

    if (!$members) {
        $errors[] = "Select at least one technician for the installation team.";
    }
    if (!valid_date($form["scheduled_date"])) {
        $errors[] = "Enter a valid scheduled date.";
    } elseif ($form["scheduled_date"] < $today) {
        $errors[] = "Scheduled date cannot be in the past.";
    }
    if (mb_strlen($form["remarks"]) > 300) {
        $errors[] = "Remarks are too long (max 300 characters).";
    }

    if (!$errors) {
        try {
            $conn->beginTransaction();
            $conn->prepare("UPDATE installations SET installation_date = ? WHERE id = ?")
                 ->execute([$form["scheduled_date"], $id]);
            $names = array_map(fn($uid) => $techNames[$uid], $form["members"]);
            $note = "Team: " . implode(", ", $names) . " | Scheduled: " . $form["scheduled_date"]
                  . ($form["remarks"] !== "" ? " | Remarks: " . $form["remarks"] : "");
            history_add($conn, $id, "Team Assignment", $hasPrevious ? "Re-assigned" : "Assigned", $note, current_user()["id"]);
            $conn->commit();
            flash("success", "Team assigned and schedule saved.");
            redirect("installations/view.php?id=" . $id);
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = "Could not save the team assignment. Nothing was changed.";
        }
    }
}

$pageTitle = "Assign Team — " . $inst["installation_no"];
$activeMenu = "installations";
include __DIR__ . "/../includes/header.php";
?>
<p><a href="<?= e(url("installations/view.php?id=" . $id)) ?>">&larr; Back to installation</a>
   &middot; <?= e($inst["customer_name"]) ?> / <?= e($inst["site_name"]) ?> <?= status_badge($inst["status"]) ?></p>
<div class="card" style="max-width:720px">
    <div class="card-header"><?= $hasPrevious ? "Re-assign" : "Assign" ?> Installation Team &amp; Scheduled Date</div>
    <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <?php if (!$techs): ?><div class="alert alert-warning">No active technicians exist. Admin must create Technician users first.</div><?php endif; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-12">
                <label class="form-label req">Team members (technicians)</label>
                <?php foreach ($techs as $t): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="members[]" id="m<?= (int)$t["id"] ?>" value="<?= (int)$t["id"] ?>"
                               <?= in_array((int)$t["id"], $form["members"], true) ? "checked" : "" ?>>
                        <label class="form-check-label" for="m<?= (int)$t["id"] ?>"><?= e($t["name"]) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="col-md-4"><label class="form-label req">Scheduled date</label>
                <input class="form-control" type="date" name="scheduled_date" min="<?= e($today) ?>" value="<?= e($form["scheduled_date"]) ?>" required></div>
            <div class="col-12"><label class="form-label">Remarks</label>
                <input class="form-control" name="remarks" maxlength="300" value="<?= e($form["remarks"]) ?>" placeholder="Optional"></div>
            <div class="col-12">
                <button class="btn btn-gold">Save Assignment</button>
                <a class="btn btn-outline-secondary" href="<?= e(url("installations/view.php?id=" . $id)) ?>">Cancel</a>
            </div>
        </form>
        <p class="small text-muted mt-3 mb-0">The acting user, decision, date and remarks are saved in the installation history.</p>
    </div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
