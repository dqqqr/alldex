<?php

// Teller changes the product or freezes / activates an account. A reason is required.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /teller/accounts.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "teller"){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /teller/accounts.php");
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
$productId = (int) ($_POST["product_id"] ?? 0);
$status = (string) ($_POST["status"] ?? "");
$reason = trim((string) ($_POST["reason"] ?? ""));

// "closed" is not allowed here, closing has its own handler that checks the balance
if(!in_array($status, ["active", "frozen"], true)){
    $_SESSION["error"] = "Please choose a valid status.";
    header("Location: /teller/account-edit.php?id=" . $id);
    exit;
}

if(mb_strlen($reason) < 5 || mb_strlen($reason) > 150){
    $_SESSION["error"] = "Reason must be 5-150 characters.";
    header("Location: /teller/account-edit.php?id=" . $id);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, account_number FROM accounts WHERE id = ? AND status <> 'closed'");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$account){
    $_SESSION["error"] = "Account was not found or is already closed.";
    header("Location: /teller/accounts.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0){
    $_SESSION["error"] = "Please choose a valid savings product.";
    header("Location: /teller/account-edit.php?id=" . $id);
    exit;
}

$stmt = mysqli_prepare($conn, "UPDATE accounts SET product_id = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "isi", $productId, $status, $id);
mysqli_stmt_execute($stmt);

$details = "Account " . $account["account_number"] . " set to " . $status . ". Reason: " . $reason;
$ip = $_SERVER["REMOTE_ADDR"];
$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'account_updated', ?, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
mysqli_stmt_execute($stmt);

$_SESSION["success"] = "Account " . $account["account_number"] . " has been updated.";
header("Location: /teller/accounts.php");
exit;
