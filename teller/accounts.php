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

$old = $_SESSION["old"] ?? [];
unset($_SESSION["old"]);

$badgeColors = [
    "active" => "bg-emerald-50 text-emerald-700 border-emerald-200",
    "frozen" => "bg-sky-50 text-sky-700 border-sky-200",
    "closed" => "bg-slate-100 text-slate-600 border-slate-200",
];

$search = trim((string) ($_GET["q"] ?? ""));
$statusFilter = (string) ($_GET["status"] ?? "");

if(!in_array($statusFilter, ["", "active", "frozen", "closed"], true)){
    $statusFilter = "";
}

$like = "%" . $search . "%";

$stmt = mysqli_prepare($conn,
    "SELECT a.id, a.account_number, a.balance, a.status, a.created_at, p.name AS product_name, u.full_name, u.email_address
     FROM accounts a JOIN users u ON u.id = a.user_id JOIN products p ON p.id = a.product_id
     WHERE (a.account_number LIKE ? OR u.full_name LIKE ? OR u.email_address LIKE ?) AND (? = '' OR a.status = ?)
     ORDER BY a.created_at DESC, a.id DESC
     LIMIT 200");
mysqli_stmt_bind_param($stmt, "sssss", $like, $like, $like, $statusFilter, $statusFilter);
mysqli_stmt_execute($stmt);
$accounts = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$result = mysqli_query($conn, "SELECT id, full_name, email_address FROM users WHERE role = 'customer' AND status = 'active' ORDER BY full_name");
$customers = mysqli_fetch_all($result, MYSQLI_ASSOC);

$result = mysqli_query($conn, "SELECT id, name FROM products WHERE is_active = 1 ORDER BY id");
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Accounts</title>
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
                <h1 class="text-lg font-bold text-slate-800">Accounts</h1>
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



<div class="grid gap-6 2xl:grid-cols-3">
    <div class="card p-6 h-fit">
        <h3 class="font-bold text-slate-800">Open New Account</h3>
        <p class="text-xs text-slate-500 mt-0.5">For an existing customer. Make sure you have checked their ID card.</p>

        <form method="POST" action="/handlers/account-create-handler.php" class="mt-5 grid gap-4 md:grid-cols-2 2xl:grid-cols-1 items-start" data-once>
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
            <div>
                <label for="open-customer" class="form-label">Customer</label>
                <select id="open-customer" name="user_id" required class="form-input">
                    <option value="">Choose customer</option>
                    <?php foreach($customers as $customer): ?>
                    <option value="<?= htmlspecialchars($customer["id"]) ?>" <?= (int) ($old["user_id"] ?? 0) === (int) $customer["id"] ? "selected" : "" ?>><?= htmlspecialchars($customer["full_name"]) ?> (<?= htmlspecialchars($customer["email_address"]) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="open-product" class="form-label">Savings Product</label>
                <select id="open-product" name="product_id" required class="form-input">
                    <?php foreach($products as $product): ?>
                    <option value="<?= htmlspecialchars($product["id"]) ?>" <?= (int) ($old["product_id"] ?? 0) === (int) $product["id"] ? "selected" : "" ?>><?= htmlspecialchars($product["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="open-deposit" class="form-label">Initial Cash Deposit (Rp)</label>
                <input type="text" id="open-deposit" name="initial_deposit" value="<?= htmlspecialchars($old["initial_deposit"] ?? "") ?>" inputmode="numeric" pattern="[0-9]*" maxlength="12" class="form-input" placeholder="Optional">
            </div>
            <button type="submit" class="btn-primary w-full md:col-span-2 2xl:col-span-1"><i class="fa-solid fa-folder-plus"></i> Open Account</button>
        </form>
    </div>

    <div class="2xl:col-span-2 space-y-4">
        <form method="GET" action="/teller/accounts.php" class="card p-4 flex flex-col sm:flex-row gap-3">
            <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" maxlength="100" class="form-input flex-1" placeholder="Search account number, name or e-mail">
            <select name="status" class="form-input sm:w-40">
                <option value="">All status</option>
                <?php foreach(["active", "frozen", "closed"] as $status): ?>
                <option value="<?= $status ?>" <?= $statusFilter === $status ? "selected" : "" ?>><?= ucfirst($status) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-head">Account</th>
                            <th class="table-head">Owner</th>
                            <th class="table-head text-right">Balance</th>
                            <th class="table-head">Status</th>
                            <th class="table-head text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach($accounts as $account): ?>
                        <tr>
                            <td class="table-cell">
                                <p class="font-mono font-semibold"><?= htmlspecialchars($account["account_number"]) ?></p>
                                <p class="text-xs text-slate-500"><?= htmlspecialchars($account["product_name"]) ?></p>
                            </td>
                            <td class="table-cell">
                                <p class="font-semibold"><?= htmlspecialchars($account["full_name"]) ?></p>
                                <p class="text-xs text-slate-500"><?= htmlspecialchars($account["email_address"]) ?></p>
                            </td>
                            <td class="table-cell text-right font-semibold whitespace-nowrap"><?= "Rp " . number_format($account["balance"], 0, ",", ".") ?></td>
                            <td class="table-cell"><span class="badge <?= ($badgeColors[$account["status"]] ?? $badgeColors["closed"]) ?>"><?= htmlspecialchars($account["status"]) ?></span></td>
                            <td class="table-cell">
                                <?php if($account["status"] !== "closed"): ?>
                                <div class="flex justify-end gap-2">
                                    <a href="/teller/account-edit.php?id=<?= htmlspecialchars($account["id"]) ?>" class="btn-small"><i class="fa-regular fa-pen-to-square"></i> Edit</a>
                                    <form method="POST" action="/handlers/account-close-handler.php" data-confirm="Close account <?= htmlspecialchars($account["account_number"]) ?>? This cannot be undone.">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($account["id"]) ?>">
                                        <button type="submit" class="btn-danger"><i class="fa-solid fa-ban"></i> Close</button>
                                    </form>
                                </div>
                                <?php else: ?>
                                <p class="text-right text-xs text-slate-400">Closed</p>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if(count($accounts) === 0): ?>
                        <tr><td colspan="5" class="table-cell text-center text-slate-500 py-8">No accounts found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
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
