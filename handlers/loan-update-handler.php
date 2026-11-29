<?php

// Edit a loan application. Only the owner's pending application can be changed.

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

$id = (int) ($_POST["id"] ?? 0);
$accountId = (int) ($_POST["account_id"] ?? 0);
$amount = trim((string) ($_POST["amount"] ?? ""));
$tenor = (int) ($_POST["tenor_months"] ?? 0);
$purpose = trim((string) ($_POST["purpose"] ?? ""));

$stmt = mysqli_prepare($conn, "SELECT id FROM loans WHERE id = ? AND user_id = ? AND status = 'pending'");
mysqli_stmt_bind_param($stmt, "ii", $id, $user["id"]);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0){
    $_SESSION["error"] = "Loan application was not found or has already been reviewed.";
    header("Location: /customer/loans.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM accounts WHERE id = ? AND user_id = ? AND status = 'active'");
mysqli_stmt_bind_param($stmt, "ii", $accountId, $user["id"]);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0){
    $_SESSION["error"] = "Please choose one of your active accounts for the disbursement.";
    header("Location: /customer/loan-edit.php?id=" . $id);
    exit;
}

if(!preg_match("/^[1-9][0-9]{0,11}$/", $amount) || $amount < 1000000 || $amount > 500000000){
    $_SESSION["error"] = "Loan amount must be a whole number between Rp 1.000.000 and Rp 500.000.000.";
    header("Location: /customer/loan-edit.php?id=" . $id);
    exit;
}

if(!in_array($tenor, [6, 12, 24, 36], true)){
    $_SESSION["error"] = "Please choose a valid tenor.";
    header("Location: /customer/loan-edit.php?id=" . $id);
    exit;
}

if(mb_strlen($purpose) < 10 || mb_strlen($purpose) > 255){
    $_SESSION["error"] = "Loan purpose must be 10-255 characters.";
    header("Location: /customer/loan-edit.php?id=" . $id);
    exit;
}

$stmt = mysqli_prepare($conn, "UPDATE loans SET account_id = ?, amount = ?, tenor_months = ?, purpose = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ? AND status = 'pending'");
mysqli_stmt_bind_param($stmt, "isisii", $accountId, $amount, $tenor, $purpose, $id, $user["id"]);
mysqli_stmt_execute($stmt);

// 0 rows changed = the loan was reviewed between the check above and this update
if(mysqli_stmt_affected_rows($stmt) !== 1){
    $_SESSION["error"] = "Loan application was not found or has already been reviewed.";
    header("Location: /customer/loans.php");
    exit;
}

$_SESSION["success"] = "Your loan application has been updated.";
header("Location: /customer/loans.php");
exit;
