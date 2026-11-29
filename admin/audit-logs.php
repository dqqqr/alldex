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

if($user["role"] !== "admin"){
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

$result = mysqli_query($conn, "SELECT DISTINCT action FROM audit_logs ORDER BY action");
$actions = array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), "action");

$actionFilter = (string) ($_GET["action"] ?? "");
$search = trim((string) ($_GET["q"] ?? ""));
$like = "%" . $search . "%";

$stmt = mysqli_prepare($conn,
    "SELECT al.action, al.details, al.ip_address, al.created_at, u.full_name, u.role
     FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
     WHERE (? = '' OR al.action = ?) AND (al.details LIKE ? OR u.full_name LIKE ? OR al.ip_address LIKE ? OR ? = '')
     ORDER BY al.id DESC
     LIMIT 300");
mysqli_stmt_bind_param($stmt, "ssssss", $actionFilter, $actionFilter, $like, $like, $like, $search);
mysqli_stmt_execute($stmt);
$logs = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$dangerActions = ["login_failed", "login_locked", "pin_locked", "idor_blocked"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Audit Logs</title>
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
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Admin Panel</p>
            </div>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
            <a href="/dashboard.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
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
            <a href="/admin/audit-logs.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
                <i class="fa-solid fa-clipboard-list w-5 text-center"></i>
                <span>Audit Logs</span>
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
                <h1 class="text-lg font-bold text-slate-800">Audit Logs</h1>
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



<form method="GET" action="/admin/audit-logs.php" class="card p-4 flex flex-col sm:flex-row gap-3">
    <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" maxlength="100" class="form-input flex-1" placeholder="Search user, details or IP">
    <select name="action" class="form-input sm:w-56">
        <option value="">All actions</option>
        <?php foreach($actions as $action): ?>
        <option value="<?= htmlspecialchars($action) ?>" <?= $actionFilter === $action ? "selected" : "" ?>><?= htmlspecialchars($action) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
</form>

<div class="mt-5 card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-head">Time</th>
                    <th class="table-head">User</th>
                    <th class="table-head">Action</th>
                    <th class="table-head">Details</th>
                    <th class="table-head">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach($logs as $log): ?>
                <tr class="<?= in_array($log["action"], $dangerActions, true) ? "bg-rose-50/40" : "" ?>">
                    <td class="table-cell whitespace-nowrap text-slate-500"><?= date("d M Y, H:i", strtotime($log["created_at"])) ?></td>
                    <td class="table-cell">
                        <p class="font-semibold"><?= htmlspecialchars($log["full_name"] ?? "Guest") ?></p>
                        <p class="text-xs text-slate-500"><?= htmlspecialchars($log["role"] ? ucfirst($log["role"]) : "-") ?></p>
                    </td>
                    <td class="table-cell"><span class="font-mono text-xs <?= in_array($log["action"], $dangerActions, true) ? "text-rose-600 font-semibold" : "" ?>"><?= htmlspecialchars($log["action"]) ?></span></td>
                    <td class="table-cell text-slate-600 max-w-md break-words"><?= htmlspecialchars($log["details"] ?? "-") ?></td>
                    <td class="table-cell">
                        <p class="font-mono text-xs"><?= htmlspecialchars($log["ip_address"]) ?></p>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if(count($logs) === 0): ?>
                <tr><td colspan="5" class="table-cell text-center text-slate-500 py-8">No logs found.</td></tr>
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
