<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/admin_actions.php';
require __DIR__ . '/../includes/landing.php';

$me = require_login();
$pdo = db();

$tabs = [
    'dashboard'    => ['Reports', 'report.view'],
    'products'     => ['Products', 'product.manage'],
    'landing'      => ['Landing', 'product.manage'],
    'inventory'    => ['Inventory', 'inventory.manage'],
    'transactions' => ['Transactions', 'transaction.view'],
    'users'        => ['Users and roles', 'user.manage'],
    'audit'        => ['Audit log', 'audit.view'],
];

$allowed = array_filter($tabs, static fn (array $tab): bool => can($tab[1]));
if (!$allowed) {
    deny('admin area');
}

$tab = is_string($_GET['t'] ?? null) ? $_GET['t'] : array_key_first($allowed);
if (!isset($allowed[$tab])) {
    deny('admin tab ' . substr((string) $tab, 0, 30));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($tab === 'landing') {
        landing_handle_post();
    }
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('The uploaded file is larger than the server allows (post_max_size).');
        redirect('admin/?t=' . $tab);
    }
    handle_admin_post($pdo, $me, $tab);
}

if ($tab === 'transactions' && isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audibrew_transactions.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Order', 'Created', 'Total', 'Cash', 'Payment', 'Kitchen', 'Cashier']);
    $rows = $pdo->query(
        'SELECT o.order_no, o.created_at, o.total, o.cash_received, o.payment_status, o.kitchen_status,
                COALESCE(cu.full_name, cu.username) AS cashier
         FROM orders o LEFT JOIN users cu ON cu.id = o.paid_by ORDER BY o.id DESC'
    );
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    audit('transactions.export');
    exit;
}

$message = flash();

head('Dashboard', 'Dashboard');
?>
<main class="wrap">
    <h1 class="script page-title">Admin</h1>

    <div class="subnav no-print">
        <?php foreach ($allowed as $key => [$label]): ?>
            <a href="?t=<?= e($key) ?>"<?= $tab === $key ? ' class="on"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($message): ?>
        <p class="panel notice no-print"><?= e($message) ?></p>
    <?php endif; ?>

    <?php require __DIR__ . '/../includes/views/admin_' . $tab . '.php'; ?>
</main>
<?php
foot();