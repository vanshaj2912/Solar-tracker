<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("installations.manage");

$id = (int)get("id");
$st = $conn->prepare(
    "SELECT i.*, s.site_name FROM installations i JOIN sites s ON s.id = i.site_id WHERE i.id = ?"
);
$st->execute([$id]);
$inst = $st->fetch();
if (!$inst) {
    flash("danger", "Installation not found.");
    redirect("installations/index.php");
}
if ($inst["status"] === "Cancelled") {
    flash("danger", "A cancelled installation cannot be edited (its history is preserved).");
    redirect("installations/view.php?id=" . $id);
}
if ($inst["status"] === "Completed" && current_user()["role"] !== "Admin") {
    flash("danger", "Only an Admin can correct a completed installation.");
    redirect("installations/view.php?id=" . $id);
}

$sites = $conn->query(
    "SELECT s.id, s.site_name, c.code, c.name AS customer_name
     FROM sites s JOIN customers c ON c.id = s.customer_id ORDER BY c.name, s.site_name"
)->fetchAll();
$siteIds = array_map(fn($s) => (int)$s["id"], $sites);
$models = $conn->query("SELECT id, component_type, brand, model FROM component_models ORDER BY component_type, brand, model")->fetchAll();
$modelLabel = [];
foreach ($models as $m) {
    $modelLabel[(int)$m["id"]] = $m["component_type"] . " — " . $m["brand"] . " " . $m["model"];
}

$cs = $conn->prepare("SELECT * FROM installation_components WHERE installation_id = ? ORDER BY id");
$cs->execute([$id]);
$existing = $cs->fetchAll();

$form = [
    "site_id" => (int)$inst["site_id"],
    "system_capacity" => $inst["system_capacity"],
    "installation_date" => $inst["installation_date"],
    "reason" => "",
];
$compForm = [];
foreach ($existing as $c) {
    $compForm[(int)$c["id"]] = ["model" => (string)$c["component_model_id"], "serial" => $c["serial_no"], "qty" => (string)$c["quantity"]];
}
$newRows = [["model" => "", "serial" => "", "qty" => "1"]];
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form["site_id"] = (int)post("site_id");
    $form["system_capacity"] = post("system_capacity");
    $form["installation_date"] = post("installation_date");
    $form["reason"] = post("reason");

    // Existing component rows (keyed by their own id - only ids that belong to THIS installation are accepted)
    $cm = $_POST["c_model"] ?? [];
    $cser = $_POST["c_serial"] ?? [];
    $cq = $_POST["c_qty"] ?? [];
    foreach ($existing as $c) {
        $cid = (int)$c["id"];
        $compForm[$cid] = [
            "model"  => is_array($cm) && isset($cm[$cid]) && is_string($cm[$cid]) ? trim($cm[$cid]) : "",
            "serial" => is_array($cser) && isset($cser[$cid]) && is_string($cser[$cid]) ? trim($cser[$cid]) : "",
            "qty"    => is_array($cq) && isset($cq[$cid]) && is_string($cq[$cid]) ? trim($cq[$cid]) : "",
        ];
    }
    // New component rows
    $newRows = [];
    $nm = $_POST["n_model"] ?? [];
    $ns = $_POST["n_serial"] ?? [];
    $nq = $_POST["n_qty"] ?? [];
    if (is_array($nm) && is_array($ns) && is_array($nq)) {
        foreach ($nm as $i => $mid) {
            $mid = is_string($mid) ? trim($mid) : "";
            $sn  = isset($ns[$i]) && is_string($ns[$i]) ? trim($ns[$i]) : "";
            $qt  = isset($nq[$i]) && is_string($nq[$i]) ? trim($nq[$i]) : "";
            if ($mid === "" && $sn === "") {
                continue; // blank row ignored
            }
            $newRows[] = ["model" => $mid, "serial" => $sn, "qty" => $qt];
        }
    }

    // ---- validation ----
    if (!in_array($form["site_id"], $siteIds, true)) {
        $errors[] = "Select a valid site.";
    }
    if (!is_numeric($form["system_capacity"]) || (float)$form["system_capacity"] <= 0 || (float)$form["system_capacity"] > 99999999) {
        $errors[] = "System capacity must be a positive number (kW).";
    }
    if (!valid_date($form["installation_date"])) {
        $errors[] = "Enter a valid installation date.";
    }
    if (mb_strlen($form["reason"]) < 5 || mb_strlen($form["reason"]) > 300) {
        $errors[] = "A reason for the correction is required (5 to 300 characters).";
    }

    $seen = [];
    $check = function (array $r, string $label) use (&$errors, &$seen, $modelLabel) {
        if (!ctype_digit($r["model"]) || !isset($modelLabel[(int)$r["model"]])) {
            $errors[] = "$label: select a valid component model.";
        }
        if ($r["serial"] === "" || mb_strlen($r["serial"]) > 100) {
            $errors[] = "$label: serial number is required (max 100 characters).";
        } else {
            $key = mb_strtolower($r["serial"]);
            if (isset($seen[$key])) {
                $errors[] = "$label: serial number '{$r["serial"]}' is repeated in this form.";
            }
            $seen[$key] = true;
        }
        if (!ctype_digit($r["qty"]) || (int)$r["qty"] < 1 || (int)$r["qty"] > 100000) {
            $errors[] = "$label: quantity must be a whole number of 1 or more.";
        }
    };
    $n = 0;
    foreach ($compForm as $cid => $r) {
        $n++;
        $check($r, "Component $n");
    }
    foreach ($newRows as $k => $r) {
        $check($r, "New component " . ($k + 1));
    }

    if (!$errors) {
        try {
            $conn->beginTransaction();

            // Serial numbers must stay unique across the whole system.
            $dupExisting = $conn->prepare("SELECT 1 FROM installation_components WHERE serial_no = ? AND id <> ? LIMIT 1");
            foreach ($compForm as $cid => $r) {
                $dupExisting->execute([$r["serial"], $cid]);
                if ($dupExisting->fetch()) {
                    throw new RuntimeException("Serial number '{$r["serial"]}' already exists on another component. Serial numbers must be unique.");
                }
            }
            $dupNew = $conn->prepare("SELECT 1 FROM installation_components WHERE serial_no = ? LIMIT 1");
            foreach ($newRows as $r) {
                $dupNew->execute([$r["serial"]]);
                if ($dupNew->fetch()) {
                    throw new RuntimeException("Serial number '{$r["serial"]}' already exists. Serial numbers must be unique.");
                }
            }

            // Build the change list (old -> new) for the history record.
            $changes = [];
            $newCap = number_format(round((float)$form["system_capacity"], 2), 2, ".", "");
            if ((int)$inst["site_id"] !== $form["site_id"]) { $changes[] = "site changed"; }
            if (number_format((float)$inst["system_capacity"], 2, ".", "") !== $newCap) {
                $changes[] = "capacity " . number_format((float)$inst["system_capacity"], 2, ".", "") . " -> $newCap kW";
            }
            if ($inst["installation_date"] !== $form["installation_date"]) {
                $changes[] = "date " . $inst["installation_date"] . " -> " . $form["installation_date"];
            }

            $upd = $conn->prepare("UPDATE installation_components SET component_model_id = ?, serial_no = ?, quantity = ? WHERE id = ? AND installation_id = ?");
            foreach ($existing as $c) {
                $cid = (int)$c["id"];
                $r = $compForm[$cid];
                if ((int)$r["model"] !== (int)$c["component_model_id"] || $r["serial"] !== $c["serial_no"] || (int)$r["qty"] !== (int)$c["quantity"]) {
                    if ($r["serial"] !== $c["serial_no"]) {
                        $changes[] = "serial {$c["serial_no"]} -> {$r["serial"]}";
                    } else {
                        $changes[] = "component {$c["serial_no"]} updated";
                    }
                    $upd->execute([(int)$r["model"], $r["serial"], (int)$r["qty"], $cid, $id]);
                }
            }
            $ins = $conn->prepare("INSERT INTO installation_components (installation_id, component_model_id, serial_no, quantity) VALUES (?,?,?,?)");
            foreach ($newRows as $r) {
                $ins->execute([$id, (int)$r["model"], $r["serial"], (int)$r["qty"]]);
                $changes[] = "added {$r["serial"]}";
            }

            if (!$changes) {
                $conn->rollBack();
                $errors[] = "Nothing was changed.";
            } else {
                $conn->prepare("UPDATE installations SET site_id = ?, system_capacity = ?, installation_date = ? WHERE id = ?")
                     ->execute([$form["site_id"], $newCap, $form["installation_date"], $id]);
                history_add($conn, $id, "Correction", "Corrected",
                    "Reason: " . $form["reason"] . " | Changes: " . mb_substr(implode("; ", $changes), 0, 1500), current_user()["id"]);
                $conn->commit();
                flash("success", "Installation corrected. The change and your reason were saved in the history.");
                redirect("installations/view.php?id=" . $id);
            }
        } catch (RuntimeException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = is_duplicate_error($ex)
                ? "A serial number already exists. Nothing was saved."
                : "Could not save the correction. Nothing was saved.";
        }
    }
}

$pageTitle = "Edit Installation — " . $inst["installation_no"];
$activeMenu = "installations";
include __DIR__ . "/../includes/header.php";
?>
<p><a href="<?= e(url("installations/view.php?id=" . $id)) ?>">&larr; Back to installation</a> <?= status_badge($inst["status"]) ?></p>
<div class="card">
    <div class="card-header">Edit / Correct Installation <?= e($inst["installation_no"]) ?></div>
    <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-5"><label class="form-label req">Site</label>
                <select class="form-select" name="site_id" required>
                    <?php foreach ($sites as $s): ?>
                        <option value="<?= (int)$s["id"] ?>" <?= $form["site_id"] === (int)$s["id"] ? "selected" : "" ?>><?= e($s["code"] . " — " . $s["customer_name"] . " / " . $s["site_name"]) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-3"><label class="form-label req">Capacity (kW)</label>
                <input class="form-control" type="number" step="0.01" min="0.01" name="system_capacity" value="<?= e($form["system_capacity"]) ?>" required></div>
            <div class="col-md-4"><label class="form-label req">Installation date</label>
                <input class="form-control" type="date" name="installation_date" value="<?= e($form["installation_date"]) ?>" required></div>

            <div class="col-12 mt-3"><h5 class="m-0">Installed components</h5>
                <div class="small text-muted">Components with a saved warranty stay linked to this installation. Components cannot be deleted (history is preserved).</div></div>
            <div class="col-12"><div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead><tr><th style="min-width:260px">Model</th><th style="min-width:200px">Serial no. (unique)</th><th style="width:110px">Qty</th></tr></thead>
                    <tbody>
                    <?php foreach ($compForm as $cid => $r): ?>
                        <tr>
                            <td><select class="form-select" name="c_model[<?= (int)$cid ?>]" required>
                                <?php foreach ($modelLabel as $mid => $lbl): ?>
                                    <option value="<?= (int)$mid ?>" <?= (string)$r["model"] === (string)$mid ? "selected" : "" ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select></td>
                            <td><input class="form-control" name="c_serial[<?= (int)$cid ?>]" maxlength="100" value="<?= e($r["serial"]) ?>" required></td>
                            <td><input class="form-control" type="number" min="1" step="1" name="c_qty[<?= (int)$cid ?>]" value="<?= e($r["qty"]) ?>" required></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div></div>

            <div class="col-12 d-flex justify-content-between align-items-center">
                <h6 class="m-0">Add new components (optional)</h6>
                <button type="button" class="btn btn-sm btn-navy" id="addRow"><i class="bi bi-plus-lg"></i> Add row</button>
            </div>
            <div class="col-12"><div class="table-responsive">
                <table class="table table-bordered align-middle" id="newTable">
                    <tbody>
                    <?php foreach ($newRows as $r): ?>
                        <tr>
                            <td style="min-width:260px"><select class="form-select" name="n_model[]">
                                <option value="">— Select model —</option>
                                <?php foreach ($modelLabel as $mid => $lbl): ?>
                                    <option value="<?= (int)$mid ?>" <?= (string)$r["model"] === (string)$mid ? "selected" : "" ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select></td>
                            <td style="min-width:200px"><input class="form-control" name="n_serial[]" maxlength="100" placeholder="Serial number" value="<?= e($r["serial"]) ?>"></td>
                            <td style="width:110px"><input class="form-control" type="number" min="1" step="1" name="n_qty[]" value="<?= e($r["qty"] === "" ? "1" : $r["qty"]) ?>"></td>
                            <td style="width:60px" class="text-center"><button type="button" class="btn btn-sm btn-outline-danger rm"><i class="bi bi-trash"></i></button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div></div>

            <div class="col-12"><label class="form-label req">Reason for correction (saved in history with your name)</label>
                <input class="form-control" name="reason" maxlength="300" value="<?= e($form["reason"]) ?>" required></div>
            <div class="col-12">
                <button class="btn btn-gold">Save Correction</button>
                <a class="btn btn-outline-secondary" href="<?= e(url("installations/view.php?id=" . $id)) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var body = document.querySelector("#newTable tbody");
    document.getElementById("addRow").addEventListener("click", function () {
        var clone = body.rows[0].cloneNode(true);
        clone.querySelectorAll("input").forEach(function (i) { i.value = i.type === "number" ? "1" : ""; });
        clone.querySelector("select").selectedIndex = 0;
        body.appendChild(clone);
    });
    body.addEventListener("click", function (ev) {
        var btn = ev.target.closest(".rm");
        if (!btn) { return; }
        if (body.rows.length > 1) { btn.closest("tr").remove(); }
        else { btn.closest("tr").querySelectorAll("input").forEach(function (i) { i.value = i.type === "number" ? "1" : ""; }); }
    });
})();
</script>
<?php include __DIR__ . "/../includes/footer.php"; ?>
