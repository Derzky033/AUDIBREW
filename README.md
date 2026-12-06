# Audibrew Café Integrated Self-Service Kiosk and Inventory Management System

An integrated ordering, cashier, kitchen, and inventory system developed for Audibrew Café, San Antonio, San Pedro, Laguna. The system supports customer self-service ordering, cash payment recording, kitchen order viewing, product management, ingredient-based inventory tracking, store branding, and sales reporting.

## Technology Stack

| Layer | Technology |
|---|---|
| Front end | HTML (`index.html`) and PHP page templates, CSS, JavaScript |
| Back end | PHP 8.1 or later |
| Database | MySQL / MariaDB |
| Local server | XAMPP (Apache, MySQL) |
| Receipt output | 58 mm thermal receipt printer through the browser print function |

## System Requirements

- Windows 10 or later with XAMPP 8.1 or later installed (PHP 8.1 or later is required).
- A modern browser such as Google Chrome or Microsoft Edge.
- An internet connection for loading the Playfair Display and Inter fonts. The system falls back to default fonts when offline.
- A touchscreen or monitor for the kiosk, and a thermal receipt printer installed as a system printer.

## Installation

1. Install XAMPP and open the XAMPP Control Panel.
2. Start the **Apache** and **MySQL** modules.
3. Copy the `AudibrewFinal` project folder to the XAMPP web root:

   ```
   C:\xampp\htdocs\AudibrewFinal
   ```

4. Open phpMyAdmin at `http://localhost/phpmyadmin`.
5. Select the **Import** tab, choose the file `C:\xampp\htdocs\AudibrewFinal\database\audibrew.sql`, and click **Import**. This creates the `audibrew` database, all tables, the role and permission tables, the Audibrew menu, add-ons, ingredients, recipes, and the default staff accounts. Re-importing the file resets all data.
6. Apply the database updates listed in **Database Updates** below. Run them once after the import.
7. Create the limited database account used by the application. In phpMyAdmin, open the **SQL** tab, paste the contents of `database/app_user.sql`, and click **Go**. Change the password in that file before running it.
8. Copy `config/config.local.sample.php` to `config/config.local.php` and set the same database username and password. The file `config/config.php` holds the default values and `base_url`. The project folder is named `AudibrewFinal`, so `base_url` should be `/AudibrewFinal`.
9. Open the system in the browser using the addresses below and sign in with a default account. Each account must change its password at the first login.

## Access Paths

| Interface | Local address | Access |
|---|---|---|
| Customer Kiosk | `http://localhost/AudibrewFinal/` | Public |
| Order Slip | `http://localhost/AudibrewFinal/slip.php?id={order_id}` | Public |
| Kitchen Interface | `http://localhost/AudibrewFinal/kitchen/` | Kitchen or Administrator login |
| Cashier Interface | `http://localhost/AudibrewFinal/cashier/` | Cashier or Administrator login |
| Admin Dashboard | `http://localhost/AudibrewFinal/admin/` | Administrator login |
| Account and settings | `http://localhost/AudibrewFinal/account.php` | Any signed-in user |
| Staff Login | `http://localhost/AudibrewFinal/login.php` | Staff |

To use the system from other devices on the same network, replace `localhost` with the IP address of the computer running XAMPP (for example, `http://192.168.1.10/AudibrewFinal/`).

## Default Accounts

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `admin123` |
| Cashier | `cashier` | `cashier123` |
| Kitchen | `kitchen` | `kitchen123` |

The default passwords are temporary. The system requires each account to set a new password at the first login.

## Operating Procedure

1. **Customer ordering.** The customer selects a product on the kiosk, optionally searches by name, chooses a size and add-ons, adds it to the order, reviews the order, and selects **Confirm order**. An order slip with the order number, items, quantities, total amount, and estimated waiting time is displayed and printed.
2. **Payment.** The customer presents the slip to the cashier. The cashier searches for the order number, selects the order, and enters the cash received. The system shows the change or the amount still short as the cashier types. After **Confirm payment**, the payment is recorded and the ingredients are deducted from inventory.
3. **Preparation.** The Kitchen Interface displays incoming orders. Kitchen personnel update each order from New to Preparing, Ready, and Served.
4. **Administration.** The administrator manages products, prices, and images, updates stock levels, reviews transactions, monitors reports and low-stock items, and sets the store logo.

## Product Images

Product images are uploaded from **Admin → Products → Edit** (JPG, PNG, or WebP, up to 3 MB). Uploaded files are stored in `uploads/products/`. Products without an image display a default cup illustration on the kiosk.

## Store Logo

The administrator can replace the "A" mark in the header and the kiosk from **Settings → Store logo** (JPG, PNG, or WebP, up to 2 MB). The wordmark "AUDIBREW" stays in place. A transparent PNG with a square shape is recommended. Use **Reset to default** to restore the original mark. The uploaded file is stored in `uploads/logo/`.

## Home Screen Image

To replace the cup illustration on the kiosk home screen, save an image named `hero.png` (or `hero.jpg`, `hero.webp`, `hero.svg`) in `assets/img/`. A transparent PNG of about 900 × 900 pixels is recommended. Delete the file to restore the default illustration.

## Thermal Printer Setup

1. Install the printer driver and set the thermal printer as the default printer in Windows.
2. In the browser print dialog, set the paper size to 58 mm, margins to **None**, and disable **Headers and footers**.
3. To print without the print dialog, launch Google Chrome for the kiosk computer with the following option:

   ```
   chrome.exe --kiosk --kiosk-printing http://localhost/AudibrewFinal/
   ```

## Project Structure

```
AudibrewFinal/
├── admin/            
├── api/            
├── assets/          
├── cashier/          
├── config/         
├── database/      
├── includes/         
│   ├── admin_actions.php  
│   └── views/             
├── kitchen/         
├── logs/             
├── uploads/        
├── index.html      
├── login.php        
├── logout.php        
├── slip.php          
├── account.php       
├── SECURITY.md       
└── ROADMAP.md  
```

## Implemented Functions

- Customer kiosk with category filtering, product search by name, size selection, add-ons, order review, order confirmation, and an idle timeout that returns to the home screen.
- Order slip with order number, items, quantities, total amount, and estimated waiting time.
- Cashier order search by order number, cash payment recording, live change and shortage display, payment confirmation, and order voiding.
- Kitchen order board with status progression.
- Administrator product management with image upload, size-based pricing, and product search.
- Product category creation from the Products page.
- Ingredient inventory with restocking, minimum levels, low-stock identification, inventory search, and automatic ingredient deduction on payment.
- Sales summary, top products, transaction list, and CSV export.
- Store logo upload and reset from Settings.
- Role-based access control with database-defined roles and permissions (Administrator, Cashier, Kitchen), enforced on the server for every page and action.
- User management, password change, login lockout, session timeout, and an audit log.
- Prepared statements, output encoding, request tokens, a Content Security Policy, and secure error handling. See `SECURITY.md`.

## Menu Data Notes

The seed data follows the Audibrew printed menu, including the Frappe, Cheesecake Series, Frappe Premium, Milk Series, Coffee, Milktea, Milktea Premium, and Side Snack categories. The Beverages items (Galaxy Mix Tower, Cuculemonade Tower, RH Tower, Smirn Off, San Mig Pilsen In-can, and Alfonso x Coke) are not yet in the database because the printed menu has no prices for them. Add them in **Admin → Products** once the prices are confirmed.

Ingredient recipes for the current menu are not yet defined, so ingredient deduction applies only to products that have a recipe. See `ROADMAP.md`.

## Troubleshooting

| Issue | Resolution |
|---|---|
| Blank page or database error | Confirm that MySQL is running and that the database `audibrew` has been imported and updated. |
| Page not found | Confirm that the folder is located at `C:\xampp\htdocs\AudibrewFinal` and that `base_url` in `config/config.php` is `/AudibrewFinal`. |
| Styles or links do not load | Verify the `base_url` setting. |
| Access denied (403) | The signed-in role does not have the required permission. An administrator can review permissions in **Admin → Users and roles**. |
| Account locked | After five failed sign-in attempts the account is locked for five minutes. An administrator can reset the password. |
| A server error message is shown | The details are recorded in `logs/app.log`. |
| Image upload fails | Confirm that the file is a JPG, PNG, or WebP image within the size limit (3 MB for products, 2 MB for the logo), and that `uploads/` is writable. |
| Upload size limit | Increase `upload_max_filesize` and `post_max_size` in `C:\xampp\php\php.ini`, then restart Apache. |
| Search box does not appear | Clear the browser cache with Cmd + Shift + R (or Ctrl + F5 on Windows) and confirm the updated `assets/js` files are in place. |

## Development Status

The current release covers the core operational functions listed above. The development plan for the remaining work is documented in `ROADMAP.md`.