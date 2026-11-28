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

$old = $_SESSION["old"] ?? [];
unset($_SESSION["old"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - My Profile</title>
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
            <a href="/customer/loans.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-hand-holding-dollar w-5 text-center"></i>
                <span>Loans</span>
            </a>
            <a href="/profile.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
                <i class="fa-solid fa-user-gear w-5 text-center"></i>
                <span>My Profile</span>
            </a>
            <?php elseif($user["role"] === "teller"): ?>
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
            <a href="/teller/loans.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-file-signature w-5 text-center"></i>
                <span>Loan Review</span>
            </a>
            <a href="/profile.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
                <i class="fa-solid fa-user-gear w-5 text-center"></i>
                <span>My Profile</span>
            </a>
            <?php elseif($user["role"] === "admin"): ?>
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
            <a href="/admin/audit-logs.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors hover:bg-white/5 hover:text-white">
                <i class="fa-solid fa-clipboard-list w-5 text-center"></i>
                <span>Audit Logs</span>
            </a>
            <a href="/profile.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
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
                <h1 class="text-lg font-bold text-slate-800">My Profile</h1>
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



<div class="grid gap-6 lg:grid-cols-3">

    <!-- Change photo -->
    <div class="card p-6">
        <h3 class="font-bold text-slate-800">Profile Photo</h3>
        <p class="text-xs text-slate-500 mt-0.5">JPG or PNG, max 2 MB</p>

        <div class="my-6 flex justify-center">
            <div class="w-32 h-32 rounded-full p-1 bg-gradient-to-tr from-brand-500 to-ink-800 shadow-xl overflow-hidden">
                <?php if(!empty($user["profile_photo_path"])): ?>
                <img src="<?= htmlspecialchars($user["profile_photo_path"]) ?>" class="w-full h-full rounded-full object-cover" alt="Profile photo">
                <?php else: ?>
                <div class="w-full h-full rounded-full bg-slate-100 text-slate-400 flex items-center justify-center">
                    <i class="fa-solid fa-user text-4xl"></i>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <form method="POST" action="/handlers/change-photo-handler.php" enctype="multipart/form-data" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
            <input type="file" id="profile-photo" name="photo" accept="image/png, image/jpeg" required class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-800 hover:file:bg-brand-100 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer focus:outline-none">
            <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-camera"></i> Change Photo</button>
        </form>

        <dl class="mt-6 pt-5 border-t border-slate-100 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Role</dt><dd class="font-semibold"><?= htmlspecialchars(ucfirst($user["role"])) ?></dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Member since</dt><dd class="font-semibold"><?= htmlspecialchars(date("d M Y", strtotime($user["created_at"]))) ?></dd></div>
        </dl>
    </div>

    <div class="lg:col-span-2 space-y-6">

        <!-- Update profile -->
        <div class="card p-6">
            <h3 class="font-bold text-slate-800">Personal Information</h3>
            <p class="text-xs text-slate-500 mt-0.5">Your e-mail is used to sign in. Contact the bank to change it.</p>

            <form method="POST" action="/handlers/update-profile-handler.php" class="mt-5 grid gap-4 sm:grid-cols-2">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                <div class="sm:col-span-2">
                    <label for="profile-name" class="form-label">Full Name</label>
                    <input type="text" id="profile-name" name="full_name" value="<?= htmlspecialchars($old["full_name"] ?? $user["full_name"]) ?>" required maxlength="100" class="form-input">
                </div>
                <div>
                    <label for="profile-email" class="form-label">Email Address</label>
                    <input type="email" id="profile-email" value="<?= htmlspecialchars($user["email_address"]) ?>" disabled class="form-input">
                </div>
                <div>
                    <label for="profile-phone" class="form-label">Phone Number</label>
                    <input type="tel" id="profile-phone" name="phone_number" value="<?= htmlspecialchars($old["phone_number"] ?? $user["phone_number"]) ?>" required maxlength="15" class="form-input">
                </div>
                <div class="sm:col-span-2">
                    <label for="profile-address" class="form-label">Address</label>
                    <textarea id="profile-address" name="address" rows="2" maxlength="255" class="form-input"><?= htmlspecialchars($old["address"] ?? $user["address"]) ?></textarea>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="btn-primary"><i class="fa-regular fa-floppy-disk"></i> Save Changes</button>
                </div>
            </form>
        </div>

        <!-- Change password -->
        <div class="card p-6">
            <h3 class="font-bold text-slate-800">Change Password</h3>
            <form method="POST" action="/handlers/change-password-handler.php" class="mt-5 grid gap-4 sm:grid-cols-3">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                <div>
                    <label for="current-password" class="form-label">Current Password</label>
                    <input type="password" id="current-password" name="current_password" required maxlength="72" autocomplete="current-password" class="form-input">
                </div>
                <div>
                    <label for="new-password" class="form-label">New Password</label>
                    <input type="password" id="new-password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" class="form-input">
                </div>
                <div>
                    <label for="confirm-new-password" class="form-label">Confirm Password</label>
                    <input type="password" id="confirm-new-password" name="confirm_password" required maxlength="72" autocomplete="new-password" class="form-input">
                </div>
                <div class="sm:col-span-3 flex items-center justify-between gap-3">
                    <p class="text-xs text-slate-500">Min. 8 characters with uppercase, lowercase and a number.</p>
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-lock"></i> Update Password</button>
                </div>
            </form>
        </div>

        <?php if($user["role"] === "customer"): ?>
        <!-- Change PIN -->
        <div class="card p-6">
            <h3 class="font-bold text-slate-800">Change Transaction PIN</h3>
            <form method="POST" action="/handlers/change-pin-handler.php" class="mt-5 grid gap-4 sm:grid-cols-3">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                <div>
                    <label for="pin-password" class="form-label">Account Password</label>
                    <input type="password" id="pin-password" name="current_password" required maxlength="72" autocomplete="current-password" class="form-input">
                </div>
                <div>
                    <label for="new-pin" class="form-label">New PIN</label>
                    <input type="password" id="new-pin" name="pin" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" class="form-input">
                </div>
                <div>
                    <label for="confirm-new-pin" class="form-label">Confirm New PIN</label>
                    <input type="password" id="confirm-new-pin" name="confirm_pin" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" class="form-input">
                </div>
                <div class="sm:col-span-3 flex justify-end">
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-key"></i> Update PIN</button>
                </div>
            </form>
        </div>
        <?php endif; ?>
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
