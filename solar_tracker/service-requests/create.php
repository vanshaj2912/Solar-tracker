<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("requests.create");

$errors = [];
$form = ["installation_id" => (int)get("installation_id"), "issue_category" => "", "description" => "", "priority" => "Medium"];

// All valid (non-cancelled) installations - used to validate the submitted choice.
$validIds = array_map(
    fn($r) => (int)$r["id"],
    $conn->query("SELECT id FROM installations WHERE status <> 'Cancelled'")->fetchAll()
);

// Caller lookup: the coordinator types the number the customer called from (or name / code / installation no.).
$q = trim((string)get("q"));
$where = "i.status <> 'Cancelled'";
$params = [];
if ($q !== "") {
    $digits = preg_replace('/\D+/', '', $q);
    $like = "%" . $q . "%";
    $cond = "c.name LIKE ? OR c.code LIKE ? OR i.installation_no LIKE ? OR s.contact_person LIKE ?";
    $params = [$like, $like, $like, $like];
    if (strlen($digits) >= 4) {
        // compare digits only, so "98765 01234", "+91-98765-01234" and "9876501234" all match
        $cond .= " OR REPLACE(REPLACE(REPLACE(REPLACE(c.phone,' ',''),'-',''),'+',''),'(','') LIKE ?";
        $params[] = "%" . $digits . "%";
    }
    $where .= " AND ($cond)";
}
$st = $conn->prepare(
    "SELECT i.id, i.installation_no, s.site_name, c.name AS customer_name, c.phone
     FROM installations i JOIN sites s ON s.id=i.site_id JOIN customers c ON c.id=s.customer_id
     WHERE $where ORDER BY c.name, i.installation_no LIMIT 50"
);
$st->execute($params);
$installations = $st->fetchAll();
if ($q !== "" && $form["installation_id"] === 0 && count($installations) === 1) {
    $form["installation_id"] = (int)$installations[0]["id"]; // single match is pre-selected
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form = ["installation_id" => (int)post("installation_id"), "issue_category" => post("issue_category"),
             "description" => post("description"), "priority" => post("priority")];

    if (!in_array($form["installation_id"], $validIds, true)) {
        $errors[] = "Select a valid installation.";
    }
    if (!in_array($form["issue_category"], ISSUE_CATEGORIES, true)) {
        $errors[] = "Select an issue category.";
    }
    if (mb_strlen($form["description"]) < 5 || mb_strlen($form["description"]) > 2000) {
        $errors[] = "Describe the problem (5–2000 characters).";
    }
    if (!in_array($form["priority"], PRIORITIES, true)) {
        $errors[] = "Select a valid priority.";
    }
    if (!$errors) {
        $dup = $conn->prepare(
            "SELECT request_no FROM service_requests
             WHERE installation_id = ? AND issue_category = ? AND description = ? AND status <> 'Closed' LIMIT 1"
        );
        $dup->execute([$form["installation_id"], $form["issue_category"], $form["description"]]);
        if ($row = $dup->fetch()) {
            $errors[] = "An identical open request already exists ({$row["request_no"]}). Duplicate not created.";
        }
    }
    if (!$errors) {
        try {
            $conn->beginTransaction();
            $no = next_code($conn, "service_requests", "request_no", "SR-" . date("Ymd") . "-");
            $conn->prepare(
                "INSERT INTO service_requests (request_no, installation_id, issue_category, description, priority, status)
                 VALUES (?,?,?,?,?, 'Open')"
            )->execute([$no, $form["installation_id"], $form["issue_category"], $form["description"], $form["priority"]]);
            $conn->commit();
            flash("success", "Service request $no created. Now assign a technician.");
            redirect("service-requests/assign.php?id=" . (int)$conn->lastInsertId());
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = "Could not create the request.";
        }
    }
}

$pageTitle = "New Service Request";
$activeMenu = "requests";
include __DIR__ . "/../includes/header.php";
?>
<div class="card" style="max-width:820px">
    <div class="card-header">Register Customer Complaint</div>
    <div class="card-body">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-9"><label class="form-label">Find customer by phone number (or name / customer code / installation no.)</label>
                <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="e.g. 98765 01234" autofocus></div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button class="btn btn-navy">Search</button>
                <a class="btn btn-outline-secondary" href="create.php">Clear</a>
            </div>
            <?php if ($q !== ""): ?>
                <div class="col-12 small <?= $installations ? "text-success" : "text-danger" ?>">
                    <?= $installations ? count($installations) . " installation(s) found for “" . e($q) . "”." : "No customer or installation found for “" . e($q) . "”. Check the number or register the customer first." ?>
                </div>
            <?php endif; ?>
        </form>
        <hr>
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" action="create.php<?= $q !== "" ? "?q=" . e(urlencode($q)) : "" ?>" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-12"><label class="form-label req">Installation</label>
                <select class="form-select" name="installation_id" required>
                    <option value="">— Select installation —</option>
                    <?php foreach ($installations as $i): ?>
                        <option value="<?= (int)$i["id"] ?>" <?= $form["installation_id"] === (int)$i["id"] ? "selected" : "" ?>><?= e($i["installation_no"] . " — " . $i["customer_name"] . " (" . $i["phone"] . ") / " . $i["site_name"]) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-6"><label class="form-label req">Issue category</label>
                <select class="form-select" name="issue_category" required>
                    <option value="">— Select —</option>
                    <?php foreach (ISSUE_CATEGORIES as $c): ?><option <?= $form["issue_category"] === $c ? "selected" : "" ?>><?= e($c) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-6"><label class="form-label req">Priority</label>
                <select class="form-select" name="priority" required>
                    <?php foreach (PRIORITIES as $p): ?><option <?= $form["priority"] === $p ? "selected" : "" ?>><?= e($p) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-12"><label class="form-label req">Problem description</label>
                <textarea class="form-control" name="description" rows="4" maxlength="2000" required><?= e($form["description"]) ?></textarea></div>
            <div class="col-12"><button class="btn btn-gold">Create Request</button> <a class="btn btn-outline-secondary" href="index.php">Cancel</a></div>
        </form>
    </div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
