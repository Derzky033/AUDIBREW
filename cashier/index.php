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
        redirect('cashier/');
    }

    if ($act === 'pay') {
        $cash = (float) ($_POST['cash'] ?? 0);
        $pdo->beginTransaction();

        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $order = $st->fetch();

        if (!$order || $order['payment_status'] !== 'unpaid') {
            $pdo->rollBack();
            flash('This order can no longer be paid.');
            redirect('cashier/');
        }

        if ($cash < (float) $order['total']) {
            $pdo->rollBack();
            flash('Cash received is less than the amount due.');
            redirect('cashier/?o=' . $id);
        }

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
        $deduct = $pdo->prepare('UPDATE ingredients SET stock = GREATEST(0, stock - ?) WHERE id = ?');
        foreach ($use->fetchAll() as $row) {
            $deduct->execute([$row['used'], $row['ingredient_id']]);
        }

        $pdo->commit();
        audit('payment.record', $order['order_no'] . ' total ' . $order['total'] . ' cash ' . $cash);
        redirect('cashier/?done=' . $id);
    }

    redirect('cashier/');
}

$selectedId = (int) ($_GET['o'] ?? 0);
$doneId = (int) ($_GET['done'] ?? 0);

$pending = $pdo->query(
    "SELECT * FROM orders WHERE payment_status = 'unpaid' ORDER BY id DESC LIMIT 200"
)->fetchAll();

$itemsByOrder = [];
foreach ($pdo->query(
    "SELECT oi.* FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     WHERE o.payment_status = 'unpaid'
     ORDER BY oi.id"
)->fetchAll() as $line) {
    $itemsByOrder[$line['order_id']][] = $line;
}

$selected = null;
if ($selectedId > 0) {
    $st = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND payment_status = 'unpaid'");
    $st->execute([$selectedId]);
    $selected = $st->fetch() ?: null;
}

$done = null;
if ($doneId > 0) {
    $st = $pdo->prepare(
        "SELECT o.*, u.full_name AS paid_full, u.username AS paid_user
         FROM orders o LEFT JOIN users u ON u.id = o.paid_by
         WHERE o.id = ? AND o.payment_status = 'paid'"
    );
    $st->execute([$doneId]);
    $done = $st->fetch() ?: null;
}

$flash = flash();
$duty = staff_on_duty();

head('Cashier', 'Cashier');
?>
<style>
.cashier-page {
    max-width: 1180px;
}
.cashier-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}
@media (max-width: 900px) {
    .cashier-grid {
        grid-template-columns: 1fr;
    }
}
.cashier-box {
    padding: 24px;
}
.box-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid rgba(196, 154, 108, 0.22);
}
.box-head h2 {
    margin: 0;
    font-family: 'Playfair Display', serif;
    font-weight: 400;
    font-size: 1.6rem;
    color: #c49a6c;
}
.box-head p {
    margin: 4px 0 0;
    font-size: 0.85rem;
    color: #a8998a;
}
.count {
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    background: rgba(196, 154, 108, 0.16);
    color: #e0b98a;
    font-weight: 600;
}
.queue-search {
    margin-bottom: 16px;
}
.queue-search input {
    width: 100%;
    box-sizing: border-box;
    padding: 12px 16px;
    border-radius: 14px;
}
.queue {
    display: grid;
    gap: 12px;
    max-height: 66vh;
    overflow-y: auto;
    padding-right: 4px;
}
a.order-card {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 10px 16px;
    color: inherit;
    text-decoration: none;
    padding: 16px 18px;
    border: 1px solid rgba(255, 255, 255, 0.07);
    border-radius: 16px;
    background: rgba(0, 0, 0, 0.22);
    transition: border-color 0.15s, background 0.15s, transform 0.15s;
}
a.order-card:hover {
    border-color: rgba(196, 154, 108, 0.45);
    transform: translateY(-1px);
}
a.order-card.active {
    border-color: #c49a6c;
    background: rgba(196, 154, 108, 0.12);
}
.order-no {
    display: block;
    font-size: 1.2rem;
    font-weight: 600;
    letter-spacing: 0.05em;
    color: #f3ebe2;
}
.order-time {
    display: block;
    margin-top: 2px;
    font-size: 0.82rem;
    color: #a8998a;
}
.order-price {
    text-align: right;
    font-size: 1.1rem;
    font-weight: 600;
    color: #e0b98a;
}
.order-lines {
    grid-column: 1 / -1;
    display: grid;
    gap: 4px;
    font-size: 0.95rem;
    color: #e7ddd2;
}
.order-foot {
    grid-column: 1 / -1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 10px;
    border-top: 1px dashed rgba(255, 255, 255, 0.08);
    font-size: 0.85rem;
    color: #a8998a;
}
.eta {
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.05);
    color: #d8ccbd;
}
.selected-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
}
.selected-head b {
    font-size: 1.5rem;
    letter-spacing: 0.05em;
    color: #f3ebe2;
}
.selected-head small {
    display: block;
    margin-top: 2px;
    color: #a8998a;
}
.selected-lines {
    display: grid;
    gap: 8px;
    margin: 18px 0;
    padding: 14px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    color: #e7ddd2;
}
.amount-card {
    padding: 18px 20px;
    border-radius: 16px;
    background: linear-gradient(135deg, rgba(196, 154, 108, 0.2), rgba(196, 154, 108, 0.04));
    border: 1px solid rgba(196, 154, 108, 0.3);
}
.amount-card span {
    display: block;
    font-size: 0.78rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #c9b49a;
}
.amount-card b {
    display: block;
    margin-top: 4px;
    font-family: 'Playfair Display', serif;
    font-size: 2.6rem;
    font-weight: 400;
    color: #f0c99a;
    line-height: 1.1;
}
.confirm-form {
    display: grid;
    gap: 14px;
    margin-top: 20px;
}
.confirm-form input[name="cash"] {
    font-size: 1.25rem;
    padding: 14px 16px;
}
.change-box {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(0, 0, 0, 0.25);
}
.change-box span {
    font-size: 0.78rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #a8998a;
}
.change-box b {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    font-weight: 400;
    color: #d8ccbd;
}
.change-box.ok {
    border-color: rgba(120, 190, 140, 0.45);
    background: rgba(60, 120, 80, 0.14);
}
.change-box.ok b {
    color: #9fe0b1;
}
.change-box.short {
    border-color: rgba(220, 110, 110, 0.5);
    background: rgba(160, 50, 50, 0.16);
}
.change-box.short b {
    color: #f19a9a;
}
.confirm-actions {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 10px;
}
.confirm-actions .btn {
    padding: 14px 20px;
}
.receipt {
    display: grid;
    gap: 14px;
}
.receipt-badge {
    justify-self: start;
    padding: 6px 14px;
    border-radius: 999px;
    background: rgba(60, 120, 80, 0.2);
    color: #9fe0b1;
    font-size: 0.85rem;
    letter-spacing: 0.06em;
}
.receipt-order {
    font-size: 1.5rem;
    font-weight: 600;
    letter-spacing: 0.05em;
    color: #f3ebe2;
}
.receipt-rows {
    display: grid;
    gap: 10px;
    padding: 14px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    color: #d8ccbd;
}
.receipt-rows div {
    display: flex;
    justify-content: space-between;
}
.receipt-change {
    padding: 18px 20px;
    border-radius: 16px;
    background: linear-gradient(135deg, rgba(60, 120, 80, 0.25), rgba(60, 120, 80, 0.05));
    border: 1px solid rgba(120, 190, 140, 0.35);
}
.receipt-change span {
    display: block;
    font-size: 0.78rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #a8c9b1;
}
.receipt-change b {
    display: block;
    margin-top: 4px;
    font-family: 'Playfair Display', serif;
    font-size: 2.6rem;
    font-weight: 400;
    color: #9fe0b1;
    line-height: 1.1;
}
.empty {
    padding: 48px 12px;
    text-align: center;
    color: #a8998a;
    border: 1px dashed rgba(196, 154, 108, 0.25);
    border-radius: 16px;
}
</style>
<main class="wrap cashier-page">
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

    <div class="cashier-grid">
        <section class="panel cashier-box">
            <div class="box-head">
                <div>
                    <h2>Pending payments</h2>
                    <p>Select an order to confirm its payment.</p>
                </div>
                <span class="count"><?= count($pending) ?></span>
            </div>

            <?php if ($pending): ?>
                <div class="queue-search">
                    <input id="order-search" type="search" placeholder="Search order number, e.g. A001" autocomplete="off">
                </div>

                <div class="queue">
                    <?php foreach ($pending as $order): ?>
                        <a class="order-card<?= $selected && (int) $selected['id'] === (int) $order['id'] ? ' active' : '' ?>"
                           href="?o=<?= (int) $order['id'] ?>"
                           data-order="<?= e($order['order_no']) ?>">
                            <div>
                                <span class="order-no"><?= e($order['order_no']) ?></span>
                                <span class="order-time"><?= e(date('h:i A', strtotime($order['created_at']))) ?></span>
                            </div>
                            <div class="order-price"><?= e(money($order['total'])) ?></div>

                            <div class="order-lines">
                                <?php foreach ($itemsByOrder[$order['id']] ?? [] as $item): ?>
                                    <div><?= (int) $item['qty'] ?> × <?= e($item['name']) ?> (<?= e($item['size']) ?>)<?= !empty($item['addons_text']) ? ' + ' . e($item['addons_text']) : '' ?></div>
                                <?php endforeach; ?>
                            </div>

                            <div class="order-foot">
                                <span>Unpaid</span>
                                <span class="eta">Ready in <?= (int) $order['eta_minutes'] ?> min</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>

                <p id="search-empty" class="empty" hidden>No order matches your search.</p>
            <?php else: ?>
                <p class="empty">No pending payments right now.</p>
            <?php endif; ?>
        </section>

        <section class="panel cashier-box">
            <div class="box-head">
                <div>
                    <h2>Payment confirmation</h2>
                    <p><?= $done ? 'Payment recorded.' : 'Enter the cash received from the customer.' ?></p>
                </div>
            </div>

            <?php if ($done): ?>
                <div class="receipt">
                    <span class="receipt-badge">Payment confirmed</span>
                    <div class="receipt-order"><?= e($done['order_no']) ?></div>
                    <div class="receipt-rows">
                        <div><span>Total</span><b><?= e(money($done['total'])) ?></b></div>
                        <div><span>Cash received</span><b><?= e(money((float) $done['cash_received'])) ?></b></div>
                        <div><span>Paid by</span><b><?= e($done['paid_full'] ?: ($done['paid_user'] ?? '—')) ?></b></div>
                    </div>
                    <div class="receipt-change">
                        <span>Change to return</span>
                        <b><?= e(money((float) $done['cash_received'] - (float) $done['total'])) ?></b>
                    </div>
                    <a class="btn ghost" href="?">Next order</a>
                </div>
            <?php elseif ($selected): ?>
                <div class="selected-head">
                    <div>
                        <b><?= e($selected['order_no']) ?></b>
                        <small><?= e(date('h:i A', strtotime($selected['created_at']))) ?></small>
                    </div>
                    <span class="eta">Ready in <?= (int) $selected['eta_minutes'] ?> min</span>
                </div>

                <div class="selected-lines">
                    <?php foreach ($itemsByOrder[$selected['id']] ?? [] as $item): ?>
                        <div><?= (int) $item['qty'] ?> × <?= e($item['name']) ?> (<?= e($item['size']) ?>)<?= !empty($item['addons_text']) ? ' + ' . e($item['addons_text']) : '' ?></div>
                    <?php endforeach; ?>
                </div>

                <div class="amount-card">
                    <span>Amount due</span>
                    <b><?= e(money($selected['total'])) ?></b>
                </div>

                <form method="post" class="confirm-form" data-total="<?= e((string) $selected['total']) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                    <label>Cash received
                        <input name="cash" type="number" step="0.01" inputmode="decimal"
                               min="<?= e((string) $selected['total']) ?>"
                               placeholder="0.00" required autofocus>
                    </label>

                    <div id="change-box" class="change-box idle">
                        <span id="change-label">Change</span>
                        <b id="change-value">₱0.00</b>
                    </div>

                    <div class="confirm-actions">
                        <button class="btn ok" name="action" value="pay">Confirm payment</button>
                        <button class="btn bad" name="action" value="void" formnovalidate data-confirm="Void this order?">Void</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="empty">Select an order from the list on the left to start confirming payment.</p>
            <?php endif; ?>
        </section>
    </div>
</main>
<script src="<?= e(url('assets/js/cashier.js')) ?>" defer></script>
<?php
foot();