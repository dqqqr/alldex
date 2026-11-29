<?php

// Admin creates a staff account (teller or admin). Customers register by themselves.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /admin/users.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin"){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /admin/users.php");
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

$name = trim((string) ($_POST["full_name"] ?? ""));
$email = strtolower(trim((string) ($_POST["email"] ?? "")));
$phone = trim((string) ($_POST["phone_number"] ?? ""));
$role = (string) ($_POST["role"] ?? "");
$password = (string) ($_POST["password"] ?? "");

$_SESSION["old"] = ["full_name" => $name, "email" => $email, "phone_number" => $phone, "role" => $role];

if(!preg_match("/^[\p{L} .'-]{3,100}$/u", $name)){
    $_SESSION["error"] = "Full name must be 3-100 characters and contain letters only.";
    header("Location: /admin/users.php");
    exit;
}

if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    $_SESSION["error"] = "Please enter a valid e-mail address.";
    header("Location: /admin/users.php");
    exit;
}

if(!preg_match("/^(\+62|62|0)8[0-9]{7,11}$/", $phone)){
    $_SESSION["error"] = "Phone number must be a valid Indonesian mobile number.";
    header("Location: /admin/users.php");
    exit;
}

if(!in_array($role, ["teller", "admin"], true)){
    $_SESSION["error"] = "Role must be teller or administrator.";
    header("Location: /admin/users.php");
    exit;
}

if(strlen($password) < 8 || !preg_match("/[A-Z]/", $password) || !preg_match("/[a-z]/", $password) || !preg_match("/[0-9]/", $password)){
    $_SESSION["error"] = "Password must be 8-72 characters and contain at least 1 uppercase, 1 lowercase and 1 number.";
    header("Location: /admin/users.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email_address = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
    $_SESSION["error"] = "This e-mail address is already registered.";
    header("Location: /admin/users.php");
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

$stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email_address, phone_number, password, role) VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $phone, $hashedPassword, $role);
mysqli_stmt_execute($stmt);

$details = ucfirst($role) . " " . $email;
$ip = $_SERVER["REMOTE_ADDR"];
$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'user_created', ?, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
mysqli_stmt_execute($stmt);

unset($_SESSION["old"]);
$_SESSION["success"] = ucfirst($role) . " account for " . $name . " has been created.";
header("Location: /admin/users.php");
exit;
