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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Forgot Password</title>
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
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Forgot Password</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Enter your registered e-mail and we will send you a reset link</p>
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



        <form class="space-y-4 animate-fade-in" method="POST" action="/handlers/forgot-password-handler.php">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">

            <div>
                <label for="forgot-email" class="form-label">Email Address</label>
                <div class="input-group relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                        <i class="fa-regular fa-envelope text-base"></i>
                    </div>
                    <input type="email" id="forgot-email" name="email" required maxlength="256" class="auth-input" placeholder="name@gmail.com">
                </div>
            </div>

            <button type="submit" class="w-full py-3 px-4 bg-brand-600 hover:bg-brand-700 active:bg-brand-700 text-ink-800 font-semibold rounded-xl shadow-lg shadow-brand-500/25 transition-all duration-200 flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-brand-500/50 cursor-pointer">
                <i class="fa-regular fa-paper-plane"></i>
                <span>Send Reset Link</span>
            </button>

            <p class="text-sm text-slate-600 text-center">
                Remember your password? <a href="/login.php" class="text-brand-800 font-semibold underline">Back to sign in</a>
            </p>
        </form>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>
