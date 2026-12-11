<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("sites.view");
$canManage = can("sites.manage");

$errors = [];
$form = ["id" => 0, "customer_id" => (int)get("customer_id"), "site_name" => "", "address" => "", "contact_person" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_perm("sites.manage");
    $action = post("action");

    if ($action === "save") {
        $id = (int)post("id");
        $form = ["id" => $id, "customer_id" => (int)post("customer_id"), "site_name" => post("site_name"),
                 "address" => post("address"), "contact_person" => post("contact_person")];

        $c = $conn->prepare("SELECT id FROM customers WHERE id = ?");
        $c->execute([$form["customer_id"]]);
        if (!$c->fetch()) {
            $errors[] = "Select a valid customer.";
        }
        if ($form["site_name"] === "" || mb_strlen($form["site_name"]) > 150) {
            $errors[] = "Site name is required (max 150 characters).";
        }
        if ($form["address"] === "") {
            $errors[] = "Site address is required.";
        }
        if (mb_strlen($form["contact_person"]) > 100) {
            $errors[] = "Contact person is too long (max 100 characters).";
        }

        if (!$errors) {
            try {
                if ($id > 0) {
                    $st = $conn->prepare("UPDATE sites SET customer_id=?, site_name=?, address=?, contact_person=? WHERE id=?");
                    $st->execute([$form["customer_id"], $form["site_name"], $form["address"], $form["contact_person"] ?: null, $id]);
                    flash("success", "Site updated.");
                } else {
                    $conn->prepare("INSERT INTO sites (customer_id, site_name, address, contact_person) VALUES (?,?,?,?)")
                         ->execute([$form["customer_id"], $form["site_name"], $form["address"], $form["contact_person"] ?: null]);
                    flash("success", "Site added.");
                }
                redirect("sites/index.php");
            } catch (PDOException $ex) {
                $errors[] = "Could not save the site.";
            }
        }
    } elseif ($action === "delete") {
        try {
            $st = $conn->prepare("DELETE FROM sites WHERE id = ?");
            $st->execute([(int)post("id")]);
            flash($st->rowCount() ? "success" : "danger", $st->rowCount() ? "Site deleted." : "Site not found.");
        } catch (PDOException $ex) {
            flash("danger", is_fk_error($ex) ? "This site has installations, so it cannot be deleted." : "Could not delete the site.");
        }
        redirect("sites/index.php");
    }
}

if ($canManage && $_SERVER["REQUEST_METHOD"] === "GET" && (int)get("edit") > 0) {
    $st = $conn->prepare("SELECT * FROM sites WHERE id = ?");
    $st->execute([(int)get("edit")]);
    if ($row = $st->fetch()) {
        $form = ["id" => (int)$row["id"], "customer_id" => (int)$row["customer_id"], "site_name" => $row["site_name"],
                 "address" => $row["address"], "contact_person" => (string)$row["contact_person"]];
    }
}

$customers = $conn->query("SELECT id, code, name FROM customers ORDER BY name")->fetchAll();

$q = get("q");
$where = "";
$params = [];
if ($q !== "") {
    $where = "WHERE s.site_name LIKE ? OR s.address LIKE ? OR s.contact_person LIKE ? OR c.name LIKE ? OR c.code LIKE ?";
    $params = array_fill(0, 5, "%$q%");
}
$cnt = $conn->prepare("SELECT COUNT(*) FROM sites s JOIN customers c ON c.id = s.customer_id $where");
$cnt->execute($params);
$pg = paginate((int)$cnt->fetchColumn());
$list = $conn->prepare(
    "SELECT s.*, c.code AS customer_code, c.name AS customer_name,
            (SELECT COUNT(*) FROM installations i WHERE i.site_id = s.id) AS inst_count
     FROM sites s JOIN customers c ON c.id = s.customer_id $where
     ORDER BY s.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$sites = $list->fetchAll();

$pageTitle = "Sites";
$activeMenu = "sites";
include __DIR__ . "/../includes/header.php";
?>
<?php if ($canManage): ?>
<div class="card mb-4">
    <div class="card-header"><?= $form["id"] ? "Edit Site" : "Add New Site" ?></div>
    <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)$form["id"] ?>">
            <div class="col-md-4"><label class="form-label req">Customer</label>
                <select class="form-select" name="customer_id" required>
                    <option value="">— Select customer —</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= (int)$c["id"] ?>" <?= $form["customer_id"] === (int)$c["id"] ? "selected" : "" ?>><?= e($c["code"] . " — " . $c["name"]) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-4"><label class="form-label req">Site name</label>
                <input class="form-control" name="site_name" maxlength="150" value="<?= e($form["site_name"]) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Contact person</label>
                <input class="form-control" name="contact_person" maxlength="100" value="<?= e($form["contact_person"]) ?>"></div>
            <div class="col-12"><label class="form-label req">Installation address</label>
                <textarea class="form-control" name="address" rows="2" required><?= e($form["address"]) ?></textarea></div>
            <div class="col-12">
                <button class="btn btn-gold" type="submit"><?= $form["id"] ? "Update Site" : "Save Site" ?></button>
                <?php if ($form["id"]): ?><a class="btn btn-outline-secondary" href="index.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Site List (<?= (int)$pg["total"] ?>)</span>
        <form method="get" class="d-flex gap-2">
            <input class="form-control form-control-sm" name="q" placeholder="Search site, customer, address" value="<?= e($q) ?>">
            <button class="btn btn-sm btn-navy">Search</button>
            <?php if ($q !== ""): ?><a class="btn btn-sm btn-outline-secondary" href="index.php">Clear</a><?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Site</th><th>Customer</th><th>Address</th><th>Contact</th><th>Installations</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (!$sites): ?><tr><td colspan="6" class="text-center text-muted py-4">No sites found.</td></tr><?php endif; ?>
            <?php foreach ($sites as $s): ?>
                <tr>
                    <td><strong><?= e($s["site_name"]) ?></strong></td>
                    <td><?= e($s["customer_code"] . " — " . $s["customer_name"]) ?></td>
                    <td><?= e($s["address"]) ?></td>
                    <td><?= e($s["contact_person"] ?: "—") ?></td>
                    <td><?= (int)$s["inst_count"] ?></td>
                    <?php if ($canManage): ?>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-dark" href="?edit=<?= (int)$s["id"] ?>">Edit</a>
                        <form method="post" class="d-inline" data-confirm="Delete this site?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s["id"] ?>">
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
