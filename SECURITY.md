# Security Documentation

This document describes the security controls implemented in the Audibrew Café system and the procedures required to operate it securely. It applies the concepts of network security, system security, and web application security to the system.

## 1. Role-Based Access Control

Access is defined in the database (`roles`, `permissions`, `role_permissions`). Every protected page and every state-changing action verifies the permission on the server. Hiding a button is not used as an access control. Role and account status are read from the database on each request, so a deactivated account or a changed role takes effect immediately.

| Permission | Administrator | Cashier | Kitchen |
|---|:---:|:---:|:---:|
| View orders (`order.view`) | Yes | Yes | No |
| Record cash payments (`payment.record`) | Yes | Yes | No |
| Void unpaid orders (`order.void`) | Yes | Yes | No |
| View kitchen board (`kitchen.view`) | Yes | No | Yes |
| Update kitchen status (`kitchen.update`) | Yes | No | Yes |
| Manage products (`product.manage`) | Yes | No | No |
| Manage inventory (`inventory.manage`) | Yes | No | No |
| View reports (`report.view`) | Yes | No | No |
| View and export transactions (`transaction.view`) | Yes | No | No |
| Manage users and roles (`user.manage`) | Yes | No | No |
| View audit log (`audit.view`) | Yes | No | No |

The Customer Kiosk and order submission are public by design. Denied requests are recorded in the audit log as `access.denied`.

## 2. Implemented Controls

| Area | Control |
|---|---|
| Authentication | Passwords are stored with `password_hash()` and verified with `password_verify()`. Default accounts must change their password at the first login. Password policy: at least 10 characters with uppercase, lowercase, and a number. |
| Brute-force protection | Five failed sign-in attempts lock the account for five minutes. Login failures are logged. |
| Session security | `HttpOnly`, `SameSite=Strict`, and `Secure` (when HTTPS is used) cookies, strict session mode, session ID regeneration at login, 30-minute idle timeout, and logout through a protected POST request. |
| Access control | Server-side permission checks on every page and action; separate roles for administrator, cashier, and kitchen. |
| SQL injection | PDO prepared statements with bound parameters for all queries; emulated prepares disabled. |
| Cross-site scripting | Output encoding with `htmlspecialchars()` for all user-controlled values; JSON data embedded with hex-encoded tags; Content Security Policy with `script-src 'self'` and no inline scripts. |
| Cross-site request forgery | Request token on every state-changing form; `SameSite=Strict` session cookie. |
| Input validation | Type, length, range, and whitelist checks for names, prices, quantities, sizes, usernames, and uploads. Prices and totals are recomputed on the server using integer centavos. |
| File upload | Size limit, image content verification, MIME whitelist, random file names, and a rule that prevents script execution in `uploads/`. |
| Error handling | Detailed errors are written to `logs/app.log`; users see a generic message. `display_errors` is disabled. |
| Secrets | Database credentials are kept in `config/config.local.php`. The `config`, `includes`, `database`, and `logs` folders deny web access. |
| Least privilege | The application connects with the `audibrew_app` database account, which has data privileges only (`database/app_user.sql`). |
| Monitoring | The audit log records logins, failures, payments, voids, kitchen updates, product and inventory changes, user management, exports, and denied access. |
| Abuse control | The public order endpoint limits each session to 8 orders per 5 minutes and recomputes all prices on the server. |
| Headers | Set in `.htaccess` (requires `mod_headers`, enabled by default in XAMPP) and in PHP: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, and HSTS under HTTPS. |

## 3. Threat Analysis

| Asset | Threat | Vulnerability | Impact | Control |
|---|---|---|---|---|
| Admin Dashboard | Unauthorized access | Weak or default passwords | Data and configuration exposure | Forced password change, lockout, RBAC |
| Order and payment records | Tampering | Missing server-side authorization | Incorrect sales and stock data | Permission checks, audit log |
| Database | SQL injection | Unsafe query construction | Data theft or deletion | Prepared statements, limited DB account |
| Kiosk and admin pages | Cross-site scripting | Unencoded output | Script execution in staff browsers | Output encoding, CSP |
| Staff sessions | Session hijacking or fixation | Predictable or unprotected sessions | Account takeover | Cookie flags, ID regeneration, timeout |
| Product uploads | Malicious file upload | Weak file validation | Code execution | Content verification, execution blocked in `uploads/` |
| Application | Information disclosure | Detailed error messages | Exposure of paths and credentials | Generic errors, protected log |
| Data | Loss | No backup | Loss of business records | `database/backup.bat`, restore test |

## 4. System and Network Hardening Checklist (XAMPP)

- [ ] Import `audibrew.sql`, run `app_user.sql`, and configure `config/config.local.php`.
- [ ] Change the default account passwords at the first login and remove accounts that are not needed.
- [ ] Set a password for the MySQL `root` account in phpMyAdmin and update `C:\xampp\phpMyAdmin\config.inc.php` accordingly.
- [ ] Restrict phpMyAdmin to local access (keep `Require local` in `C:\xampp\apache\conf\extra\httpd-xampp.conf`).
- [ ] Do not expose Apache or MySQL to the public internet. Allow only the Windows Firewall rules required for the café network.
- [ ] Place the kiosk, cashier, and kitchen devices on a private network segment separate from the guest Wi-Fi.
- [ ] Use a standard Windows account for kiosk operation and keep administrator accounts separate.
- [ ] Remove unused XAMPP sample pages and test files from `C:\xampp\htdocs`.
- [ ] Keep Windows, the browser, and antivirus protection updated.
- [ ] Enable HTTPS before using the system over a network other than a single local computer.
- [ ] Review the audit log and `logs/app.log` weekly.
- [ ] Run `database/backup.bat` daily and test restoration monthly.

## 5. Patch Management Procedure

1. Inventory the XAMPP, PHP, MariaDB, phpMyAdmin, browser, and operating system versions.
2. Check the official vendor update channels for security releases.
3. Assess the priority according to severity and exposure.
4. Back up the project folder and the database.
5. Test the update on a separate copy of the system.
6. Deploy during a period without customer orders.
7. Verify the kiosk order, cashier payment, kitchen update, and admin functions.
8. Record the update, date, affected components, and results.

## 6. Backup and Recovery

- **Backup:** run `database/backup.bat`. Backups are saved to `C:\audibrew_backups\` with a date stamp. Copy them to external storage.
- **Restore:** in phpMyAdmin, select the **Import** tab and import the chosen backup file. Then run `database/app_user.sql` if the application account is missing.
- **Test:** restore a backup to a separate database at least once a month and confirm that orders and stock are intact.

## 7. Incident Response

1. Identify the event from the audit log, error log, or a staff report.
2. Contain the incident by deactivating the affected account and disconnecting the affected device if required.
3. Reset the affected passwords through **Admin → Users and roles**.
4. Restore data from the latest verified backup if records were altered.
5. Document the incident, its cause, the corrective action, and the preventive measures.

## 8. Known Limitations

- The system uses HTTP on XAMPP by default. Credentials and session cookies are not protected in transit until HTTPS is configured.
- Multifactor authentication is not implemented.
- Direct thermal printing is performed through the browser print function.
- Printing and the Great Vibes and Quicksand fonts depend on the kiosk browser and an internet connection for the fonts.
