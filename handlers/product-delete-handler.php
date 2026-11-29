<?php

// Delete a savings product, only if no account uses it.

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

$id = (int) ($_POST["id"] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT p.name, (SELECT COUNT(*) FROM accounts a WHERE a.product_id = p.id) AS used FROM products p WHERE p.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$product){
    $_SESSION["error"] = "Product was not found.";
    header("Location: /admin/products.php");
    exit;
}

if($product["used"] > 0){
    $_SESSION["error"] = $product["name"] . " is used by " . $product["used"] . " account(s). Edit the product and untick Active instead.";
    header("Location: /admin/products.php");
    exit;
}

$stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$_SESSION["success"] = "Product " . $product["name"] . " has been deleted.";
header("Location: /admin/products.php");
exit;
