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

$typeLabels = [
    "deposit" => "Cash Deposit",
    "withdrawal" => "Cash Withdrawal",
];

$result = mysqli_query($conn,
    "SELECT t.reference_no, t.type, t.amount, t.created_at,
            COALESCE(ta.account_number, fa.account_number) AS account_number,
            COALESCE(tu.full_name, fu.full_name) AS owner_name, s.full_name AS teller_name
     FROM transactions t
     LEFT JOIN accounts ta ON ta.id = t.to_account_id
     LEFT JOIN accounts fa ON fa.id = t.from_account_id
     LEFT JOIN users tu ON tu.id = ta.user_id
     LEFT JOIN users fu ON fu.id = fa.user_id
     JOIN users s ON s.id = t.performed_by
     WHERE t.type IN ('deposit', 'withdrawal')
     ORDER BY t.created_at DESC, t.id DESC
     LIMIT 20");
$recent = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Cash Transactions</title>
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
            <a href="/teller/accounts.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-wallet w-5 text-center"></i>
                <span>Accounts</span>
            </a>
            <a href="/teller/cash.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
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
                <h1 class="text-lg font-bold text-slate-800">Cash Transactions</h1>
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
        <h3 class="font-bold text-slate-800">Cash Deposit / Withdrawal</h3>
        <p class="text-xs text-slate-500 mt-0.5">Max <?= "Rp " . number_format(100000000, 0, ",", ".") ?> per transaction.</p>

        <form method="POST" action="/handlers/cash-handler.php" class="mt-5 grid gap-4 md:grid-cols-2 2xl:grid-cols-1 items-start" data-once>
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
            <div>
                <span class="form-label">Type</span>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" name="type" value="deposit" <?= ($old["type"] ?? "deposit") === "deposit" ? "checked" : "" ?> class="text-brand-800">
                        <span class="text-sm font-semibold">Deposit</span>
                    </label>
                    <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" name="type" value="withdrawal" <?= ($old["type"] ?? "") === "withdrawal" ? "checked" : "" ?> class="text-brand-800">
                        <span class="text-sm font-semibold">Withdrawal</span>
                    </label>
                </div>
            </div>
            <div>
                <label for="cash-account" class="form-label">Account Number</label>
                <input type="text" id="cash-account" name="account_number" value="<?= htmlspecialchars($old["account_number"] ?? "") ?>" required inputmode="numeric" pattern="[0-9]{10}" maxlength="10" class="form-input font-mono" placeholder="10 digits">
            </div>
            <div>
                <label for="cash-amount" class="form-label">Amount (Rp)</label>
                <input type="text" id="cash-amount" name="amount" value="<?= htmlspecialchars($old["amount"] ?? "") ?>" required inputmode="numeric" pattern="[0-9]+" maxlength="12" class="form-input">
            </div>
            <div>
                <label for="cash-note" class="form-label">Note</label>
                <input type="text" id="cash-note" name="description" value="<?= htmlspecialchars($old["description"] ?? "") ?>" maxlength="100" class="form-input" placeholder="Optional">
            </div>
            <button type="submit" class="btn-primary w-full md:col-span-2 2xl:col-span-1"><i class="fa-solid fa-money-bill-wave"></i> Process</button>
        </form>
    </div>

    <div class="card xl:col-span-2 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-800">Latest Cash Transactions</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-head">Time</th>
                        <th class="table-head">Account</th>
                        <th class="table-head">Type</th>
                        <th class="table-head">Teller</th>
                        <th class="table-head text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($recent as $trx): ?>
                    <tr>
                        <td class="table-cell whitespace-nowrap text-slate-500"><?= date("d M Y, H:i", strtotime($trx["created_at"])) ?><p class="font-mono text-[11px]"><?= htmlspecialchars($trx["reference_no"]) ?></p></td>
                        <td class="table-cell"><p class="font-mono"><?= htmlspecialchars($trx["account_number"]) ?></p><p class="text-xs text-slate-500"><?= htmlspecialchars($trx["owner_name"]) ?></p></td>
                        <td class="table-cell"><?= htmlspecialchars($typeLabels[$trx["type"]]) ?></td>
                        <td class="table-cell text-slate-500"><?= htmlspecialchars($trx["teller_name"]) ?></td>
                        <td class="table-cell text-right font-semibold whitespace-nowrap <?= $trx["type"] === "deposit" ? "text-emerald-600" : "text-rose-600" ?>"><?= $trx["type"] === "deposit" ? "+ " : "- " ?><?= "Rp " . number_format($trx["amount"], 0, ",", ".") ?></td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if(count($recent) === 0): ?>
                    <tr><td colspan="5" class="table-cell text-center text-slate-500 py-8">No cash transactions yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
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
