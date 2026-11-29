<?php

// Delete a beneficiary that belongs to the logged in customer.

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

$id = (int) ($_POST["id"] ?? 0);

$stmt = mysqli_prepare($conn, "DELETE FROM beneficiaries WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $user["id"]);
mysqli_stmt_execute($stmt);

if(mysqli_stmt_affected_rows($stmt) !== 1){
    $_SESSION["error"] = "Beneficiary was not found.";
    header("Location: /customer/beneficiaries.php");
    exit;
}

$_SESSION["success"] = "Beneficiary has been deleted.";
header("Location: /customer/beneficiaries.php");
exit;
