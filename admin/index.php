<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/admin_actions.php';

$me = require_login();
$pdo = db();

$tabs = [
    'dashboard'    => ['Reports', 'report.view'],
    'products'     => ['Products', 'product.manage'],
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
    handle_admin_post($pdo, $me, $tab);
}

if ($tab === 'transactions' && isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audibrew_transactions.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Order', 'Created', 'Total', 'Cash', 'Payment', 'Kitchen']);
    $rows = $pdo->query('SELECT order_no, created_at, total, cash_received, payment_status, kitchen_status FROM orders ORDER BY id DESC');
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    audit('transactions.export');
    exit;
}

$message = flash();

head('Admin', 'Admin');
?>
<main class="wrap">
    <h1 class="script page-title">Admin</h1>

    <div class="subnav">
        <?php foreach ($allowed as $key => [$label]): ?>
            <a href="?t=<?= e($key) ?>"<?= $tab === $key ? ' class="on"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($message): ?>
        <p class="panel notice"><?= e($message) ?></p>
    <?php endif; ?>

    <?php require __DIR__ . '/../includes/views/admin_' . $tab . '.php'; ?>
</main>
<?php
foot();
