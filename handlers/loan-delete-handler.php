<?php

// Cancel (delete) a pending loan application of the logged in customer.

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

$stmt = mysqli_prepare($conn, "DELETE FROM loans WHERE id = ? AND user_id = ? AND status = 'pending'");
mysqli_stmt_bind_param($stmt, "ii", $id, $user["id"]);
mysqli_stmt_execute($stmt);

if(mysqli_stmt_affected_rows($stmt) !== 1){
    $_SESSION["error"] = "Loan application was not found or has already been reviewed.";
    header("Location: /customer/loans.php");
    exit;
}

$_SESSION["success"] = "Your loan application has been cancelled and deleted.";
header("Location: /customer/loans.php");
exit;
