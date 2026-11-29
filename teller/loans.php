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

$badgeColors = [
    "pending" => "bg-amber-50 text-amber-700 border-amber-200",
    "approved" => "bg-emerald-50 text-emerald-700 border-emerald-200",
    "rejected" => "bg-rose-50 text-rose-700 border-rose-200",
    "closed" => "bg-slate-100 text-slate-600 border-slate-200",
];

$statusFilter = (string) ($_GET["status"] ?? "pending");

if(!in_array($statusFilter, ["pending", "approved", "rejected", "all"], true)){
    $statusFilter = "pending";
}

$stmt = mysqli_prepare($conn,
    "SELECT l.id, l.amount, l.tenor_months, l.purpose, l.status, l.review_note, l.reviewed_at, l.created_at,
            a.account_number, a.status AS account_status, u.full_name, u.email_address, r.full_name AS reviewer_name
     FROM loans l
     JOIN accounts a ON a.id = l.account_id
     JOIN users u ON u.id = l.user_id
     LEFT JOIN users r ON r.id = l.reviewed_by
     WHERE (? = 'all' OR l.status = ?)
     ORDER BY l.status = 'pending' DESC, l.created_at ASC
     LIMIT 200");
mysqli_stmt_bind_param($stmt, "ss", $statusFilter, $statusFilter);
mysqli_stmt_execute($stmt);
$loans = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Loan Review</title>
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
            <a href="/teller/cash.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-money-bill-wave w-5 text-center"></i>
                <span>Cash Transactions</span>
            </a>
            <a href="/teller/loans.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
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
                <h1 class="text-lg font-bold text-slate-800">Loan Review</h1>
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



<div class="flex flex-wrap gap-2 mb-5">
    <?php foreach(["pending" => "Pending", "approved" => "Approved", "rejected" => "Rejected", "all" => "All"] as $value => $label): ?>
    <a href="/teller/loans.php?status=<?= $value ?>" class="px-4 py-2 rounded-xl text-sm font-semibold border <?= $statusFilter === $value ? "bg-brand-600 text-ink-800 border-brand-600" : "bg-white text-slate-600 border-slate-200 hover:bg-slate-50" ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<div class="space-y-4">
    <?php foreach($loans as $loan): ?>
    <div class="card p-5">
        <div class="flex flex-col lg:flex-row lg:items-start gap-5">
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    <h3 class="font-bold text-slate-800"><?= htmlspecialchars($loan["full_name"]) ?></h3>
                    <span class="badge <?= ($badgeColors[$loan["status"]] ?? $badgeColors["closed"]) ?>"><?= htmlspecialchars($loan["status"]) ?></span>
                </div>
                <p class="text-xs text-slate-500"><?= htmlspecialchars($loan["email_address"]) ?> &middot; submitted <?= date("d M Y, H:i", strtotime($loan["created_at"])) ?></p>

                <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                    <div><p class="text-xs text-slate-500">Amount</p><p class="font-bold"><?= "Rp " . number_format($loan["amount"], 0, ",", ".") ?></p></div>
                    <div><p class="text-xs text-slate-500">Tenor</p><p class="font-semibold"><?= htmlspecialchars($loan["tenor_months"]) ?> months</p></div>
                    <div><p class="text-xs text-slate-500">Installment</p><p class="font-semibold"><?= "Rp " . number_format(($loan["amount"] * (1 + 0.01 * $loan["tenor_months"])) / $loan["tenor_months"], 0, ",", ".") ?>/mo</p></div>
                    <div><p class="text-xs text-slate-500">Disburse to</p><p class="font-mono"><?= htmlspecialchars($loan["account_number"]) ?></p></div>
                </div>
                <p class="mt-3 text-sm text-slate-600"><span class="font-semibold text-slate-700">Purpose:</span> <?= htmlspecialchars($loan["purpose"]) ?></p>

                <?php if($loan["status"] !== "pending"): ?>
                <p class="mt-2 text-xs text-slate-500">Reviewed by <?= htmlspecialchars($loan["reviewer_name"]) ?> on <?= date("d M Y, H:i", strtotime($loan["reviewed_at"])) ?><?= $loan["review_note"] ? " &middot; " . htmlspecialchars($loan["review_note"]) : "" ?></p>
                <?php endif; ?>
            </div>

            <?php if($loan["status"] === "pending"): ?>
            <form method="POST" action="/handlers/loan-review-handler.php" class="lg:w-80 space-y-3" data-once>
                <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                <input type="hidden" name="id" value="<?= htmlspecialchars($loan["id"]) ?>">
                <div>
                    <label for="note-<?= htmlspecialchars($loan["id"]) ?>" class="form-label">Review Note</label>
                    <input type="text" id="note-<?= htmlspecialchars($loan["id"]) ?>" name="review_note" required maxlength="255" class="form-input" placeholder="Reason for the decision">
                </div>
                <?php if($loan["account_status"] !== "active"): ?>
                <p class="text-xs text-amber-700">Disbursement account is <?= htmlspecialchars($loan["account_status"]) ?>, approval is not possible.</p>
                <?php endif; ?>
                <div class="grid grid-cols-2 gap-2">
                    <button type="submit" name="decision" value="reject" class="btn-secondary"><i class="fa-solid fa-xmark"></i> Reject</button>
                    <button type="submit" name="decision" value="approve" class="btn-primary" <?= $loan["account_status"] !== "active" ? "disabled" : "" ?>><i class="fa-solid fa-check"></i> Approve</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if(count($loans) === 0): ?>
    <div class="card p-8 text-center text-sm text-slate-500">No loan applications here.</div>
    <?php endif; ?>
</div>
        </main>

        <footer class="px-4 sm:px-6 lg:px-8 py-4 text-xs text-slate-400 border-t border-slate-200">
            &copy; <?= date("Y") ?> Alldex. Secure Programming Group Project.
        </footer>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>
