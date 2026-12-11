<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("installations.manage");

$errors = [];
$sites = $conn->query(
    "SELECT s.id, s.site_name, c.code, c.name AS customer_name
     FROM sites s JOIN customers c ON c.id = s.customer_id ORDER BY c.name, s.site_name"
)->fetchAll();
$models = $conn->query("SELECT id, component_type, brand, model, rated_capacity FROM component_models ORDER BY component_type, brand, model")->fetchAll();
$modelIds = array_map(fn($m) => (int)$m["id"], $models);

$data = [
    "installation_no" => next_code($conn, "installations", "installation_no", "INS-" . date("Y") . "-"),
    "site_id" => (int)get("site_id"),
    "system_capacity" => "",
    "installation_date" => date("Y-m-d"),
    "rows" => [["model" => "", "serial" => "", "qty" => "1"]],
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data["installation_no"]    = post("installation_no");
    $data["site_id"]            = (int)post("site_id");
    $data["system_capacity"]    = post("system_capacity");
    $data["installation_date"]  = post("installation_date");

    $rows = [];
    $models_in  = $_POST["model_id"] ?? [];
    $serials_in = $_POST["serial_no"] ?? [];
    $qty_in     = $_POST["quantity"] ?? [];
    if (is_array($models_in) && is_array($serials_in) && is_array($qty_in)) {
        foreach ($models_in as $i => $mid) {
            $mid = is_string($mid) ? trim($mid) : "";
            $sn  = isset($serials_in[$i]) && is_string($serials_in[$i]) ? trim($serials_in[$i]) : "";
            $qt  = isset($qty_in[$i]) && is_string($qty_in[$i]) ? trim($qty_in[$i]) : "";
            if ($mid === "" && $sn === "" && ($qt === "" || $qt === "1")) {
                continue; // fully blank row
            }
            $rows[] = ["model" => $mid, "serial" => $sn, "qty" => $qt];
        }
    }
    $data["rows"] = $rows ?: [["model" => "", "serial" => "", "qty" => "1"]];

    if ($data["installation_no"] === "" || mb_strlen($data["installation_no"]) > 50) {
        $errors[] = "Installation number is required (max 50 characters).";
    }
    $st = $conn->prepare("SELECT id FROM sites WHERE id = ?");
    $st->execute([$data["site_id"]]);
    if (!$st->fetch()) {
        $errors[] = "Select a valid site.";
    }
    if (!is_numeric($data["system_capacity"]) || (float)$data["system_capacity"] <= 0 || (float)$data["system_capacity"] > 99999999) {
        $errors[] = "System capacity must be a positive number (kW).";
    }
    if (!valid_date($data["installation_date"])) {
        $errors[] = "Enter a valid installation date.";
    }
    if (!$rows) {
        $errors[] = "Add at least one installed component.";
    }

    $seen = [];
    foreach ($rows as $n => $r) {
        $line = "Component row " . ($n + 1) . ": ";
        if (!ctype_digit($r["model"]) || !in_array((int)$r["model"], $modelIds, true)) {
            $errors[] = $line . "select a valid component model.";
        }
        if ($r["serial"] === "" || mb_strlen($r["serial"]) > 100) {
            $errors[] = $line . "serial number is required (max 100 characters).";
        } else {
            $key = mb_strtolower($r["serial"]);
            if (isset($seen[$key])) {
                $errors[] = $line . "serial number '{$r["serial"]}' is repeated in this form.";
            }
            $seen[$key] = true;
        }
        if (!ctype_digit($r["qty"]) || (int)$r["qty"] < 1 || (int)$r["qty"] > 100000) {
            $errors[] = $line . "quantity must be a whole number of 1 or more.";
        }
    }

    if (!$errors) {
        try {
            $conn->beginTransaction();

            // Serial numbers must not already exist anywhere in the system.
            $dup = $conn->prepare("SELECT 1 FROM installation_components WHERE serial_no = ? LIMIT 1");
            foreach ($rows as $r) {
                $dup->execute([$r["serial"]]);
                if ($dup->fetch()) {
                    throw new RuntimeException("Serial number '{$r["serial"]}' already exists. Serial numbers must be unique.");
                }
            }

            $conn->prepare(
                "INSERT INTO installations (installation_no, site_id, system_capacity, installation_date, status)
                 VALUES (?, ?, ?, ?, 'Planned')"
            )->execute([$data["installation_no"], $data["site_id"], round((float)$data["system_capacity"], 2), $data["installation_date"]]);
            $installationId = (int)$conn->lastInsertId();

            $ins = $conn->prepare(
                "INSERT INTO installation_components (installation_id, component_model_id, serial_no, quantity) VALUES (?,?,?,?)"
            );
            foreach ($rows as $r) {
                $ins->execute([$installationId, (int)$r["model"], $r["serial"], (int)$r["qty"]]);
            }

            $conn->commit();
            flash("success", "Installation {$data["installation_no"]} created with " . count($rows) . " component row(s).");
            redirect("installations/view.php?id=" . $installationId);
        } catch (RuntimeException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) { $conn->rollBack(); }
            $errors[] = is_duplicate_error($ex)
                ? "Installation number or a serial number already exists. Nothing was saved."
                : "Could not save the installation. Nothing was saved.";
        }
    }
}

$pageTitle = "New Installation";
$activeMenu = "installations";
include __DIR__ . "/../includes/header.php";
?>
<div class="card">
    <div class="card-header">Create Installation</div>
    <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" id="instForm" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-3"><label class="form-label req">Installation no.</label>
                <input class="form-control" name="installation_no" maxlength="50" value="<?= e($data["installation_no"]) ?>" required></div>
            <div class="col-md-4"><label class="form-label req">Site</label>
                <select class="form-select" name="site_id" required>
                    <option value="">— Select site —</option>
                    <?php foreach ($sites as $s): ?>
                        <option value="<?= (int)$s["id"] ?>" <?= $data["site_id"] === (int)$s["id"] ? "selected" : "" ?>><?= e($s["code"] . " — " . $s["customer_name"] . " / " . $s["site_name"]) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-2"><label class="form-label req">Capacity (kW)</label>
                <input class="form-control" type="number" step="0.01" min="0.01" name="system_capacity" value="<?= e($data["system_capacity"]) ?>" required></div>
            <div class="col-md-3"><label class="form-label req">Installation date</label>
                <input class="form-control" type="date" name="installation_date" value="<?= e($data["installation_date"]) ?>" required></div>

            <div class="col-12 mt-4 d-flex justify-content-between align-items-center">
                <h5 class="m-0">Installed components</h5>
                <button type="button" class="btn btn-sm btn-navy" id="addRow"><i class="bi bi-plus-lg"></i> Add component row</button>
            </div>
            <div class="col-12">
                <div class="table-responsive">
                <table class="table table-bordered align-middle" id="rowsTable">
                    <thead><tr><th style="min-width:280px">Component model</th><th style="min-width:200px">Serial number (unique)</th><th style="width:110px">Quantity</th><th style="width:60px"></th></tr></thead>
                    <tbody>
                    <?php foreach ($data["rows"] as $r): ?>
                        <tr>
                            <td><select class="form-select" name="model_id[]" required>
                                <option value="">— Select model —</option>
                                <?php foreach ($models as $m): ?>
                                    <option value="<?= (int)$m["id"] ?>" <?= (string)$r["model"] === (string)$m["id"] ? "selected" : "" ?>><?= e($m["component_type"] . " — " . $m["brand"] . " " . $m["model"]) ?></option>
                                <?php endforeach; ?>
                            </select></td>
                            <td><input class="form-control" name="serial_no[]" maxlength="100" value="<?= e($r["serial"]) ?>" required></td>
                            <td><input class="form-control qty" type="number" min="1" step="1" name="quantity[]" value="<?= e($r["qty"]) ?>" required></td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger rm"><i class="bi bi-trash"></i></button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th colspan="2" class="text-end">Total quantity</th><th id="totalQty">0</th><th></th></tr></tfoot>
                </table>
                </div>
                <?php if (!$models): ?><div class="alert alert-warning">No component models exist yet. <a href="<?= e(url("components/index.php")) ?>">Add models first.</a></div><?php endif; ?>
            </div>
            <div class="col-12">
                <button class="btn btn-gold" type="submit">Save Installation</button>
                <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var body = document.querySelector("#rowsTable tbody");
    function total() {
        var t = 0;
        body.querySelectorAll(".qty").forEach(function (i) { t += parseInt(i.value, 10) || 0; });
        document.getElementById("totalQty").textContent = t;
    }
    document.getElementById("addRow").addEventListener("click", function () {
        var clone = body.rows[0].cloneNode(true);
        clone.querySelectorAll("input").forEach(function (i) { i.value = i.classList.contains("qty") ? "1" : ""; });
        clone.querySelector("select").selectedIndex = 0;
        body.appendChild(clone);
        total();
    });
    body.addEventListener("click", function (ev) {
        var btn = ev.target.closest(".rm");
        if (btn && body.rows.length > 1) { btn.closest("tr").remove(); total(); }
    });
    body.addEventListener("input", total);
    total();
})();
</script>
<?php include __DIR__ . "/../includes/footer.php"; ?>
