<?php

// Send a password reset link. The same message is shown whether the e-mail exists or not.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /forgot-password.php");
    exit;
}

if(isset($_SESSION["user"])){
    header("Location: /dashboard.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /forgot-password.php");
    exit;
}

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

require __DIR__ . "/../libs/PHPMailer/Exception.php";
require __DIR__ . "/../libs/PHPMailer/PHPMailer.php";
require __DIR__ . "/../libs/PHPMailer/SMTP.php";

$email = strtolower(trim((string) ($_POST["email"] ?? "")));
$message = "If the e-mail is registered, a password reset link has been sent. Please check your inbox.";

if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    $_SESSION["error"] = "Please enter a valid e-mail address.";
    header("Location: /forgot-password.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, full_name FROM users WHERE email_address = ? AND status = 'active'");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$user){
    $_SESSION["success"] = $message;
    header("Location: /login.php");
    exit;
}

// Max 1 reset e-mail per minute for the same user
$stmt = mysqli_prepare($conn, "SELECT id FROM password_resets WHERE user_id = ? AND created_at > NOW() - INTERVAL 60 SECOND");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);

if(mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0){
    $_SESSION["success"] = $message;
    header("Location: /login.php");
    exit;
}

// Old links stop working when a new one is requested
$stmt = mysqli_prepare($conn, "UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);

// The token goes to the e-mail, only its hash goes to the database. Valid for 30 minutes.
$token = bin2hex(random_bytes(32));
$tokenHash = hash("sha256", $token);
$ip = $_SERVER["REMOTE_ADDR"];

$stmt = mysqli_prepare($conn, "INSERT INTO password_resets (user_id, token_hash, expires_at, request_ip) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE, ?)");
mysqli_stmt_bind_param($stmt, "iss", $user["id"], $tokenHash, $ip);
mysqli_stmt_execute($stmt);

// Fixed base URL, never built from the Host header
$link = "http://localhost:8000/reset-password.php?token=" . $token;

$body = "<p>Hello " . htmlspecialchars($user["full_name"]) . ",</p>"
    . "<p>Click the link below to reset your Alldex password. The link is valid for 30 minutes and can only be used once.</p>"
    . "<p><a href=\"" . $link . "\" style=\"display:inline-block;padding:10px 16px;background:#fbae17;color:#333333;border-radius:8px;text-decoration:none\">Reset Password</a></p>"
    . "<p>If you did not ask for this, ignore this e-mail.</p>";

// false = save the e-mail in storage/mail-outbox (for demo). true = send with Gmail SMTP.
$sendRealEmail = false;

if(!$sendRealEmail){
    $fileName = date("Ymd-His") . "-" . bin2hex(random_bytes(4)) . ".html";
    file_put_contents(__DIR__ . "/../storage/mail-outbox/" . $fileName, "<p>To: " . htmlspecialchars($email) . "</p><hr>" . $body);
} else {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = "smtp.gmail.com";
        $mail->SMTPAuth = true;
        $mail->Username = "your-email@gmail.com";
        $mail->Password = "your-app-password";
        $mail->SMTPSecure = "tls";
        $mail->Port = 587;
        $mail->setFrom("your-email@gmail.com", "Alldex");
        $mail->addAddress($email, $user["full_name"]);
        $mail->isHTML(true);
        $mail->Subject = "Alldex - Reset Your Password";
        $mail->Body = $body;
        $mail->send();
    } catch (Exception $ex){
        error_log("Mail error: " . $mail->ErrorInfo);
    }
}

$_SESSION["success"] = $message;
header("Location: /login.php");
exit;
