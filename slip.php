<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$st = db()->prepare('SELECT * FROM orders WHERE id = ?');
$st->execute([(int) ($_GET['id'] ?? 0)]);
$o = $st->fetch() ?: exit('Order not found.');
$it = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$it->execute([$o['id']]);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Order <?= e($o['order_no']) ?></title>
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>"></head><body class="slip-page"<?= isset($_GET['print']) ? ' data-autoprint' : '' ?>>
<div class="slip">
  <div class="c"><b>AUDIBREW CAFÉ</b><br>San Antonio, San Pedro, Laguna</div><hr>
  <div class="c no"><?= e($o['order_no']) ?></div>
  <div class="c"><?= e(date('M d, Y h:i A', strtotime($o['created_at']))) ?></div><hr>
  <?php foreach ($it as $r): ?>
    <div class="l"><span><?= (int) $r['qty'] ?> x <?= e($r['name']) ?> (<?= e($r['size']) ?>)</span><span><?= number_format(($r['unit_price'] + $r['addons_total']) * $r['qty'], 2) ?></span></div>
    <?php if ($r['addons_text']): ?><div class="sm">+ <?= e($r['addons_text']) ?></div><?php endif; ?>
  <?php endforeach; ?>
  <hr><div class="l"><b>TOTAL</b><b><?= money($o['total']) ?></b></div>
  <div>Estimated waiting time: <?= (int) $o['eta_minutes'] ?> minutes</div><hr>
  <div class="c">Please pay in cash at the cashier.</div>
</div>
<p class="c np"><button class="btn" data-print>Print slip</button> <a class="btn ghost" href="<?= url() ?>">New order</a></p>
<script src="<?= url('assets/js/ui.js') ?>"></script>
</body></html>
