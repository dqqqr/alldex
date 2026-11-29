<?php

// Check e-mail + password, lock the account for 15 minutes after 5 wrong passwords.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /login.php");
    exit;
}

if(isset($_SESSION["user"])){
    header("Location: /dashboard.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /login.php");
    exit;
}

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$email = strtolower(trim((string) ($_POST["email"] ?? "")));
$password = (string) ($_POST["password"] ?? "");
$ip = $_SERVER["REMOTE_ADDR"];

if($email === "" || $password === ""){
    $_SESSION["error"] = "Please fill in your e-mail address and password.";
    $_SESSION["old"] = ["email" => $email];
    header("Location: /login.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT *, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked FROM users WHERE email_address = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Same error message for unknown e-mail and wrong password
if(!$user){
    $details = "Unknown e-mail: " . $email;
    $stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (NULL, 'login_failed', ?, ?)");
    mysqli_stmt_bind_param($stmt, "ss", $details, $ip);
    mysqli_stmt_execute($stmt);

    $_SESSION["error"] = "Invalid e-mail address or password.";
    $_SESSION["old"] = ["email" => $email];
    header("Location: /login.php");
    exit;
}

if($user["is_locked"]){
    $_SESSION["error"] = "Too many failed attempts. Please try again in 15 minutes or reset your password.";
    $_SESSION["old"] = ["email" => $email];
    header("Location: /login.php");
    exit;
}

if(!password_verify($password, $user["password"])){
    $attempts = $user["failed_login_attempts"] + 1;

    if($attempts >= 5){
        $stmt = mysqli_prepare($conn, "UPDATE users SET failed_login_attempts = 0, locked_until = NOW() + INTERVAL 15 MINUTE WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user["id"]);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'login_locked', 'Locked after 5 wrong passwords', ?)");
        mysqli_stmt_bind_param($stmt, "is", $user["id"], $ip);
        mysqli_stmt_execute($stmt);

        $_SESSION["error"] = "Too many failed attempts. Please try again in 15 minutes or reset your password.";
        $_SESSION["old"] = ["email" => $email];
        header("Location: /login.php");
        exit;
    }

    $stmt = mysqli_prepare($conn, "UPDATE users SET failed_login_attempts = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $attempts, $user["id"]);
    mysqli_stmt_execute($stmt);

    $stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'login_failed', 'Wrong password', ?)");
    mysqli_stmt_bind_param($stmt, "is", $user["id"], $ip);
    mysqli_stmt_execute($stmt);

    $_SESSION["error"] = "Invalid e-mail address or password.";
    $_SESSION["old"] = ["email" => $email];
    header("Location: /login.php");
    exit;
}

if($user["status"] !== "active"){
    $_SESSION["error"] = "Your account is not active. Please contact the bank.";
    header("Location: /login.php");
    exit;
}

$stmt = mysqli_prepare($conn, "UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);

$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, ip_address) VALUES (?, 'login_success', ?)");
mysqli_stmt_bind_param($stmt, "is", $user["id"], $ip);
mysqli_stmt_execute($stmt);

// New session ID after login to prevent session fixation
session_regenerate_id(true);
$_SESSION["csrf_token"] = bin2hex(random_bytes(32));

// Password and PIN hash are not needed in the session
unset($user["password"], $user["pin_hash"], $user["is_locked"]);
$_SESSION["user"] = $user;

header("Location: /dashboard.php");
exit;
