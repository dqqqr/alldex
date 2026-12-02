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

Requirements: XAMPP (PHP 8.1 or newer)
 
1. Copy the alldex folder to C:\xampp\htdocs, so the path becomes C:\xampp\htdocs\alldex.
2. Open the XAMPP Control Panel.
3. Open the Apache (httpd.conf) from the Config button next to Apache on the XAMPP Control Panel.
4. Search for 'DocumentRoot'.
5. Replace DocumentRoot "C:/xampp/htdocs" and <Directory "C:/xampp/htdocs"> with DocumentRoot "C:/xampp/htdocs/alldex" and <Directory "C:/xampp/htdocs/alldex">, then save the file.
6. Open the PHP (php.ini) from the Config button next to Apache, make sure extension=gd, extension=fileinfo and extension=mysqli do not start with ';', then save the file.
7. Start the Apache by clicking the Start button on XAMPP Control Panel.
8. Start the MySQL by clicking the Start button on XAMPP Control Panel.
9. Click Admin on the right of the Start MySQL button, and the browser will open phpMyAdmin.
10. Click the Import tab, choose the file alldex/database/alldex.sql, then click Import. The alldex database and all of its tables will be created.
11. Click Admin on the right of the Start Apache button, and the browser will open the Alldex website.
12. And Alldex is ready to use.
 
Note: reset password e-mails are saved as HTML files in alldex/storage/mail-outbox. Open the newest file and click the link inside it.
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
