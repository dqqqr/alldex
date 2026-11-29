<?php

// Teller opens a new account for an existing customer, with an optional first cash deposit.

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

$customerId = (int) ($_POST["user_id"] ?? 0);
$productId = (int) ($_POST["product_id"] ?? 0);
$initialDeposit = trim((string) ($_POST["initial_deposit"] ?? ""));

$_SESSION["old"] = ["user_id" => $customerId, "product_id" => $productId, "initial_deposit" => $initialDeposit];

$stmt = mysqli_prepare($conn, "SELECT id, full_name FROM users WHERE id = ? AND role = 'customer' AND status = 'active'");
mysqli_stmt_bind_param($stmt, "i", $customerId);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$customer){
    $_SESSION["error"] = "Please choose an active customer.";
    header("Location: /teller/accounts.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM products WHERE id = ? AND is_active = 1");
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0){
    $_SESSION["error"] = "Please choose an active savings product.";
    header("Location: /teller/accounts.php");
    exit;
}

if($initialDeposit !== "" && (!preg_match("/^[1-9][0-9]{0,11}$/", $initialDeposit) || $initialDeposit > 100000000)){
    $_SESSION["error"] = "Initial deposit must be a whole number up to Rp 100.000.000.";
    header("Location: /teller/accounts.php");
    exit;
}

do {
    $accountNumber = "88" . str_pad((string) random_int(0, 99999999), 8, "0", STR_PAD_LEFT);
    $stmt = mysqli_prepare($conn, "SELECT id FROM accounts WHERE account_number = ?");
    mysqli_stmt_bind_param($stmt, "s", $accountNumber);
    mysqli_stmt_execute($stmt);
} while(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0);

$balance = $initialDeposit === "" ? "0" : $initialDeposit;

mysqli_begin_transaction($conn);

$stmt = mysqli_prepare($conn, "INSERT INTO accounts (account_number, user_id, product_id, balance, opened_by) VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "siisi", $accountNumber, $customerId, $productId, $balance, $user["id"]);
mysqli_stmt_execute($stmt);
$accountId = mysqli_insert_id($conn);

if($initialDeposit !== ""){
    $reference = "TRX" . date("ymd") . strtoupper(bin2hex(random_bytes(4)));
    $stmt = mysqli_prepare($conn, "INSERT INTO transactions (reference_no, type, to_account_id, amount, description, performed_by) VALUES (?, 'deposit', ?, ?, 'Initial cash deposit', ?)");
    mysqli_stmt_bind_param($stmt, "sisi", $reference, $accountId, $initialDeposit, $user["id"]);
    mysqli_stmt_execute($stmt);
}

mysqli_commit($conn);

$details = "Account " . $accountNumber . " for " . $customer["full_name"];
$ip = $_SERVER["REMOTE_ADDR"];
$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'account_opened', ?, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
mysqli_stmt_execute($stmt);

unset($_SESSION["old"]);
$_SESSION["success"] = "Account " . $accountNumber . " has been opened for " . $customer["full_name"] . ".";
header("Location: /teller/accounts.php");
exit;
