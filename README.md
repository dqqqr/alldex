# Alldex

Internet banking web app for the Secure Programming Group Project (AoL).
Native PHP 8 + MySQL (mysqli prepared statements), Tailwind CSS and Font Awesome (local files).

## Roles

| Role | Features |
|---|---|
| Guest | Landing page, savings products, register, login, forgot password |
| Customer | Dashboard, transfer with PIN, account history, beneficiaries (CRUD), loans (CRUD), profile |
| Teller | Open / edit / freeze / close accounts, cash deposit and withdrawal, approve or reject loans |
| Admin | Users (CRUD), savings products (CRUD), audit logs |

## Demo accounts

| Role | E-mail | Password | PIN |
|---|---|---|---|
| Admin | admin@alldex.id | Admin@1234 | - |
| Teller | teller@alldex.id | Teller@1234 | - |
| Customer | budi.santoso@gmail.com | Nasabah@123 | 482915 |
| Customer | siti.rahma@gmail.com | Nasabah@123 | 730264 |

## How to run (XAMPP)

Requirements: PHP 8.1 or newer with the `mysqli` and `gd` extensions (both come with XAMPP), and MySQL / MariaDB.

1. Start MySQL in the XAMPP Control Panel.
2. In phpMyAdmin, create a database named `alldex`, then Import `database/alldex.sql` into it.
3. Start the web server. Pick one:
   - **PHP built-in server** (easiest): open a terminal in this folder and run
     ```
     C:\xampp\php\php.exe -S localhost:8000 router.php
     ```
     then open http://localhost:8000
   - **Apache**: point Apache's `DocumentRoot` at this folder and open http://localhost

The pages use links that start from the site root (for example `/assets/...`), so the app must be served at the root of the site, not from a subfolder like `http://localhost/alldex/`.

## Forgot password e-mail

By default the reset e-mail is saved as an HTML file in `storage/mail-outbox/`. Open the newest file and click the link.
To send real e-mails, open `handlers/forgot-password-handler.php`, set `$sendRealEmail = true` and fill in your Gmail address and App Password.

## Folder structure

```
index.php, login.php, register.php,      guest pages
forgot-password.php, reset-password.php
dashboard.php, profile.php               all logged in roles
customer/  teller/  admin/               pages per role
handlers/                                every form POSTs to a *-handler.php here
files/avatars/                           uploaded profile photos
storage/mail-outbox/                     saved reset e-mails (demo)
database/alldex.sql                      database structure + demo data
assets/                                  Tailwind CSS, Font Awesome, app.js
libs/PHPMailer/                          PHPMailer for sending e-mail
```

## Business rules and limits

### Accounts and sign-in

| Rule | Value |
|---|---|
| Password | At least 8 characters, with an uppercase letter, a lowercase letter and a number |
| Transaction PIN | 6 digits; repeated (`111111`) or sequential (`123456`, `654321`) PINs are rejected |
| Full name | 3-100 characters, letters only |
| Phone number | Indonesian mobile number (`08...`, `628...` or `+628...`) |
| Wrong password | 5 times = login locked for 15 minutes |
| Wrong PIN | 3 times = transfers blocked for 15 minutes |
| Reset password link | Valid 30 minutes, single use; requesting a new link cancels the old one; max 1 e-mail per minute per user |
| Profile photo | JPG or PNG, max 2 MB |

### Transfers

| Rule | Value |
|---|---|
| Amount per transfer | Rp 10.000 - Rp 50.000.000 (whole rupiah only) |
| Daily limit | Rp 100.000.000 per source account |
| Minimum balance | The balance after the transfer must stay at or above the product's minimum balance |
| Note | Optional, max 100 characters |
| Source account | Must belong to the customer and be active |
| Destination account | Must be active, owned by an active customer, and different from the source |
| Beneficiary | Nickname 2-50 characters; your own accounts and duplicates cannot be saved |

### Teller

| Rule | Value |
|---|---|
| Cash deposit / withdrawal | Rp 1 - Rp 100.000.000, active accounts only; a withdrawal cannot exceed the balance |
| Opening an account | Active customers and active products only; optional first deposit up to Rp 100.000.000 |
| Freezing / editing an account | A reason of 5-150 characters is required; frozen accounts cannot send or receive transfers |
| Closing an account | Only when the balance is Rp 0 |

### Loans

| Rule | Value |
|---|---|
| Amount | Rp 1.000.000 - Rp 500.000.000 |
| Tenor | 6, 12, 24 or 36 months |
| Purpose | 10-255 characters |
| Edit / cancel | Only while the application is still pending |
| Review | Teller note of 3-255 characters; an approved loan is paid into the chosen account, which must be active |

### Admin

| Rule | Value |
|---|---|
| Staff accounts | Admins create tellers and admins; customers register themselves and can never become staff |
| Own account | Admins cannot change their own role or status, or delete themselves |
| Deleting a user | Only when they have no money left in open accounts; their accounts are closed and pending loans rejected |
| Deleting a product | Only when no account uses it (otherwise set it inactive) |

## Security (OWASP Top 10:2025)

| OWASP category | What Alldex does | Where |
|---|---|---|
| A01 Broken Access Control | Role check at the top of every page and handler. Customer queries always include `AND user_id = ?`, so customers cannot open or change other customers' data (IDOR). CSRF token on every POST form, logout included | every page, `handlers/` |
| A02 Security Misconfiguration | Internal folders (`database/`, `libs/`, `storage/`), `.sql`, `.md` and dot files return 404; no directory listing. PHP cannot run inside `files/`. Session cookie is HttpOnly + SameSite=Lax with strict mode | `.htaccess`, `files/.htaccess`, `router.php` |
| A03 Software Supply Chain Failures | Tailwind CSS, Font Awesome and PHPMailer are stored in the project instead of loaded from a CDN (only the Inter font comes from Google Fonts) | `assets/`, `libs/` |
| A04 Cryptographic Failures | Passwords and PINs hashed with `password_hash()` (bcrypt). Reset tokens are 32 random bytes; only their SHA-256 hash is stored | `handlers/register-handler.php`, `handlers/forgot-password-handler.php` |
| A05 Injection | Prepared statements for every query (SQL injection). `htmlspecialchars()` on every output (XSS). Strict input validation (digits only for amounts, account numbers and PINs) | everywhere |
| A06 Insecure Design | Transfers and cash use a database transaction with `SELECT ... FOR UPDATE`, and the balance check is inside the `UPDATE` (no double spending). PIN for every transfer, plus per-transfer and daily limits (see Business rules). Transactions get a reference number and are never edited or deleted | `handlers/transfer-handler.php`, `handlers/cash-handler.php` |
| A07 Authentication Failures | Login lockout after 5 wrong passwords, PIN block after 3 wrong PINs. Strong password and PIN rules. `session_regenerate_id()` after login. Same error message for unknown e-mail and wrong password, and the forgot-password page never says whether an e-mail exists. Reset links expire, work once, and are rate limited | `handlers/login-handler.php`, `handlers/transfer-handler.php`, `handlers/forgot-password-handler.php`, `handlers/reset-password-handler.php` |
| A08 Software or Data Integrity Failures | Photo upload checks the extension, real MIME type and image content, then re-creates the image with GD (removes hidden code) and saves it under a random name | `handlers/change-photo-handler.php` |
| A09 Security Logging & Alerting Failures | Audit log for logins (success, failure, lockout), PIN blocks, transfers, cash deposits / withdrawals, loan reviews, opening and editing accounts, and user management, viewable by admins. Details are capped at 255 characters | `admin/audit-logs.php`, `handlers/` |
| A10 Mishandling of Exceptional Conditions | Database connection errors show a generic message; the real error goes to the PHP error log. Balance changes, closing accounts, loan edits / reviews and reset tokens check the number of changed rows before reporting success. Array values in request input are ignored (a tampered `field[]=x` is treated as empty). Text inputs are length-checked against the database column sizes | every page and handler |
