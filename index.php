<?php

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

// Guest can only see active savings products
$result = mysqli_query($conn, "SELECT name, description, interest_rate, min_balance, monthly_fee FROM products WHERE is_active = 1 ORDER BY id");
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Digital Banking</title>
    <link rel="stylesheet" href="/assets/tailwind/tailwind.css">
    <link rel="stylesheet" href="/assets/fontawesome/css/all.min.css">
</head>
<body class="font-sans antialiased bg-white min-h-screen text-ink-800 relative overflow-x-hidden">

    <div class="absolute -top-40 -left-40 w-96 h-96 bg-brand-500/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute top-96 -right-40 w-96 h-96 bg-brand-100/60 rounded-full blur-3xl pointer-events-none"></div>

    <header class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between">
        <a href="/index.php" class="flex items-center space-x-3">
            <span class="w-10 h-10 bg-brand-600 text-ink-800 rounded-xl flex items-center justify-center shadow-lg shadow-brand-500/30">
                <i class="fa-solid fa-building-columns"></i>
            </span>
            <span class="font-bold text-lg text-ink-800">Alldex</span>
        </a>
        <nav class="flex items-center gap-2 sm:gap-3">
            <?php if(isset($_SESSION["user"])): ?>
            <a href="/dashboard.php" class="btn-primary">
                <i class="fa-solid fa-gauge"></i><span>Dashboard</span>
            </a>
            <?php else: ?>
            <a href="/login.php" class="py-2.5 px-4 text-sm font-semibold text-ink-800 hover:text-brand-800">Sign In</a>
            <a href="/register.php" class="btn-primary">Open Account</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="relative z-10">
        <section class="max-w-6xl mx-auto px-4 sm:px-6 pt-12 pb-20 grid lg:grid-cols-2 gap-12 items-center">
            <div class="animate-fade-in">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-50 border border-brand-100 text-xs font-semibold text-brand-800">
                    <i class="fa-solid fa-shield-halved"></i> Protected with PIN, lockout and audit trail
                </span>
                <h1 class="mt-5 text-4xl sm:text-5xl font-bold tracking-tight leading-tight">Simple, safe banking for everyday life.</h1>
                <p class="mt-5 text-slate-600 text-base sm:text-lg max-w-xl">Check your balance, send money to any Alldex account, keep your recipients in one place and apply for a loan without visiting a branch.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="/register.php" class="py-3 px-5 bg-brand-600 hover:bg-brand-700 text-ink-800 font-semibold rounded-xl shadow-lg shadow-brand-500/25 transition-all">Open an account</a>
                    <a href="#products" class="py-3 px-5 bg-white hover:bg-slate-50 border border-slate-200 text-ink-800 font-semibold rounded-xl transition-all">See savings products</a>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-2xl shadow-ink-800/10 border border-slate-200 p-6 text-slate-800">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Balance</p>
                    <span class="badge bg-emerald-50 text-emerald-700 border-emerald-200">Active</span>
                </div>
                <p class="mt-2 text-3xl font-bold">Rp 15.000.000</p>
                <p class="text-xs text-slate-500 mt-1">Example account view</p>
                <div class="mt-6 space-y-3">
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-arrow-down"></i></span>
                            <div><p class="text-sm font-semibold">Salary</p><p class="text-xs text-slate-500">Incoming transfer</p></div>
                        </div>
                        <p class="text-sm font-semibold text-emerald-600">+ Rp 7.500.000</p>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center"><i class="fa-solid fa-arrow-up"></i></span>
                            <div><p class="text-sm font-semibold">Rent</p><p class="text-xs text-slate-500">Outgoing transfer</p></div>
                        </div>
                        <p class="text-sm font-semibold text-rose-600">- Rp 2.000.000</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-slate-50 border-y border-slate-100 text-slate-800">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 grid sm:grid-cols-3 gap-6">
                <div>
                    <span class="w-11 h-11 rounded-xl bg-brand-50 text-brand-800 flex items-center justify-center"><i class="fa-solid fa-key"></i></span>
                    <h3 class="mt-4 font-bold">PIN for every transfer</h3>
                    <p class="mt-1 text-sm text-slate-600">Your password opens the app, your 6-digit PIN approves the money. Three wrong PINs block transfers for a while.</p>
                </div>
                <div>
                    <span class="w-11 h-11 rounded-xl bg-brand-50 text-brand-800 flex items-center justify-center"><i class="fa-solid fa-clock-rotate-left"></i></span>
                    <h3 class="mt-4 font-bold">Full account history</h3>
                    <p class="mt-1 text-sm text-slate-600">Every transaction gets a reference number and can never be edited or deleted.</p>
                </div>
                <div>
                    <span class="w-11 h-11 rounded-xl bg-brand-50 text-brand-800 flex items-center justify-center"><i class="fa-solid fa-hand-holding-dollar"></i></span>
                    <h3 class="mt-4 font-bold">Online loan application</h3>
                    <p class="mt-1 text-sm text-slate-600">Apply from home, our teller reviews it, and the money goes straight to your account.</p>
                </div>
            </div>
        </section>

        <section id="products" class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
            <h2 class="text-2xl sm:text-3xl font-bold">Savings products</h2>
            <p class="mt-2 text-slate-600">Choose the account that fits you when you register.</p>

            <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach($products as $product): ?>
                <div class="card p-6 text-slate-800">
                    <h3 class="font-bold text-lg"><?= htmlspecialchars($product["name"]) ?></h3>
                    <p class="mt-1 text-sm text-slate-600 min-h-10"><?= htmlspecialchars($product["description"]) ?></p>
                    <dl class="mt-5 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-500">Interest</dt><dd class="font-semibold"><?= htmlspecialchars(number_format((float) $product["interest_rate"], 2)) ?>% p.a.</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Minimum balance</dt><dd class="font-semibold"><?= "Rp " . number_format($product["min_balance"], 0, ",", ".") ?></dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Monthly fee</dt><dd class="font-semibold"><?= "Rp " . number_format($product["monthly_fee"], 0, ",", ".") ?></dd></div>
                    </dl>
                </div>
                <?php endforeach; ?>

                <?php if(count($products) === 0): ?>
                <p class="text-slate-600">No products available at the moment.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="relative z-10 border-t border-slate-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 text-xs text-slate-500 flex flex-col sm:flex-row gap-2 justify-between">
            <span>&copy; <?= date("Y") ?> Alldex. Secure Programming Group Project.</span>
            <span>We will never ask for your password or PIN.</span>
        </div>
    </footer>
</body>
</html>
