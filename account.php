<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = db()->prepare('SELECT password_hash FROM users WHERE id=?');
    $st->execute([$user['id']]);
    $new = (string) ($_POST['new'] ?? '');
    if (!password_verify((string) ($_POST['current'] ?? ''), (string) $st->fetchColumn())) {
        $error = 'The current password is incorrect.';
    } elseif ($new !== (string) ($_POST['confirm'] ?? '')) {
        $error = 'The new passwords do not match.';
    } elseif (!valid_password($new)) {
        $error = 'The new password must have at least 10 characters, including uppercase, lowercase, and a number.';
    } else {
        db()->prepare('UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        audit('password.change');
        $home = ['admin' => 'admin/', 'cashier' => 'cashier/', 'kitchen' => 'kitchen/'];
        redirect($home[$user['role']] ?? '');
    }
}
head('Account', '');
?>
<main class="wrap narrow">
  <form method="post" class="panel">
    <h1 class="script">Change Password</h1>
    <?php if ($user['must_change_password']): ?><p>You must change the temporary password before continuing.</p><?php endif; ?>
    <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Current password<input name="current" type="password" required autocomplete="current-password"></label>
    <label>New password<input name="new" type="password" required autocomplete="new-password"></label>
    <label>Confirm new password<input name="confirm" type="password" required autocomplete="new-password"></label>
    <button class="btn">Update password</button>
  </form>
</main>
<?php foot();
