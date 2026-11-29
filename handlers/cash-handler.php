<?php

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

$_POST = array_map(fn($value) => is_string($value) ? $value : "", $_POST);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /teller/cash.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "teller"){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /teller/cash.php");
    exit;
}

$user = $_SESSION["user"];

try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$type = (string) ($_POST["type"] ?? "");
$accountNumber = trim((string) ($_POST["account_number"] ?? ""));
$amount = trim((string) ($_POST["amount"] ?? ""));
$description = trim((string) ($_POST["description"] ?? ""));

$_SESSION["old"] = ["type" => $type, "account_number" => $accountNumber, "amount" => $amount, "description" => $description];

if(!in_array($type, ["deposit", "withdrawal"], true)){
    $_SESSION["error"] = "Please choose deposit or withdrawal.";
    header("Location: /teller/cash.php");
    exit;
}

if(!preg_match("/^[0-9]{10}$/", $accountNumber)){
    $_SESSION["error"] = "Account number must be 10 digits.";
    header("Location: /teller/cash.php");
    exit;
}

if(!preg_match("/^[1-9][0-9]{0,11}$/", $amount) || $amount > 100000000){
    $_SESSION["error"] = "Amount must be a whole number between Rp 1 and Rp 100.000.000.";
    header("Location: /teller/cash.php");
    exit;
}

if(mb_strlen($description) > 100){
    $_SESSION["error"] = "Note must be at most 100 characters.";
    header("Location: /teller/cash.php");
    exit;
}

if($description === ""){
    $description = $type === "deposit" ? "Cash deposit at teller" : "Cash withdrawal at teller";
}

mysqli_begin_transaction($conn);

$stmt = mysqli_prepare($conn, "SELECT a.id, a.status, a.balance, u.full_name FROM accounts a JOIN users u ON u.id = a.user_id WHERE a.account_number = ? FOR UPDATE");
mysqli_stmt_bind_param($stmt, "s", $accountNumber);
mysqli_stmt_execute($stmt);
$account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$account || $account["status"] !== "active"){
    mysqli_rollback($conn);
    $_SESSION["error"] = "Account was not found or is not active.";
    header("Location: /teller/cash.php");
    exit;
}

$reference = "TRX" . date("ymd") . strtoupper(bin2hex(random_bytes(4)));

if($type === "deposit"){
    $stmt = mysqli_prepare($conn, "UPDATE accounts SET balance = balance + ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $amount, $account["id"]);
    mysqli_stmt_execute($stmt);

    $stmt = mysqli_prepare($conn, "INSERT INTO transactions (reference_no, type, to_account_id, amount, description, performed_by) VALUES (?, 'deposit', ?, ?, ?, ?)");
} else {
    $stmt = mysqli_prepare($conn, "UPDATE accounts SET balance = balance - ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND balance >= ?");
    mysqli_stmt_bind_param($stmt, "sis", $amount, $account["id"], $amount);
    mysqli_stmt_execute($stmt);

    if(mysqli_stmt_affected_rows($stmt) !== 1){
        mysqli_rollback($conn);
        $_SESSION["error"] = "Insufficient balance. Current balance is Rp " . number_format($account["balance"], 0, ",", ".") . ".";
        header("Location: /teller/cash.php");
        exit;
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO transactions (reference_no, type, from_account_id, amount, description, performed_by) VALUES (?, 'withdrawal', ?, ?, ?, ?)");
}

mysqli_stmt_bind_param($stmt, "sissi", $reference, $account["id"], $amount, $description, $user["id"]);
mysqli_stmt_execute($stmt);

mysqli_commit($conn);

$details = $reference . " " . $type . " Rp " . number_format($amount, 0, ",", ".") . " account " . $accountNumber;
$ip = $_SERVER["REMOTE_ADDR"];
$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'cash_transaction', ?, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
mysqli_stmt_execute($stmt);

unset($_SESSION["old"]);
$_SESSION["success"] = ($type === "deposit" ? "Cash Deposit" : "Cash Withdrawal") . " of Rp " . number_format($amount, 0, ",", ".") . " for " . $account["full_name"] . " (" . $accountNumber . ") succeeded. Reference: " . $reference;
header("Location: /teller/cash.php");
exit;
