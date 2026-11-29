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

$old = $_SESSION["old"] ?? [];
unset($_SESSION["old"]);

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$result = mysqli_query($conn, "SELECT id, name, min_balance FROM products WHERE is_active = 1 ORDER BY id");
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Open Account</title>
    <link rel="stylesheet" href="/assets/tailwind/tailwind.css">
    <link rel="stylesheet" href="/assets/fontawesome/css/all.min.css">
</head>
<body class="font-sans antialiased bg-gradient-to-br from-brand-50 via-white to-slate-100 min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-x-hidden">

    <div class="absolute -top-40 -left-40 w-80 h-80 bg-brand-500/25 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-lg glass-card rounded-2xl shadow-2xl shadow-ink-800/10 border border-slate-200 p-6 sm:p-8 relative z-10">

        <div class="text-center mb-8">
            <a href="/index.php" class="inline-flex items-center justify-center w-14 h-14 bg-brand-600 text-ink-800 rounded-xl shadow-lg shadow-brand-500/30 mb-3">
                <i class="fa-solid fa-building-columns text-2xl"></i>
            </a>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Open Your Account</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Register as a customer and get your first savings account</p>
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



        <form class="space-y-4 animate-fade-in" method="POST" action="/handlers/register-handler.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">

            <div>
                <label for="signup-name" class="form-label">Full Name</label>
                <div class="input-group relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                        <i class="fa-regular fa-user text-base"></i>
                    </div>
                    <input type="text" id="signup-name" name="full_name" value="<?= htmlspecialchars($old["full_name"] ?? "") ?>" required maxlength="100" class="auth-input" placeholder="As written on your ID card">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="signup-email" class="form-label">Email Address</label>
                    <div class="input-group relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                            <i class="fa-regular fa-envelope text-base"></i>
                        </div>
                        <input type="email" id="signup-email" name="email" value="<?= htmlspecialchars($old["email"] ?? "") ?>" required maxlength="256" class="auth-input" placeholder="name@gmail.com">
                    </div>
                </div>

                <div>
                    <label for="signup-phone" class="form-label">Phone Number</label>
                    <div class="input-group relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                            <i class="fa-solid fa-mobile-screen text-base"></i>
                        </div>
                        <input type="tel" id="signup-phone" name="phone_number" value="<?= htmlspecialchars($old["phone_number"] ?? "") ?>" required maxlength="15" class="auth-input" placeholder="081234567890">
                    </div>
                </div>
            </div>

            <div>
                <label for="signup-product" class="form-label">Savings Product</label>
                <select id="signup-product" name="product_id" required class="form-input">
                    <?php foreach($products as $product): ?>
                    <option value="<?= htmlspecialchars($product["id"]) ?>" <?= (int) ($old["product_id"] ?? 0) === (int) $product["id"] ? "selected" : "" ?>>
                        <?= htmlspecialchars($product["name"]) ?> (min. balance <?= "Rp " . number_format($product["min_balance"], 0, ",", ".") ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="signup-password" class="form-label">Password</label>
                    <div class="input-group relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                            <i class="fa-solid fa-lock text-base"></i>
                        </div>
                        <input type="password" id="signup-password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" class="auth-input" placeholder="Min. 8 characters">
                        <button type="button" data-toggle-password="signup-password" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none" aria-label="Show password">
                            <i class="fa-regular fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="signup-confirm-password" class="form-label">Confirm Password</label>
                    <div class="input-group relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                            <i class="fa-solid fa-lock text-base"></i>
                        </div>
                        <input type="password" id="signup-confirm-password" name="confirm_password" required maxlength="72" autocomplete="new-password" class="auth-input" placeholder="Repeat password">
                        <button type="button" data-toggle-password="signup-confirm-password" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none" aria-label="Show password">
                            <i class="fa-regular fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>
            </div>
            <p class="text-xs text-slate-500 -mt-2">Password needs at least 8 characters with uppercase, lowercase and a number.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="signup-pin" class="form-label">Transaction PIN</label>
                    <div class="input-group relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                            <i class="fa-solid fa-key text-base"></i>
                        </div>
                        <input type="password" id="signup-pin" name="pin" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" class="auth-input" placeholder="6 digits">
                    </div>
                </div>

                <div>
                    <label for="signup-confirm-pin" class="form-label">Confirm PIN</label>
                    <div class="input-group relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 transition-colors">
                            <i class="fa-solid fa-key text-base"></i>
                        </div>
                        <input type="password" id="signup-confirm-pin" name="confirm_pin" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" class="auth-input" placeholder="Repeat PIN">
                    </div>
                </div>
            </div>
            <p class="text-xs text-slate-500 -mt-2">The PIN is asked every time you transfer money. Do not use your birth date.</p>

            <label class="flex items-start space-x-2 cursor-pointer pt-1">
                <input type="checkbox" name="agree" value="1" required class="mt-0.5 w-4 h-4 rounded text-brand-800 border-slate-300 focus:ring-brand-500">
                <span class="text-xs text-slate-600">I confirm that the data above is correct and I agree to the account terms and the processing of my personal data (UU PDP No. 27/2022).</span>
            </label>

            <button type="submit" class="w-full py-3 px-4 bg-brand-600 hover:bg-brand-700 active:bg-brand-700 text-ink-800 font-semibold rounded-xl shadow-lg shadow-brand-500/25 transition-all duration-200 flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-brand-500/50 cursor-pointer">
                <i class="fa-solid fa-user-plus"></i>
                <span>Create Account</span>
            </button>

            <p class="text-sm text-slate-600 text-center">
                Already have an account? <a href="/login.php" class="text-brand-800 font-semibold underline">Sign in</a>
            </p>
        </form>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>
