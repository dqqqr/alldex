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

1. Start MySQL in XAMPP.
2. phpMyAdmin > Import > choose `database/alldex.sql` > Import.
3. Open a terminal in this folder and run:
   ```
   C:\xampp\php\php.exe -S localhost:8000 router.php
   ```
4. Open http://localhost:8000

The database login is written in every file as `mysqli_connect("localhost", "root", "", "alldex")`, the same as the quiz project.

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

## Security

- Prepared statements for every query (SQL injection)
- `htmlspecialchars()` on every output (XSS)
- CSRF token on every POST form, logout included
- Role check at the top of every page and handler
- Customer queries always use `AND user_id = ?` (IDOR)
- Passwords and PINs hashed with `password_hash()` (bcrypt)
- 5 wrong passwords lock the account for 15 minutes, 3 wrong PINs block transfers for 15 minutes
- `session_regenerate_id()` after login, HttpOnly + SameSite session cookie
- Reset password token: random, stored as SHA-256 hash, valid 30 minutes, single use
- Transfer uses a database transaction with `SELECT ... FOR UPDATE` (no double spending)
- Amount must be digits only, with min / max / daily limit and minimum balance
- Photo upload: JPG/PNG only, max 2 MB, real MIME check, random name, re-created with GD, PHP blocked in `files/`
- Audit log for logins, transfers and staff actions
