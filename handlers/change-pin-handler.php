<?php

// Change transaction PIN (customer only). The account password is required.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /profile.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "customer"){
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
$pin = (string) ($_POST["pin"] ?? "");
$confirmPin = (string) ($_POST["confirm_pin"] ?? "");

$stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!password_verify($currentPassword, $row["password"])){
    $_SESSION["error"] = "Account password is incorrect.";
    header("Location: /profile.php");
    exit;
}

if(!preg_match("/^[0-9]{6}$/", $pin)){
    $_SESSION["error"] = "Transaction PIN must be exactly 6 digits.";
    header("Location: /profile.php");
    exit;
}

if(preg_match('/^(\d)\1{5}$/', $pin) || str_contains("0123456789", $pin) || str_contains("9876543210", $pin)){
    $_SESSION["error"] = "Transaction PIN is too easy to guess. Please choose another one.";
    header("Location: /profile.php");
    exit;
}

if($pin !== $confirmPin){
    $_SESSION["error"] = "Confirm PIN must be the same as the new PIN.";
    header("Location: /profile.php");
    exit;
}

$hashedPin = password_hash($pin, PASSWORD_BCRYPT);

$stmt = mysqli_prepare($conn, "UPDATE users SET pin_hash = ?, failed_pin_attempts = 0, pin_locked_until = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $hashedPin, $user["id"]);
mysqli_stmt_execute($stmt);

$_SESSION["success"] = "Your transaction PIN has been changed.";
header("Location: /profile.php");
exit;
