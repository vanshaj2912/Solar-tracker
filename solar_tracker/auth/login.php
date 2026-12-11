<?php
define("PUBLIC_PAGE", true);
require_once __DIR__ . "/../includes/bootstrap.php";

if (!empty($_SESSION["user"]["id"])) {
    redirect("dashboard.php");
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = post("email");
    $password = $_POST["password"] ?? "";
    $password = is_string($password) ? $password : "";

    // Simple brute-force slow-down: max 5 failed attempts per 5 minutes per session.
    $_SESSION["fails"] = array_filter($_SESSION["fails"] ?? [], fn($t) => $t > time() - 300);

    if (count($_SESSION["fails"]) >= 5) {
        $error = "Too many failed attempts. Please wait 5 minutes.";
    } elseif ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $st = $conn->prepare("SELECT id, name, email, password_hash, role, active FROM users WHERE email = ? LIMIT 1");
        $st->execute([$email]);
        $user = $st->fetch();

        if ($user && (int)$user["active"] === 1 && in_array($user["role"], ROLES, true)
            && password_verify($password, $user["password_hash"])) {
            session_regenerate_id(true);
            $_SESSION["fails"] = [];
            $_SESSION["user"] = [
                "id" => (int)$user["id"], "name" => $user["name"],
                "email" => $user["email"], "role" => $user["role"],
            ];
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            $_SESSION["last_seen"] = time();
            redirect("dashboard.php");
        }
        $_SESSION["fails"][] = time();
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | <?= e(APP_NAME) ?></title>
    <link href="<?= e(vendor_asset("bootstrap/bootstrap.min.css", "https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css")) ?>" rel="stylesheet">
    <link href="<?= e(vendor_asset("bootstrap-icons/bootstrap-icons.css", "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css")) ?>" rel="stylesheet">
    <link href="<?= e(url("assets/css/style.css")) ?>" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <span class="logo"><i class="bi bi-brightness-high-fill"></i></span>
        <h1><?= e(APP_NAME) ?></h1>
        <div class="tag">Installation &middot; Warranty &middot; Service</div>
        <?= render_flash() ?>
        <?php if ($error !== ""): ?>
            <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" type="email" id="email" name="email" value="<?= e($_POST["email"] ?? "") ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>
            <button class="btn btn-navy w-100 py-2" type="submit">Login</button>
        </form>
    </div>
</div>
</body>
</html>
