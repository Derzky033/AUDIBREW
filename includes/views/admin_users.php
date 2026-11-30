<?php
$roles = $pdo->query('SELECT * FROM roles ORDER BY id')->fetchAll();
$users = $pdo->query('SELECT * FROM users ORDER BY username')->fetchAll();
$permissions = $pdo->query('SELECT * FROM permissions ORDER BY id')->fetchAll();

$granted = [];
foreach ($pdo->query('SELECT role_id, permission_id FROM role_permissions') as $row) {
    $granted[$row['role_id']][$row['permission_id']] = true;
}

$roleOptions = static function (int $selected = 0) use ($roles): string {
    $html = '';
    foreach ($roles as $role) {
        $html .= sprintf(
            '<option value="%d"%s>%s</option>',
            $role['id'],
            (int) $role['id'] === $selected ? ' selected' : '',
            e($role['label'])
        );
    }

    return $html;
};
?>
<div class="panel tablewrap">
    <table>
        <tr><th>Username</th><th>Role</th><th>Status</th><th>Last login</th><th>Actions</th></tr>
        <?php foreach ($users as $user): ?>
            <?php
            $isSelf = (int) $user['id'] === (int) $me['id'];
            $isLocked = $user['locked_until'] && strtotime($user['locked_until']) > time();
            ?>
            <tr>
                <td><?= e($user['username']) ?><?= $isSelf ? ' (you)' : '' ?></td>
                <td>
                    <form method="post" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="user_role">
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <select name="role_id"<?= $isSelf ? ' disabled' : '' ?>><?= $roleOptions((int) $user['role_id']) ?></select>
                        <?php if (!$isSelf): ?><button class="btn sm ghost">Change</button><?php endif; ?>
                    </form>
                </td>
                <td><?= $user['is_active'] ? 'Active' : 'Inactive' ?><?= $isLocked ? ' (locked)' : '' ?></td>
                <td><?= e((string) ($user['last_login'] ?? 'Never')) ?></td>
                <td class="inline">
                    <?php if (!$isSelf): ?>
                        <form method="post" data-confirm="Change the status of this account?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="user_toggle">
                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                            <button class="btn sm <?= $user['is_active'] ? 'bad' : 'ok' ?>"><?= $user['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    <?php endif; ?>
                    <form method="post" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="user_reset">
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <input name="password" type="password" placeholder="Temporary password" autocomplete="new-password" required>
                        <button class="btn sm ghost">Reset</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<form method="post" class="panel form-card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="user_create">
    <h2>Add user</h2>
    <label>Username<input name="name" maxlength="50" required autocomplete="off"></label>
    <label>Role<select name="role_id"><?= $roleOptions() ?></select></label>
    <label>Temporary password<input name="password" type="password" required autocomplete="new-password"></label>
    <button class="btn">Create user</button>
</form>

<div class="panel tablewrap">
    <h2>Role permission matrix</h2>
    <table>
        <tr>
            <th>Permission</th>
            <?php foreach ($roles as $role): ?><th><?= e($role['label']) ?></th><?php endforeach; ?>
        </tr>
        <?php foreach ($permissions as $permission): ?>
            <tr>
                <td><?= e($permission['label']) ?> <small>(<?= e($permission['code']) ?>)</small></td>
                <?php foreach ($roles as $role): ?>
                    <td><?= isset($granted[$role['id']][$permission['id']]) ? 'Allowed' : '—' ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
