<?php

// Save a transfer recipient for the logged in customer.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /customer/beneficiaries.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "customer"){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /customer/beneficiaries.php");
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

$accountNumber = trim((string) ($_POST["account_number"] ?? ""));
$nickname = trim((string) ($_POST["nickname"] ?? ""));

$_SESSION["old"] = ["account_number" => $accountNumber, "nickname" => $nickname];

if(!preg_match("/^[0-9]{10}$/", $accountNumber)){
    $_SESSION["error"] = "Account number must be 10 digits.";
    header("Location: /customer/beneficiaries.php");
    exit;
}

if(mb_strlen($nickname) < 2 || mb_strlen($nickname) > 50){
    $_SESSION["error"] = "Nickname must be 2-50 characters.";
    header("Location: /customer/beneficiaries.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT a.id, a.user_id FROM accounts a JOIN users u ON u.id = a.user_id WHERE a.account_number = ? AND a.status = 'active' AND u.status = 'active'");
mysqli_stmt_bind_param($stmt, "s", $accountNumber);
mysqli_stmt_execute($stmt);
$account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$account){
    $_SESSION["error"] = "Account number is not valid or cannot receive transfers.";
    header("Location: /customer/beneficiaries.php");
    exit;
}

if((int) $account["user_id"] === (int) $user["id"]){
    $_SESSION["error"] = "You do not need to save your own account as a beneficiary.";
    header("Location: /customer/beneficiaries.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM beneficiaries WHERE user_id = ? AND account_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $user["id"], $account["id"]);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
    $_SESSION["error"] = "This account is already in your beneficiary list.";
    header("Location: /customer/beneficiaries.php");
    exit;
}

$stmt = mysqli_prepare($conn, "INSERT INTO beneficiaries (user_id, account_id, nickname) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iis", $user["id"], $account["id"], $nickname);
mysqli_stmt_execute($stmt);

unset($_SESSION["old"]);
$_SESSION["success"] = "Beneficiary has been saved.";
header("Location: /customer/beneficiaries.php");
exit;
