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

$badgeColors = [
    "pending" => "bg-amber-50 text-amber-700 border-amber-200",
    "approved" => "bg-emerald-50 text-emerald-700 border-emerald-200",
    "rejected" => "bg-rose-50 text-rose-700 border-rose-200",
    "closed" => "bg-slate-100 text-slate-600 border-slate-200",
];

$stmt = mysqli_prepare($conn, "SELECT id, account_number FROM accounts WHERE user_id = ? AND status = 'active' ORDER BY id");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$accounts = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$stmt = mysqli_prepare($conn,
    "SELECT l.id, l.amount, l.tenor_months, l.purpose, l.status, l.review_note, l.reviewed_at, l.created_at, a.account_number
     FROM loans l JOIN accounts a ON a.id = l.account_id
     WHERE l.user_id = ?
     ORDER BY l.created_at DESC, l.id DESC");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$loans = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Loans</title>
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
            <a href="/customer/mutation.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-receipt w-5 text-center"></i>
                <span>Account History</span>
            </a>
            <a href="/customer/beneficiaries.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-address-book w-5 text-center"></i>
                <span>Beneficiaries</span>
            </a>
            <a href="/customer/loans.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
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
                <h1 class="text-lg font-bold text-slate-800">Loans</h1>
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
        <h3 class="font-bold text-slate-800">Apply for a Loan</h3>
        <p class="text-xs text-slate-500 mt-0.5"><?= "Rp " . number_format(1000000, 0, ",", ".") ?> - <?= "Rp " . number_format(500000000, 0, ",", ".") ?>, flat 12% per year.</p>

        <?php if(count($accounts) === 0): ?>
        <p class="mt-5 text-sm text-slate-500">You need an active account to apply for a loan.</p>
        <?php else: ?>
        <form method="POST" action="/handlers/loan-create-handler.php" class="mt-5 grid gap-4 md:grid-cols-2 2xl:grid-cols-1 items-start" data-once>
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
            <div>
                <label for="loan-amount" class="form-label">Amount (Rp)</label>
                <input type="text" id="loan-amount" name="amount" value="<?= htmlspecialchars($old["amount"] ?? "") ?>" required inputmode="numeric" pattern="[0-9]+" maxlength="12" class="form-input" placeholder="e.g. 10000000">
            </div>
            <div>
                <label for="loan-tenor" class="form-label">Tenor</label>
                <select id="loan-tenor" name="tenor_months" class="form-input">
                    <?php foreach([6, 12, 24, 36] as $tenor): ?>
                    <option value="<?= $tenor ?>" <?= (int) ($old["tenor_months"] ?? 12) === $tenor ? "selected" : "" ?>><?= $tenor ?> months</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="loan-account" class="form-label">Disburse To</label>
                <select id="loan-account" name="account_id" class="form-input">
                    <?php foreach($accounts as $account): ?>
                    <option value="<?= htmlspecialchars($account["id"]) ?>" <?= (int) ($old["account_id"] ?? 0) === (int) $account["id"] ? "selected" : "" ?>><?= htmlspecialchars($account["account_number"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-2 2xl:col-span-1">
                <label for="loan-purpose" class="form-label">Purpose</label>
                <textarea id="loan-purpose" name="purpose" rows="3" required maxlength="255" class="form-input" placeholder="What will you use the money for?"><?= htmlspecialchars($old["purpose"] ?? "") ?></textarea>
            </div>
            <button type="submit" class="btn-primary w-full md:col-span-2 2xl:col-span-1"><i class="fa-solid fa-file-circle-plus"></i> Submit Application</button>
        </form>
        <?php endif; ?>
    </div>

    <div class="card 2xl:col-span-2 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-800">My Applications</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-head">Submitted</th>
                        <th class="table-head">Amount</th>
                        <th class="table-head">Installment</th>
                        <th class="table-head">Status</th>
                        <th class="table-head text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($loans as $loan): ?>
                    <tr>
                        <td class="table-cell whitespace-nowrap">
                            <p><?= date("d M Y, H:i", strtotime($loan["created_at"])) ?></p>
                            <p class="text-xs text-slate-500 max-w-56 truncate" title="<?= htmlspecialchars($loan["purpose"]) ?>"><?= htmlspecialchars($loan["purpose"]) ?></p>
                        </td>
                        <td class="table-cell whitespace-nowrap">
                            <p class="font-semibold"><?= "Rp " . number_format($loan["amount"], 0, ",", ".") ?></p>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars($loan["tenor_months"]) ?> months to <?= htmlspecialchars($loan["account_number"]) ?></p>
                        </td>
                        <td class="table-cell whitespace-nowrap"><?= "Rp " . number_format(($loan["amount"] * (1 + 0.01 * $loan["tenor_months"])) / $loan["tenor_months"], 0, ",", ".") ?>/mo</td>
                        <td class="table-cell">
                            <span class="badge <?= ($badgeColors[$loan["status"]] ?? $badgeColors["closed"]) ?>"><?= htmlspecialchars($loan["status"]) ?></span>
                            <?php if($loan["review_note"]): ?>
                            <p class="text-xs text-slate-500 mt-1"><?= htmlspecialchars($loan["review_note"]) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="table-cell">
                            <?php if($loan["status"] === "pending"): ?>
                            <div class="flex justify-end gap-2">
                                <a href="/customer/loan-edit.php?id=<?= htmlspecialchars($loan["id"]) ?>" class="btn-small"><i class="fa-regular fa-pen-to-square"></i> Edit</a>
                                <form method="POST" action="/handlers/loan-delete-handler.php" data-confirm="Cancel and delete this loan application?">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($loan["id"]) ?>">
                                    <button type="submit" class="btn-danger"><i class="fa-regular fa-trash-can"></i> Delete</button>
                                </form>
                            </div>
                            <?php else: ?>
                            <p class="text-right text-xs text-slate-400">Reviewed <?= date("d M Y, H:i", strtotime($loan["reviewed_at"])) ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if(count($loans) === 0): ?>
                    <tr><td colspan="5" class="table-cell text-center text-slate-500 py-8">No loan applications yet.</td></tr>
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
