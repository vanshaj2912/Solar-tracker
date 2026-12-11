<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("requests.assign");

$id = (int)get("id") ?: (int)post("request_id");
$st = $conn->prepare(
    "SELECT sr.*, i.installation_no, s.site_name, s.address AS site_address, c.name AS customer_name, c.phone
     FROM service_requests sr JOIN installations i ON i.id=sr.installation_id
     JOIN sites s ON s.id=i.site_id JOIN customers c ON c.id=s.customer_id WHERE sr.id = ?"
);
$st->execute([$id]);
$req = $st->fetch();
if (!$req) {
    flash("danger", "Service request not found.");
    redirect("service-requests/index.php");
}

$technicians = $conn->query("SELECT id, name, email FROM users WHERE role = 'Technician' AND active = 1 ORDER BY name")->fetchAll();
$techIds = array_map(fn($t) => (int)$t["id"], $technicians);

$curVisit = $conn->prepare("SELECT * FROM service_visits WHERE request_id = ? ORDER BY id DESC LIMIT 1");
$curVisit->execute([$id]);
$visit = $curVisit->fetch();

$errors = [];
$form = [
    "technician_id" => $visit ? (int)$visit["technician_id"] : 0,
    "visit_date" => $visit ? date("Y-m-d\TH:i", strtotime($visit["visit_date"])) : date("Y-m-d\TH:i", strtotime("+1 day 10:00")),
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form["technician_id"] = (int)post("technician_id");
    $form["visit_date"] = post("visit_date");

    if (!in_array($form["technician_id"], $techIds, true)) {
        $errors[] = "Select an active technician.";
    }
    $dt = DateTime::createFromFormat("Y-m-d\TH:i", $form["visit_date"]);
    if ($dt === false || $dt->format("Y-m-d\TH:i") !== $form["visit_date"]) {
        $errors[] = "Enter a valid visit date and time.";
    } elseif ($dt->format("Y-m-d") < date("Y-m-d")) {
        $errors[] = "Visit date cannot be in the past.";
    }

    if (!$errors) {
        try {
            $conn->beginTransaction();
            $lock = $conn->prepare("SELECT status FROM service_requests WHERE id = ? FOR UPDATE");
            $lock->execute([$id]);
            $status = $lock->fetchColumn();
            if (!in_array($status, ["Open", "Assigned"], true)) {
                throw new RuntimeException("This request is {$status} and cannot be assigned.");
            }
            $when = $dt->format("Y-m-d H:i:s");
            if ($status === "Open") {
                $conn->prepare("INSERT INTO service_visits (request_id, technician_id, visit_date, customer_ack) VALUES (?,?,?, 'Pending')")
                     ->execute([$id, $form["technician_id"], $when]);
                $conn->prepare("UPDATE service_requests SET status='Assigned' WHERE id = ? AND status='Open'")->execute([$id]);
            } else {
                $conn->prepare("UPDATE service_visits SET technician_id=?, visit_date=? WHERE request_id=? AND customer_ack='Pending' AND findings IS NULL")
                     ->execute([$form["technician_id"], $when, $id]);
            }
            $conn->commit();
            flash("success", "Technician assigned to {$req["request_no"]}.");
            redirect("service-requests/index.php");
        } catch (RuntimeException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = "Could not assign the technician.";
        }
    }
}

$pageTitle = "Assign Technician — " . $req["request_no"];
$activeMenu = "requests";
include __DIR__ . "/../includes/header.php";
?>
<div class="row g-4">
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header">Request Details <span class="float-end"><?= status_badge($req["status"]) ?></span></div>
        <div class="card-body"><dl class="row mb-0">
            <dt class="col-sm-4">Request no.</dt><dd class="col-sm-8"><?= e($req["request_no"]) ?></dd>
            <dt class="col-sm-4">Customer</dt><dd class="col-sm-8"><?= e($req["customer_name"]) ?> (<?= e($req["phone"]) ?>)</dd>
            <dt class="col-sm-4">Installation</dt><dd class="col-sm-8"><?= e($req["installation_no"]) ?> — <?= e($req["site_name"]) ?></dd>
            <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?= e($req["site_address"]) ?></dd>
            <dt class="col-sm-4">Issue</dt><dd class="col-sm-8"><?= e($req["issue_category"]) ?> <?= status_badge($req["priority"]) ?></dd>
            <dt class="col-sm-4">Description</dt><dd class="col-sm-8"><?= nl2br(e($req["description"])) ?></dd>
        </dl></div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><?= $req["status"] === "Open" ? "Assign Technician" : "Reassign Technician" ?></div>
        <div class="card-body">
            <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
            <?php if ($req["status"] === "Closed"): ?>
                <div class="alert alert-info mb-0">This request is closed.</div>
            <?php elseif (!$technicians): ?>
                <div class="alert alert-warning mb-0">No active technicians exist. Ask the administrator to add one under Users.</div>
            <?php else: ?>
            <form method="post" class="row g-3">
                <?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int)$id ?>">
                <div class="col-12"><label class="form-label req">Technician</label>
                    <select class="form-select" name="technician_id" required>
                        <option value="">— Select technician —</option>
                        <?php foreach ($technicians as $t): ?>
                            <option value="<?= (int)$t["id"] ?>" <?= $form["technician_id"] === (int)$t["id"] ? "selected" : "" ?>><?= e($t["name"] . " (" . $t["email"] . ")") ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="col-12"><label class="form-label req">Visit date &amp; time</label>
                    <input class="form-control" type="datetime-local" name="visit_date" value="<?= e($form["visit_date"]) ?>" required></div>
                <div class="col-12"><button class="btn btn-gold">Save Assignment</button> <a class="btn btn-outline-secondary" href="index.php">Cancel</a></div>
            </form>
            <?php endif; ?>
        </div>
    </div></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
