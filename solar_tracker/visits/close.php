<?php
require_once __DIR__ . "/../includes/bootstrap.php";
$user = current_user();
$isTech = $user["role"] === "Technician";
if (!$isTech && !can("visits.viewall")) {
    deny();
}

$visitId = (int)get("visit_id") ?: (int)post("visit_id");

function load_visit(PDO $conn, int $visitId, bool $lock = false): ?array
{
    $st = $conn->prepare(
        "SELECT sv.*, sr.request_no, sr.status AS request_status, sr.issue_category, sr.description, sr.priority,
                i.installation_no, c.name AS customer_name, c.phone, s.address AS site_address, u.name AS tech_name
         FROM service_visits sv
         JOIN service_requests sr ON sr.id = sv.request_id
         JOIN installations i ON i.id = sr.installation_id
         JOIN sites s ON s.id = i.site_id
         JOIN customers c ON c.id = s.customer_id
         JOIN users u ON u.id = sv.technician_id
         WHERE sv.id = ?" . ($lock ? " FOR UPDATE" : "")
    );
    $st->execute([$visitId]);
    $row = $st->fetch();
    return $row ?: null;
}

$visit = load_visit($conn, $visitId);
if (!$visit) {
    flash("danger", "Visit not found.");
    redirect("visits/index.php");
}

// Ownership rule: a technician can only open/close their OWN visit (changing visit_id in the URL fails).
$isOwner = (int)$visit["technician_id"] === $user["id"];
if ($isTech && !$isOwner) {
    deny("This visit is assigned to another technician.");
}
$mayClose = can("visits.close") && ($user["role"] === "Admin" || $isOwner);

$errors = [];
$form = ["findings" => (string)$visit["findings"], "action_taken" => (string)$visit["action_taken"], "customer_ack" => "Yes",
         "parts" => [["desc" => "", "qty" => "", "charge" => ""]]];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$mayClose) {
        deny("You are not allowed to close this visit.");
    }
    $form["findings"] = post("findings");
    $form["action_taken"] = post("action_taken");
    $form["customer_ack"] = post("customer_ack");

    $parts = [];
    $d = $_POST["part_description"] ?? [];
    $q = $_POST["part_quantity"] ?? [];
    $c = $_POST["part_charge"] ?? [];
    if (is_array($d) && is_array($q) && is_array($c)) {
        foreach ($d as $i => $desc) {
            $desc = is_string($desc) ? trim($desc) : "";
            $qty  = isset($q[$i]) && is_string($q[$i]) ? trim($q[$i]) : "";
            $chg  = isset($c[$i]) && is_string($c[$i]) ? trim($c[$i]) : "";
            if ($desc === "" && $qty === "" && $chg === "") { continue; }
            $parts[] = ["desc" => $desc, "qty" => $qty, "charge" => $chg];
        }
    }
    $form["parts"] = $parts ?: [["desc" => "", "qty" => "", "charge" => ""]];

    if (mb_strlen($form["findings"]) < 3) { $errors[] = "Findings are required."; }
    if (mb_strlen($form["action_taken"]) < 3) { $errors[] = "Action taken is required."; }
    if (!in_array($form["customer_ack"], ["Yes", "No"], true)) { $errors[] = "Select customer acknowledgement."; }
    foreach ($parts as $n => $p) {
        $l = "Part row " . ($n + 1) . ": ";
        if ($p["desc"] === "" || mb_strlen($p["desc"]) > 255) { $errors[] = $l . "description is required (max 255)."; }
        if (!ctype_digit($p["qty"]) || (int)$p["qty"] < 1) { $errors[] = $l . "quantity must be a whole number of 1 or more."; }
        if (!is_numeric($p["charge"]) || (float)$p["charge"] < 0 || (float)$p["charge"] > 99999999) { $errors[] = $l . "charge must be a number of 0 or more."; }
    }

    if (!$errors) {
        try {
            $conn->beginTransaction();
            $locked = load_visit($conn, $visitId, true);
            if (!$locked || $locked["request_status"] !== "Assigned") {
                throw new RuntimeException("This visit is not open — its request is invalid or already closed.");
            }
            if ($user["role"] !== "Admin" && (int)$locked["technician_id"] !== $user["id"]) {
                throw new RuntimeException("This visit belongs to another technician.");
            }
            $conn->prepare("UPDATE service_visits SET findings=?, action_taken=?, customer_ack=? WHERE id=?")
                 ->execute([$form["findings"], $form["action_taken"], $form["customer_ack"], $visitId]);
            $ins = $conn->prepare("INSERT INTO service_parts (visit_id, part_description, quantity, charge_amount) VALUES (?,?,?,?)");
            foreach ($parts as $p) {
                $ins->execute([$visitId, $p["desc"], (int)$p["qty"], round((float)$p["charge"], 2)]);
            }
            $conn->prepare("UPDATE service_requests SET status='Closed' WHERE id=? AND status='Assigned'")->execute([$locked["request_id"]]);
            $conn->commit();
            flash("success", "Visit recorded and request {$locked["request_no"]} closed.");
            redirect("visits/index.php");
        } catch (RuntimeException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = "Could not save the visit. Nothing was changed.";
        }
    }
}

$partsSaved = $conn->prepare("SELECT * FROM service_parts WHERE visit_id = ? ORDER BY id");
$partsSaved->execute([$visitId]);
$savedParts = $partsSaved->fetchAll();
$isOpen = $visit["request_status"] === "Assigned";

$pageTitle = "Visit — " . $visit["request_no"];
$activeMenu = "visits";
include __DIR__ . "/../includes/header.php";
?>
<div class="row g-4">
    <div class="col-lg-5"><div class="card h-100">
        <div class="card-header">Visit Details <span class="float-end"><?= status_badge($isOpen ? "Assigned" : "Closed") ?></span></div>
        <div class="card-body"><dl class="row mb-0">
            <dt class="col-sm-4">Request</dt><dd class="col-sm-8"><?= e($visit["request_no"]) ?></dd>
            <dt class="col-sm-4">Customer</dt><dd class="col-sm-8"><?= e($visit["customer_name"]) ?> (<?= e($visit["phone"]) ?>)</dd>
            <dt class="col-sm-4">Site</dt><dd class="col-sm-8"><?= e($visit["site_address"]) ?></dd>
            <dt class="col-sm-4">Installation</dt><dd class="col-sm-8"><?= e($visit["installation_no"]) ?></dd>
            <dt class="col-sm-4">Issue</dt><dd class="col-sm-8"><?= e($visit["issue_category"]) ?> <?= status_badge($visit["priority"]) ?></dd>
            <dt class="col-sm-4">Problem</dt><dd class="col-sm-8"><?= nl2br(e($visit["description"])) ?></dd>
            <dt class="col-sm-4">Technician</dt><dd class="col-sm-8"><?= e($visit["tech_name"]) ?></dd>
            <dt class="col-sm-4">Visit date</dt><dd class="col-sm-8"><?= fmt_datetime($visit["visit_date"]) ?></dd>
        </dl></div>
    </div></div>

    <div class="col-lg-7"><div class="card h-100">
        <div class="card-header"><?= $isOpen ? "Record Findings & Close Request" : "Visit Record" ?></div>
        <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <?php if (!$isOpen): ?>
            <dl class="row">
                <dt class="col-sm-4">Findings</dt><dd class="col-sm-8"><?= nl2br(e($visit["findings"])) ?></dd>
                <dt class="col-sm-4">Action taken</dt><dd class="col-sm-8"><?= nl2br(e($visit["action_taken"])) ?></dd>
                <dt class="col-sm-4">Customer acknowledged</dt><dd class="col-sm-8"><?= e($visit["customer_ack"]) ?></dd>
            </dl>
            <h6>Parts used</h6>
            <?php if (!$savedParts): ?><p class="text-muted">No parts recorded.</p><?php else: ?>
            <table class="table table-sm"><thead><tr><th>Part</th><th>Qty</th><th>Charge (each)</th></tr></thead><tbody>
                <?php foreach ($savedParts as $p): ?><tr><td><?= e($p["part_description"]) ?></td><td><?= (int)$p["quantity"] ?></td><td><?= money($p["charge_amount"]) ?></td></tr><?php endforeach; ?>
            </tbody></table><?php endif; ?>
            <a class="btn btn-outline-secondary" href="index.php">Back</a>
        <?php elseif (!$mayClose): ?>
            <div class="alert alert-info mb-0">You can view this visit but only the assigned technician can close it.</div>
        <?php else: ?>
        <form method="post" id="closeForm" class="row g-3">
            <?= csrf_field() ?><input type="hidden" name="visit_id" value="<?= (int)$visitId ?>">
            <div class="col-12"><label class="form-label req">Findings</label>
                <textarea class="form-control" name="findings" rows="3" required><?= e($form["findings"]) ?></textarea></div>
            <div class="col-12"><label class="form-label req">Action taken</label>
                <textarea class="form-control" name="action_taken" rows="3" required><?= e($form["action_taken"]) ?></textarea></div>
            <div class="col-12 d-flex justify-content-between align-items-center">
                <strong>Parts used (optional)</strong>
                <button type="button" class="btn btn-sm btn-navy" id="addPart"><i class="bi bi-plus-lg"></i> Add part</button></div>
            <div class="col-12" id="parts">
                <?php foreach ($form["parts"] as $p): ?>
                <div class="row g-2 mb-2 part-row">
                    <div class="col-6"><input class="form-control form-control-sm" name="part_description[]" placeholder="Part description" maxlength="255" value="<?= e($p["desc"]) ?>"></div>
                    <div class="col-2"><input class="form-control form-control-sm" type="number" min="1" step="1" name="part_quantity[]" placeholder="Qty" value="<?= e($p["qty"]) ?>"></div>
                    <div class="col-3"><input class="form-control form-control-sm" type="number" min="0" step="0.01" name="part_charge[]" placeholder="Charge (₹)" value="<?= e($p["charge"]) ?>"></div>
                    <div class="col-1"><button type="button" class="btn btn-sm btn-outline-danger rm">&times;</button></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="col-md-6"><label class="form-label req">Customer acknowledgement</label>
                <select class="form-select" name="customer_ack" required>
                    <option value="Yes" <?= $form["customer_ack"] === "Yes" ? "selected" : "" ?>>Yes — customer acknowledged the work</option>
                    <option value="No" <?= $form["customer_ack"] === "No" ? "selected" : "" ?>>No — not acknowledged</option>
                </select></div>
            <div class="col-12">
                <button class="btn btn-gold" data-confirm-msg="1">Save &amp; Close Request</button>
                <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
            </div>
        </form>
        <script>
        (function () {
            var box = document.getElementById("parts");
            document.getElementById("addPart").addEventListener("click", function () {
                var c = box.querySelector(".part-row").cloneNode(true);
                c.querySelectorAll("input").forEach(function (i) { i.value = ""; });
                box.appendChild(c);
            });
            box.addEventListener("click", function (ev) {
                var b = ev.target.closest(".rm");
                if (!b) { return; }
                if (box.querySelectorAll(".part-row").length > 1) { b.closest(".part-row").remove(); }
                else { b.closest(".part-row").querySelectorAll("input").forEach(function (i) { i.value = ""; }); }
            });
        })();
        </script>
        <?php endif; ?>
        </div>
    </div></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
