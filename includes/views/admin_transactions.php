<?php $orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 200')->fetchAll(); ?>
<p><a class="btn ghost" href="?t=transactions&amp;export=1">Export CSV</a></p>

<div class="panel tablewrap">
    <table>
        <tr><th>Order</th><th>Created</th><th>Total</th><th>Cash</th><th>Payment</th><th>Kitchen</th></tr>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><?= e($order['order_no']) ?></td>
                <td><?= e($order['created_at']) ?></td>
                <td><?= e(money($order['total'])) ?></td>
                <td><?= $order['cash_received'] !== null ? e(money($order['cash_received'])) : '—' ?></td>
                <td><span class="pill <?= e($order['payment_status']) ?>"><?= e($order['payment_status']) ?></span></td>
                <td><?= e($order['kitchen_status']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
