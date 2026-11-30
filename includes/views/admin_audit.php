<?php


require_once __DIR__ . '/../bootstrap.php';

$q = trim((string) ($_GET['q'] ?? ''));
$filterAction = (string) ($_GET['action'] ?? '');
$from = (string) ($_GET['from'] ?? '');
$to = (string) ($_GET['to'] ?? '');

$actions = db()->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);

$like = '%' . $q . '%';
$st = db()->prepare(
    "SELECT * FROM audit_log
     WHERE (? = '' OR username LIKE ? OR detail LIKE ? OR ip LIKE ?)
       AND (? = '' OR action = ?)
       AND (? = '' OR DATE(created_at) >= ?)
       AND (? = '' OR DATE(created_at) <= ?)
     ORDER BY id DESC
     LIMIT 300"
);
$st->execute([$q, $like, $like, $like, $filterAction, $filterAction, $from, $from, $to, $to]);
$entries = $st->fetchAll();
$canDelete = can('audit.delete');
?>
<form method="get" class="panel toolbar no-print">
    <input type="hidden" name="t" value="audit">
    <label>Search<input name="q" value="<?= e($q) ?>" placeholder="User, action, or detail" maxlength="60"></label>
    <label>Action
        <select name="action">
            <option value="">All actions</option>
            <?php foreach ($actions as $act): ?>
                <option value="<?= e($act) ?>"<?= $filterAction === $act ? ' selected' : '' ?>><?= e($act) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>From<input type="date" name="from" value="<?= e($from) ?>"></label>
    <label>To<input type="date" name="to" value="<?= e($to) ?>"></label>
    <button class="btn sm">Search</button>
    <a class="btn sm ghost" href="?t=audit">Clear</a>
</form>

<div class="panel tablewrap">
    <table>
        <tr>
            <th>Time</th><th>User</th><th>Action</th><th>Detail</th><th>IP address</th>
            <th class="no-print">Action</th>
        </tr>
        <?php foreach ($entries as $entry): ?>
            <tr>
                <td><?= e($entry['created_at']) ?></td>
                <td><?= e((string) $entry['username']) ?></td>
                <td><?= e($entry['action']) ?></td>
                <td><?= e($entry['detail']) ?></td>
                <td><?= e($entry['ip']) ?></td>
                <td class="no-print">
                    <?php if ($canDelete): ?>
                        <form method="post" action="?t=audit" data-confirm="Delete this audit entry?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="audit_delete">
                            <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                            <input type="hidden" name="q" value="<?= e($q) ?>">
                            <input type="hidden" name="fa" value="<?= e($filterAction) ?>">
                            <input type="hidden" name="from" value="<?= e($from) ?>">
                            <input type="hidden" name="to" value="<?= e($to) ?>">
                            <button class="btn sm bad">Delete</button>
                        </form>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$entries): ?>
            <tr><td colspan="6">No entries found.</td></tr>
        <?php endif; ?>
    </table>
</div>