<?php

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if(isset($_SESSION["user"])){
    header("Location: /dashboard.php");
    exit;
}

if(empty($_SESSION["csrf_token"])){
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$token = (string) ($_GET["token"] ?? "");
$validToken = false;

// Only the SHA-256 hash of the token is stored in the database
if(preg_match("/^[a-f0-9]{64}$/", $token)){
    $tokenHash = hash("sha256", $token);
    $stmt = mysqli_prepare($conn, "SELECT id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()");
    mysqli_stmt_bind_param($stmt, "s", $tokenHash);
    mysqli_stmt_execute($stmt);
    $validToken = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
}

$formSubtitle = $validToken ? "Choose a strong password you have not used before" : "This reset link cannot be used";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Reset Password</title>
    <link rel="stylesheet" href="/assets/tailwind/tailwind.css">
    <link rel="stylesheet" href="/assets/fontawesome/css/all.min.css">
</head>
<body class="font-sans antialiased bg-gradient-to-br from-brand-50 via-white to-slate-100 min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-x-hidden">

    <div class="absolute -top-40 -left-40 w-80 h-80 bg-brand-500/25 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md glass-card rounded-2xl shadow-2xl shadow-ink-800/10 border border-slate-200 p-6 sm:p-8 relative z-10">

        <div class="text-center mb-8">
            <a href="/index.php" class="inline-flex items-center justify-center w-14 h-14 bg-brand-600 text-ink-800 rounded-xl shadow-lg shadow-brand-500/30 mb-3">
                <i class="fa-solid fa-building-columns text-2xl"></i>
            </a>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Create New Password</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1"><?= $formSubtitle ?></p>
        </div>

        <?php if(isset($_SESSION["error"])): ?>
        <div class="mb-4 p-3.5 rounded-xl text-sm flex items-center space-x-3 bg-rose-50 border border-rose-200" role="alert">
            <i class="fa-solid fa-circle-exclamation text-lg text-rose-500"></i>
            <span class="font-medium text-rose-600"><?= htmlspecialchars($_SESSION["error"]) ?></span>
        </div>
        <?php unset($_SESSION["error"]); endif; ?>

        <?php if(isset($_SESSION["success"])): ?>
        <div class="mb-4 p-3.5 rounded-xl text-sm flex items-center space-x-3 bg-emerald-50 border border-emerald-200" role="status">
            <i class="fa-solid fa-circle-check text-lg text-emerald-500"></i>
            <span class="font-medium text-emerald-700"><?= htmlspecialchars($_SESSION["success"]) ?></span>
        </div>
        <?php unset($_SESSION["success"]); endif; ?>



        <?php if(!$validToken): ?>
        <div class="space-y-4 animate-fade-in">
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-800 flex items-start space-x-3">
                <i class="fa-solid fa-triangle-exclamation text-lg mt-0.5"></i>
                <span>The link is invalid, has already been used, or has expired. Please request a new one.</span>
            </div>
            <a href="/forgot-password.php" class="w-full py-3 px-4 bg-brand-600 hover:bg-brand-700 text-ink-800 font-semibold rounded-xl shadow-lg shadow-brand-500/25 transition-all duration-200 flex items-center justify-center space-x-2">
                <i class="fa-solid fa-rotate"></i>
                <span>Request New Link</span>
            </a>
        </div>
        <?php else: ?>
        <form class="space-y-4 animate-fade-in" method="POST" action="/handlers/reset-password-handler.php">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

            <div>
                <label for="reset-password" class="form-label">New Password</label>
                <div class="input-group relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                        <i class="fa-solid fa-lock text-base"></i>
                    </div>
                    <input type="password" id="reset-password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" class="auth-input" placeholder="Min. 8 characters">
                    <button type="button" data-toggle-password="reset-password" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none" aria-label="Show password">
                        <i class="fa-regular fa-eye text-sm"></i>
                    </button>
                </div>
                <p class="text-xs text-slate-500 mt-1">At least 8 characters with uppercase, lowercase and a number.</p>
            </div>

            <div>
                <label for="reset-confirm-password" class="form-label">Confirm New Password</label>
                <div class="input-group relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                        <i class="fa-solid fa-lock text-base"></i>
                    </div>
                    <input type="password" id="reset-confirm-password" name="confirm_password" required maxlength="72" autocomplete="new-password" class="auth-input" placeholder="Repeat new password">
                </div>
            </div>

            <button type="submit" class="w-full py-3 px-4 bg-brand-600 hover:bg-brand-700 active:bg-brand-700 text-ink-800 font-semibold rounded-xl shadow-lg shadow-brand-500/25 transition-all duration-200 flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-brand-500/50 cursor-pointer">
                <i class="fa-solid fa-check"></i>
                <span>Save New Password</span>
            </button>
        </form>
        <?php endif; ?>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>
