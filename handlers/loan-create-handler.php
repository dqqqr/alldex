<?php

// Submit a loan application. It stays pending until a teller reviews it.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /customer/loans.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "customer"){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /customer/loans.php");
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

$accountId = (int) ($_POST["account_id"] ?? 0);
$amount = trim((string) ($_POST["amount"] ?? ""));
$tenor = (int) ($_POST["tenor_months"] ?? 0);
$purpose = trim((string) ($_POST["purpose"] ?? ""));

$_SESSION["old"] = ["account_id" => $accountId, "amount" => $amount, "tenor_months" => $tenor, "purpose" => $purpose];

$stmt = mysqli_prepare($conn, "SELECT id FROM accounts WHERE id = ? AND user_id = ? AND status = 'active'");
mysqli_stmt_bind_param($stmt, "ii", $accountId, $user["id"]);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0){
    $_SESSION["error"] = "Please choose one of your active accounts for the disbursement.";
    header("Location: /customer/loans.php");
    exit;
}

if(!preg_match("/^[1-9][0-9]{0,11}$/", $amount) || $amount < 1000000 || $amount > 500000000){
    $_SESSION["error"] = "Loan amount must be a whole number between Rp 1.000.000 and Rp 500.000.000.";
    header("Location: /customer/loans.php");
    exit;
}

if(!in_array($tenor, [6, 12, 24, 36], true)){
    $_SESSION["error"] = "Please choose a valid tenor.";
    header("Location: /customer/loans.php");
    exit;
}

if(mb_strlen($purpose) < 10 || mb_strlen($purpose) > 255){
    $_SESSION["error"] = "Loan purpose must be 10-255 characters.";
    header("Location: /customer/loans.php");
    exit;
}

$stmt = mysqli_prepare($conn, "INSERT INTO loans (user_id, account_id, amount, tenor_months, purpose) VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iisis", $user["id"], $accountId, $amount, $tenor, $purpose);
mysqli_stmt_execute($stmt);

unset($_SESSION["old"]);
$_SESSION["success"] = "Your loan application has been submitted and will be reviewed by our teller.";
header("Location: /customer/loans.php");
exit;
