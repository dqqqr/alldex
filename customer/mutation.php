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

$stmt = mysqli_prepare($conn, "SELECT a.id, a.account_number, a.balance, a.status, p.name AS product_name FROM accounts a JOIN products p ON p.id = a.product_id WHERE a.user_id = ? ORDER BY a.status = 'closed', a.id");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$accounts = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

if(count($accounts) === 0){
    $_SESSION["error"] = "You do not have any account yet.";
    header("Location: /dashboard.php");
    exit;
}

// The selected account must be one of the user's own accounts (prevents IDOR)
$accountId = (int) ($_GET["account_id"] ?? 0);
$selected = $accounts[0];

if($accountId !== 0){
    $selected = null;
    foreach($accounts as $account){
        if((int) $account["id"] === $accountId){
            $selected = $account;
        }
    }

    if($selected === null){
        $_SESSION["error"] = "Account was not found.";
        header("Location: /customer/mutation.php");
        exit;
    }
}

// Date filter, default last 30 days. Invalid dates fall back to the default.
$dateFrom = (string) ($_GET["from"] ?? "");
$dateTo = (string) ($_GET["to"] ?? "");

if(!preg_match("/^\d{4}-\d{2}-\d{2}$/", $dateFrom) || !strtotime($dateFrom)){
    $dateFrom = date("Y-m-d", strtotime("-30 days"));
}

if(!preg_match("/^\d{4}-\d{2}-\d{2}$/", $dateTo) || !strtotime($dateTo)){
    $dateTo = date("Y-m-d");
}

$stmt = mysqli_prepare($conn,
    "SELECT t.reference_no, t.type, t.amount, t.description, t.created_at, t.from_account_id, t.to_account_id,
            fa.account_number AS from_number, ta.account_number AS to_number, fu.full_name AS from_name, tu.full_name AS to_name
     FROM transactions t
     LEFT JOIN accounts fa ON fa.id = t.from_account_id
     LEFT JOIN accounts ta ON ta.id = t.to_account_id
     LEFT JOIN users fu ON fu.id = fa.user_id
     LEFT JOIN users tu ON tu.id = ta.user_id
     WHERE (t.from_account_id = ? OR t.to_account_id = ?) AND t.created_at >= ? AND t.created_at < ? + INTERVAL 1 DAY
     ORDER BY t.created_at DESC, t.id DESC
     LIMIT 500");
mysqli_stmt_bind_param($stmt, "iiss", $selected["id"], $selected["id"], $dateFrom, $dateTo);
mysqli_stmt_execute($stmt);
$transactions = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$totalIn = 0;
$totalOut = 0;
foreach($transactions as $trx){
    if((int) $trx["from_account_id"] === (int) $selected["id"]){
        $totalOut += $trx["amount"];
    } else {
        $totalIn += $trx["amount"];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Account History</title>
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
            <a href="/customer/transfer.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-paper-plane w-5 text-center"></i>
                <span>Transfer</span>
            </a>
            <a href="/customer/mutation.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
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
                <h1 class="text-lg font-bold text-slate-800">Account History</h1>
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



<div class="card p-5">
    <form method="GET" action="/customer/mutation.php" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
        <div class="lg:col-span-2">
            <label for="account-id" class="form-label">Account</label>
            <select id="account-id" name="account_id" class="form-input">
                <?php foreach($accounts as $account): ?>
                <option value="<?= htmlspecialchars($account["id"]) ?>" <?= (int) $account["id"] === (int) $selected["id"] ? "selected" : "" ?>>
                    <?= htmlspecialchars($account["account_number"]) ?> - <?= htmlspecialchars($account["product_name"]) ?><?= $account["status"] !== "active" ? " (" . htmlspecialchars($account["status"]) . ")" : "" ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="date-from" class="form-label">From</label>
            <input type="date" id="date-from" name="from" value="<?= htmlspecialchars($dateFrom) ?>" class="form-input">
        </div>
        <div class="flex gap-2 items-end">
            <div class="flex-1">
                <label for="date-to" class="form-label">To</label>
                <input type="date" id="date-to" name="to" value="<?= htmlspecialchars($dateTo) ?>" class="form-input">
            </div>
            <button type="submit" class="btn-primary" aria-label="Filter"><i class="fa-solid fa-filter"></i></button>
        </div>
    </form>
</div>

<div class="mt-5 grid gap-5 sm:grid-cols-3">
    <div class="card p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Current Balance</p>
        <p class="mt-1 text-2xl font-bold text-slate-800"><?= "Rp " . number_format($selected["balance"], 0, ",", ".") ?></p>
        <span class="badge mt-2 <?= ($badgeColors[$selected["status"]] ?? $badgeColors["closed"]) ?>"><?= htmlspecialchars($selected["status"]) ?></span>
    </div>
    <div class="card p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Money In (period)</p>
        <p class="mt-1 text-2xl font-bold text-emerald-600">+ <?= "Rp " . number_format($totalIn, 0, ",", ".") ?></p>
    </div>
    <div class="card p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Money Out (period)</p>
        <p class="mt-1 text-2xl font-bold text-rose-600">- <?= "Rp " . number_format($totalOut, 0, ",", ".") ?></p>
    </div>
</div>

<div class="mt-5 card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-head">Date</th>
                    <th class="table-head">Type</th>
                    <th class="table-head">Counterparty</th>
                    <th class="table-head">Note</th>
                    <th class="table-head">Reference</th>
                    <th class="table-head text-right">Debit</th>
                    <th class="table-head text-right">Credit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach($transactions as $trx):
                    $isOut = (int) $trx["from_account_id"] === (int) $selected["id"];
                    if($trx["type"] === "transfer"){
                        $counterparty = $isOut ? $trx["to_name"] . " (" . $trx["to_number"] . ")" : $trx["from_name"] . " (" . $trx["from_number"] . ")";
                    } else {
                        $counterparty = $trx["type"] === "loan_disbursement" ? "Alldex" . " Loan" : "Teller";
                    }
                ?>
                <tr>
                    <td class="table-cell whitespace-nowrap text-slate-500"><?= date("d M Y, H:i", strtotime($trx["created_at"])) ?></td>
                    <td class="table-cell font-semibold whitespace-nowrap"><?= htmlspecialchars($typeLabels[$trx["type"]]) ?></td>
                    <td class="table-cell"><?= htmlspecialchars($counterparty) ?></td>
                    <td class="table-cell text-slate-500"><?= htmlspecialchars($trx["description"] ?? "-") ?></td>
                    <td class="table-cell font-mono text-xs text-slate-500"><?= htmlspecialchars($trx["reference_no"]) ?></td>
                    <td class="table-cell text-right whitespace-nowrap font-semibold text-rose-600"><?= $isOut ? "Rp " . number_format($trx["amount"], 0, ",", ".") : "" ?></td>
                    <td class="table-cell text-right whitespace-nowrap font-semibold text-emerald-600"><?= !$isOut ? "Rp " . number_format($trx["amount"], 0, ",", ".") : "" ?></td>
                </tr>
                <?php endforeach; ?>

                <?php if(count($transactions) === 0): ?>
                <tr><td colspan="7" class="table-cell text-center text-slate-500 py-8">No transactions in this period.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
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
