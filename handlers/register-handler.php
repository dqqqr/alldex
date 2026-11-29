<?php

// Register a new customer and open the first savings account.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /register.php");
    exit;
}

if(isset($_SESSION["user"])){
    header("Location: /dashboard.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /register.php");
    exit;
}

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$name = trim((string) ($_POST["full_name"] ?? ""));
$email = strtolower(trim((string) ($_POST["email"] ?? "")));
$phone = trim((string) ($_POST["phone_number"] ?? ""));
$productId = (int) ($_POST["product_id"] ?? 0);
$password = (string) ($_POST["password"] ?? "");
$confirmPassword = (string) ($_POST["confirm_password"] ?? "");
$pin = (string) ($_POST["pin"] ?? "");
$confirmPin = (string) ($_POST["confirm_pin"] ?? "");

$_SESSION["old"] = ["full_name" => $name, "email" => $email, "phone_number" => $phone, "product_id" => $productId];

if(!preg_match("/^[\p{L} .'-]{3,100}$/u", $name)){
    $_SESSION["error"] = "Full name must be 3-100 characters and contain letters only.";
    header("Location: /register.php");
    exit;
}

if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    $_SESSION["error"] = "Please enter a valid e-mail address.";
    header("Location: /register.php");
    exit;
}

if(!preg_match("/^(\+62|62|0)8[0-9]{7,11}$/", $phone)){
    $_SESSION["error"] = "Phone number must be a valid Indonesian mobile number, e.g. 081234567890.";
    header("Location: /register.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM products WHERE id = ? AND is_active = 1");
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0){
    $_SESSION["error"] = "Please choose a valid savings product.";
    header("Location: /register.php");
    exit;
}

if(strlen($password) < 8 || !preg_match("/[A-Z]/", $password) || !preg_match("/[a-z]/", $password) || !preg_match("/[0-9]/", $password)){
    $_SESSION["error"] = "Password must be 8-72 characters and contain at least 1 uppercase, 1 lowercase and 1 number.";
    header("Location: /register.php");
    exit;
}

if($password !== $confirmPassword){
    $_SESSION["error"] = "Confirm password must be the same as password.";
    header("Location: /register.php");
    exit;
}

if(!preg_match("/^[0-9]{6}$/", $pin)){
    $_SESSION["error"] = "Transaction PIN must be exactly 6 digits.";
    header("Location: /register.php");
    exit;
}

// PIN like 111111, 123456 or 654321 is too easy to guess
if(preg_match('/^(\d)\1{5}$/', $pin) || str_contains("0123456789", $pin) || str_contains("9876543210", $pin)){
    $_SESSION["error"] = "Transaction PIN is too easy to guess. Please choose another one.";
    header("Location: /register.php");
    exit;
}

if($pin !== $confirmPin){
    $_SESSION["error"] = "Confirm PIN must be the same as PIN.";
    header("Location: /register.php");
    exit;
}

if(($_POST["agree"] ?? "") !== "1"){
    $_SESSION["error"] = "Please agree to the account terms first.";
    header("Location: /register.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email_address = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
    $_SESSION["error"] = "This e-mail address is already registered.";
    header("Location: /register.php");
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_BCRYPT);
$hashedPin = password_hash($pin, PASSWORD_BCRYPT);

$stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email_address, phone_number, password, pin_hash, role) VALUES (?, ?, ?, ?, ?, 'customer')");
mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $phone, $hashedPassword, $hashedPin);
mysqli_stmt_execute($stmt);
$userId = mysqli_insert_id($conn);

// Random 10-digit account number starting with 88
do {
    $accountNumber = "88" . str_pad((string) random_int(0, 99999999), 8, "0", STR_PAD_LEFT);
    $stmt = mysqli_prepare($conn, "SELECT id FROM accounts WHERE account_number = ?");
    mysqli_stmt_bind_param($stmt, "s", $accountNumber);
    mysqli_stmt_execute($stmt);
} while(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0);

$stmt = mysqli_prepare($conn, "INSERT INTO accounts (account_number, user_id, product_id) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sii", $accountNumber, $userId, $productId);
mysqli_stmt_execute($stmt);

unset($_SESSION["old"]);
$_SESSION["success"] = "Your account has been created. Account number: " . $accountNumber . ". Please sign in.";
header("Location: /login.php");
exit;
