<?php

// Delete user = soft delete (status inactive), because transactions still refer to the user.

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

if($id === (int) $user["id"]){
    $_SESSION["error"] = "You cannot delete your own account.";
    header("Location: /admin/users.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT u.id, u.full_name, u.email_address, (SELECT COALESCE(SUM(balance), 0) FROM accounts WHERE user_id = u.id AND status <> 'closed') AS balance FROM users u WHERE u.id = ? AND u.status <> 'inactive'");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$target = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$target){
    $_SESSION["error"] = "User was not found.";
    header("Location: /admin/users.php");
    exit;
}

if($target["balance"] > 0){
    $_SESSION["error"] = $target["full_name"] . " still has money in open accounts. Ask a teller to withdraw and close them first.";
    header("Location: /admin/users.php");
    exit;
}

// Change the e-mail so the person can register again later
$deletedEmail = "deleted-" . $id . "-" . bin2hex(random_bytes(4)) . "@deleted.local";

$stmt = mysqli_prepare($conn, "UPDATE users SET status = 'inactive', email_address = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $deletedEmail, $id);
mysqli_stmt_execute($stmt);

$stmt = mysqli_prepare($conn, "UPDATE accounts SET status = 'closed', closed_at = NOW() WHERE user_id = ? AND status <> 'closed'");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

// Pending loans of a deleted user can never be paid out, so reject them instead of leaving them in the teller queue
$stmt = mysqli_prepare($conn, "UPDATE loans SET status = 'rejected', reviewed_by = ?, review_note = 'Customer account was deleted', reviewed_at = NOW(), updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND status = 'pending'");
mysqli_stmt_bind_param($stmt, "ii", $user["id"], $id);
mysqli_stmt_execute($stmt);

$details = $target["email_address"];
$ip = $_SERVER["REMOTE_ADDR"];
$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'user_deleted', ?, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
mysqli_stmt_execute($stmt);

$_SESSION["success"] = $target["full_name"] . " has been deleted.";
header("Location: /admin/users.php");
exit;
