<?php

// Teller approves or rejects a pending loan. Approve = the money goes to the customer's account.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /teller/loans.php");
    exit;
}

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "teller"){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /teller/loans.php");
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
$decision = (string) ($_POST["decision"] ?? "");
$note = trim((string) ($_POST["review_note"] ?? ""));

if(!in_array($decision, ["approve", "reject"], true)){
    $_SESSION["error"] = "Please choose approve or reject.";
    header("Location: /teller/loans.php");
    exit;
}

if(mb_strlen($note) < 3 || mb_strlen($note) > 255){
    $_SESSION["error"] = "Review note must be 3-255 characters.";
    header("Location: /teller/loans.php");
    exit;
}

mysqli_begin_transaction($conn);

// FOR UPDATE: the same loan can never be approved (and paid) twice
$stmt = mysqli_prepare($conn, "SELECT l.id, l.user_id, l.account_id, l.amount, u.full_name FROM loans l JOIN users u ON u.id = l.user_id WHERE l.id = ? AND l.status = 'pending' FOR UPDATE");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$loan){
    mysqli_rollback($conn);
    $_SESSION["error"] = "Loan application was not found or has already been reviewed.";
    header("Location: /teller/loans.php");
    exit;
}

$newStatus = $decision === "approve" ? "approved" : "rejected";

if($decision === "approve"){
    $stmt = mysqli_prepare($conn, "UPDATE accounts SET balance = balance + ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ? AND status = 'active'");
    mysqli_stmt_bind_param($stmt, "sii", $loan["amount"], $loan["account_id"], $loan["user_id"]);
    mysqli_stmt_execute($stmt);

    if(mysqli_stmt_affected_rows($stmt) !== 1){
        mysqli_rollback($conn);
        $_SESSION["error"] = "The disbursement account is not active. The loan cannot be approved.";
        header("Location: /teller/loans.php");
        exit;
    }

    $reference = "TRX" . date("ymd") . strtoupper(bin2hex(random_bytes(4)));
    $description = "Loan #" . $loan["id"] . " disbursement";
    $stmt = mysqli_prepare($conn, "INSERT INTO transactions (reference_no, type, to_account_id, amount, description, performed_by) VALUES (?, 'loan_disbursement', ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sissi", $reference, $loan["account_id"], $loan["amount"], $description, $user["id"]);
    mysqli_stmt_execute($stmt);
}

$stmt = mysqli_prepare($conn, "UPDATE loans SET status = ?, reviewed_by = ?, review_note = ?, reviewed_at = NOW(), updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "sisi", $newStatus, $user["id"], $note, $loan["id"]);
mysqli_stmt_execute($stmt);

mysqli_commit($conn);

$details = "Loan ID " . $loan["id"] . " " . $newStatus;
$ip = $_SERVER["REMOTE_ADDR"];
$stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'loan_reviewed', ?, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $details, $ip);
mysqli_stmt_execute($stmt);

$_SESSION["success"] = "Loan of Rp " . number_format($loan["amount"], 0, ",", ".") . " for " . $loan["full_name"] . " has been " . $newStatus . ".";
header("Location: /teller/loans.php");
exit;
