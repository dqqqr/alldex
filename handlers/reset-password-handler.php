<?php

// Save the new password if the reset token is valid, not expired and not used yet.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /forgot-password.php");
    exit;
}

if(isset($_SESSION["user"])){
    header("Location: /dashboard.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /forgot-password.php");
    exit;
}

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$token = (string) ($_POST["token"] ?? "");
$password = (string) ($_POST["password"] ?? "");
$confirmPassword = (string) ($_POST["confirm_password"] ?? "");

if(!preg_match("/^[a-f0-9]{64}$/", $token)){
    $_SESSION["error"] = "The reset link is invalid or has expired.";
    header("Location: /forgot-password.php");
    exit;
}

if(strlen($password) < 8 || !preg_match("/[A-Z]/", $password) || !preg_match("/[a-z]/", $password) || !preg_match("/[0-9]/", $password)){
    $_SESSION["error"] = "Password must be 8-72 characters and contain at least 1 uppercase, 1 lowercase and 1 number.";
    header("Location: /reset-password.php?token=" . $token);
    exit;
}

if($password !== $confirmPassword){
    $_SESSION["error"] = "Confirm password must be the same as password.";
    header("Location: /reset-password.php?token=" . $token);
    exit;
}

$tokenHash = hash("sha256", $token);

$stmt = mysqli_prepare($conn, "SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()");
mysqli_stmt_bind_param($stmt, "s", $tokenHash);
mysqli_stmt_execute($stmt);
$reset = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$reset){
    $_SESSION["error"] = "The reset link is invalid or has expired.";
    header("Location: /forgot-password.php");
    exit;
}

// Mark the token as used first, so it cannot be used twice
$stmt = mysqli_prepare($conn, "UPDATE password_resets SET used_at = NOW() WHERE id = ? AND used_at IS NULL");
mysqli_stmt_bind_param($stmt, "i", $reset["id"]);
mysqli_stmt_execute($stmt);

if(mysqli_stmt_affected_rows($stmt) !== 1){
    $_SESSION["error"] = "The reset link is invalid or has expired.";
    header("Location: /forgot-password.php");
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

$stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, failed_login_attempts = 0, locked_until = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $hashedPassword, $reset["user_id"]);
mysqli_stmt_execute($stmt);

$_SESSION["success"] = "Your password has been changed. Please sign in with your new password.";
header("Location: /login.php");
exit;
