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

$id = (int) ($_GET["id"] ?? 0);

if($id === (int) $user["id"]){
    $_SESSION["error"] = "Use My Profile to change your own data. Admins cannot change their own role or status.";
    header("Location: /admin/users.php");
    exit;
}

$stmt = mysqli_prepare($conn,
    "SELECT id, full_name, email_address, phone_number, role, status, locked_until,
            (locked_until IS NOT NULL AND locked_until > NOW()) AS is_temp_locked
     FROM users WHERE id = ? AND status <> 'inactive'");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$target = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if(!$target){
    $_SESSION["error"] = "User was not found.";
    header("Location: /admin/users.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Edit User</title>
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
            <a href="/admin/users.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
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
                <h1 class="text-lg font-bold text-slate-800">Edit User</h1>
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
    <h3 class="font-bold text-slate-800">Edit <?= htmlspecialchars($target["full_name"]) ?></h3>
    <p class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($target["email_address"]) ?> &middot; <?= htmlspecialchars(ucfirst($target["role"])) ?></p>

    <?php if($target["is_temp_locked"]): ?>
    <div class="mt-4 p-3.5 rounded-xl bg-orange-50 border border-orange-200 text-sm text-orange-800">
        <i class="fa-solid fa-user-lock"></i> Login is temporarily locked until <?= date("d M Y, H:i", strtotime($target["locked_until"])) ?> because of failed login attempts. Saving with status "Active" will unlock it.
    </div>
    <?php endif; ?>

    <form method="POST" action="/handlers/user-update-handler.php" class="mt-5 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
        <input type="hidden" name="id" value="<?= htmlspecialchars($target["id"]) ?>">
        <div>
            <label for="edit-name" class="form-label">Full Name</label>
            <input type="text" id="edit-name" name="full_name" value="<?= htmlspecialchars($target["full_name"]) ?>" required maxlength="100" class="form-input">
        </div>
        <div>
            <label for="edit-phone" class="form-label">Phone Number</label>
            <input type="tel" id="edit-phone" name="phone_number" value="<?= htmlspecialchars($target["phone_number"]) ?>" required maxlength="15" class="form-input">
        </div>

        <?php if($target["role"] !== "customer"): ?>
        <div>
            <label for="edit-role" class="form-label">Role</label>
            <select id="edit-role" name="role" class="form-input">
                <option value="teller" <?= $target["role"] === "teller" ? "selected" : "" ?>>Teller</option>
                <option value="admin" <?= $target["role"] === "admin" ? "selected" : "" ?>>Administrator</option>
            </select>
        </div>
        <?php endif; ?>

        <div>
            <label for="edit-status" class="form-label">Status</label>
            <select id="edit-status" name="status" class="form-input">
                <option value="active" <?= $target["status"] === "active" ? "selected" : "" ?>>Active</option>
                <option value="locked" <?= $target["status"] === "locked" ? "selected" : "" ?>>Locked (cannot sign in)</option>
            </select>
        </div>

        <div class="flex gap-3">
            <a href="/admin/users.php" class="btn-secondary flex-1">Cancel</a>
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
