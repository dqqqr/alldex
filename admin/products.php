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
    "inactive" => "bg-slate-100 text-slate-600 border-slate-200",
    "closed" => "bg-slate-100 text-slate-600 border-slate-200",
];

$result = mysqli_query($conn, "SELECT p.*, (SELECT COUNT(*) FROM accounts a WHERE a.product_id = p.id) AS account_count FROM products p ORDER BY p.is_active DESC, p.id");
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alldex - Savings Products</title>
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
            <a href="/admin/products.php" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors bg-brand-600 text-ink-800 font-semibold">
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
                <h1 class="text-lg font-bold text-slate-800">Savings Products</h1>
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
        <h3 class="font-bold text-slate-800">Add Product</h3>
        <form method="POST" action="/handlers/product-create-handler.php" class="mt-5 grid gap-4 md:grid-cols-2 2xl:grid-cols-1 items-start">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
            <?php $product = $old; ?>
            <?php $isActive = !isset($product["is_active"]) || (string) $product["is_active"] === "1"; ?>
            <div>
                <label for="product-name" class="form-label">Product Name</label>
                <input type="text" id="product-name" name="name" value="<?= htmlspecialchars($product["name"] ?? "") ?>" required maxlength="100" class="form-input">
            </div>
            <div>
                <label for="product-description" class="form-label">Description</label>
                <textarea id="product-description" name="description" rows="3" required maxlength="500" class="form-input"><?= htmlspecialchars($product["description"] ?? "") ?></textarea>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="product-interest" class="form-label">Interest %</label>
                    <input type="text" id="product-interest" name="interest_rate" value="<?= htmlspecialchars($product["interest_rate"] ?? "") ?>" required inputmode="decimal" maxlength="6" class="form-input" placeholder="0.50">
                </div>
                <div>
                    <label for="product-min" class="form-label">Min. Bal.</label>
                    <input type="text" id="product-min" name="min_balance" value="<?= htmlspecialchars(isset($product["min_balance"]) && $product["min_balance"] !== "" ? (string) (int) $product["min_balance"] : "") ?>" required inputmode="numeric" maxlength="12" class="form-input" placeholder="50000">
                </div>
                <div>
                    <label for="product-fee" class="form-label">Fee / Month</label>
                    <input type="text" id="product-fee" name="monthly_fee" value="<?= htmlspecialchars(isset($product["monthly_fee"]) && $product["monthly_fee"] !== "" ? (string) (int) $product["monthly_fee"] : "") ?>" required inputmode="numeric" maxlength="12" class="form-input" placeholder="5000">
                </div>
            </div>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" <?= $isActive ? "checked" : "" ?> class="w-4 h-4 rounded text-brand-800 border-slate-300">
                <span class="text-sm text-slate-700">Active (customers can choose this product)</span>
            </label>
            <button type="submit" class="btn-primary w-full md:col-span-2 2xl:col-span-1"><i class="fa-solid fa-plus"></i> Add Product</button>
        </form>
    </div>

    <div class="2xl:col-span-2 card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-head">Product</th>
                        <th class="table-head">Interest</th>
                        <th class="table-head">Min. Balance</th>
                        <th class="table-head">Fee / Month</th>
                        <th class="table-head">Accounts</th>
                        <th class="table-head text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($products as $row): ?>
                    <tr>
                        <td class="table-cell">
                            <p class="font-semibold"><?= htmlspecialchars($row["name"]) ?> <?= $row["is_active"] ? "" : '<span class="badge ' . ($badgeColors["inactive"] ?? $badgeColors["closed"]) . '">inactive</span>' ?></p>
                            <p class="text-xs text-slate-500 min-w-56 max-w-80"><?= htmlspecialchars($row["description"]) ?></p>
                        </td>
                        <td class="table-cell"><?= htmlspecialchars(number_format((float) $row["interest_rate"], 2)) ?>%</td>
                        <td class="table-cell whitespace-nowrap"><?= "Rp " . number_format($row["min_balance"], 0, ",", ".") ?></td>
                        <td class="table-cell whitespace-nowrap"><?= "Rp " . number_format($row["monthly_fee"], 0, ",", ".") ?></td>
                        <td class="table-cell"><?= htmlspecialchars($row["account_count"]) ?></td>
                        <td class="table-cell">
                            <div class="flex justify-end gap-2">
                                <a href="/admin/product-edit.php?id=<?= htmlspecialchars($row["id"]) ?>" class="btn-small"><i class="fa-regular fa-pen-to-square"></i> Edit</a>
                                <form method="POST" action="/handlers/product-delete-handler.php" data-confirm="Delete product <?= htmlspecialchars($row["name"]) ?>?">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION["csrf_token"] ?>">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($row["id"]) ?>">
                                    <button type="submit" class="btn-danger"><i class="fa-regular fa-trash-can"></i> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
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
