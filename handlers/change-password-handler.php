<?php

// Change password. The current password is required.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /profile.php");
    exit;
}

if(!isset($_SESSION["user"])){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /profile.php");
    exit;
}

$user = $_SESSION["user"];

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$currentPassword = (string) ($_POST["current_password"] ?? "");
$password = (string) ($_POST["password"] ?? "");
$confirmPassword = (string) ($_POST["confirm_password"] ?? "");

$stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!password_verify($currentPassword, $row["password"])){
    $_SESSION["error"] = "Current password is incorrect.";
    header("Location: /profile.php");
    exit;
}

if(strlen($password) < 8 || !preg_match("/[A-Z]/", $password) || !preg_match("/[a-z]/", $password) || !preg_match("/[0-9]/", $password)){
    $_SESSION["error"] = "New password must be 8-72 characters and contain at least 1 uppercase, 1 lowercase and 1 number.";
    header("Location: /profile.php");
    exit;
}

if($password !== $confirmPassword){
    $_SESSION["error"] = "Confirm password must be the same as the new password.";
    header("Location: /profile.php");
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

$stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $hashedPassword, $user["id"]);
mysqli_stmt_execute($stmt);

session_regenerate_id(true);

$_SESSION["success"] = "Your password has been changed.";
header("Location: /profile.php");
exit;
