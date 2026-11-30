# Development Roadmap

The current release covers the core operational workflow. This roadmap defines the work required to complete the system and the study.

## Phase 1: Menu and Data Completion

- [ ] Verify the printed menu against the database, including the product listed as "Nachos Overload".
- [ ] Set the prices of the Beverages category and make the products visible.
- [ ] Upload an image for every product.
- [ ] Define a recipe for every product, including side snacks and beverages.
- [ ] Add-on management (create, edit, delete) in the Admin Dashboard.
- [ ] Add-on ingredient consumption (for example, extra shot and cream cheese).

## Phase 2: Inventory Management

- [ ] Recipe editor in the Admin Dashboard (ingredients and quantities per product).
- [ ] Inventory movement log recording every deduction, restock, and adjustment with user and time.
- [ ] Manual stock adjustment with a required reason (spoilage, correction, count).
- [ ] Ingredient edit and delete functions.
- [ ] Low-stock notification banner on the Admin Dashboard and Cashier Interface.
- [ ] Optional supplier and purchase record.

## Phase 3: Reports

- [ ] Sales report filtered by date range, product, and category.
- [ ] Daily, weekly, and monthly sales summaries with charts.
- [ ] Inventory consumption and stock status report.
- [ ] Printable and PDF export for all reports.
- [ ] Cashier shift summary and cash reconciliation.

## Phase 4: User and Access Management

- [x] User management (create, deactivate, change role, reset password).
- [x] Role-based access control with database-defined permissions.
- [x] Password change function and forced change of the default credentials.
- [x] Login attempt limiting and session timeout.
- [x] Audit log for administrative and security events.
- [ ] HTTPS configuration for the café network.
- [ ] Multifactor authentication for administrator accounts.
- [ ] Role and permission editor (the permission matrix is currently read-only).

## Phase 5: Order Workflow Enhancements

- [ ] Order status page for customers showing the current preparation status by order number.
- [ ] Automatic expiry of unpaid orders after a configured period.
- [ ] Kitchen notification sound for new orders.
- [ ] Real-time updates for the cashier and kitchen displays without full page reload.
- [ ] Order search by date and status in the Cashier Interface.

## Phase 6: Thermal Printer Integration

- [ ] Direct ESC/POS printing through a local print service, removing the browser print dialog.
- [ ] Printer status handling and reprint function.
- [ ] Optional cashier payment receipt in addition to the order slip.

## Phase 7: Kiosk Experience

- [ ] Touchscreen optimization and full-screen kiosk mode configuration.
- [ ] Idle timeout that clears the order and returns to the home screen.
- [ ] Product descriptions and a search function.
- [ ] Accessibility review (contrast, focus order, text size).
- [ ] Optional dine-in and take-out selection.

## Phase 8: Quality Assurance

- [ ] Functional test cases for each interface and the integration between interfaces.
- [ ] Inventory accuracy test comparing recorded and physical stock.
- [ ] Usability testing with café staff and customers.
- [ ] Security testing against the checklist in `SECURITY.md`, including unauthorized URL access, invalid input, wrong credentials, and HTML markup in output.
- [ ] Defect log and corrections.

## Phase 9: Deployment

- [ ] Installation on the café computer and kiosk device.
- [ ] Automated daily database backup.
- [ ] Static IP configuration for multi-device access on the café network.
- [ ] User manual and administrator manual.
- [ ] Staff training session.

## Phase 10: Study Documentation

- [ ] Chapter III: add the system development methodology (for example, Agile or Waterfall), system architecture, data flow diagrams, entity relationship diagram, and use case diagrams.
- [ ] Chapter III: define the sampling method, respondent count, and statistical treatment (weighted mean, interpretation scale, and a paired-samples test for the hypothesis).
- [ ] Chapter IV: present the survey results, test results, and interpretation.
- [ ] Chapter V: summary of findings, conclusions, and recommendations.
- [ ] Complete the references, appendices, screenshots, and source code listing.
- [ ] Correct the incomplete sentence at the end of the Synthesis in Chapter II, and standardize the spelling of "Brela" and the year of "Noble".

## Progress Summary

| Area | Current Release | Remaining |
|---|---|---|
| Customer Kiosk | Ordering, sizes, add-ons, slip | Idle timeout, search, status page |
| Cashier | Payment recording, void | Reconciliation, advanced search |
| Kitchen | Status board | Sound alerts, real-time updates |
| Admin | Products, inventory, transactions, users, roles, audit log | Recipes, add-ons, advanced reports |
| Printing | Browser printing | Direct ESC/POS |
| Security | RBAC, hashing, lockout, CSRF, CSP, audit log | HTTPS, multifactor authentication, permission editor |
| Documentation | README, roadmap | Manuals, Chapters III to V |
