<?php

// Update name, phone and address of the logged in user. The user ID comes from the session, not from the form.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /profile.php");
    exit;
}

if(!isset($_SESSION["user"])){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /profile.php");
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

$name = trim((string) ($_POST["full_name"] ?? ""));
$phone = trim((string) ($_POST["phone_number"] ?? ""));
$address = trim((string) ($_POST["address"] ?? ""));

if(!preg_match("/^[\p{L} .'-]{3,100}$/u", $name)){
    $_SESSION["error"] = "Full name must be 3-100 characters and contain letters only.";
    header("Location: /profile.php");
    exit;
}

if(!preg_match("/^(\+62|62|0)8[0-9]{7,11}$/", $phone)){
    $_SESSION["error"] = "Phone number must be a valid Indonesian mobile number, e.g. 081234567890.";
    header("Location: /profile.php");
    exit;
}

if(mb_strlen($address) > 255){
    $_SESSION["error"] = "Address must be at most 255 characters.";
    header("Location: /profile.php");
    exit;
}

$stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, phone_number = ?, address = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "sssi", $name, $phone, $address, $user["id"]);
mysqli_stmt_execute($stmt);

// Keep the session in sync so the page shows the new data
$_SESSION["user"]["full_name"] = $name;
$_SESSION["user"]["phone_number"] = $phone;
$_SESSION["user"]["address"] = $address;

$_SESSION["success"] = "Your profile has been updated.";
header("Location: /profile.php");
exit;
