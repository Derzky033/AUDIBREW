<?php $entries = $pdo->query('SELECT * FROM audit_log ORDER BY id DESC LIMIT 200')->fetchAll(); ?>
<div class="panel tablewrap">
    <table>
        <tr><th>Time</th><th>User</th><th>Action</th><th>Detail</th><th>IP address</th></tr>
        <?php foreach ($entries as $entry): ?>
            <tr>
                <td><?= e($entry['created_at']) ?></td>
                <td><?= e((string) $entry['username']) ?></td>
                <td><?= e($entry['action']) ?></td>
                <td><?= e($entry['detail']) ?></td>
                <td><?= e($entry['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
