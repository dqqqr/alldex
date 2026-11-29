<?php

// Admin edits a user. Admin cannot edit themselves, and a customer can never become staff.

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

$id = (int) ($_POST["id"] ?? 0);
$name = trim((string) ($_POST["full_name"] ?? ""));
$phone = trim((string) ($_POST["phone_number"] ?? ""));
$status = (string) ($_POST["status"] ?? "");
$role = (string) ($_POST["role"] ?? "");

if($id === (int) $user["id"]){
    $_SESSION["error"] = "You cannot change your own role or status.";
    header("Location: /admin/users.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, email_address, role FROM users WHERE id = ? AND status <> 'inactive'");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$target = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$target){
    $_SESSION["error"] = "User was not found.";
    header("Location: /admin/users.php");
    exit;
}

// Customer role cannot be changed from the form
if($target["role"] === "customer"){
    $role = "customer";
} elseif(!in_array($role, ["teller", "admin"], true)){
    $_SESSION["error"] = "Staff role must be teller or administrator.";
    header("Location: /admin/user-edit.php?id=" . $id);
    exit;
}

if(!preg_match("/^[\p{L} .'-]{3,100}$/u", $name)){
    $_SESSION["error"] = "Full name must be 3-100 characters and contain letters only.";
    header("Location: /admin/user-edit.php?id=" . $id);
    exit;
}

if(!preg_match("/^(\+62|62|0)8[0-9]{7,11}$/", $phone)){
    $_SESSION["error"] = "Phone number must be a valid Indonesian mobile number.";
    header("Location: /admin/user-edit.php?id=" . $id);
    exit;
}

if(!in_array($status, ["active", "locked"], true)){
    $_SESSION["error"] = "Please choose a valid status.";
    header("Location: /admin/user-edit.php?id=" . $id);
    exit;
}

$stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, phone_number = ?, role = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ssssi", $name, $phone, $role, $status, $id);
mysqli_stmt_execute($stmt);

// Status active also removes the temporary login lock
if($status === "active"){
    $stmt = mysqli_prepare($conn, "UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
}

$details = $target["email_address"] . " role " . $role . ", status " . $status;
$ip = $_SERVER["REMOTE_ADDR"];
$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'user_updated', ?, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
mysqli_stmt_execute($stmt);

$_SESSION["success"] = "User " . $name . " has been updated.";
header("Location: /admin/users.php");
exit;
