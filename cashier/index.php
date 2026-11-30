<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_perm('order.view');

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string) ($_POST['action'] ?? '');
    if (!can($act === 'void' ? 'order.void' : 'payment.record')) {
        deny('cashier ' . $act);
    }
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'void') {
        $pdo->prepare("UPDATE orders SET payment_status='void' WHERE id=? AND payment_status='unpaid'")->execute([$id]);
        flash('Order voided.');
        audit('order.void', 'order id ' . $id);
    } elseif (($_POST['action'] ?? '') === 'pay') {
        $cash = (float) ($_POST['cash'] ?? 0);
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');
        $st->execute([$id]);
        $o = $st->fetch();
        if (!$o || $o['payment_status'] !== 'unpaid') {
            flash('This order can no longer be paid.');
            $pdo->rollBack();
        } elseif ($cash < (float) $o['total']) {
            flash('Cash received is less than the order total.');
            $pdo->rollBack();
        } else {
            $pdo->prepare("UPDATE orders SET payment_status='paid', cash_received=?, paid_at=NOW() WHERE id=?")->execute([$cash, $id]);
            $use = $pdo->prepare('SELECT r.ingredient_id, SUM(r.qty * v.factor * oi.qty) AS used FROM order_items oi JOIN variants v ON v.id = oi.variant_id JOIN recipes r ON r.product_id = oi.product_id WHERE oi.order_id = ? GROUP BY r.ingredient_id');
            $use->execute([$id]);
            $upd = $pdo->prepare('UPDATE ingredients SET stock = GREATEST(0, stock - ?) WHERE id = ?');
            foreach ($use->fetchAll() as $r) {
                $upd->execute([$r['used'], $r['ingredient_id']]);
            }
            $pdo->commit();
            flash(sprintf('Payment recorded for %s. Change: %s', $o['order_no'], money($cash - (float) $o['total'])));
            audit('payment.record', $o['order_no'] . ' total ' . $o['total'] . ' cash ' . $cash);
        }
    }
    redirect('cashier/');
}

$q = trim((string) ($_GET['q'] ?? ''));
$st = $pdo->prepare("SELECT * FROM orders WHERE order_no LIKE ? ORDER BY payment_status='unpaid' DESC, id DESC LIMIT 100");
$st->execute(['%' . $q . '%']);
$orders = $st->fetchAll();
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?');
$flash = flash();
head('Cashier', 'Cashier');
?>
<main class="wrap" data-reload="15000">
  <h1 class="script page-title">Cashier</h1>
  <?php if ($flash): ?><p class="panel notice"><?= e($flash) ?></p><?php endif; ?>
  <form class="inline" style="margin:16px 0"><input name="q" value="<?= e($q) ?>" placeholder="Search order number" style="width:240px"><button class="btn sm">Search</button></form>
  <div class="panel tablewrap"><table>
    <tr><th>Order</th><th>Items</th><th>Total</th><th>Estimate</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($orders as $o): $items->execute([$o['id']]); ?>
    <tr>
      <td><b><?= e($o['order_no']) ?></b><br><small><?= e(date('h:i A', strtotime($o['created_at']))) ?></small></td>
      <td><?php foreach ($items->fetchAll() as $i): ?><div><?= (int) $i['qty'] ?> × <?= e($i['name']) ?> (<?= e($i['size']) ?>)<?= $i['addons_text'] ? ' + ' . e($i['addons_text']) : '' ?></div><?php endforeach; ?></td>
      <td><?= money($o['total']) ?></td>
      <td><?= (int) $o['eta_minutes'] ?> min</td>
      <td><span class="pill <?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
      <td><?php if ($o['payment_status'] === 'unpaid'): ?>
        <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
          <input name="cash" type="number" step="0.01" min="<?= e((string) $o['total']) ?>" placeholder="Cash" required>
          <button class="btn sm ok" name="action" value="pay">Record payment</button>
          <button class="btn sm bad" name="action" value="void" formnovalidate data-confirm="Void this order?">Void</button>
        </form><?php else: ?>—<?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="6">No orders found.</td></tr><?php endif; ?>
  </table></div>
</main>
<?php foot();
