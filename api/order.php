<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');

function fail(string $m, int $code = 422): never { http_response_code($code); echo json_encode(['error' => $m]); exit; }

$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in) || empty($in['items']) || !is_array($in['items']) || count($in['items']) > 30) {
    fail('The order is empty or invalid.');
}

$times = array_filter($_SESSION['ord_times'] ?? [], static fn ($t) => $t > time() - 300);
if (count($times) >= 8) {
    fail('Too many orders were submitted. Please wait a few minutes.', 429);
}

$pdo = db();
$vq = $pdo->prepare('SELECT v.id, v.product_id, v.size, v.price, p.name FROM variants v JOIN products p ON p.id = v.product_id WHERE v.id = ? AND p.is_active = 1 AND v.price > 0');
$aq = $pdo->prepare('SELECT id, name, price FROM addons WHERE id = ?');
$need = [];
$lines = [];
$cents = 0;
$cups = 0;

foreach ($in['items'] as $it) {
    $qty = (int) ($it['qty'] ?? 0);
    if ($qty < 1 || $qty > 20) {
        fail('Invalid quantity.');
    }
    $vq->execute([(int) ($it['variant_id'] ?? 0)]);
    $v = $vq->fetch();
    if (!$v) {
        fail('A selected product is no longer available.');
    }
    $names = [];
    $addCents = 0;
    foreach (array_slice((array) ($it['addons'] ?? []), 0, 8) as $aid) {
        $aq->execute([(int) $aid]);
        if ($a = $aq->fetch()) {
            $names[] = $a['name'];
            $addCents += (int) round((float) $a['price'] * 100);
        }
    }
    $lines[] = [$v, $qty, implode(', ', $names), $addCents / 100];
    $cents += ((int) round((float) $v['price'] * 100) + $addCents) * $qty;
    $cups += $qty;
    $need[$v['product_id']] = ($need[$v['product_id']] ?? 0) + $qty;
}

$stock = $pdo->prepare('SELECT COUNT(*) FROM recipes r JOIN ingredients i ON i.id = r.ingredient_id WHERE r.product_id = ? AND i.stock < r.qty * ?');
foreach ($need as $pid => $q) {
    $stock->execute([$pid, $q]);
    if ((int) $stock->fetchColumn() > 0) {
        fail('Some items are currently out of stock. Please adjust your order.');
    }
}

$pdo->beginTransaction();
$seq = (int) $pdo->query('SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()')->fetchColumn() + 1;
$eta = 3 + 2 * $cups + 2 * pending_orders();
$no = 'A' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
$pdo->prepare('INSERT INTO orders(order_no,total,eta_minutes,created_at) VALUES(?,?,?,NOW())')->execute([$no, $cents / 100, $eta]);
$oid = (int) $pdo->lastInsertId();
$ins = $pdo->prepare('INSERT INTO order_items(order_id,product_id,variant_id,name,size,qty,unit_price,addons_text,addons_total) VALUES(?,?,?,?,?,?,?,?,?)');
foreach ($lines as [$v, $qty, $txt, $at]) {
    $ins->execute([$oid, $v['product_id'], $v['id'], $v['name'], $v['size'], $qty, $v['price'], $txt, $at]);
}
$pdo->commit();
$times[] = time();
$_SESSION['ord_times'] = array_values($times);
echo json_encode(['id' => $oid, 'order_no' => $no, 'eta' => $eta, 'total' => $cents / 100]);
