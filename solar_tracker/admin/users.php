<?php
require_once __DIR__ . "/../includes/bootstrap.php";
require_perm("users.manage");

$me = current_user();
$errors = [];
$form = ["id" => 0, "name" => "", "email" => "", "role" => "Technician", "active" => 1];

function active_admin_count(PDO $conn): int
{
    return (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='Admin' AND active=1")->fetchColumn();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = post("action");

    if ($action === "save") {
        $id = (int)post("id");
        $form = ["id" => $id, "name" => post("name"), "email" => post("email"), "role" => post("role"),
                 "active" => post("active") === "1" ? 1 : 0];
        $pw = $_POST["password"] ?? "";
        $pw = is_string($pw) ? $pw : "";

        if ($form["name"] === "" || mb_strlen($form["name"]) > 100) { $errors[] = "Name is required (max 100 characters)."; }
        if (!filter_var($form["email"], FILTER_VALIDATE_EMAIL) || mb_strlen($form["email"]) > 150) { $errors[] = "Enter a valid email address."; }
        if (!in_array($form["role"], ROLES, true)) { $errors[] = "Select a valid role."; }
        if ($id === 0 && strlen($pw) < 8) { $errors[] = "Password must be at least 8 characters."; }
        if ($id > 0 && $pw !== "" && strlen($pw) < 8) { $errors[] = "New password must be at least 8 characters (or leave blank)."; }

        $existing = null;
        if ($id > 0) {
            $s = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $s->execute([$id]);
            $existing = $s->fetch();
            if (!$existing) {
                $errors[] = "User not found.";
            } else {
                // Guard rails: never lock everybody out.
                if ($id === $me["id"] && ($form["role"] !== "Admin" || !$form["active"])) {
                    $errors[] = "You cannot remove your own Admin role or deactivate yourself.";
                }
                if ($existing["role"] === "Admin" && (int)$existing["active"] === 1
                    && ($form["role"] !== "Admin" || !$form["active"]) && active_admin_count($conn) <= 1) {
                    $errors[] = "At least one active Admin must remain.";
                }
            }
        }

        if (!$errors) {
            try {
                if ($id > 0) {
                    if ($pw !== "") {
                        $conn->prepare("UPDATE users SET name=?, email=?, role=?, active=?, password_hash=? WHERE id=?")
                             ->execute([$form["name"], $form["email"], $form["role"], $form["active"], password_hash($pw, PASSWORD_DEFAULT), $id]);
                    } else {
                        $conn->prepare("UPDATE users SET name=?, email=?, role=?, active=? WHERE id=?")
                             ->execute([$form["name"], $form["email"], $form["role"], $form["active"], $id]);
                    }
                    flash("success", "User updated.");
                } else {
                    $conn->prepare("INSERT INTO users (name, email, password_hash, role, active) VALUES (?,?,?,?,?)")
                         ->execute([$form["name"], $form["email"], password_hash($pw, PASSWORD_DEFAULT), $form["role"], $form["active"]]);
                    flash("success", "User created.");
                }
                redirect("admin/users.php");
            } catch (PDOException $ex) {
                $errors[] = is_duplicate_error($ex) ? "That email address is already used by another user." : "Could not save the user.";
            }
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && (int)get("edit") > 0) {
    $s = $conn->prepare("SELECT id, name, email, role, active FROM users WHERE id = ?");
    $s->execute([(int)get("edit")]);
    if ($row = $s->fetch()) {
        $form = ["id" => (int)$row["id"], "name" => $row["name"], "email" => $row["email"], "role" => $row["role"], "active" => (int)$row["active"]];
    }
}

$users = $conn->query("SELECT id, name, email, role, active, created_at FROM users ORDER BY id")->fetchAll();

$pageTitle = "User Management";
$activeMenu = "users";
include __DIR__ . "/../includes/header.php";
?>
<div class="card mb-4">
    <div class="card-header"><?= $form["id"] ? "Edit User" : "Add User" ?></div>
    <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" class="row g-3" autocomplete="off">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$form["id"] ?>">
            <div class="col-md-3"><label class="form-label req">Name</label><input class="form-control" name="name" maxlength="100" value="<?= e($form["name"]) ?>" required></div>
            <div class="col-md-3"><label class="form-label req">Email</label><input class="form-control" type="email" name="email" maxlength="150" value="<?= e($form["email"]) ?>" required></div>
            <div class="col-md-2"><label class="form-label req">Role</label>
                <select class="form-select" name="role"><?php foreach (ROLES as $r): ?><option <?= $form["role"] === $r ? "selected" : "" ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><label class="form-label<?= $form["id"] ? "" : " req" ?>"><?= $form["id"] ? "New password" : "Password" ?></label>
                <input class="form-control" type="password" name="password" minlength="8" autocomplete="new-password" <?= $form["id"] ? "" : "required" ?>
                       placeholder="<?= $form["id"] ? "Leave blank to keep" : "Min 8 characters" ?>"></div>
            <div class="col-md-2"><label class="form-label">Status</label>
                <select class="form-select" name="active"><option value="1" <?= $form["active"] ? "selected" : "" ?>>Active</option><option value="0" <?= !$form["active"] ? "selected" : "" ?>>Inactive</option></select></div>
            <div class="col-12"><button class="btn btn-gold"><?= $form["id"] ? "Update User" : "Create User" ?></button>
                <?php if ($form["id"]): ?><a class="btn btn-outline-secondary" href="users.php">Cancel</a><?php endif; ?></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header">All Users (<?= count($users) ?>)</div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th></th></tr></thead>
        <tbody><?php foreach ($users as $u): ?>
            <tr><td><?= e($u["name"]) ?></td><td><?= e($u["email"]) ?></td><td><span class="badge badge-gold"><?= e($u["role"]) ?></span></td>
                <td><?= (int)$u["active"] ? badge("Active", "success") : badge("Inactive", "secondary") ?></td>
                <td><?= fmt_date($u["created_at"]) ?></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-dark" href="?edit=<?= (int)$u["id"] ?>">Edit</a></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</div>
<?php include __DIR__ . "/../includes/footer.php"; ?>
