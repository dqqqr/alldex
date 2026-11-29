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
    "frozen" => "bg-sky-50 text-sky-700 border-sky-200",
    "closed" => "bg-slate-100 text-slate-600 border-slate-200",
];

$stmt = mysqli_prepare($conn,
    "SELECT b.id, b.nickname, a.account_number, a.status AS account_status, u.full_name
     FROM beneficiaries b JOIN accounts a ON a.id = b.account_id JOIN users u ON u.id = a.user_id
     WHERE b.user_id = ?
     ORDER BY b.nickname");
mysqli_stmt_bind_param($stmt, "i", $user["id"]);
mysqli_stmt_execute($stmt);
$beneficiaries = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Beneficiaries</title>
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
            <a href="/customer/beneficiaries.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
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
                <h1 class="text-lg font-bold text-slate-800">Beneficiaries</h1>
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
        <h3 class="font-bold text-slate-800">Add Beneficiary</h3>
        <p class="text-xs text-slate-500 mt-0.5">Save an account you transfer to often.</p>

        <form method="POST" action="/handlers/beneficiary-create-handler.php" class="mt-5 grid gap-4 md:grid-cols-2 2xl:grid-cols-1 items-start">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
            <div>
                <label for="beneficiary-account" class="form-label">Account Number</label>
                <input type="text" id="beneficiary-account" name="account_number" value="<?= htmlspecialchars($old["account_number"] ?? "") ?>" required inputmode="numeric" pattern="[0-9]{10}" maxlength="10" class="form-input font-mono" placeholder="10 digits">
            </div>
            <div>
                <label for="beneficiary-nickname" class="form-label">Nickname</label>
                <input type="text" id="beneficiary-nickname" name="nickname" value="<?= htmlspecialchars($old["nickname"] ?? "") ?>" required maxlength="50" class="form-input" placeholder="e.g. Mom, Landlord">
            </div>
            <button type="submit" class="btn-primary w-full md:col-span-2 2xl:col-span-1"><i class="fa-solid fa-user-plus"></i> Save Beneficiary</button>
        </form>
    </div>

    <div class="card 2xl:col-span-2 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-800">Saved Beneficiaries (<?= count($beneficiaries) ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-head">Nickname</th>
                        <th class="table-head">Account Holder</th>
                        <th class="table-head">Account Number</th>
                        <th class="table-head text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($beneficiaries as $beneficiary): ?>
                    <tr>
                        <td class="table-cell font-semibold"><?= htmlspecialchars($beneficiary["nickname"]) ?></td>
                        <td class="table-cell">
                            <?= htmlspecialchars($beneficiary["full_name"]) ?>
                            <?php if($beneficiary["account_status"] !== "active"): ?>
                            <span class="badge ml-1 <?= ($badgeColors[$beneficiary["account_status"]] ?? $badgeColors["closed"]) ?>"><?= htmlspecialchars($beneficiary["account_status"]) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="table-cell font-mono"><?= htmlspecialchars($beneficiary["account_number"]) ?></td>
                        <td class="table-cell">
                            <div class="flex justify-end gap-2">
                                <a href="/customer/beneficiary-edit.php?id=<?= htmlspecialchars($beneficiary["id"]) ?>" class="btn-small"><i class="fa-regular fa-pen-to-square"></i> Edit</a>
                                <form method="POST" action="/handlers/beneficiary-delete-handler.php" data-confirm="Delete this beneficiary?">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($beneficiary["id"]) ?>">
                                    <button type="submit" class="btn-danger"><i class="fa-regular fa-trash-can"></i> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if(count($beneficiaries) === 0): ?>
                    <tr><td colspan="4" class="table-cell text-center text-slate-500 py-8">No beneficiaries yet.</td></tr>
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
