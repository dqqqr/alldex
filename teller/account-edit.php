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

if($user["role"] !== "teller"){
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

$id = (int) ($_GET["id"] ?? 0);

$stmt = mysqli_prepare($conn,
    "SELECT a.id, a.account_number, a.product_id, a.balance, a.status, a.created_at, u.full_name, u.email_address, u.phone_number
     FROM accounts a JOIN users u ON u.id = a.user_id
     WHERE a.id = ? AND a.status <> 'closed'");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$account){
    $_SESSION["error"] = "Account was not found or is already closed.";
    header("Location: /teller/accounts.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, name, is_active FROM products WHERE is_active = 1 OR id = ? ORDER BY id");
mysqli_stmt_bind_param($stmt, "i", $account["product_id"]);
mysqli_stmt_execute($stmt);
$products = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Edit Account</title>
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
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Teller Panel</p>
            </div>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
            <a href="/dashboard.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-house w-5 text-center"></i>
                <span>Dashboard</span>
            </a>
            <a href="/teller/accounts.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
                <i class="fa-solid fa-wallet w-5 text-center"></i>
                <span>Accounts</span>
            </a>
            <a href="/teller/cash.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-money-bill-wave w-5 text-center"></i>
                <span>Cash Transactions</span>
            </a>
            <a href="/teller/loans.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-file-signature w-5 text-center"></i>
                <span>Loan Review</span>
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
                <h1 class="text-lg font-bold text-slate-800">Edit Account</h1>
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



<div class="max-w-xl card p-6">
    <h3 class="font-bold text-slate-800">Account <span class="font-mono"><?= htmlspecialchars($account["account_number"]) ?></span></h3>

    <dl class="mt-4 p-4 rounded-xl bg-slate-50 border border-slate-100 text-sm space-y-1">
        <div class="flex justify-between"><dt class="text-slate-500">Owner</dt><dd class="font-semibold"><?= htmlspecialchars($account["full_name"]) ?></dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">E-mail</dt><dd><?= htmlspecialchars($account["email_address"]) ?></dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Phone</dt><dd><?= htmlspecialchars($account["phone_number"]) ?></dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Balance</dt><dd class="font-semibold"><?= "Rp " . number_format($account["balance"], 0, ",", ".") ?></dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Opened</dt><dd><?= date("d M Y, H:i", strtotime($account["created_at"])) ?></dd></div>
    </dl>

    <form method="POST" action="/handlers/account-update-handler.php" class="mt-5 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
        <input type="hidden" name="id" value="<?= htmlspecialchars($account["id"]) ?>">
        <div>
            <label for="edit-product" class="form-label">Savings Product</label>
            <select id="edit-product" name="product_id" class="form-input">
                <?php foreach($products as $product): ?>
                <option value="<?= htmlspecialchars($product["id"]) ?>" <?= (int) $product["id"] === (int) $account["product_id"] ? "selected" : "" ?>><?= htmlspecialchars($product["name"]) ?><?= $product["is_active"] ? "" : " (inactive)" ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="edit-status" class="form-label">Status</label>
            <select id="edit-status" name="status" class="form-input">
                <option value="active" <?= $account["status"] === "active" ? "selected" : "" ?>>Active</option>
                <option value="frozen" <?= $account["status"] === "frozen" ? "selected" : "" ?>>Frozen (no money in or out)</option>
            </select>
        </div>
        <div>
            <label for="edit-reason" class="form-label">Reason</label>
            <input type="text" id="edit-reason" name="reason" required maxlength="150" class="form-input" placeholder="Saved in the audit log">
        </div>
        <div class="flex gap-3">
            <a href="/teller/accounts.php" class="btn-secondary flex-1">Cancel</a>
            <button type="submit" class="btn-primary flex-1"><i class="fa-regular fa-floppy-disk"></i> Save</button>
        </div>
    </form>
</div>
        </main>

        <footer class="px-4 sm:px-6 lg:px-8 py-4 text-xs text-slate-400 border-t border-slate-200">
            &copy; <?= date("Y") ?> Alldex. Secure Programming Group Project.
        </footer>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>
