<?php

$today = $pdo->query(
    "SELECT COALESCE(SUM(total), 0) AS sales, COUNT(*) AS orders
     FROM orders WHERE payment_status = 'paid' AND DATE(paid_at) = CURDATE()"
)->fetch();
$unpaid = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'unpaid'")->fetchColumn();
$lowStock = $pdo->query('SELECT * FROM ingredients WHERE stock <= min_stock ORDER BY name')->fetchAll();
$topProducts = $pdo->query(
    "SELECT oi.name, SUM(oi.qty) AS sold
     FROM order_items oi JOIN orders o ON o.id = oi.order_id
     WHERE o.payment_status = 'paid'
     GROUP BY oi.name ORDER BY sold DESC LIMIT 5"
)->fetchAll();
$duty = staff_on_duty();
?>
<div class="toolbar no-print">
    <button type="button" class="btn sm" data-print>Print report</button>
</div>

<div class="print-only">
    <h2>Audibrew Café — Daily report</h2>
    <p>Printed <?= e(date('M d, Y h:i A')) ?></p>
</div>

<div class="stats">
    <div>Sales today<b><?= e(money($today['sales'])) ?></b></div>
    <div>Paid orders today<b><?= (int) $today['orders'] ?></b></div>
    <div>Unpaid orders<b><?= $unpaid ?></b></div>
    <div>Low-stock items<b><?= count($lowStock) ?></b></div>
</div>

<div class="grid-2">
    <div class="panel">
        <h2>Top products</h2>
        <?php foreach ($topProducts as $product): ?>
            <div class="crow"><span><?= e($product['name']) ?></span><b><?= (int) $product['sold'] ?> sold</b></div>
        <?php endforeach; ?>
        <?php if (!$topProducts): ?><p class="muted">No paid orders yet.</p><?php endif; ?>
    </div>

    <div class="panel">
        <h2>Low stock</h2>
        <?php foreach ($lowStock as $item): ?>
            <div class="crow low">
                <span><?= e($item['name']) ?></span>
                <span><?= (float) $item['stock'] ?> <?= e($item['unit']) ?> (min <?= (float) $item['min_stock'] ?>)</span>
            </div>
        <?php endforeach; ?>
        <?php if (!$lowStock): ?><p class="muted">All ingredients are above their minimum levels.</p><?php endif; ?>
    </div>
</div>

<div class="panel">
    <h2>Staff on duty</h2>
    <div class="duty">
        <?php foreach ($duty as $person): ?>
            <div class="duty-item">
                <?= avatar_html($person['avatar'], display_name($person)) ?>
                <span><?= e(display_name($person)) ?> <small>· <?= e(role_label($person['role'])) ?></small></span>
            </div>
        <?php endforeach; ?>
        <?php if (!$duty): ?><span class="hint">No cashier or kitchen staff signed in during the last 12 hours.</span><?php endif; ?>
    </div>
</div>