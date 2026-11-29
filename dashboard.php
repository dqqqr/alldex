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

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$badgeColors = [
    "active" => "bg-emerald-50 text-emerald-700 border-emerald-200",
    "frozen" => "bg-sky-50 text-sky-700 border-sky-200",
    "closed" => "bg-slate-100 text-slate-600 border-slate-200",
];

$typeLabels = [
    "transfer" => "Transfer",
    "deposit" => "Cash Deposit",
    "withdrawal" => "Cash Withdrawal",
    "loan_disbursement" => "Loan Disbursement",
];

if($user["role"] === "customer"){
    $stmt = mysqli_prepare($conn, "SELECT a.id, a.account_number, a.balance, a.status, p.name AS product_name FROM accounts a JOIN products p ON p.id = a.product_id WHERE a.user_id = ? AND a.status <> 'closed' ORDER BY a.id");
    mysqli_stmt_bind_param($stmt, "i", $user["id"]);
    mysqli_stmt_execute($stmt);
    $accounts = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    $totalBalance = 0;
    $myAccountIds = [];
    foreach($accounts as $account){
        $totalBalance += $account["balance"];
        $myAccountIds[] = (int) $account["id"];
    }

    $stmt = mysqli_prepare($conn,
        "SELECT t.reference_no, t.type, t.amount, t.description, t.created_at, t.from_account_id, t.to_account_id,
                fa.account_number AS from_number, ta.account_number AS to_number, fu.full_name AS from_name, tu.full_name AS to_name
         FROM transactions t
         LEFT JOIN accounts fa ON fa.id = t.from_account_id
         LEFT JOIN accounts ta ON ta.id = t.to_account_id
         LEFT JOIN users fu ON fu.id = fa.user_id
         LEFT JOIN users tu ON tu.id = ta.user_id
         WHERE fa.user_id = ? OR ta.user_id = ?
         ORDER BY t.created_at DESC, t.id DESC
         LIMIT 6");
    mysqli_stmt_bind_param($stmt, "ii", $user["id"], $user["id"]);
    mysqli_stmt_execute($stmt);
    $recentTransactions = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM loans WHERE user_id = ? AND status = 'pending'");
    mysqli_stmt_bind_param($stmt, "i", $user["id"]);
    mysqli_stmt_execute($stmt);
    $pendingLoans = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))["total"];
}

if($user["role"] === "teller"){
    $result = mysqli_query($conn,
        "SELECT
            (SELECT COUNT(*) FROM users WHERE role = 'customer' AND status = 'active') AS customers,
            (SELECT COUNT(*) FROM accounts WHERE status = 'active') AS active_accounts,
            (SELECT COUNT(*) FROM loans WHERE status = 'pending') AS pending_loans,
            (SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()) AS today_transactions");
    $stats = mysqli_fetch_assoc($result);

    $result = mysqli_query($conn, "SELECT l.id, l.amount, l.tenor_months, l.created_at, u.full_name FROM loans l JOIN users u ON u.id = l.user_id WHERE l.status = 'pending' ORDER BY l.created_at ASC LIMIT 5");
    $pendingLoanList = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

if($user["role"] === "admin"){
    $result = mysqli_query($conn,
        "SELECT
            (SELECT COUNT(*) FROM users WHERE role = 'customer' AND status <> 'inactive') AS customers,
            (SELECT COUNT(*) FROM users WHERE role IN ('teller', 'admin') AND status <> 'inactive') AS staff,
            (SELECT COUNT(*) FROM users WHERE status = 'locked' OR locked_until > NOW()) AS locked_users,
            (SELECT COALESCE(SUM(balance), 0) FROM accounts WHERE status <> 'closed') AS total_deposits,
            (SELECT COUNT(*) FROM audit_logs WHERE action = 'login_failed' AND DATE(created_at) = CURDATE()) AS failed_logins");
    $stats = mysqli_fetch_assoc($result);

    $result = mysqli_query($conn, "SELECT al.action, al.details, al.ip_address, al.created_at, u.full_name FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.id DESC LIMIT 8");
    $recentLogs = mysqli_fetch_all($result, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Dashboard</title>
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
                <p class="text-[11px] uppercase tracking-wider text-slate-400"><?= ucfirst($user["role"]) ?> Panel</p>
            </div>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
            <?php if($user["role"] === "customer"): ?>
            <a href="/dashboard.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
                <i class="fa-solid fa-house w-5 text-center"></i>
                <span>Dashboard</span>
            </a>
            <a href="/customer/transfer.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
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
            <?php elseif($user["role"] === "teller"): ?>
            <a href="/dashboard.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
                <i class="fa-solid fa-house w-5 text-center"></i>
                <span>Dashboard</span>
            </a>
            <a href="/teller/accounts.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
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
            <?php elseif($user["role"] === "admin"): ?>
            <a href="/dashboard.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
                <i class="fa-solid fa-house w-5 text-center"></i>
                <span>Dashboard</span>
            </a>
            <a href="/admin/users.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-users-gear w-5 text-center"></i>
                <span>Users</span>
            </a>
            <a href="/admin/products.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-piggy-bank w-5 text-center"></i>
                <span>Savings Products</span>
            </a>
            <a href="/admin/audit-logs.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-clipboard-list w-5 text-center"></i>
                <span>Audit Logs</span>
            </a>
            <a href="/profile.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-user-gear w-5 text-center"></i>
                <span>My Profile</span>
            </a>
            <?php endif; ?>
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
                <h1 class="text-lg font-bold text-slate-800">Dashboard</h1>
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



<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-800">Hello, <?= htmlspecialchars($user["full_name"]) ?></h2>
    <p class="text-sm text-slate-500">Here is what is happening with your <?= $user["role"] === "customer" ? "accounts" : "branch" ?> today.</p>
</div>

<?php if($user["role"] === "customer"): ?>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="lg:col-span-2 rounded-2xl p-6 text-white bg-gradient-to-br from-ink-800 via-ink-800 to-ink-950 shadow-xl shadow-black/20">
        <p class="text-xs font-semibold uppercase tracking-wider text-brand-500">Total Balance</p>
        <p class="mt-2 text-3xl sm:text-4xl font-bold"><?= "Rp " . number_format($totalBalance, 0, ",", ".") ?></p>
        <p class="mt-1 text-sm text-brand-500"><?= count($accounts) ?> account(s)</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="/customer/transfer.php" class="inline-flex items-center gap-2 py-2.5 px-4 bg-brand-600 text-ink-800 text-sm font-semibold rounded-xl hover:bg-brand-700"><i class="fa-solid fa-paper-plane"></i> Transfer</a>
            <a href="/customer/mutation.php" class="inline-flex items-center gap-2 py-2.5 px-4 bg-white/10 border border-white/20 text-white text-sm font-semibold rounded-xl hover:bg-white/20"><i class="fa-solid fa-receipt"></i> History</a>
            <a href="/customer/loans.php" class="inline-flex items-center gap-2 py-2.5 px-4 bg-white/10 border border-white/20 text-white text-sm font-semibold rounded-xl hover:bg-white/20"><i class="fa-solid fa-hand-holding-dollar"></i> Apply Loan</a>
        </div>
    </div>

    <div class="card p-6 flex flex-col justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pending Loan Applications</p>
            <p class="mt-2 text-3xl font-bold text-slate-800"><?= htmlspecialchars($pendingLoans) ?></p>
        </div>
        <a href="/customer/loans.php" class="mt-4 text-sm font-semibold text-brand-800 hover:text-brand-900">See my loans <i class="fa-solid fa-arrow-right text-xs"></i></a>
    </div>
</div>

<h3 class="mt-8 mb-3 text-sm font-bold uppercase tracking-wider text-slate-500">My Accounts</h3>
<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    <?php foreach($accounts as $account): ?>
    <div class="card p-5">
        <div class="flex items-center justify-between">
            <p class="text-sm font-semibold text-slate-700"><?= htmlspecialchars($account["product_name"]) ?></p>
            <span class="badge <?= ($badgeColors[$account["status"]] ?? $badgeColors["closed"]) ?>"><?= htmlspecialchars($account["status"]) ?></span>
        </div>
        <p class="mt-1 font-mono text-sm text-slate-500 tracking-wider"><?= htmlspecialchars($account["account_number"]) ?></p>
        <p class="mt-4 text-2xl font-bold text-slate-800"><?= "Rp " . number_format($account["balance"], 0, ",", ".") ?></p>
        <a href="/customer/mutation.php?account_id=<?= htmlspecialchars($account["id"]) ?>" class="mt-3 inline-block text-sm font-semibold text-brand-800 hover:text-brand-900">View history</a>
    </div>
    <?php endforeach; ?>

    <?php if(count($accounts) === 0): ?>
    <div class="card p-5 text-sm text-slate-500">You have no active account. Please visit a teller to open one.</div>
    <?php endif; ?>
</div>

<h3 class="mt-8 mb-3 text-sm font-bold uppercase tracking-wider text-slate-500">Recent Transactions</h3>
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-head">Date</th>
                    <th class="table-head">Description</th>
                    <th class="table-head">Reference</th>
                    <th class="table-head text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach($recentTransactions as $trx):
                    $isOut = in_array((int) $trx["from_account_id"], $myAccountIds, true);
                    $isIn = in_array((int) $trx["to_account_id"], $myAccountIds, true);
                    $isInternal = $isOut && $isIn;
                ?>
                <tr>
                    <td class="table-cell whitespace-nowrap text-slate-500"><?= date("d M Y, H:i", strtotime($trx["created_at"])) ?></td>
                    <td class="table-cell">
                        <p class="font-semibold"><?= htmlspecialchars($typeLabels[$trx["type"]]) ?></p>
                        <p class="text-xs text-slate-500">
                            <?php if($trx["type"] === "transfer"): ?>
                                <?= $isOut && !$isInternal ? "To " . htmlspecialchars($trx["to_name"]) . " (" . htmlspecialchars($trx["to_number"]) . ")" : ($isInternal ? "Between my accounts" : "From " . htmlspecialchars($trx["from_name"]) . " (" . htmlspecialchars($trx["from_number"]) . ")") ?>
                            <?php endif; ?>
                            <?= $trx["description"] ? "&middot; " . htmlspecialchars($trx["description"]) : "" ?>
                        </p>
                    </td>
                    <td class="table-cell font-mono text-xs text-slate-500"><?= htmlspecialchars($trx["reference_no"]) ?></td>
                    <td class="table-cell text-right font-semibold whitespace-nowrap <?= $isInternal ? "text-slate-600" : ($isOut ? "text-rose-600" : "text-emerald-600") ?>">
                        <?= $isInternal ? "" : ($isOut ? "- " : "+ ") ?><?= "Rp " . number_format($trx["amount"], 0, ",", ".") ?>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if(count($recentTransactions) === 0): ?>
                <tr><td colspan="4" class="table-cell text-center text-slate-500 py-8">No transactions yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif($user["role"] === "teller"): ?>

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    <?php
    $cards = [
        ["Active Customers", $stats["customers"], "fa-solid fa-users", "bg-brand-50 text-brand-800"],
        ["Active Accounts", $stats["active_accounts"], "fa-solid fa-wallet", "bg-emerald-50 text-emerald-600"],
        ["Pending Loans", $stats["pending_loans"], "fa-solid fa-file-signature", "bg-amber-50 text-amber-600"],
        ["Transactions Today", $stats["today_transactions"], "fa-solid fa-arrow-right-arrow-left", "bg-indigo-50 text-indigo-600"],
    ];
    foreach($cards as $card): ?>
    <div class="card p-5 flex items-center gap-4">
        <span class="w-12 h-12 rounded-xl flex items-center justify-center <?= $card[3] ?>"><i class="<?= $card[2] ?> text-lg"></i></span>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?= htmlspecialchars($card[0]) ?></p>
            <p class="text-2xl font-bold text-slate-800"><?= htmlspecialchars($card[1]) ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="mt-6 grid gap-5 lg:grid-cols-3">
    <div class="card lg:col-span-2 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800">Oldest Pending Loans</h3>
            <a href="/teller/loans.php" class="text-sm font-semibold text-brand-800">Review all</a>
        </div>
        <table class="min-w-full divide-y divide-slate-100">
            <tbody class="divide-y divide-slate-100">
                <?php foreach($pendingLoanList as $loan): ?>
                <tr>
                    <td class="table-cell"><p class="font-semibold"><?= htmlspecialchars($loan["full_name"]) ?></p><p class="text-xs text-slate-500"><?= date("d M Y, H:i", strtotime($loan["created_at"])) ?></p></td>
                    <td class="table-cell"><?= htmlspecialchars($loan["tenor_months"]) ?> months</td>
                    <td class="table-cell text-right font-semibold"><?= "Rp " . number_format($loan["amount"], 0, ",", ".") ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if(count($pendingLoanList) === 0): ?>
                <tr><td class="table-cell text-center text-slate-500 py-8">No pending loans.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card p-5 space-y-3">
        <h3 class="font-bold text-slate-800">Quick Actions</h3>
        <a href="/teller/cash.php" class="btn-primary w-full"><i class="fa-solid fa-money-bill-wave"></i> Cash Deposit / Withdrawal</a>
        <a href="/teller/accounts.php" class="btn-secondary w-full"><i class="fa-solid fa-folder-plus"></i> Open New Account</a>
    </div>
</div>

<?php else: ?>

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-5">
    <?php
    $cards = [
        ["Customers", $stats["customers"], "fa-solid fa-users", "bg-brand-50 text-brand-800"],
        ["Staff", $stats["staff"], "fa-solid fa-user-tie", "bg-indigo-50 text-indigo-600"],
        ["Locked Users", $stats["locked_users"], "fa-solid fa-user-lock", "bg-orange-50 text-orange-600"],
        ["Failed Logins Today", $stats["failed_logins"], "fa-solid fa-triangle-exclamation", "bg-rose-50 text-rose-600"],
        ["Total Deposits", "Rp " . number_format($stats["total_deposits"], 0, ",", "."), "fa-solid fa-vault", "bg-emerald-50 text-emerald-600"],
    ];
    foreach($cards as $card): ?>
    <div class="card p-5">
        <span class="w-10 h-10 rounded-xl flex items-center justify-center <?= $card[3] ?>"><i class="<?= $card[2] ?>"></i></span>
        <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-slate-500"><?= htmlspecialchars($card[0]) ?></p>
        <p class="text-xl font-bold text-slate-800"><?= htmlspecialchars($card[1]) ?></p>
    </div>
    <?php endforeach; ?>
</div>

<div class="mt-6 card overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-bold text-slate-800">Latest Activity</h3>
        <a href="/admin/audit-logs.php" class="text-sm font-semibold text-brand-800">Open audit logs</a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr><th class="table-head">Time</th><th class="table-head">User</th><th class="table-head">Action</th><th class="table-head">Details</th><th class="table-head">IP</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach($recentLogs as $log): ?>
                <tr>
                    <td class="table-cell whitespace-nowrap text-slate-500"><?= date("d M Y, H:i", strtotime($log["created_at"])) ?></td>
                    <td class="table-cell"><?= htmlspecialchars($log["full_name"] ?? "Guest") ?></td>
                    <td class="table-cell"><span class="font-mono text-xs"><?= htmlspecialchars($log["action"]) ?></span></td>
                    <td class="table-cell text-slate-500"><?= htmlspecialchars($log["details"] ?? "-") ?></td>
                    <td class="table-cell font-mono text-xs text-slate-500"><?= htmlspecialchars($log["ip_address"]) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>
        </main>

        <footer class="px-4 sm:px-6 lg:px-8 py-4 text-xs text-slate-400 border-t border-slate-200">
            &copy; <?= date("Y") ?> Alldex. Secure Programming Group Project.
        </footer>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>
