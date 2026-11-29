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

$old = $_SESSION["old"] ?? [];
unset($_SESSION["old"]);

$badgeColors = [
    "active" => "bg-emerald-50 text-emerald-700 border-emerald-200",
    "locked" => "bg-orange-50 text-orange-700 border-orange-200",
    "inactive" => "bg-slate-100 text-slate-600 border-slate-200",
    "closed" => "bg-slate-100 text-slate-600 border-slate-200",
];

$search = trim((string) ($_GET["q"] ?? ""));
$roleFilter = (string) ($_GET["role"] ?? "");

if(!in_array($roleFilter, ["", "admin", "teller", "customer"], true)){
    $roleFilter = "";
}

$like = "%" . $search . "%";

$stmt = mysqli_prepare($conn,
    "SELECT u.id, u.full_name, u.email_address, u.role, u.status, u.profile_photo_path,
            (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS is_temp_locked,
            (SELECT COUNT(*) FROM accounts a WHERE a.user_id = u.id AND a.status <> 'closed') AS account_count
     FROM users u
     WHERE (u.full_name LIKE ? OR u.email_address LIKE ?) AND (? = '' OR u.role = ?)
     ORDER BY u.status = 'inactive', u.created_at DESC
     LIMIT 200");
mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $roleFilter, $roleFilter);
mysqli_stmt_execute($stmt);
$users = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Users</title>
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
                <h1 class="text-lg font-bold text-slate-800">Users</h1>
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
        <h3 class="font-bold text-slate-800">Create Staff Account</h3>
        <p class="text-xs text-slate-500 mt-0.5">Customers register by themselves. Staff accounts are created here.</p>

        <form method="POST" action="/handlers/user-create-handler.php" class="mt-5 grid gap-4 md:grid-cols-2 2xl:grid-cols-1 items-start" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
            <div>
                <label for="staff-name" class="form-label">Full Name</label>
                <input type="text" id="staff-name" name="full_name" value="<?= htmlspecialchars($old["full_name"] ?? "") ?>" required maxlength="100" class="form-input">
            </div>
            <div>
                <label for="staff-email" class="form-label">Email Address</label>
                <input type="email" id="staff-email" name="email" value="<?= htmlspecialchars($old["email"] ?? "") ?>" required maxlength="256" class="form-input">
            </div>
            <div>
                <label for="staff-phone" class="form-label">Phone Number</label>
                <input type="tel" id="staff-phone" name="phone_number" value="<?= htmlspecialchars($old["phone_number"] ?? "") ?>" required maxlength="15" class="form-input">
            </div>
            <div>
                <label for="staff-role" class="form-label">Role</label>
                <select id="staff-role" name="role" class="form-input">
                    <option value="teller" <?= ($old["role"] ?? "") === "teller" ? "selected" : "" ?>>Teller</option>
                    <option value="admin" <?= ($old["role"] ?? "") === "admin" ? "selected" : "" ?>>Administrator</option>
                </select>
            </div>
            <div>
                <label for="staff-password" class="form-label">Temporary Password</label>
                <input type="password" id="staff-password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" class="form-input">
                <p class="text-xs text-slate-500 mt-1">Share it privately. The staff should change it after the first login.</p>
            </div>
            <button type="submit" class="btn-primary w-full md:col-span-2 2xl:col-span-1"><i class="fa-solid fa-user-plus"></i> Create Staff</button>
        </form>
    </div>

    <div class="2xl:col-span-2 space-y-4">
        <form method="GET" action="/admin/users.php" class="card p-4 flex flex-col sm:flex-row gap-3">
            <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" maxlength="100" class="form-input flex-1" placeholder="Search name or e-mail">
            <select name="role" class="form-input sm:w-40">
                <option value="">All roles</option>
                <?php foreach(["admin", "teller", "customer"] as $role): ?>
                <option value="<?= $role ?>" <?= $roleFilter === $role ? "selected" : "" ?>><?= htmlspecialchars(ucfirst($role)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-head">User</th>
                            <th class="table-head">Role</th>
                            <th class="table-head">Status</th>
                            <th class="table-head">Accounts</th>
                            <th class="table-head text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach($users as $row): ?>
                        <tr>
                            <td class="table-cell">
                                <div class="flex items-center gap-3">
                                    <?php if($row["profile_photo_path"]): ?>
                                    <img src="<?= htmlspecialchars($row["profile_photo_path"]) ?>" alt="" class="w-9 h-9 rounded-full object-cover">
                                    <?php else: ?>
                                    <span class="w-9 h-9 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center"><i class="fa-solid fa-user text-sm"></i></span>
                                    <?php endif; ?>
                                    <div>
                                        <p class="font-semibold"><?= htmlspecialchars($row["full_name"]) ?><?= (int) $row["id"] === (int) $user["id"] ? " <span class=\"text-xs text-brand-800\">(you)</span>" : "" ?></p>
                                        <p class="text-xs text-slate-500"><?= htmlspecialchars($row["email_address"]) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-cell"><?= htmlspecialchars(ucfirst($row["role"])) ?></td>
                            <td class="table-cell">
                                <span class="badge <?= ($badgeColors[$row["status"]] ?? $badgeColors["closed"]) ?>"><?= htmlspecialchars($row["status"]) ?></span>
                                <?php if($row["is_temp_locked"]): ?>
                                <span class="badge <?= ($badgeColors["locked"] ?? $badgeColors["closed"]) ?>">login lock</span>
                                <?php endif; ?>
                            </td>
                            <td class="table-cell"><?= $row["role"] === "customer" ? htmlspecialchars($row["account_count"]) : "-" ?></td>
                            <td class="table-cell">
                                <?php if((int) $row["id"] !== (int) $user["id"] && $row["status"] !== "inactive"): ?>
                                <div class="flex justify-end gap-2">
                                    <a href="/admin/user-edit.php?id=<?= htmlspecialchars($row["id"]) ?>" class="btn-small"><i class="fa-regular fa-pen-to-square"></i> Edit</a>
                                    <form method="POST" action="/handlers/user-delete-handler.php" data-confirm="Delete <?= htmlspecialchars($row["full_name"]) ?>? The user will not be able to sign in anymore.">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($row["id"]) ?>">
                                        <button type="submit" class="btn-danger"><i class="fa-regular fa-trash-can"></i> Delete</button>
                                    </form>
                                </div>
                                <?php elseif($row["status"] === "inactive"): ?>
                                <p class="text-right text-xs text-slate-400">Deleted</p>
                                <?php else: ?>
                                <a href="/profile.php" class="btn-small float-right">My profile</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if(count($users) === 0): ?>
                        <tr><td colspan="5" class="table-cell text-center text-slate-500 py-8">No users found.</td></tr>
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
