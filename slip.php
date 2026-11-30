<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$st = db()->prepare('SELECT * FROM orders WHERE id = ?');
$st->execute([(int) ($_GET['id'] ?? 0)]);
$o = $st->fetch() ?: exit('Order not found.');

$it = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$it->execute([$o['id']]);
$lines = $it->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order <?= e($o['order_no']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(url('assets/css/slip.css')) ?>">
</head>
<body class="slip-page"<?= isset($_GET['print']) ? ' data-autoprint' : '' ?>>

    <main class="slip">
        <header>
            <h2>Audibrew Café</h2>
            <p class="addr">San Antonio, San Pedro, Laguna</p>
        </header>

        <section class="order-box">
            <div>
                <h4>Order number</h4>
                <div class="no"><?= e($o['order_no']) ?></div>
                <div class="date"><?= e(date('M d, Y h:i A', strtotime($o['created_at']))) ?></div>
            </div>
        </section>

        <section>
            <h4>Your order</h4>
            <div class="items">
                <?php foreach ($lines as $r): ?>
                    <div class="line">
                        <div>
                            <b><?= (int) $r['qty'] ?> × <?= e($r['name']) ?></b> (<?= e($r['size']) ?>)
                            <?php if ($r['addons_text']): ?>
                                <small>+ <?= e($r['addons_text']) ?></small>
                            <?php endif; ?>
                        </div>
                        <span class="price"><?= money(($r['unit_price'] + $r['addons_total']) * $r['qty']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="total">
            <span>Total</span>
            <span class="amount"><?= money($o['total']) ?></span>
        </div>

        <p class="eta">Estimated waiting time: <b><?= (int) $o['eta_minutes'] ?> minutes</b></p>
        <p class="pay">Please pay in cash at the cashier.</p>
    </main>

    <div class="actions">
        <button class="btn" type="button" data-print>Print slip</button>
        <a class="btn ghost" href="<?= e(url()) ?>">New order</a>
    </div>

    <script src="<?= e(url('assets/js/ui.js')) ?>"></script>
</body>
</html>