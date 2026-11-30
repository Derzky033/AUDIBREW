# Audibrew Café Integrated Self-Service Kiosk and Inventory Management System

An integrated ordering, cashier, kitchen, and inventory system developed for Audibrew Café, San Antonio, San Pedro, Laguna. The system supports customer self-service ordering, cash payment recording, kitchen order viewing, product management, ingredient-based inventory tracking, and sales reporting.

## Technology Stack

| Layer | Technology |
|---|---|
| Front end | HTML (`index.html` and PHP page templates), CSS, JavaScript |
| Back end | PHP 8.1 or later |
| Database | MySQL / MariaDB |
| Local server | XAMPP (Apache, MySQL) |
| Receipt output | 58 mm thermal receipt printer through the browser print function |

## System Requirements

- Windows 10 or later with XAMPP 8.1 or later installed (PHP 8.1 or later is required).
- A modern browser such as Google Chrome or Microsoft Edge.
- An internet connection for loading the Great Vibes and Quicksand fonts. The system falls back to default fonts when offline.
- A touchscreen or monitor for the kiosk, and a thermal receipt printer installed as a system printer.

## Installation

1. Install XAMPP and open the XAMPP Control Panel.
2. Start the **Apache** and **MySQL** modules.
3. Copy the `audibrew` project folder to the XAMPP web root:

   ```
   C:\xampp\htdocs\audibrew
   ```

4. Open phpMyAdmin at `http://localhost/phpmyadmin`.
5. Select the **Import** tab, choose the file `C:\xampp\htdocs\audibrew\database\audibrew.sql`, and click **Import**. This creates the `audibrew` database, all tables, the role and permission tables, the Audibrew menu, add-ons, ingredients, recipes, and the default staff accounts. Re-importing the file resets all data.
6. Create the limited database account used by the application. In phpMyAdmin, open the **SQL** tab, paste the contents of `database/app_user.sql`, and click **Go**. Change the password in that file before running it.
7. Copy `config/config.local.sample.php` to `config/config.local.php` and set the same database username and password. The file `config/config.php` holds the default values and `base_url`; if the project folder is named differently, set `'base_url'` in `config.local.php` to match it (for example, `/cafe`).
8. Open the system in the browser using the addresses below and sign in with a default account. Each account must change its password at the first login.

## Access Paths

| Interface | Local address | Access |
|---|---|---|
| Customer Kiosk | `http://localhost/audibrew/` | Public |
| Order Slip | `http://localhost/audibrew/slip.php?id={order_id}` | Public |
| Kitchen Interface | `http://localhost/audibrew/kitchen/` | Kitchen or Administrator login |
| Cashier Interface | `http://localhost/audibrew/cashier/` | Cashier or Administrator login |
| Admin Dashboard | `http://localhost/audibrew/admin/` | Administrator login |
| Account and password | `http://localhost/audibrew/account.php` | Any signed-in user |
| Staff Login | `http://localhost/audibrew/login.php` | Staff |

To use the system from other devices on the same network, replace `localhost` with the IP address of the computer running XAMPP (for example, `http://192.168.1.10/audibrew/`).

## Default Accounts

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `admin123` |
| Cashier | `cashier` | `cashier123` |
| Kitchen | `kitchen` | `kitchen123` |

The default passwords are temporary. The system requires each account to set a new password (at least 10 characters with uppercase, lowercase, and a number) at the first login.

## Operating Procedure

1. **Customer ordering.** The customer selects a product on the kiosk, chooses a size and add-ons, adds it to the order, reviews the order, and selects **Confirm order**. An order slip with the order number, items, quantities, total amount, and estimated waiting time is displayed and printed.
2. **Payment.** The customer presents the slip to the cashier. The cashier locates the order, enters the cash received, and selects **Record payment**. The system computes the change and deducts the ingredients from inventory.
3. **Preparation.** The Kitchen Interface displays incoming orders. Kitchen personnel update each order from New to Preparing, Ready, and Served.
4. **Administration.** The administrator manages products, prices, and images, updates stock levels, reviews transactions, and monitors reports and low-stock items.

## Product Images

Product images are uploaded from **Admin → Products → Edit** (JPG, PNG, or WebP, up to 3 MB). Uploaded files are stored in `uploads/products/`. Products without an image display a default cup illustration on the kiosk.

## Home Screen Image

To replace the cup illustration on the kiosk home screen, save an image named `hero.png` (or `hero.jpg`, `hero.webp`, `hero.svg`) in `assets/img/`. A transparent PNG of about 900 × 900 pixels is recommended. Delete the file to restore the default illustration.

## Thermal Printer Setup

1. Install the printer driver and set the thermal printer as the default printer in Windows.
2. In the browser print dialog, set the paper size to 58 mm, margins to **None**, and disable **Headers and footers**.
3. To print without the print dialog, launch Google Chrome for the kiosk computer with the following option:

   ```
   chrome.exe --kiosk --kiosk-printing http://localhost/audibrew/
   ```

## Project Structure

```
audibrew/
├── admin/            Admin Dashboard
├── api/              Menu and order processing endpoints
├── assets/           Stylesheets and scripts
├── cashier/          Cashier Interface
├── config/           Application configuration
├── database/         Database schema and seed data
├── includes/         Shared application code
│   ├── admin_actions.php  Administrator actions and validation
│   └── views/             Admin Dashboard page templates
├── logs/             Application error log (not web-accessible)
├── kitchen/          Kitchen Interface
├── uploads/products/ Uploaded product images
├── index.html        Customer Kiosk (HTML page)
├── login.php         Staff authentication
├── logout.php        Session termination
├── slip.php          Printable order slip
├── account.php       Password change
├── SECURITY.md       Security controls, checklist, and procedures
└── ROADMAP.md        Development plan for the remaining work
```

## Implemented Functions

- Customer kiosk with category filtering, size selection, add-ons, order review, and order confirmation.
- Order slip with order number, items, quantities, total amount, and estimated waiting time.
- Cashier order retrieval, cash payment recording, change computation, and order voiding.
- Kitchen order board with status progression.
- Administrator product management with image upload and size-based pricing.
- Ingredient inventory with restocking, minimum levels, low-stock identification, and automatic ingredient deduction on payment.
- Sales summary, top products, transaction list, and CSV export.
- Role-based access control with database-defined roles and permissions (Administrator, Cashier, Kitchen), enforced on the server for every page and action.
- User management, password change, login lockout, session timeout, and an audit log.
- Prepared statements, output encoding, request tokens, a Content Security Policy, and secure error handling. See `SECURITY.md`.

## Menu Data Notes

The seed data follows the Audibrew printed menu. The Beverages category is loaded as hidden products with no price because prices are not shown on the menu. Set the prices and make the products visible in **Admin → Products**.

## Troubleshooting

| Issue | Resolution |
|---|---|
| Blank page or database error | Confirm that MySQL is running and that the database `audibrew` has been imported. |
| Page not found | Confirm that the folder is located at `C:\xampp\htdocs\audibrew` and that `base_url` in `config/config.php` matches the folder name. |
| Styles or links do not load | Verify the `base_url` setting. |
| Access denied (403) | The signed-in role does not have the required permission. An administrator can review permissions in **Admin → Users and roles**. |
| Account locked | After five failed sign-in attempts the account is locked for five minutes. An administrator can reset the password. |
| A server error message is shown | The details are recorded in `logs/app.log`. |
| Image upload fails | Confirm that the file is a JPG, PNG, or WebP image not larger than 50 MB, and that `uploads/products/` is writable. |
| Upload size limit | Increase `upload_max_filesize` and `post_max_size` in `C:\xampp\php\php.ini`, then restart Apache. |

## Development Status

The current release covers the core operational functions listed above. The development plan for the remaining work is documented in `ROADMAP.md`.
# AUDIBREW
