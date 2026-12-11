<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("components.view");
$canManage = can("components.manage");

$errors = [];
$form = ["id" => 0, "component_type" => "", "brand" => "", "model" => "", "rated_capacity" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_perm("components.manage");
    $action = post("action");

    if ($action === "save") {
        $id = (int)post("id");
        $form = ["id" => $id, "component_type" => post("component_type"), "brand" => post("brand"),
                 "model" => post("model"), "rated_capacity" => post("rated_capacity")];

        if ($form["component_type"] === "" || mb_strlen($form["component_type"]) > 100) {
            $errors[] = "Component type is required (e.g. Solar Panel, Inverter, Battery).";
        }
        if ($form["brand"] === "" || mb_strlen($form["brand"]) > 100) {
            $errors[] = "Brand is required.";
        }
        if ($form["model"] === "" || mb_strlen($form["model"]) > 100) {
            $errors[] = "Model is required.";
        }
        $cap = null;
        if ($form["rated_capacity"] !== "") {
            if (!is_numeric($form["rated_capacity"]) || (float)$form["rated_capacity"] <= 0 || (float)$form["rated_capacity"] > 99999999) {
                $errors[] = "Rated capacity must be a positive number (or blank).";
            } else {
                $cap = round((float)$form["rated_capacity"], 2);
            }
        }

        if (!$errors) {
            try {
                if ($id > 0) {
                    $conn->prepare("UPDATE component_models SET component_type=?, brand=?, model=?, rated_capacity=? WHERE id=?")
                         ->execute([$form["component_type"], $form["brand"], $form["model"], $cap, $id]);
                    flash("success", "Component model updated.");
                } else {
                    $conn->prepare("INSERT INTO component_models (component_type, brand, model, rated_capacity) VALUES (?,?,?,?)")
                         ->execute([$form["component_type"], $form["brand"], $form["model"], $cap]);
                    flash("success", "Component model added.");
                }
                redirect("components/index.php");
            } catch (PDOException $ex) {
                $errors[] = "Could not save the component model.";
            }
        }
    } elseif ($action === "delete") {
        try {
            $st = $conn->prepare("DELETE FROM component_models WHERE id = ?");
            $st->execute([(int)post("id")]);
            flash($st->rowCount() ? "success" : "danger", $st->rowCount() ? "Component model deleted." : "Model not found.");
        } catch (PDOException $ex) {
            flash("danger", is_fk_error($ex) ? "This model is used in installations and cannot be deleted." : "Could not delete the model.");
        }
        redirect("components/index.php");
    }
}

if ($canManage && $_SERVER["REQUEST_METHOD"] === "GET" && (int)get("edit") > 0) {
    $st = $conn->prepare("SELECT * FROM component_models WHERE id = ?");
    $st->execute([(int)get("edit")]);
    if ($row = $st->fetch()) {
        $form = ["id" => (int)$row["id"], "component_type" => $row["component_type"], "brand" => $row["brand"],
                 "model" => $row["model"], "rated_capacity" => (string)($row["rated_capacity"] ?? "")];
    }
}

$q = get("q");
$where = "";
$params = [];
if ($q !== "") {
    $where = "WHERE component_type LIKE ? OR brand LIKE ? OR model LIKE ?";
    $params = array_fill(0, 3, "%$q%");
}
$cnt = $conn->prepare("SELECT COUNT(*) FROM component_models $where");
$cnt->execute($params);
$pg = paginate((int)$cnt->fetchColumn());
$list = $conn->prepare(
    "SELECT m.*, (SELECT COUNT(*) FROM installation_components ic WHERE ic.component_model_id = m.id) AS used_count
     FROM component_models m $where ORDER BY m.component_type, m.brand, m.model LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$models = $list->fetchAll();

$pageTitle = "Component Models";
$activeMenu = "components";
include __DIR__ . "/../includes/header.php";
?>
<?php if ($canManage): ?>
<div class="card mb-4">
    <div class="card-header"><?= $form["id"] ? "Edit Component Model" : "Add Component Model" ?></div>
    <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)$form["id"] ?>">
            <div class="col-md-3"><label class="form-label req">Component type</label>
                <input class="form-control" name="component_type" list="types" maxlength="100" value="<?= e($form["component_type"]) ?>" required>
                <datalist id="types"><option>Solar Panel</option><option>Inverter</option><option>Battery</option><option>Mounting Structure</option><option>Cable</option><option>Meter</option></datalist></div>
            <div class="col-md-3"><label class="form-label req">Brand</label>
                <input class="form-control" name="brand" maxlength="100" value="<?= e($form["brand"]) ?>" required></div>
            <div class="col-md-3"><label class="form-label req">Model</label>
                <input class="form-control" name="model" maxlength="100" value="<?= e($form["model"]) ?>" required></div>
            <div class="col-md-3"><label class="form-label">Rated capacity</label>
                <input class="form-control" type="number" step="0.01" min="0.01" name="rated_capacity" value="<?= e($form["rated_capacity"]) ?>"></div>
            <div class="col-12">
                <button class="btn btn-gold" type="submit"><?= $form["id"] ? "Update Model" : "Save Model" ?></button>
                <?php if ($form["id"]): ?><a class="btn btn-outline-secondary" href="index.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Component Models (<?= (int)$pg["total"] ?>)</span>
        <form method="get" class="d-flex gap-2">
            <input class="form-control form-control-sm" name="q" placeholder="Search type, brand, model" value="<?= e($q) ?>">
            <button class="btn btn-sm btn-navy">Search</button>
            <?php if ($q !== ""): ?><a class="btn btn-sm btn-outline-secondary" href="index.php">Clear</a><?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Type</th><th>Brand</th><th>Model</th><th>Rated capacity</th><th>Used in</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (!$models): ?><tr><td colspan="6" class="text-center text-muted py-4">No component models found.</td></tr><?php endif; ?>
            <?php foreach ($models as $m): ?>
                <tr>
                    <td><?= e($m["component_type"]) ?></td>
                    <td><?= e($m["brand"]) ?></td>
                    <td><strong><?= e($m["model"]) ?></strong></td>
                    <td><?= $m["rated_capacity"] !== null ? e(rtrim(rtrim($m["rated_capacity"], "0"), ".")) : "—" ?></td>
                    <td><?= (int)$m["used_count"] ?> installed</td>
                    <?php if ($canManage): ?>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-dark" href="?edit=<?= (int)$m["id"] ?>">Edit</a>
                        <form method="post" class="d-inline" data-confirm="Delete this model?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m["id"] ?>">
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white"><?= render_pagination($pg) ?></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
