<?php

// Close an account (soft delete). The balance must be 0 first.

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

$stmt = mysqli_prepare($conn, "SELECT id, account_number, balance, status FROM accounts WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$account || $account["status"] === "closed"){
    $_SESSION["error"] = "Account was not found or is already closed.";
    header("Location: /teller/accounts.php");
    exit;
}

if($account["balance"] != 0){
    $_SESSION["error"] = "Account " . $account["account_number"] . " still has Rp " . number_format($account["balance"], 0, ",", ".") . ". Withdraw the balance first.";
    header("Location: /teller/accounts.php");
    exit;
}

// "balance = 0" again in the UPDATE, in case money came in a moment ago
$stmt = mysqli_prepare($conn, "UPDATE accounts SET status = 'closed', closed_at = NOW(), updated_at = CURRENT_TIMESTAMP WHERE id = ? AND balance = 0");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

// 0 rows changed = money came in or someone else closed it first
if(mysqli_stmt_affected_rows($stmt) !== 1){
    $_SESSION["error"] = "Account " . $account["account_number"] . " could not be closed. Check that the balance is still Rp 0 and try again.";
    header("Location: /teller/accounts.php");
    exit;
}

$_SESSION["success"] = "Account " . $account["account_number"] . " has been closed.";
header("Location: /teller/accounts.php");
exit;
