<?php

// Transfer money. Checks: amount, PIN (3 wrong = blocked 15 minutes), account owner, balance. Uses a DB transaction + FOR UPDATE so the same balance cannot be spent twice.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /customer/transfer.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "customer"){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /customer/transfer.php");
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

$fromAccountId = (int) ($_POST["from_account_id"] ?? 0);
$toAccountNumber = trim((string) ($_POST["to_account_number"] ?? ""));
$amount = trim((string) ($_POST["amount"] ?? ""));
$description = trim((string) ($_POST["description"] ?? ""));
$pin = (string) ($_POST["pin"] ?? "");
$ip = $_SERVER["REMOTE_ADDR"];

$_SESSION["old"] = ["from_account_id" => $fromAccountId, "to_account_number" => $toAccountNumber, "amount" => $amount, "description" => $description];

if(!preg_match("/^[0-9]{10}$/", $toAccountNumber)){
    $_SESSION["error"] = "Destination account number must be 10 digits.";
    header("Location: /customer/transfer.php");
    exit;
}

// Digits only: no minus, no decimal, no 1e9
if(!preg_match("/^[1-9][0-9]{0,11}$/", $amount) || $amount < 10000 || $amount > 50000000){
    $_SESSION["error"] = "Amount must be a whole number between Rp 10.000 and Rp 50.000.000.";
    header("Location: /customer/transfer.php");
    exit;
}

if(mb_strlen($description) > 100){
    $_SESSION["error"] = "Note must be at most 100 characters.";
    header("Location: /customer/transfer.php");
    exit;
}

// ---- PIN check ----
$stmt = mysqli_prepare($conn, "SELECT pin_hash, failed_pin_attempts, (pin_locked_until IS NOT NULL AND pin_locked_until > NOW()) AS is_locked FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$pinRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if($pinRow["is_locked"]){
    $_SESSION["error"] = "Your PIN is temporarily blocked. Please try again later.";
    header("Location: /customer/transfer.php");
    exit;
}

if(!password_verify($pin, (string) $pinRow["pin_hash"])){
    $attempts = $pinRow["failed_pin_attempts"] + 1;

    if($attempts >= 3){
        $stmt = mysqli_prepare($conn, "UPDATE users SET failed_pin_attempts = 0, pin_locked_until = NOW() + INTERVAL 15 MINUTE WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user["id"]);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'pin_locked', 'PIN blocked after 3 wrong attempts', ?)");
        mysqli_stmt_bind_param($stmt, "is", $user["id"], $ip);
        mysqli_stmt_execute($stmt);

        $_SESSION["error"] = "Wrong PIN 3 times. Transfers are blocked for 15 minutes.";
        header("Location: /customer/transfer.php");
        exit;
    }

    $stmt = mysqli_prepare($conn, "UPDATE users SET failed_pin_attempts = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $attempts, $user["id"]);
    mysqli_stmt_execute($stmt);

    $_SESSION["error"] = "Wrong transaction PIN. " . (3 - $attempts) . " attempt(s) left.";
    header("Location: /customer/transfer.php");
    exit;
}

$stmt = mysqli_prepare($conn, "UPDATE users SET failed_pin_attempts = 0 WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);

// ---- Money movement ----
mysqli_begin_transaction($conn);

// Lock the source account. "user_id = ?" makes sure it belongs to the logged in customer.
$stmt = mysqli_prepare($conn, "SELECT a.id, a.account_number, a.status, p.min_balance FROM accounts a JOIN products p ON p.id = a.product_id WHERE a.id = ? AND a.user_id = ? FOR UPDATE");
mysqli_stmt_bind_param($stmt, "ii", $fromAccountId, $user["id"]);
mysqli_stmt_execute($stmt);
$source = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$source){
    mysqli_rollback($conn);

    $details = "Tried to transfer from account ID " . $fromAccountId;
    $stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'idor_blocked', ?, ?)");
    mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
    mysqli_stmt_execute($stmt);

    $_SESSION["error"] = "Source account was not found.";
    header("Location: /customer/transfer.php");
    exit;
}

if($source["status"] !== "active"){
    mysqli_rollback($conn);
    $_SESSION["error"] = "Your source account is not active.";
    header("Location: /customer/transfer.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT a.id, a.account_number, a.status, u.full_name, u.status AS owner_status FROM accounts a JOIN users u ON u.id = a.user_id WHERE a.account_number = ? FOR UPDATE");
mysqli_stmt_bind_param($stmt, "s", $toAccountNumber);
mysqli_stmt_execute($stmt);
$target = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$target){
    mysqli_rollback($conn);
    $_SESSION["error"] = "Destination account was not found.";
    header("Location: /customer/transfer.php");
    exit;
}

if((int) $target["id"] === (int) $source["id"]){
    mysqli_rollback($conn);
    $_SESSION["error"] = "Source and destination account cannot be the same.";
    header("Location: /customer/transfer.php");
    exit;
}

if($target["status"] !== "active" || $target["owner_status"] !== "active"){
    mysqli_rollback($conn);
    $_SESSION["error"] = "Destination account cannot receive transfers.";
    header("Location: /customer/transfer.php");
    exit;
}

// Daily limit Rp 100.000.000 per account
$stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(amount), 0) AS total FROM transactions WHERE from_account_id = ? AND type = 'transfer' AND created_at >= CURDATE()");
mysqli_stmt_bind_param($stmt, "i", $source["id"]);
mysqli_stmt_execute($stmt);
$todayTotal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))["total"];

if($todayTotal + $amount > 100000000){
    mysqli_rollback($conn);
    $_SESSION["error"] = "This transfer exceeds your daily limit of Rp 100.000.000.";
    header("Location: /customer/transfer.php");
    exit;
}

// The balance check is inside the UPDATE: if the balance is not enough, no row is changed
$stmt = mysqli_prepare($conn, "UPDATE accounts SET balance = balance - ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND balance - ? >= ?");
mysqli_stmt_bind_param($stmt, "siss", $amount, $source["id"], $amount, $source["min_balance"]);
mysqli_stmt_execute($stmt);

if(mysqli_stmt_affected_rows($stmt) !== 1){
    mysqli_rollback($conn);
    $_SESSION["error"] = "Insufficient balance. Your balance must stay above the minimum balance of Rp " . number_format($source["min_balance"], 0, ",", ".") . ".";
    header("Location: /customer/transfer.php");
    exit;
}

$stmt = mysqli_prepare($conn, "UPDATE accounts SET balance = balance + ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $amount, $target["id"]);
mysqli_stmt_execute($stmt);

$reference = "TRX" . date("ymd") . strtoupper(bin2hex(random_bytes(4)));

$stmt = mysqli_prepare($conn, "INSERT INTO transactions (reference_no, type, from_account_id, to_account_id, amount, description, performed_by) VALUES (?, 'transfer', ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "siissi", $reference, $source["id"], $target["id"], $amount, $description, $user["id"]);
mysqli_stmt_execute($stmt);

mysqli_commit($conn);

$details = $reference . " Rp " . number_format($amount, 0, ",", ".") . " from " . $source["account_number"] . " to " . $target["account_number"];
$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'transfer', ?, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
mysqli_stmt_execute($stmt);

unset($_SESSION["old"]);
$_SESSION["success"] = "Transfer of Rp " . number_format($amount, 0, ",", ".") . " to " . $target["full_name"] . " (" . $target["account_number"] . ") succeeded. Reference: " . $reference;
header("Location: /customer/transfer.php");
exit;
