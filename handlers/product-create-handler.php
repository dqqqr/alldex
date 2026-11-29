<?php

// Admin adds a savings product.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /admin/products.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin"){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /admin/products.php");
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

$name = trim((string) ($_POST["name"] ?? ""));
$description = trim((string) ($_POST["description"] ?? ""));
$interestRate = trim((string) ($_POST["interest_rate"] ?? ""));
$minBalance = trim((string) ($_POST["min_balance"] ?? ""));
$monthlyFee = trim((string) ($_POST["monthly_fee"] ?? ""));
$isActive = ($_POST["is_active"] ?? "") === "1" ? 1 : 0;

$_SESSION["old"] = ["name" => $name, "description" => $description, "interest_rate" => $interestRate, "min_balance" => $minBalance, "monthly_fee" => $monthlyFee, "is_active" => $isActive];

if(mb_strlen($name) < 3 || mb_strlen($name) > 100){
    $_SESSION["error"] = "Product name must be 3-100 characters.";
    header("Location: /admin/products.php");
    exit;
}

if(mb_strlen($description) < 10 || mb_strlen($description) > 500){
    $_SESSION["error"] = "Description must be 10-500 characters.";
    header("Location: /admin/products.php");
    exit;
}

if(!preg_match("/^[0-9]{1,2}(\.[0-9]{1,2})?$/", $interestRate)){
    $_SESSION["error"] = "Interest rate must be a number between 0 and 99.99 (max 2 decimals).";
    header("Location: /admin/products.php");
    exit;
}

if(!preg_match("/^(0|[1-9][0-9]{0,10})$/", $minBalance) || !preg_match("/^(0|[1-9][0-9]{0,10})$/", $monthlyFee)){
    $_SESSION["error"] = "Minimum balance and monthly fee must be whole numbers (Rupiah).";
    header("Location: /admin/products.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM products WHERE name = ?");
mysqli_stmt_bind_param($stmt, "s", $name);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
    $_SESSION["error"] = "A product with this name already exists.";
    header("Location: /admin/products.php");
    exit;
}

$stmt = mysqli_prepare($conn, "INSERT INTO products (name, description, interest_rate, min_balance, monthly_fee, is_active) VALUES (?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sssssi", $name, $description, $interestRate, $minBalance, $monthlyFee, $isActive);
mysqli_stmt_execute($stmt);

unset($_SESSION["old"]);
$_SESSION["success"] = "Product " . $name . " has been added.";
header("Location: /admin/products.php");
exit;
