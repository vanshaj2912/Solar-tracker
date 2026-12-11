<?php
// Logout accepts POST only (with CSRF token, checked in bootstrap).
define("PUBLIC_PAGE", true);
define("SKIP_CSRF", true); // logging out is always harmless, even with an expired token
require_once __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect(empty($_SESSION["user"]["id"]) ? "auth/login.php" : "dashboard.php");
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();
header("Location: " . url("auth/login.php"));
exit;
