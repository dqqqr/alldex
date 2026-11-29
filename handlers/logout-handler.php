<?php

// Log the user out (POST + CSRF token, so other websites cannot log the user out).

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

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

// Same options as every other page, so the new session cookie is also HttpOnly + SameSite
session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);
$_SESSION["success"] = "You have been logged out.";

header("Location: /login.php");
exit;
