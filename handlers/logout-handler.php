<?php

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

$_POST = array_map(fn($value) => is_string($value) ? $value : "", $_POST);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /dashboard.php");
    exit;
}

if(!isset($_SESSION["user"])){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /dashboard.php");
    exit;
}

$user = $_SESSION["user"];


session_unset();
session_destroy();
setcookie(session_name(), "", time() - 3600, "/");

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);
$_SESSION["success"] = "You have been logged out.";

header("Location: /login.php");
exit;
