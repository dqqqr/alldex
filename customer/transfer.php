<?php

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if(!isset($_SESSION["user"])){
    header("Location: /login.php");
    exit;
}

$user = $_SESSION["user"];

if($user["role"] !== "customer"){
    $_SESSION["error"] = "You do not have permission to access that page.";
    header("Location: /dashboard.php");
    exit;
}

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$old = $_SESSION["old"] ?? [];
unset($_SESSION["old"]);

$stmt = mysqli_prepare($conn, "SELECT a.id, a.account_number, a.balance, p.name AS product_name FROM accounts a JOIN products p ON p.id = a.product_id WHERE a.user_id = ? AND a.status = 'active' ORDER BY a.id");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$accounts = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$stmt = mysqli_prepare($conn, "SELECT b.nickname, a.account_number, u.full_name FROM beneficiaries b JOIN accounts a ON a.id = b.account_id JOIN users u ON u.id = a.user_id WHERE b.user_id = ? AND a.status = 'active' ORDER BY b.nickname");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$beneficiaries = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$stmt = mysqli_prepare($conn, "SELECT (pin_locked_until IS NOT NULL AND pin_locked_until > NOW()) AS is_locked, pin_locked_until FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$pinStatus = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Transfer</title>
    <link rel="stylesheet" href="/assets/tailwind/tailwind.css">
    <link rel="stylesheet" href="/assets/fontawesome/css/all.min.css">
</head>
<body class="font-sans antialiased bg-slate-100 min-h-screen text-slate-800">

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full lg:translate-x-0 bg-gradient-to-b from-ink-900 via-ink-800 to-ink-950 text-slate-300 flex flex-col transition-transform duration-300">
        <div class="flex items-center space-x-3 px-6 h-16 border-b border-white/10">
            <div class="w-9 h-9 bg-brand-600 text-ink-800 rounded-lg flex items-center justify-center shadow-lg shadow-brand-500/30">
                <i class="fa-solid fa-building-columns"></i>
            </div>
            <div>
                <p class="text-white font-bold leading-tight">Alldex</p>
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Customer Panel</p>
            </div>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
            <a href="/dashboard.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-house w-5 text-center"></i>
                <span>Dashboard</span>
            </a>
            <a href="/customer/transfer.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
                <i class="fa-solid fa-paper-plane w-5 text-center"></i>
                <span>Transfer</span>
            </a>
            <a href="/customer/mutation.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-receipt w-5 text-center"></i>
                <span>Account History</span>
            </a>
            <a href="/customer/beneficiaries.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-address-book w-5 text-center"></i>
                <span>Beneficiaries</span>
            </a>
            <a href="/customer/loans.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-hand-holding-dollar w-5 text-center"></i>
                <span>Loans</span>
            </a>
            <a href="/profile.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-user-gear w-5 text-center"></i>
                <span>My Profile</span>
            </a>
        </nav>

        <div class="p-4 border-t border-white/10">
            <form method="POST" action="/handlers/logout-handler.php">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                <button type="submit" class="w-full py-2.5 px-4 bg-white/5 hover:bg-rose-500/20 hover:text-rose-200 text-slate-300 text-sm font-semibold rounded-xl border border-white/10 transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <div id="sidebar-backdrop" class="fixed inset-0 z-30 bg-black/60 hidden lg:hidden"></div>

    <div class="lg:pl-64 min-h-screen flex flex-col">
        <header class="sticky top-0 z-20 h-16 bg-white/90 backdrop-blur border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center space-x-3">
                <button type="button" id="sidebar-toggle" class="lg:hidden w-9 h-9 rounded-lg border border-slate-200 text-slate-600 flex items-center justify-center" aria-label="Open menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1 class="text-lg font-bold text-slate-800">Transfer</h1>
            </div>

            <a href="/profile.php" class="flex items-center space-x-3">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-semibold text-slate-800 leading-tight"><?= htmlspecialchars($user["full_name"]) ?></p>
                    <p class="text-xs text-slate-500"><?= ucfirst($user["role"]) ?></p>
                </div>
                <?php if(!empty($user["profile_photo_path"])): ?>
                <img src="<?= htmlspecialchars($user["profile_photo_path"]) ?>" alt="Profile photo" class="w-9 h-9 rounded-full object-cover ring-2 ring-brand-500/30">
                <?php else: ?>
                <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center ring-2 ring-slate-200">
                    <i class="fa-solid fa-user"></i>
                </div>
                <?php endif; ?>
            </a>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 animate-fade-in">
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



<div class="grid gap-6 lg:grid-cols-3">
    <div class="card p-6 lg:col-span-2">
        <h3 class="font-bold text-slate-800">Send Money</h3>
        <p class="text-xs text-slate-500 mt-0.5">Transfer to any active Alldex account.</p>

        <?php if($pinStatus["is_locked"]): ?>
        <div class="mt-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-800">
            <i class="fa-solid fa-lock"></i> Your PIN is temporarily blocked until <?= date("d M Y, H:i", strtotime($pinStatus["pin_locked_until"])) ?> because of too many wrong attempts.
        </div>
        <?php endif; ?>

        <?php if(count($accounts) === 0): ?>
        <p class="mt-5 text-sm text-slate-500">You have no active account to transfer from.</p>
        <?php else: ?>
        <form method="POST" action="/handlers/transfer-handler.php" class="mt-5 grid gap-4 sm:grid-cols-2" data-once autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">

            <div class="sm:col-span-2">
                <label for="from-account" class="form-label">From Account</label>
                <select id="from-account" name="from_account_id" required class="form-input">
                    <?php foreach($accounts as $account): ?>
                    <option value="<?= htmlspecialchars($account["id"]) ?>" <?= (int) ($old["from_account_id"] ?? 0) === (int) $account["id"] ? "selected" : "" ?>>
                        <?= htmlspecialchars($account["account_number"]) ?> - <?= htmlspecialchars($account["product_name"]) ?> (<?= "Rp " . number_format($account["balance"], 0, ",", ".") ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="beneficiary-select" class="form-label">Saved Beneficiary</label>
                <select id="beneficiary-select" data-fill-target="to-account" class="form-input">
                    <option value="">Choose (optional)</option>
                    <?php foreach($beneficiaries as $beneficiary): ?>
                    <option value="<?= htmlspecialchars($beneficiary["account_number"]) ?>"><?= htmlspecialchars($beneficiary["nickname"]) ?> - <?= htmlspecialchars($beneficiary["full_name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="to-account" class="form-label">Destination Account Number</label>
                <input type="text" id="to-account" name="to_account_number" value="<?= htmlspecialchars($old["to_account_number"] ?? "") ?>" required inputmode="numeric" pattern="[0-9]{10}" maxlength="10" class="form-input font-mono" placeholder="10 digits">
            </div>

            <div>
                <label for="amount" class="form-label">Amount (Rp)</label>
                <input type="text" id="amount" name="amount" value="<?= htmlspecialchars($old["amount"] ?? "") ?>" required inputmode="numeric" pattern="[0-9]+" maxlength="12" class="form-input" placeholder="e.g. 250000">
            </div>

            <div>
                <label for="description" class="form-label">Note</label>
                <input type="text" id="description" name="description" value="<?= htmlspecialchars($old["description"] ?? "") ?>" maxlength="100" class="form-input" placeholder="Optional">
            </div>

            <div>
                <label for="pin" class="form-label">Transaction PIN</label>
                <input type="password" id="pin" name="pin" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" class="form-input tracking-widest" placeholder="••••••">
            </div>

            <div class="flex items-end">
                <button type="submit" class="btn-primary w-full" <?= $pinStatus["is_locked"] ? "disabled" : "" ?>><i class="fa-solid fa-paper-plane"></i> Send Now</button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <div class="card p-6 h-fit">
        <h3 class="font-bold text-slate-800">Transfer Rules</h3>
        <ul class="mt-4 space-y-3 text-sm text-slate-600">
            <li class="flex gap-3"><i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i> Minimum <?= "Rp " . number_format(10000, 0, ",", ".") ?> per transfer</li>
            <li class="flex gap-3"><i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i> Maximum <?= "Rp " . number_format(50000000, 0, ",", ".") ?> per transfer</li>
            <li class="flex gap-3"><i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i> Daily limit <?= "Rp " . number_format(100000000, 0, ",", ".") ?> per account</li>
            <li class="flex gap-3"><i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i> Balance after transfer must stay above the product minimum balance</li>
            <li class="flex gap-3"><i class="fa-solid fa-shield-halved text-brand-800 mt-0.5"></i> <?= 3 ?> wrong PINs block transfers for <?= 15 ?> minutes</li>
        </ul>
    </div>
</div>
        </main>

        <footer class="px-4 sm:px-6 lg:px-8 py-4 text-xs text-slate-400 border-t border-slate-200">
            &copy; <?= date("Y") ?> Alldex. Secure Programming Group Project.
        </footer>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>
