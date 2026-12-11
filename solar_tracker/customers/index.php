<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("customers.view");
$canManage = can("customers.manage");

$errors = [];
$form = ["id" => 0, "name" => "", "phone" => "", "email" => "", "address" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_perm("customers.manage");
    $action = post("action");

    if ($action === "save") {
        $id = (int)post("id");
        $form = ["id" => $id, "name" => post("name"), "phone" => post("phone"),
                 "email" => post("email"), "address" => post("address")];

        if ($form["name"] === "" || mb_strlen($form["name"]) > 150) {
            $errors[] = "Customer name is required (max 150 characters).";
        }
        if (!preg_match('/^\+?[0-9 \-]{7,15}$/', $form["phone"])) {
            $errors[] = "Enter a valid phone number (7–15 digits).";
        }
        if ($form["email"] !== "" && !filter_var($form["email"], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Enter a valid email address or leave it blank.";
        }
        if ($form["address"] === "") {
            $errors[] = "Address is required.";
        }

        if (!$errors) {
            try {
                if ($id > 0) {
                    $chk = $conn->prepare("SELECT id FROM customers WHERE id = ?");
                    $chk->execute([$id]);
                    if (!$chk->fetch()) {
                        throw new RuntimeException("Customer not found.");
                    }
                    $conn->prepare("UPDATE customers SET name=?, phone=?, email=?, address=? WHERE id=?")
                         ->execute([$form["name"], $form["phone"], $form["email"] ?: null, $form["address"], $id]);
                    flash("success", "Customer updated.");
                } else {
                    $code = next_code($conn, "customers", "code", "CUST");
                    $conn->prepare("INSERT INTO customers (code, name, phone, email, address) VALUES (?,?,?,?,?)")
                         ->execute([$code, $form["name"], $form["phone"], $form["email"] ?: null, $form["address"]]);
                    flash("success", "Customer $code added.");
                }
                redirect("customers/index.php");
            } catch (PDOException $ex) {
                $errors[] = is_duplicate_error($ex) ? "Duplicate customer code. Please try again." : "Could not save the customer.";
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }
    } elseif ($action === "delete") {
        $id = (int)post("id");
        try {
            $st = $conn->prepare("DELETE FROM customers WHERE id = ?");
            $st->execute([$id]);
            flash($st->rowCount() ? "success" : "danger", $st->rowCount() ? "Customer deleted." : "Customer not found.");
        } catch (PDOException $ex) {
            flash("danger", is_fk_error($ex)
                ? "This customer has sites/installations, so it cannot be deleted (history is preserved)."
                : "Could not delete the customer.");
        }
        redirect("customers/index.php");
    }
}

// Load a customer for editing
if ($canManage && $_SERVER["REQUEST_METHOD"] === "GET" && (int)get("edit") > 0) {
    $st = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $st->execute([(int)get("edit")]);
    if ($row = $st->fetch()) {
        $form = ["id" => (int)$row["id"], "name" => $row["name"], "phone" => $row["phone"],
                 "email" => (string)$row["email"], "address" => $row["address"]];
    }
}

// Search + pagination
$q = get("q");
$where = "";
$params = [];
if ($q !== "") {
    $where = "WHERE code LIKE ? OR name LIKE ? OR phone LIKE ? OR email LIKE ?";
    $params = array_fill(0, 4, "%$q%");
}
$cnt = $conn->prepare("SELECT COUNT(*) FROM customers $where");
$cnt->execute($params);
$pg = paginate((int)$cnt->fetchColumn());
$list = $conn->prepare(
    "SELECT c.*, (SELECT COUNT(*) FROM sites s WHERE s.customer_id = c.id) AS site_count
     FROM customers c $where ORDER BY c.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$list->execute($params);
$customers = $list->fetchAll();

$pageTitle = "Customers";
$activeMenu = "customers";
include __DIR__ . "/../includes/header.php";
?>
<?php if ($canManage): ?>
<div class="card mb-4">
    <div class="card-header"><?= $form["id"] ? "Edit Customer" : "Add New Customer" ?></div>
    <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)$form["id"] ?>">
            <div class="col-md-4"><label class="form-label req">Name</label>
                <input class="form-control" name="name" maxlength="150" value="<?= e($form["name"]) ?>" required></div>
            <div class="col-md-4"><label class="form-label req">Phone</label>
                <input class="form-control" name="phone" maxlength="20" value="<?= e($form["phone"]) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Email</label>
                <input class="form-control" type="email" name="email" maxlength="150" value="<?= e($form["email"]) ?>"></div>
            <div class="col-12"><label class="form-label req">Address</label>
                <textarea class="form-control" name="address" rows="2" required><?= e($form["address"]) ?></textarea></div>
            <div class="col-12">
                <button class="btn btn-gold" type="submit"><?= $form["id"] ? "Update Customer" : "Save Customer" ?></button>
                <?php if ($form["id"]): ?><a class="btn btn-outline-secondary" href="index.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Customer List (<?= (int)$pg["total"] ?>)</span>
        <form method="get" class="d-flex gap-2">
            <input class="form-control form-control-sm" name="q" placeholder="Search code, name, phone, email" value="<?= e($q) ?>">
            <button class="btn btn-sm btn-navy">Search</button>
            <?php if ($q !== ""): ?><a class="btn btn-sm btn-outline-secondary" href="index.php">Clear</a><?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Sites</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (!$customers): ?><tr><td colspan="7" class="text-center text-muted py-4">No customers found.</td></tr><?php endif; ?>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><strong><?= e($c["code"]) ?></strong></td>
                    <td><?= e($c["name"]) ?></td>
                    <td><?= e($c["phone"]) ?></td>
                    <td><?= e($c["email"] ?: "—") ?></td>
                    <td><?= e($c["address"]) ?></td>
                    <td><?= (int)$c["site_count"] ?></td>
                    <?php if ($canManage): ?>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-dark" href="?edit=<?= (int)$c["id"] ?>">Edit</a>
                        <form method="post" class="d-inline" data-confirm="Delete this customer?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c["id"] ?>">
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
