<?php
define("PUBLIC_PAGE", true);
require_once __DIR__ . "/includes/bootstrap.php";
redirect(empty($_SESSION["user"]["id"]) ? "auth/login.php" : "dashboard.php");
