<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_perm('kitchen.view');

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can('kitchen.update')) {
        deny('kitchen update');
    }
    $next = ['new' => 'preparing', 'preparing' => 'ready', 'ready' => 'served'];
    $st = $pdo->prepare('SELECT kitchen_status FROM orders WHERE id=?');
    $st->execute([(int) ($_POST['id'] ?? 0)]);
    $cur = $st->fetchColumn();
    if ($cur && isset($next[$cur])) {
        $pdo->prepare('UPDATE orders SET kitchen_status=? WHERE id=?')->execute([$next[$cur], (int) $_POST['id']]);
        audit('kitchen.status', 'order id ' . (int) $_POST['id'] . ' to ' . $next[$cur]);
    }
    redirect('kitchen/');
}

$orders = $pdo->query("SELECT * FROM orders WHERE payment_status<>'void' AND kitchen_status<>'served' ORDER BY id")->fetchAll();
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?');
$labels = ['new' => 'New orders', 'preparing' => 'Preparing', 'ready' => 'Ready'];
$actions = ['new' => 'Start preparing', 'preparing' => 'Mark ready', 'ready' => 'Mark served'];
head('Kitchen', 'Kitchen');
?>
<main class="wrap" data-reload="8000">
  <h1 class="script page-title">Kitchen</h1>
  <div class="cols">
  <?php foreach ($labels as $k => $label): ?>
    <section><h2><?= e($label) ?></h2>
    <?php foreach ($orders as $o): if ($o['kitchen_status'] !== $k) { continue; } $items->execute([$o['id']]); ?>
      <div class="kt">
        <b style="font-size:22px"><?= e($o['order_no']) ?></b> <span class="pill <?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span>
        <?php foreach ($items->fetchAll() as $i): ?><div><?= (int) $i['qty'] ?> × <?= e($i['name']) ?> (<?= e($i['size']) ?>)<?= $i['addons_text'] ? '<br><small>+ ' . e($i['addons_text']) . '</small>' : '' ?></div><?php endforeach; ?>
        <form method="post" style="margin-top:10px"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><button class="btn sm"><?= e($actions[$k]) ?></button></form>
      </div>
    <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  </div>
</main>
<?php foot();
