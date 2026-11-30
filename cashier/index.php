<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

require_perm('order.view');

$pdo = db();
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string) ($_POST['action'] ?? '');
    if (!can($act === 'void' ? 'order.void' : 'payment.record')) {
        deny('cashier ' . $act);
    }

    $id = (int) ($_POST['id'] ?? 0);

    if ($act === 'void') {
        $pdo->prepare("UPDATE orders SET payment_status = 'void' WHERE id = ? AND payment_status = 'unpaid'")->execute([$id]);
        flash('Order voided.');
        audit('order.void', 'order id ' . $id);
    } elseif ($act === 'pay') {
        $cash = (float) ($_POST['cash'] ?? 0);
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $order = $st->fetch();

        if (!$order || $order['payment_status'] !== 'unpaid') {
            flash('This order can no longer be paid.');
            $pdo->rollBack();
        } elseif ($cash < (float) $order['total']) {
            flash('Cash received is less than the order total.');
            $pdo->rollBack();
        } else {
            $pdo->prepare("UPDATE orders SET payment_status = 'paid', cash_received = ?, paid_at = NOW(), paid_by = ? WHERE id = ?")
                ->execute([$cash, $me['id'], $id]);

            $use = $pdo->prepare(
                'SELECT r.ingredient_id, SUM(r.qty * v.factor * oi.qty) AS used
                 FROM order_items oi
                 JOIN variants v ON v.id = oi.variant_id
                 JOIN recipes r ON r.product_id = oi.product_id
                 WHERE oi.order_id = ?
                 GROUP BY r.ingredient_id'
            );
            $use->execute([$id]);
            $upd = $pdo->prepare('UPDATE ingredients SET stock = GREATEST(0, stock - ?) WHERE id = ?');
            foreach ($use->fetchAll() as $row) {
                $upd->execute([$row['used'], $row['ingredient_id']]);
            }

            $pdo->commit();
            flash(sprintf('Payment recorded for %s. Change: %s', $order['order_no'], money($cash - (float) $order['total'])));
            audit('payment.record', $order['order_no'] . ' total ' . $order['total'] . ' cash ' . $cash);
        }
    }

    redirect('cashier/');
}

$q = trim((string) ($_GET['q'] ?? ''));
$st = $pdo->prepare(
    "SELECT o.*, u.full_name AS paid_full, u.username AS paid_user
     FROM orders o
     LEFT JOIN users u ON u.id = o.paid_by
     WHERE o.order_no LIKE ?
     ORDER BY o.payment_status = 'unpaid' DESC, o.id DESC
     LIMIT 100"
);
$st->execute(['%' . $q . '%']);
$orders = $st->fetchAll();
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$flash = flash();
$duty = staff_on_duty();

head('Cashier', 'Cashier');
?>
<main class="wrap" data-reload="15000">
    <h1 class="script page-title">Cashier</h1>

    <div class="duty">
        <?php foreach ($duty as $person): ?>
            <div class="duty-item">
                <?= avatar_html($person['avatar'], display_name($person)) ?>
                <span><?= e(display_name($person)) ?> <small>· <?= e(role_label($person['role'])) ?></small></span>
            </div>
        <?php endforeach; ?>
        <?php if (!$duty): ?>
            <span class="hint">No cashier or kitchen staff signed in during the last 12 hours.</span>
        <?php endif; ?>
    </div>

    <?php if ($flash): ?>
        <p class="notice"><?= e($flash) ?></p>
    <?php endif; ?>

    <form method="get" class="toolbar">
        <label>Order number<input name="q" value="<?= e($q) ?>" placeholder="Search order number"></label>
        <button class="btn sm">Search</button>
    </form>

    <div class="panel tablewrap">
        <table>
            <tr>
                <th>Order</th><th>Items</th><th>Total</th><th>Estimate</th>
                <th>Status</th><th>Paid by</th><th>Action</th>
            </tr>
            <?php foreach ($orders as $order): ?>
                <?php $items->execute([$order['id']]); ?>
                <tr>
                    <td>
                        <b><?= e($order['order_no']) ?></b>
                        <div class="by"><?= e(date('h:i A', strtotime($order['created_at']))) ?></div>
                    </td>
                    <td>
                        <?php foreach ($items->fetchAll() as $item): ?>
                            <div><?= (int) $item['qty'] ?> × <?= e($item['name']) ?> (<?= e($item['size']) ?>)<?= $item['addons_text'] ? ' + ' . e($item['addons_text']) : '' ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td><?= money($order['total']) ?></td>
                    <td><?= (int) $order['eta_minutes'] ?> min</td>
                    <td><span class="pill <?= e($order['payment_status']) ?>"><?= e($order['payment_status']) ?></span></td>
                    <td><?= $order['paid_user'] ? e($order['paid_full'] ?: $order['paid_user']) : '—' ?></td>
                    <td>
                        <?php if ($order['payment_status'] === 'unpaid'): ?>
                            <form method="post" class="inline">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                                <input name="cash" type="number" step="0.01" min="<?= e((string) $order['total']) ?>" placeholder="Cash" required>
                                <button class="btn sm ok" name="action" value="pay">Record payment</button>
                                <button class="btn sm bad" name="action" value="void" formnovalidate data-confirm="Void this order?">Void</button>
                            </form>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?>
                <tr><td colspan="7">No orders found.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</main>
<?php
foot();