<?php

$q = trim((string) ($_GET['q'] ?? ''));
$from = (string) ($_GET['from'] ?? '');
$to = (string) ($_GET['to'] ?? '');
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : '';
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : '';

$st = $pdo->prepare(
    "SELECT o.*,
            cu.full_name AS cashier_full, cu.username AS cashier_user,
            ku.full_name AS kitchen_full, ku.username AS kitchen_user
     FROM orders o
     LEFT JOIN users cu ON cu.id = o.paid_by
     LEFT JOIN users ku ON ku.id = o.kitchen_by
     WHERE o.order_no LIKE ?
       AND (? = '' OR DATE(o.created_at) >= ?)
       AND (? = '' OR DATE(o.created_at) <= ?)
     ORDER BY o.id DESC
     LIMIT 500"
);

$st->execute(['%' . $q . '%', $from, $from, $to, $to]);
$orders = $st->fetchAll();

$paidTotal = 0.0;
$paidCount = 0;
foreach ($orders as $order) {
    if ($order['payment_status'] === 'paid') {
        $paidTotal += (float) $order['total'];
        $paidCount++;
    }
}

$canDelete = can('transaction.delete');
$rangeText = trim(($from !== '' ? $from : 'start') . ' to ' . ($to !== '' ? $to : 'today'));
?>
<form method="get" class="panel toolbar no-print">
    <input type="hidden" name="t" value="transactions">
    <label>Order number<input name="q" value="<?= e($q) ?>" placeholder="e.g. A001" maxlength="20"></label>
    <label>From<input type="date" name="from" value="<?= e($from) ?>"></label>
    <label>To<input type="date" name="to" value="<?= e($to) ?>"></label>
    <button class="btn sm">Search</button>
    <a class="btn sm ghost" href="?t=transactions">Clear</a>
    <button type="button" class="btn sm ghost" data-print>Print</button>
    <a class="btn sm ghost" href="?t=transactions&amp;export=1">Export CSV</a>
</form>

<div class="panel">
    <div class="print-only">
        <h2>Audibrew Café — Sales report</h2>
        <p>Range: <?= e($rangeText) ?> · Printed <?= e(date('M d, Y h:i A')) ?></p>
    </div>
    <div class="totals">
        <span>Paid orders<b><?= $paidCount ?></b></span>
        <span>Total sales<b><?= e(money($paidTotal)) ?></b></span>
    </div>
</div>

<div class="panel tablewrap">
    <table>
        <tr>
            <th>Order</th><th>Created</th><th>Total</th><th>Cash</th><th>Payment</th>
            <th>Kitchen</th><th>Cashier</th><th class="no-print">Action</th>
        </tr>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><?= e($order['order_no']) ?></td>
                <td><?= e($order['created_at']) ?></td>
                <td><?= e(money($order['total'])) ?></td>
                <td><?= $order['cash_received'] !== null ? e(money($order['cash_received'])) : '—' ?></td>
                <td><span class="pill <?= e($order['payment_status']) ?>"><?= e($order['payment_status']) ?></span></td>
                <td>
                    <?= e($order['kitchen_status']) ?>
                    <?php if ($order['kitchen_user']): ?>
                        <div class="by">by <?= e($order['kitchen_full'] ?: $order['kitchen_user']) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= $order['cashier_user'] ? e($order['cashier_full'] ?: $order['cashier_user']) : '—' ?></td>
                <td class="no-print">
                    <?php if ($canDelete): ?>
                        <form method="post" action="?t=transactions" data-confirm="Delete this sales record? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="order_delete">
                            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                            <input type="hidden" name="q" value="<?= e($q) ?>">
                            <input type="hidden" name="from" value="<?= e($from) ?>">
                            <input type="hidden" name="to" value="<?= e($to) ?>">
                            <button class="btn sm bad">Delete</button>
                        </form>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
            <tr><td colspan="8">No records found.</td></tr>
        <?php endif; ?>
    </table>
</div>