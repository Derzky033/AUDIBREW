<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

require_perm('kitchen.view');

$pdo = db();
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can('kitchen.update')) {
        deny('kitchen update');
    }

    $next = ['new' => 'preparing', 'preparing' => 'ready', 'ready' => 'served'];
    $id = (int) ($_POST['id'] ?? 0);
    $st = $pdo->prepare("SELECT order_no, kitchen_status FROM orders WHERE id = ? AND payment_status = 'paid'");
    $st->execute([$id]);
    $order = $st->fetch();

    if ($order && isset($next[$order['kitchen_status']])) {
        $pdo->prepare('UPDATE orders SET kitchen_status = ?, kitchen_by = ?, kitchen_at = NOW() WHERE id = ?')
            ->execute([$next[$order['kitchen_status']], $me['id'], $id]);
        audit('kitchen.status', $order['order_no'] . ' to ' . $next[$order['kitchen_status']]);
    }

    redirect('kitchen/');
}

$orders = $pdo->query(
    "SELECT o.*, u.full_name AS by_full, u.username AS by_user
     FROM orders o
     LEFT JOIN users u ON u.id = o.kitchen_by
     WHERE o.payment_status = 'paid' AND o.kitchen_status <> 'served'
     ORDER BY o.id"
)->fetchAll();
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$labels = ['new' => 'New orders', 'preparing' => 'Preparing', 'ready' => 'Ready'];
$actions = ['new' => 'Start preparing', 'preparing' => 'Mark ready', 'ready' => 'Mark served'];
$duty = staff_on_duty();

head('Kitchen', 'Kitchen');
?>
<main class="wrap" data-reload="8000">
    <h1 class="script page-title">Kitchen</h1>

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

    <div class="cols">
        <?php foreach ($labels as $status => $label): ?>
            <section>
                <h2><?= e($label) ?></h2>
                <?php foreach (array_filter($orders, static fn (array $o): bool => $o['kitchen_status'] === $status) as $order): ?>
                    <?php $items->execute([$order['id']]); ?>
                    <div class="kt">
                        <b><?= e($order['order_no']) ?></b>
                        <span class="pill <?= e($order['payment_status']) ?>"><?= e($order['payment_status']) ?></span>
                        <?php foreach ($items->fetchAll() as $item): ?>
                            <div>
                                <?= (int) $item['qty'] ?> × <?= e($item['name']) ?> (<?= e($item['size']) ?>)
                                <?php if ($item['addons_text']): ?>
                                    <br><small>+ <?= e($item['addons_text']) ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($order['by_user']): ?>
                            <div class="by">
                                Last updated by <?= e($order['by_full'] ?: $order['by_user']) ?>
                                · <?= e(date('h:i A', strtotime((string) $order['kitchen_at']))) ?>
                            </div>
                        <?php endif; ?>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                            <button class="btn sm"><?= e($actions[$status]) ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</main>
<?php
foot();